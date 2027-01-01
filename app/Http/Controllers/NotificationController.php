<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Mark a database notification as read with strict ownership check (Anti-IDOR).
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->first();

        if (! $notification) {
            abort(404, 'Notifikasi tidak ditemukan.');
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'id' => $notification->id,
            'read_at' => $notification->fresh()->read_at?->toISOString(),
        ]);
    }
}
