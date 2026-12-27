<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', ['stats' => ['Pending review' => Listing::where('status', 'pending')->count(), 'Published listings' => Listing::visible()->count(), 'Active members' => User::where('status', 'active')->count(), 'Suspended accounts' => User::where('status', 'suspended')->count()], 'pending' => Listing::where('status', 'pending')->with(['owner', 'category'])->oldest()->limit(6)->get(), 'activity' => ModerationAction::with(['actor', 'listing', 'member'])->latest()->limit(8)->get()]);
    }

    public function listings(Request $request): View
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(['draft', 'pending', 'published', 'rejected', 'sold', 'withdrawn'])], 'section' => ['nullable', Rule::in(['shop', 'housing'])], 'q' => ['nullable', 'string', 'max:100']]);
        $query = Listing::with(['owner', 'category']);
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (! empty($data['section'])) {
            $query->whereHas('category', fn ($q) => $q->where('section', $data['section']));
        }
        if (! empty($data['q'])) {
            $query->where('title', 'like', '%'.$data['q'].'%');
        }

        return view('admin.listings', ['listings' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function listing(Listing $listing): View
    {
        return view('admin.listing', ['listing' => $listing->load(['owner', 'category', 'media']), 'activity' => ModerationAction::where('listing_id', $listing->id)->with('actor')->latest()->limit(20)->get()]);
    }

    public function moderate(Request $request, Listing $listing): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['approve', 'reject', 'remove'])], 'reason' => ['required_unless:action,approve', 'nullable', 'string', 'min:10', 'max:1000']]);
        DB::transaction(function () use ($request, $listing, $data) {
            $locked = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
            if ($data['action'] === 'approve') {
                abort_unless($locked->status === 'pending', 409, 'Only a pending listing can be approved. Refresh this page.');
                abort_unless($locked->owner->status === 'active' && $locked->category->active && $locked->media()->exists(), 409, 'An active owner, active category and at least one photo are required.');
                $locked->status = 'published';
                $locked->published_at = now();
                $locked->moderation_reason = null;
            } elseif ($data['action'] === 'reject') {
                abort_unless($locked->status === 'pending', 409, 'Only a pending listing can be rejected.');
                $locked->status = 'rejected';
                $locked->moderation_reason = $data['reason'];
            } else {
                abort_unless($locked->status === 'published', 409, 'Only a published listing can be removed.');
                $locked->status = 'withdrawn';
                $locked->moderation_reason = $data['reason'];
            }
            $locked->reviewed_by = $request->user()->id;
            $locked->save();
            ModerationAction::create(['actor_id' => $request->user()->id, 'listing_id' => $locked->id, 'action' => $data['action'], 'reason' => $data['reason'] ?? null]);
        });

        return redirect()->route('admin.listing', $listing)->with('status', 'Moderation decision saved.');
    }

    public function members(Request $request): View
    {
        Gate::authorize('manage-members');
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = User::withCount('listings');
        if (! empty($data['q'])) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$data['q'].'%')->orWhere('email', 'like', '%'.$data['q'].'%'));
        }

        return view('admin.members', ['members' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function memberStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-members');
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])], 'reason' => ['required', 'string', 'min:10', 'max:1000']]);
        DB::transaction(function () use ($user, $request, $data) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->id === $request->user()->id || $locked->role === 'owner', 403, 'Owner accounts and your own account cannot be suspended here.');
            abort_if($locked->role !== 'member' && $request->user()->role !== 'owner', 403, 'Only the owner can change a staff account status.');
            $locked->status = $data['status'];
            $locked->save();
            if ($locked->status === 'suspended') {
                DB::table('sessions')->where('user_id', $locked->id)->delete();
            }
            ModerationAction::create(['actor_id' => $request->user()->id, 'member_id' => $locked->id, 'action' => $locked->status === 'active' ? 'account_restored' : 'account_suspended', 'reason' => $data['reason']]);
        });

        return back()->with('status', 'Account status updated. Suspending a member hides their listings; restoring the member makes their approved listings visible again.');
    }

    public function categories(): View
    {
        Gate::authorize('manage-members');

        return view('admin.categories', ['categories' => Category::orderBy('section')->get()]);
    }

    public function category(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('manage-members');
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'active' => ['required', 'boolean']]);
        DB::transaction(function () use ($category, $data, $request) {
            $category->update($data);
            ModerationAction::create(['actor_id' => $request->user()->id, 'action' => 'category_updated', 'reason' => $category->id.': '.$data['name'].'; active='.(int) $data['active']]);
        });

        return back()->with('status', 'Category updated. Inactive categories and their posts are hidden from public browsing.');
    }

    public function activity(): View
    {
        return view('admin.activity', ['activity' => ModerationAction::with(['actor', 'listing', 'member'])->latest()->paginate(25)]);
    }
}
