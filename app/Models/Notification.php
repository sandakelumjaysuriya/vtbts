<?php
namespace App\Models;

use App\Core\Database;

class Notification
{
    public static function forUser(int $userId): array
    {
        return Database::all(
            'SELECT * FROM notifications WHERE user_id = :u ORDER BY created_at DESC LIMIT 50',
            ['u' => $userId]
        );
    }

    public static function send(int $userId, string $type, string $message): void
    {
        Database::insert('notifications', [
            'user_id'   => $userId,
            'type'      => $type,
            'message'   => $message,
            'read_flag' => 0,
        ]);
    }

    public static function markAllRead(int $userId): void
    {
        Database::query('UPDATE notifications SET read_flag = 1 WHERE user_id = :u', ['u' => $userId]);
    }
}
