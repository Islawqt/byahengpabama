<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'password',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'must_change_password' => 'boolean',
            'notifications_seen_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Never leave the app without an admin, whatever deletes the row.
        static::deleting(function (User $user) {
            if ($user->isAdmin() && static::where('role', Role::Admin)->count() <= 1) {
                throw new \LogicException('The last admin account cannot be deleted.');
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * Checkpoint reports this user has logged.
     */
    public function checkpointReports(): HasMany
    {
        return $this->hasMany(CheckpointReport::class);
    }

    /** Up to two initials, for the round badge when there is no picture. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }

    /** The profile picture's address (changes when a new one is uploaded), or null. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? route('avatar', ['user' => $this->id, 'v' => substr(md5($this->avatar_path), 0, 8)]) : null;
    }
}
