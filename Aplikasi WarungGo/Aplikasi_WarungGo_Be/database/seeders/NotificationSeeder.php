<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = User::where('role', 'owner')->first();
        $admin = User::where('role', 'admin')->first();

        if (!$owner) {
            return;
        }

        // Sample notifications
        $notifications = [
            [
                'title' => 'Stok Menipis: Permen Kaki',
                'message' => 'Produk "Permen Kaki" memiliki stok tersisa 5 unit, di bawah minimum stock 10 unit. Segera lakukan restok.',
                'is_read' => false,
                'created_at' => Carbon::now()->subHours(1),
            ],
            [
                'title' => 'Transaksi Baru: INV-20240101-0001',
                'message' => 'Transaksi baru telah dibuat dengan total Rp 50.000 oleh Kasir WarungGo.',
                'is_read' => true,
                'created_at' => Carbon::now()->subHours(3),
            ],
            [
                'title' => 'Stok Habis: Aqua 600ml',
                'message' => 'Produk "Aqua 600ml" telah habis stoknya. Segera lakukan restok untuk menghindari kehilangan penjualan.',
                'is_read' => false,
                'created_at' => Carbon::now()->subDays(1),
            ],
            [
                'title' => 'Laporan Harian: Penjualan Hari Ini',
                'message' => 'Total penjualan hari ini Rp 1.250.000 dari 15 transaksi. Keuntungan bersih estimasi Rp 187.500.',
                'is_read' => true,
                'created_at' => Carbon::now()->subDays(1)->setTime(21, 0),
            ],
            [
                'title' => 'User Baru Terdaftar',
                'message' => 'Kasir baru "Kasir 2 WarungGo" telah terdaftar pada sistem.',
                'is_read' => true,
                'created_at' => Carbon::now()->subDays(2),
            ],
            [
                'title' => 'Stok Menipis: Indomie Goreng',
                'message' => 'Produk "Indomie Goreng" memiliki stok tersisa 15 unit, mendekati minimum stock 20 unit.',
                'is_read' => false,
                'created_at' => Carbon::now()->subDays(3),
            ],
            [
                'title' => 'Pengingat: Pengeluaran Rutin',
                'message' => 'Jangan lupa mencatat pengeluaran bulanan seperti listrik, air, dan sewa tempat.',
                'is_read' => true,
                'created_at' => Carbon::now()->subDays(5),
            ],
        ];

        // Create notifications for owner
        foreach ($notifications as $notif) {
            Notification::create([
                'user_id' => $owner->id,
                'title' => $notif['title'],
                'message' => $notif['message'],
                'is_read' => $notif['is_read'],
                'created_at' => $notif['created_at'],
            ]);
        }

        // Create some notifications for admin too
        if ($admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title' => 'Selamat Datang di WarungGo',
                'message' => 'Anda telah terdaftar sebagai Admin. Silakan mulai kelola produk dan transaksi.',
                'is_read' => true,
                'created_at' => Carbon::now()->subDays(7),
            ]);

            Notification::create([
                'user_id' => $admin->id,
                'title' => 'Stok Menipis: Teh Pucuk 350ml',
                'message' => 'Produk "Teh Pucuk 350ml" memiliki stok tersisa 18 unit, mendekati minimum stock 25 unit.',
                'is_read' => false,
                'created_at' => Carbon::now()->subHours(5),
            ]);
        }
    }
}
