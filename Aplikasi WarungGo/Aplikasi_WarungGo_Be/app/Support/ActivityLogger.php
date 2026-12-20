<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Penulis audit trail mini untuk dashboard admin.
 *
 * Pemakaian:
 *   ActivityLogger::log('category.created', 'Menambahkan kategori "Minuman"', subject: $category);
 *   ActivityLogger::log('user.login', app: 'android', user: $user);
 *
 * Kegagalan menulis log tidak boleh menggagalkan alur utama (login, CRUD, dst),
 * jadi semua error ditelan setelah dicatat ke Laravel log.
 */
class ActivityLogger
{
    public static function log(
        string $action,
        ?string $description = null,
        User|int|null $user = null,
        Model|int|null $subject = null,
        ?string $app = null,
        ?string $ip = null,
        ?string $userAgent = null
    ): ?ActivityLog {
        try {
            $actor = self::resolveUser($user);

            return ActivityLog::create([
                'user_id' => $actor?->id,
                'actor_name' => $actor?->name,
                'actor_role' => $actor?->role,
                'action' => $action,
                'subject_type' => $subject instanceof Model ? class_basename($subject) : null,
                'subject_id' => $subject instanceof Model ? $subject->getKey() : (is_int($subject) ? $subject : null),
                'description' => $description,
                'app' => $app ?? self::detectApp(),
                'ip_address' => $ip ?? request()?->ip(),
                'user_agent' => $userAgent ?? request()?->userAgent(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Sumber aktivitas: endpoint API = aplikasi Android, selain itu web panel.
     *
     * Catatan: tidak memakai app()->runningInConsole() karena PHPUnit juga
     * berjalan di console, padahal request yang diuji adalah request web.
     * Seluruh pemanggilan logger berasal dari alur HTTP (web atau API).
     */
    public static function detectApp(): string
    {
        $request = request();

        if ($request === null) {
            return 'system';
        }

        if ($request->is('api', 'api/*')) {
            return 'android';
        }

        return 'web';
    }

    /**
     * Label tempat kejadian untuk kalimat aktifitas: "dari Aplikasi Android".
     */
    public static function appLabel(?string $app = null): string
    {
        return match ($app ?? self::detectApp()) {
            'android' => 'Aplikasi Android',
            'system' => 'Sistem',
            default => 'Web Panel',
        };
    }

    private static function resolveUser(User|int|null $user): ?User
    {
        if ($user instanceof User) {
            return $user;
        }

        if (is_int($user)) {
            return User::find($user);
        }

        return Auth::user();
    }
}
