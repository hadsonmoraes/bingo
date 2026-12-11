<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'blocked_at', 'blocked_reason', 'blocked_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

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
            'blocked_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class, 'owner_id');
    }

    public function sharedGames(): HasMany
    {
        return $this->hasMany(GameShare::class);
    }

    public function participations(): HasMany
    {
        return $this->hasMany(GameParticipation::class);
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function canManageShares(): bool
    {
        // Por enquanto, apenas o proprietário pode gerenciar compartilhamentos
        // Poderia ser estendido para incluir admins de organização
        return true;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: $this->email;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOrganizer(): bool
    {
        return $this->role === 'organizer';
    }

    public function isParticipant(): bool
    {
        return $this->role === 'participant';
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ! $this->isBlocked() && ! $this->trashed();
    }

    public function block(string $reason, ?User $blockedBy = null): void
    {
        $this->update([
            'blocked_at' => now(),
            'blocked_reason' => $reason,
            'blocked_by' => $blockedBy?->id,
        ]);
    }

    public function unblock(): void
    {
        $this->update([
            'blocked_at' => null,
            'blocked_reason' => null,
            'blocked_by' => null,
        ]);
    }
}
