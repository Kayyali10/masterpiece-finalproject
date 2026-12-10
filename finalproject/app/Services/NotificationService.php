<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Notification;
use App\Models\Order;

class NotificationService
{
    // 1. Send Notification to User
    public static function sendToUser(
        int $userId,
        string $title,
        string $message,
        string $type
    ): Notification {

        return Notification::create([
            'user_id' => $userId,
            'admin_id' => null,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
        ]);
    }


    public static function order(Order $order, string $title): void
    {
        self::sendToUser($order->user_id, $title, "الطلب #{$order->id} · {$order->order_number}", Notification::TYPE_ORDER);
    }

    // 2. Send Notification to Admin
    public static function sendToAdmin(
        int $adminId,
        string $title,
        string $message,
        string $type
    ): Notification {

        return Notification::create([
            'user_id' => null,
            'admin_id' => $adminId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
        ]);
    }


    // 3. Send Notification to All Admins
    public static function sendToAllAdmins(
        string $title,
        string $message,
        string $type
    ): void {

        Admin::query()
            ->select('id')
            ->chunkById(100, function ($admins) use (
                $title,
                $message,
                $type
            ) {

                foreach ($admins as $admin) {

                    self::sendToAdmin(
                        $admin->id,
                        $title,
                        $message,
                        $type
                    );

                }

            });
    }
}
