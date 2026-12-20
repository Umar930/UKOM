<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $appends = [
        'profile_photo_url',
    ];

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if($this->profile_photo){
                    if(filter_var($this->profile_photo, FILTER_VALIDATE_URL)){
                        return $this->profile_photo;
                    }

                    return Storage::disk('public')->url($this->profile_photo);
                }

                return 'https://ui-avatars.com/api/?name=' . urlencode($this->name). '&color=7F9CF5&background=EBF4FF';
            }
        );
    }

    protected $fillable = [
        'name',
        'google_id',
        'owner_id',
        'email',
        'password',
        'role',
        'phone',
        'profile_photo',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];


    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** Apakah 2FA sudah aktif (terverifikasi) untuk akun ini? */
    public function hasEnabledTwoFactor(): bool
    {
        return ! is_null($this->two_factor_confirmed_at);
    }

    /** @return array<int, string> */
    public function recoveryCodes(): array
    {
        return $this->two_factor_recovery_codes ?? [];
    }

    // Constants for roles
    const ROLE_OWNER = 'owner';
    const ROLE_ADMIN = 'admin';
    const ROLE_KASIR = 'kasir';

    // Relationships
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
    public function store()
    {
        return $this->hasOne(Store::class, 'user_id');
    }

    /** Staff (co-owner / kasir) yang ditambahkan user ini. */
    public function staff()
    {
        return $this->hasMany(User::class, 'owner_id');
    }

    /**
     * Toko tempat user ini bernaung.
     *
     * Owner pertama memiliki baris di tabel stores. Co-owner dan kasir
     * mengikuti rantai owner_id sampai menemukan toko tersebut.
     */
    public function resolveStoreId(): ?int
    {
        $current = $this;
        $visited = [];

        while ($current && ! in_array($current->id, $visited, true)) {
            $visited[] = $current->id;

            $storeId = Store::where('user_id', $current->id)->value('id');

            if ($storeId) {
                return (int) $storeId;
            }

            $current = $current->owner_id ? static::find($current->owner_id) : null;
        }

        return null;
    }

    /**
     * Semua id user (owner pertama + co-owner + kasir) yang berada di satu toko.
     */
    public static function idsForStore(?int $storeId): array
    {
        if (! $storeId) {
            return [];
        }

        $rootOwnerId = Store::whereKey($storeId)->value('user_id');

        if (! $rootOwnerId) {
            return [];
        }

        $ids = [(int) $rootOwnerId];
        $frontier = $ids;

        while (! empty($frontier)) {
            $children = static::whereIn('owner_id', $frontier)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $children = array_values(array_diff($children, $ids));

            if (empty($children)) {
                break;
            }

            $ids = array_merge($ids, $children);
            $frontier = $children;
        }

        return array_values(array_unique($ids));
    }

    /** Scope: user yang bernaung pada toko tertentu. */
    public function scopeForStore($query, ?int $storeId)
    {
        if (! $storeId) {
            return $query;
        }

        return $query->whereIn('id', static::idsForStore($storeId));
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    // Role check methods
    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isKasir(): bool
    {
        return $this->role === self::ROLE_KASIR;
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_string($roles)) {
            return $this->role === $roles;
        }
        return in_array($this->role, $roles);
    }

    /** Apakah user ini owner pertama (pemilik baris stores)? */
    public function isRootOwner(): bool
    {
        return $this->isOwner() && Store::where('user_id', $this->id)->exists();
    }
}
