<?php

namespace App\Services;

use App\Http\Requests\SaveListingRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ModerationAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ListingEditor
{
    public function save(SaveListingRequest $request, ?Listing $listing = null): Listing
    {
        $newPaths = [];
        $removedPaths = [];
        try {
            $result = DB::transaction(function () use ($request, $listing, &$newPaths, &$removedPaths) {
                $data = $request->validated();
                if ($listing) {
                    $listing = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
                    abort_unless($listing->user_id === $request->user()->id, 403);
                } else {
                    $listing = new Listing;
                    $listing->user_id = $request->user()->id;
                }
                $remove = $data['remove_media'] ?? [];
                if (count($remove) !== $listing->media()->whereIn('id', $remove)->count()) {
                    throw ValidationException::withMessages(['photos' => 'A selected photo does not belong to this listing.']);
                }
                $photos = $request->file('photos', []);
                $count = $listing->media()->count() - count($remove) + count($photos);
                if ($count > 4 || ($data['intent'] === 'submit' && $count < 1)) {
                    throw ValidationException::withMessages(['photos' => 'A submitted listing needs 1–4 photos. Drafts may have none.']);
                }
                $category = Category::findOrFail($data['category']);
                // Only explicitly selected fields are accepted; owner, role, approval and currency come from the server.
                $listing->fill(collect($data)->only(['title', 'description', 'state', 'area'])->all());
                $listing->category_id = $category->id;
                $listing->price_kobo = (int) round((float) $data['price'] * 100);
                $listing->condition = $category->section === 'shop' ? $data['condition'] : null;
                $listing->available_from = $category->section === 'housing' ? ($data['available_from'] ?? null) : null;
                $listing->status = $data['intent'] === 'submit' ? 'pending' : 'draft';
                $listing->moderation_reason = null;
                $listing->reviewed_by = null;
                $listing->published_at = null;
                $listing->save();
                foreach ($listing->media()->whereIn('id', $remove)->get() as $media) {
                    $removedPaths[] = $media->path;
                    $media->delete();
                }
                foreach ($photos as $file) {
                    $source = @imagecreatefromstring(file_get_contents($file->getRealPath()));
                    if (! $source) {
                        throw ValidationException::withMessages(['photos' => 'One of these images could not be opened.']);
                    }
                    $width = imagesx($source);
                    $height = imagesy($source);
                    $scale = min(1, 1600 / max($width, $height));
                    $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
                    imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
                    imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);
                    ob_start();
                    imagejpeg($target, null, 82);
                    $jpeg = ob_get_clean();
                    $path = 'listings/'.$listing->id.'/'.Str::uuid().'.jpg';
                    if (! Storage::disk('local')->put($path, $jpeg)) {
                        throw new \RuntimeException('The listing photo could not be saved.');
                    }
                    $newPaths[] = $path;
                    $listing->media()->create(['path' => $path, 'position' => (int) $listing->media()->max('position') + 1]);
                }
                ModerationAction::create(['actor_id' => $request->user()->id, 'listing_id' => $listing->id, 'action' => $listing->status === 'pending' ? 'submitted' : 'draft_saved']);

                return $listing->load(['owner', 'category', 'media']);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }
        Storage::disk('local')->delete($removedPaths);

        return $result;
    }
}
