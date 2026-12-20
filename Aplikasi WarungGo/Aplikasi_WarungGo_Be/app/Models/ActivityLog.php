<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris audit trail mini yang ditampilkan di dashboard admin.
 *
 * Catatan: tidak memakai BelongsToStore karena aktivitas bersifat platform
 * (admin, owner, kasir lintas warung).
 */
class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'app',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Label aplikasi untuk ditampilkan di dashboard.
     */
    public function appLabel(): string
    {
        return match ($this->app) {
            'android' => 'Aplikasi Android',
            'system' => 'Sistem',
            default => 'Web Panel',
        };
    }

    /**
     * Ikon & warna status agar feed aktivitas mudah dipindai.
     *
     * @return array{0: string, 1: string}
     */
    public function style(): array
    {
        return match (true) {
            str_starts_with($this->action, 'user.login') => ['emerald', 'login'],
            str_starts_with($this->action, 'user.logout') => ['gray', 'logout'],
            str_starts_with($this->action, 'user.register') => ['blue', 'register'],
            str_starts_with($this->action, 'user.password') => ['amber', 'password'],
            str_starts_with($this->action, 'store.') => ['purple', 'store'],
            str_starts_with($this->action, 'category.') => ['indigo', 'category'],
            str_starts_with($this->action, 'unit.') => ['cyan', 'unit'],
            str_starts_with($this->action, 'payment_method.') => ['orange', 'payment'],
            str_starts_with($this->action, 'user.') => ['slate', 'user'],
            default => ['slate', 'activity'],
        };
    }
}
