<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'member', 'status' => 'active'];

    protected $fillable = ['name', 'email', 'password', 'state', 'area'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function savedListings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'saved_listings')->withTimestamps();
    }

    public function isStaff(): bool
    {
        return $this->status === 'active' && in_array($this->role, ['moderator', 'admin', 'owner'], true);
    }

    public function managesMembers(): bool
    {
        return $this->status === 'active' && in_array($this->role, ['admin', 'owner'], true);
    }

    public function accountData(): array
    {
        return $this->only(['id', 'name', 'email', 'role', 'state', 'area']) + ['verified' => $this->hasVerifiedEmail(), 'staff' => $this->isStaff()];
    }
}
