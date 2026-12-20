<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notification;
use Carbon\Carbon;

class NotificationController extends Controller
{
    /**
     * Display the notifications page
     */
    public function index(Request $request)
    {
        $query = Notification::where('user_id', auth()->id());

        // Type filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Indicator status filter
        if ($request->filled('status')) {
            $query->where('data->status', strtolower($request->status));
        }
        
        if ($request->filled('action')) {
            $query->where('data->action', strtolower($request->action));
        }

                // Date & Time range filter
        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', Carbon::parse($request->date_from));
        }

        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', Carbon::parse($request->date_to));
        }

        $notifications = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('pages.notifications', compact('notifications'));
    }

    /**
     * Mark all notifications as read (soft clear)
     */
    public function markAllRead(Request $request)
    {
        Notification::where('user_id', auth()->id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
    
    /**
     * Get latest notifications for polling
     */
    public function latest(Request $request)
    {
        $notifications = Notification::where('user_id', auth()->id())
            ->where('is_read', false)
            ->latest()
            ->take(5)
            ->get();

        $unreadCount = Notification::where('user_id', auth()->id())
            ->where('is_read', false)
            ->count();

        // format to string so we can easily inject it into blade UI response via JSON
        $html = '';
        foreach ($notifications as $notif) {
            $typeStr = $notif->type;
            $title = $notif->title;
            $time = $notif->created_at->format('d M Y, H:i');
            
            $iconHtml = '';
            if($typeStr == 'product_alert') {
                $statusColor = ($notif->data['status'] ?? '') == 'Habis' ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-600';
                $iconHtml = '<div class="w-8 h-8 rounded-full ' . $statusColor . ' flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg></div>';
            } elseif($typeStr == 'new_order') {
                $statusColor = strtolower($notif->data['status'] ?? '') == 'lunas' ? 'emerald' : 'amber';
                $iconHtml = '<div class="w-8 h-8 rounded-full bg-' . $statusColor . '-100 text-' . $statusColor . '-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg></div>';
            } elseif($typeStr == 'user_alert') {
                $statusColor = strtolower($notif->data['action'] ?? '') == 'added' ? 'emerald' : 'red';
                $iconHtml = '<div class="w-8 h-8 rounded-full bg-' . $statusColor . '-100 text-' . $statusColor . '-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg></div>';
            } elseif($typeStr == 'transaction') {
                $statusColor = strtolower($notif->data['status'] ?? '') == 'berhasil' ? 'emerald' : (strtolower($notif->data['status'] ?? '') == 'dibatalkan' ? 'gray' : 'red');
                $iconHtml = '<div class="w-8 h-8 rounded-full bg-' . $statusColor . '-100 text-' . $statusColor . '-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>';
            } else {
                $iconHtml = '<div class="w-8 h-8 rounded-full bg-theme-100 text-theme-600 flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>';
            }

            $html .= '<a href="'.route('notifications.index').'" class="flex items-start gap-3 p-4 hover:bg-gray-50 border-b border-gray-50 transition-colors bg-blue-50/20">
                <div class="flex-shrink-0 mt-0.5">'.$iconHtml.'</div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-theme-700 truncate">'.$title.'</p>
                    <span class="text-[10px] font-medium text-gray-400 mt-1 block" data-regional-date="'.$notif->created_at->toIso8601String().'" data-regional-date-format="datetime">'.$time.'</span>
                </div>
                <div class="w-2 h-2 rounded-full bg-blue-500 mt-1.5 flex-shrink-0"></div>
            </a>';
        }

        if(empty($html)) {
            $html = '<div class="p-6 text-center">
                <span class="bg-gray-100 text-gray-400 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                </span>
                <p class="text-sm text-gray-500 font-medium">Belum ada notifikasi</p>
            </div>';
        }

        return response()->json([
            'unreadCount' => $unreadCount,
            'html' => $html,
            'raw_first' => $notifications->first()
        ]);
    }
}


