<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan kebutuhan pemisahan panel owner & admin:
 * - stores.is_active : status aktif warung yang dikelola admin.
 * - activity_logs    : audit trail mini untuk dashboard admin (login/logout,
 *                      pendaftaran, reset password, dan aksi manajemen admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('operational_hours');
            }
        });

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('actor_name')->nullable();
                $table->string('actor_role', 20)->nullable();
                // Kunci aksi: user.login, category.created, store.deactivated, dst.
                $table->string('action', 60);
                $table->string('subject_type', 60)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->string('description')->nullable();
                // Sumber aktivitas: web panel, aplikasi android, atau sistem.
                $table->string('app', 20)->default('web');
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index('created_at');
                $table->index(['action', 'created_at']);
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');

        Schema::table('stores', function (Blueprint $table) {
            if (Schema::hasColumn('stores', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
