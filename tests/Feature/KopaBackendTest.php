<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KopaBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(['title' => 'Fan for an incoming corper', 'description' => 'A working standing fan available for collection in Yaba.', 'category' => 'electronics', 'condition' => 'Good', 'price' => '24500.25', 'state' => 'Lagos', 'area' => 'Yaba', 'photos' => [UploadedFile::fake()->image('fan.png', 640, 480)], 'intent' => 'submit'], $overrides);
    }

    private function listing(User $owner, string $status = 'pending'): Listing
    {
        $l = new Listing(['title' => 'Useful kitchen essentials', 'description' => 'Clean kitchen essentials for an incoming corps member.', 'category_id' => 'cooking', 'price_kobo' => 1500000, 'condition' => 'Good', 'state' => 'Oyo', 'area' => 'Ibadan']);
        $l->user_id = $owner->id;
        $l->status = $status;
        $l->published_at = $status === 'published' ? now() : null;
        $l->save();
        $path = 'listings/'.$l->id.'/test.jpg';
        Storage::disk('local')->put($path, 'test image');
        $l->media()->create(['path' => $path]);

        return $l;
    }

    private function staff(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    #[Test]
    public function registration_normalizes_email_hashes_password_and_cannot_assign_staff(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/register', ['name' => 'Ada', 'email' => 'ADA@EXAMPLE.COM', 'password' => 'CorperPassword123', 'password_confirmation' => 'CorperPassword123', 'terms' => true, 'role' => 'owner', 'email_verified_at' => now()])->assertCreated()->assertJsonPath('data.role', 'member')->assertJsonPath('data.verified', false)->assertJsonMissingPath('data.password');
        $user = User::where('email', 'ada@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('CorperPassword123', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    #[Test]
    public function registration_requires_strong_password_and_accepted_terms(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'short', 'password_confirmation' => 'short'])->assertUnprocessable()->assertJsonValidationErrors(['password', 'terms']);
    }

    #[Test]
    public function login_and_logout_use_a_server_session(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'CorperPassword123']);
        $this->postJson('/api/v1/auth/login', ['email' => 'ADA@EXAMPLE.COM', 'password' => 'CorperPassword123'])->assertOk()->assertJsonPath('data.id', $user->id);
        $this->getJson('/api/v1/session')->assertJsonPath('data.user.id', $user->id)->assertJsonMissingPath('data.user.password');
        $this->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertGuest();
    }

    #[Test]
    public function failed_login_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'missing@example.com', 'password' => 'wrong-password'])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'missing@example.com', 'password' => 'wrong-password'])->assertStatus(429);
    }

    #[Test]
    public function profile_updates_cannot_change_email_role_or_account_status(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patchJson('/api/v1/me', ['name' => 'New name', 'state' => 'Lagos', 'area' => 'Yaba', 'role' => 'owner', 'status' => 'suspended', 'email' => 'attacker@example.com'])->assertOk();
        $this->assertSame('member', $user->fresh()->role);
        $this->assertSame('active', $user->fresh()->status);
        $this->assertSame($user->email, $user->fresh()->email);
    }

    #[Test]
    public function verified_email_links_are_signed_and_tied_to_the_member(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs(User::factory()->unverified()->create())->get($url)->assertForbidden();
        $this->actingAs($user)->get($url)->assertRedirect('/account.html?notice=verified');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->actingAs($user)->get(str_replace('hash=', 'hash=changed', $url).'x')->assertForbidden();
    }

    #[Test]
    public function reset_requests_are_generic_and_a_valid_token_changes_the_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $real = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk()->json('message');
        $missing = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'unknown@example.com'])->assertOk()->json('message');
        $this->assertSame($real, $missing);
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Password::createToken($user);
        $this->postJson('/api/v1/auth/reset-password', ['email' => $user->email, 'token' => $token, 'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'])->assertOk();
        $this->assertTrue(Hash::check('ChangedPassword123', $user->fresh()->password));
        $this->postJson('/api/v1/auth/reset-password', ['email' => $user->email, 'token' => $token, 'password' => 'ChangedPassword456', 'password_confirmation' => 'ChangedPassword456'])->assertUnprocessable();
    }

    #[Test]
    public function passwords_can_only_change_with_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'OriginalPassword123']);
        $this->actingAs($user)->putJson('/api/v1/me/password', ['current_password' => 'wrong', 'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'])->assertUnprocessable();
        $this->putJson('/api/v1/me/password', ['current_password' => 'OriginalPassword123', 'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'])->assertOk();
        $this->assertTrue(Hash::check('ChangedPassword123', $user->fresh()->password));
    }

    #[Test]
    public function guests_and_unverified_accounts_cannot_post(): void
    {
        $this->postJson('/api/v1/me/listings', $this->payload())->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->create())->postJson('/api/v1/me/listings', $this->payload())->assertForbidden();
    }

    #[Test]
    public function submissions_are_pending_with_server_ownership_and_normalized_photos(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $response = $this->actingAs($user)->postJson('/api/v1/me/listings', $this->payload(['user_id' => $other->id, 'status' => 'published', 'currency' => 'USD']))->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.currency', 'NGN')->assertJsonPath('data.price', 24500.25);
        $l = Listing::findOrFail($response->json('data.id'));
        $this->assertSame($user->id, $l->user_id);
        $this->assertSame(2450025, $l->price_kobo);
        $media = $l->media->first();
        Storage::disk('local')->assertExists($media->path);
        $this->assertSame('image/jpeg', getimagesizefromstring(Storage::disk('local')->get($media->path))['mime']);
    }

    #[Test]
    public function submitted_posts_need_photos_but_drafts_do_not(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/v1/me/listings', $this->payload(['photos' => []]))->assertUnprocessable()->assertJsonValidationErrors('photos');
        $this->postJson('/api/v1/me/listings', $this->payload(['photos' => [], 'intent' => 'draft']))->assertCreated()->assertJsonPath('data.status', 'draft');
    }

    #[Test]
    public function uploads_reject_spoofed_files_and_excess_photos(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/v1/me/listings', $this->payload(['photos' => [UploadedFile::fake()->create('bad.jpg', 20, 'image/jpeg')]]))->assertUnprocessable();
        $this->postJson('/api/v1/me/listings', $this->payload(['photos' => array_map(fn () => UploadedFile::fake()->image('photo.png'), range(1, 5))]))->assertUnprocessable();
        $this->assertSame(0, Listing::count());
    }

    #[Test]
    public function housing_has_annual_price_and_does_not_accept_shop_condition(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/v1/me/listings', $this->payload(['category' => 'roommates', 'condition' => 'New', 'available_from' => '2027-01-01']))->assertCreated()->assertJsonPath('data.section', 'housing')->assertJsonPath('data.condition', 'Not applicable')->assertJsonPath('data.priceSuffix', ' / year');
        $this->assertNull(Listing::first()->condition);
    }

    #[Test]
    public function jobs_and_inactive_categories_cannot_receive_posts(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/v1/me/listings', $this->payload(['category' => 'jobs']))->assertUnprocessable();
        Category::findOrFail('cooking')->update(['active' => false]);
        $this->postJson('/api/v1/me/listings', $this->payload(['category' => 'cooking']))->assertUnprocessable();
    }

    #[Test]
    public function public_catalogue_only_exposes_approved_active_posts_and_no_private_email(): void
    {
        $user = User::factory()->create();
        $live = $this->listing($user, 'published');
        $hidden = $this->listing($user);
        $this->getJson('/api/v1/listings')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $live->id)->assertJsonMissingPath('data.0.email')->assertJsonMissingPath('data.0.status');
        $this->getJson('/api/v1/listings/'.$hidden->id)->assertNotFound();
        $user->forceFill(['status' => 'suspended'])->save();
        $this->getJson('/api/v1/listings')->assertJsonPath('meta.total', 0);
    }

    #[Test]
    public function searches_filter_and_paginate_in_the_database(): void
    {
        $user = User::factory()->create();
        $this->listing($user, 'published');
        $second = $this->listing($user, 'published');
        $second->update(['state' => 'Lagos', 'area' => 'Yaba', 'price_kobo' => 4000000]);
        $this->getJson('/api/v1/listings?location=Lagos&min=30000&max=50000&section=shop')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $second->id);
        $this->getJson('/api/v1/listings?per_page=1&page=2')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.current_page', 2)->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/listings?per_page=999')->assertUnprocessable();
        $this->getJson('/api/v1/listings?max=20000')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/listings?min=50000&max=10000')->assertUnprocessable()->assertJsonValidationErrors('max');
    }

    #[Test]
    public function private_media_is_only_visible_to_owner_or_staff_until_published(): void
    {
        $owner = User::factory()->create();
        $l = $this->listing($owner);
        $url = '/media/'.$l->media->first()->id;
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($owner)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->staff())->get($url)->assertOk();
    }

    #[Test]
    public function another_member_cannot_read_edit_close_or_remove_a_private_listing_photo(): void
    {
        $owner = User::factory()->create();
        $l = $this->listing($owner);
        $this->actingAs(User::factory()->create())->getJson('/api/v1/me/listings/'.$l->id)->assertForbidden();
        $this->putJson('/api/v1/me/listings/'.$l->id, $this->payload())->assertForbidden();
        $this->patchJson('/api/v1/me/listings/'.$l->id.'/status', ['status' => 'withdrawn'])->assertForbidden();
        $own = $this->listing($this->app['auth']->user());
        $this->putJson('/api/v1/me/listings/'.$own->id, $this->payload(['remove_media' => [$l->media->first()->id]]))->assertUnprocessable();
    }

    #[Test]
    public function editing_a_published_post_returns_it_to_review(): void
    {
        $owner = User::factory()->create();
        $l = $this->listing($owner, 'published');
        $this->actingAs($owner)->putJson('/api/v1/me/listings/'.$l->id, $this->payload(['photos' => []]))->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson('/api/v1/listings/'.$l->id)->assertNotFound();
    }

    #[Test]
    public function members_cannot_reach_staff_pages_and_moderators_cannot_manage_accounts(): void
    {
        $this->get('/admin')->assertRedirect('/account.html');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($this->staff('moderator'))->get('/admin')->assertOk();
        $this->get('/admin/members')->assertForbidden();
        $this->get('/admin/categories')->assertForbidden();
    }

    #[Test]
    public function staff_can_approve_reject_and_remove_with_audit_history_and_state_checks(): void
    {
        $l = $this->listing(User::factory()->create());
        $staff = $this->staff();
        $this->actingAs($staff)->post('/admin/listings/'.$l->id.'/moderate', ['action' => 'approve'])->assertRedirect();
        $this->assertSame('published', $l->fresh()->status);
        $this->getJson('/api/v1/listings/'.$l->id)->assertOk();
        $this->post('/admin/listings/'.$l->id.'/moderate', ['action' => 'approve'])->assertStatus(409);
        $this->postJson('/admin/listings/'.$l->id.'/moderate', ['action' => 'remove'])->assertUnprocessable();
        $this->post('/admin/listings/'.$l->id.'/moderate', ['action' => 'remove', 'reason' => 'The item description needs to be corrected.'])->assertRedirect();
        $this->assertSame('withdrawn', $l->fresh()->status);
        $this->assertSame(1, ModerationAction::where('action', 'approve')->count());
        $pending = $this->listing(User::factory()->create());
        $this->post('/admin/listings/'.$pending->id.'/moderate', ['action' => 'reject', 'reason' => 'Please provide clearer photographs of the item.'])->assertRedirect();
        $this->assertSame('rejected', $pending->fresh()->status);
    }

    #[Test]
    public function approval_rejects_inactive_accounts_or_categories(): void
    {
        $owner = User::factory()->create(['status' => 'suspended']);
        $l = $this->listing($owner);
        $this->actingAs($this->staff())->post('/admin/listings/'.$l->id.'/moderate', ['action' => 'approve'])->assertStatus(409);
        $owner->update(['status' => 'active']);
        Category::find('cooking')->update(['active' => false]);
        $this->post('/admin/listings/'.$l->id.'/moderate', ['action' => 'approve'])->assertStatus(409);
    }

    #[Test]
    public function suspension_hides_posts_and_protects_owner_and_staff_accounts(): void
    {
        $owner = $this->staff('owner');
        $admin = $this->staff();
        $member = User::factory()->create();
        $this->listing($member, 'published');
        $this->actingAs($admin)->post('/admin/members/'.$member->id.'/status', ['status' => 'suspended', 'reason' => 'This account needs a moderation review.'])->assertRedirect();
        $this->getJson('/api/v1/listings')->assertJsonPath('meta.total', 0);
        $this->post('/admin/members/'.$owner->id.'/status', ['status' => 'suspended', 'reason' => 'Attempt to change an owner account.'])->assertForbidden();
        $this->post('/admin/members/'.$admin->id.'/status', ['status' => 'suspended', 'reason' => 'Attempt to suspend this same account.'])->assertForbidden();
        $this->post('/admin/members/'.$this->staff('moderator')->id.'/status', ['status' => 'suspended', 'reason' => 'Attempt to suspend another staff member.'])->assertForbidden();
        $this->actingAs($member->fresh())->getJson('/api/v1/me/listings')->assertForbidden();
    }

    #[Test]
    public function saved_posts_are_isolated_by_member_and_do_not_duplicate(): void
    {
        $l = $this->listing(User::factory()->create(), 'published');
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->actingAs($first)->putJson('/api/v1/me/saved/'.$l->id)->assertOk();
        $this->putJson('/api/v1/me/saved/'.$l->id)->assertOk();
        $this->getJson('/api/v1/me/saved')->assertJsonPath('meta.total', 1);
        $this->assertSame(1, DB::table('saved_listings')->count());
        $this->actingAs($second)->getJson('/api/v1/me/saved')->assertJsonPath('meta.total', 0);
        $this->actingAs($first)->deleteJson('/api/v1/me/saved/'.$l->id)->assertOk();
        $this->getJson('/api/v1/me/saved')->assertJsonPath('meta.total', 0);
    }

    #[Test]
    public function all_admin_views_render_and_escape_member_content(): void
    {
        $member = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $l = $this->listing($member);
        $this->actingAs($this->staff());
        foreach (['/admin', '/admin/listings', '/admin/listings/'.$l->id, '/admin/members', '/admin/categories', '/admin/activity'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        }
    }
}
