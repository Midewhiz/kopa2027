<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveListingRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingMedia;
use App\Models\ModerationAction;
use App\Services\ListingEditor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListingController extends Controller
{
    public function metadata(): JsonResponse
    {
        $counts = Listing::visible()->selectRaw('category_id, count(*) as total')->groupBy('category_id')->pluck('total', 'category_id');

        $taxonomy = json_decode(file_get_contents(public_path('assets/category-taxonomy.json')), true, flags: JSON_THROW_ON_ERROR);
        $order = array_flip(array_column(array_merge($taxonomy['shop'], $taxonomy['housing']), 'id'));

        return response()->json(['data' => ['categories' => Category::where('active', true)->get()->sortBy(fn ($c) => $order[$c->id] ?? 99)->values()->map(fn ($c) => $c->only(['id', 'name', 'section']) + ['count' => (int) ($counts[$c->id] ?? 0)]), 'states' => config('kopa.states')]]);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'location' => ['nullable', 'string', 'max:120'], 'section' => ['nullable', Rule::in(['shop', 'housing'])], 'category' => ['nullable', 'string', 'max:40'], 'state' => ['nullable', Rule::in(config('kopa.states'))], 'area' => ['nullable', 'string', 'max:80'], 'min' => ['nullable', 'numeric', 'min:0', 'max:100000000'], 'max' => ['nullable', 'numeric', 'min:0', 'max:100000000', Rule::when($request->filled('min'), 'gte:min')], 'condition' => ['nullable', Rule::in(['New', 'Good', 'Used'])], 'sort' => ['nullable', Rule::in(['relevant', 'newest', 'price-asc', 'price-desc'])], 'page' => ['nullable', 'integer', 'min:1'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:24'], 'seller' => ['nullable', 'integer', 'min:1']]);
        $query = Listing::visible()->with(['owner', 'category', 'media']);
        if (! empty($filters['section'])) {
            $query->whereHas('category', fn ($q) => $q->where('section', $filters['section']));
        }
        foreach (['state', 'area', 'condition'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }
        if (! empty($filters['seller'])) {
            $query->where('user_id', $filters['seller']);
        }
        if (! empty($filters['q'])) {
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$filters['q'].'%')->orWhere('description', 'like', '%'.$filters['q'].'%'));
        }
        if (! empty($filters['location'])) {
            $query->where(fn ($q) => $q->where('state', 'like', '%'.$filters['location'].'%')->orWhere('area', 'like', '%'.$filters['location'].'%'));
        }
        if (isset($filters['min'])) {
            $query->where('price_kobo', '>=', (int) round($filters['min'] * 100));
        }
        if (isset($filters['max'])) {
            $query->where('price_kobo', '<=', (int) round($filters['max'] * 100));
        }
        $sort = $filters['sort'] ?? 'newest';
        if (in_array($sort, ['price-asc', 'price-desc'], true)) {
            $query->orderBy('price_kobo', $sort === 'price-asc' ? 'asc' : 'desc');
        }
        $results = $query->orderByDesc('published_at')->orderBy('id')->paginate($filters['per_page'] ?? 12);

        return response()->json(['data' => $results->getCollection()->map->publicData(), 'meta' => ['total' => $results->total(), 'current_page' => $results->currentPage(), 'last_page' => $results->lastPage(), 'per_page' => $results->perPage()]]);
    }

    public function show(Listing $listing): JsonResponse
    {
        abort_unless($listing->isPublic(), 404);

        return response()->json(['data' => $listing->load(['owner', 'category', 'media'])->publicData()]);
    }

    public function mine(Request $request): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $results = $request->user()->listings()->with(['owner', 'category', 'media'])->latest()->paginate(12);

        return response()->json(['data' => $results->getCollection()->map->ownerData(), 'meta' => ['total' => $results->total(), 'current_page' => $results->currentPage(), 'last_page' => $results->lastPage()]]);
    }

    public function own(Request $request, Listing $listing): JsonResponse
    {
        abort_unless($listing->user_id === $request->user()->id, 403);

        return response()->json(['data' => $listing->load(['owner', 'category', 'media'])->ownerData()]);
    }

    public function store(SaveListingRequest $request, ListingEditor $editor): JsonResponse
    {
        return response()->json(['data' => $editor->save($request)->ownerData()], 201);
    }

    public function update(SaveListingRequest $request, Listing $listing, ListingEditor $editor): JsonResponse
    {
        abort_unless($listing->user_id === $request->user()->id, 403);

        return response()->json(['data' => $editor->save($request, $listing)->ownerData()]);
    }

    public function close(Request $request, Listing $listing): JsonResponse
    {
        abort_unless($listing->user_id === $request->user()->id, 403);
        $data = $request->validate(['status' => ['required', Rule::in(['sold', 'withdrawn'])]]);
        DB::transaction(function () use ($listing, $data, $request) {
            $locked = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
            abort_if($data['status'] === 'sold' && $locked->status !== 'published', 409, 'Only a published listing can be marked closed.');
            $locked->status = $data['status'];
            $locked->save();
            ModerationAction::create(['actor_id' => $request->user()->id, 'listing_id' => $locked->id, 'action' => $data['status']]);
        });

        return response()->json(['message' => 'Listing updated.']);
    }

    public function media(Request $request, ListingMedia $media): BinaryFileResponse
    {
        $listing = $media->listing;
        abort_unless($listing->isPublic() || ($request->user() && ($request->user()->id === $listing->user_id || $request->user()->isStaff())), 404);
        abort_unless(Storage::disk('local')->exists($media->path), 404);

        return response()->file(Storage::disk('local')->path($media->path), ['Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function saved(Request $request): JsonResponse
    {
        $results = $request->user()->savedListings()->visible()->with(['owner', 'category', 'media'])->orderByPivot('created_at', 'desc')->paginate(12);

        return response()->json(['data' => $results->getCollection()->map->publicData(), 'ids' => $request->user()->savedListings()->visible()->pluck('listings.id'), 'meta' => ['total' => $results->total(), 'current_page' => $results->currentPage(), 'last_page' => $results->lastPage()]]);
    }

    public function save(Request $request, Listing $listing): JsonResponse
    {
        abort_unless($listing->isPublic(), 404);
        $request->user()->savedListings()->syncWithoutDetaching([$listing->id]);

        return response()->json(['message' => 'Listing saved.']);
    }

    public function unsave(Request $request, Listing $listing): JsonResponse
    {
        $request->user()->savedListings()->detach($listing->id);

        return response()->json(['message' => 'Listing removed from saved posts.']);
    }
}
