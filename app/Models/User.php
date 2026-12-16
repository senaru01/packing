<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

#[Fillable(['nik', 'name', 'role', 'photo', 'pin', 'is_active', 'last_login_at'])]
#[Hidden(['pin', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * Login hanya dengan NIK, tidak memakai password.
     */
    public function getAuthPassword(): string
    {
        return '';
    }

    /**
     * @return HasMany<PackingLog, $this>
     */
    public function packingLogs(): HasMany
    {
        return $this->hasMany(PackingLog::class);
    }

    public function canUnlock(): bool
    {
        return $this->role->canUnlock() && filled($this->pin);
    }

    /**
     * Admin aktif yang boleh membuka kunci abnormal dengan NIK + PIN, null bila salah.
     */
    public static function findUnlocker(string $nik, string $pin): ?self
    {
        $supervisor = static::query()->where('nik', $nik)->where('is_active', true)->first();

        return $supervisor?->canUnlock() && Hash::check($pin, $supervisor->pin) ? $supervisor : null;
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'pin' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }
}
