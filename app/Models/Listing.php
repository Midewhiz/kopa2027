<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    use HasUuids;

    protected $guarded = ['id', 'user_id', 'status', 'moderation_reason', 'published_at', 'reviewed_by'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'available_from' => 'date', 'price_kobo' => 'integer'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ListingMedia::class)->orderBy('position');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('status', 'published')->whereHas('owner', fn ($q) => $q->where('status', 'active'))->whereHas('category', fn ($q) => $q->where('active', true));
    }

    public function isPublic(): bool
    {
        return $this->status === 'published' && $this->owner->status === 'active' && $this->category->active;
    }

    public function publicData(): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'description' => $this->description,
            'category' => $this->category_id, 'section' => $this->category->section,
            'price' => $this->price_kobo / 100, 'currency' => 'NGN',
            'priceSuffix' => $this->category->section === 'housing' ? ' / year' : '',
            'condition' => $this->condition ?? 'Not applicable', 'state' => $this->state, 'area' => $this->area,
            'location' => $this->area.', '.$this->state.', Nigeria', 'available_from' => $this->available_from?->format('Y-m-d'),
            'seller' => $this->owner->name, 'seller_id' => $this->user_id,
            'images' => $this->media->map(fn ($m) => '/media/'.$m->id)->values()->all(),
            'date' => ($this->published_at ?? $this->created_at)->format('Y-m-d'), 'sample' => false,
        ];
    }

    public function ownerData(): array
    {
        return $this->publicData() + ['status' => $this->status, 'moderation_reason' => $this->moderation_reason, 'media' => $this->media->map(fn ($m) => ['id' => $m->id, 'url' => '/media/'.$m->id])->values()->all()];
    }
}
