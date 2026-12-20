<?php

namespace App\Http\Controllers\API;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends BaseController
{
    /**
     * Get all notifications for current user
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $query = Notification::where('user_id', $request->user()->id);

        // Filter by read status
        if ($request->has('is_read')) {
            $query->where('is_read', $request->boolean('is_read'));
        }

        // Filter berdasarkan tipe notifikasi (sama seperti web admin panel):
        // product_alert | transaction | new_order | user_alert
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        // Filter rentang tanggal (YYYY-MM-DD)
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        // Filter rentang waktu (HH:MM) pada tanggal yang dipilih
        if ($request->filled('time_from')) {
            $query->whereTime('created_at', '>=', $request->input('time_from'));
        }

        if ($request->filled('time_to')) {
            $query->whereTime('created_at', '<=', $request->input('time_to'));
        }

        // Notifikasi terbaru selalu di halaman pertama.
        $notifications = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($notifications);
    }

    /**
     * Get unread notifications count
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->unread()
            ->count();

        return $this->successResponse(['unread_count' => $count]);
    }

    /**
     * Mark notification as read
     * 
     * @param Notification $notification
     * @param Request $request
     * @return JsonResponse
     */
    public function markAsRead(Notification $notification, Request $request): JsonResponse
    {
        if ($denied = $this->ensureSameStore($notification)) {
            return $denied;
        }

        // Check ownership
        if ($notification->user_id !== $request->user()->id) {
            return $this->forbiddenResponse('Tidak dapat mengakses notifikasi ini');
        }

        $notification->markAsRead();

        return $this->successResponse($notification, 'Notifikasi ditandai telah dibaca');
    }

    /**
     * Mark all notifications as read
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->unread()
            ->update(['is_read' => true]);

        return $this->successResponse(null, 'Semua notifikasi ditandai telah dibaca');
    }

    /**
     * Delete notification
     * 
     * @param Notification $notification
     * @param Request $request
     * @return JsonResponse
     */
    public function destroy(Notification $notification, Request $request): JsonResponse
    {
        if ($denied = $this->ensureSameStore($notification)) {
            return $denied;
        }

        // Check ownership
        if ($notification->user_id !== $request->user()->id) {
            return $this->forbiddenResponse('Tidak dapat menghapus notifikasi ini');
        }

        $notification->delete();

        return $this->successResponse(null, 'Notifikasi berhasil dihapus');
    }
}
