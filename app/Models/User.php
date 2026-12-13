<?php
namespace App\Models;

use App\Core\Database;

class User
{
    public static function all(): array
    {
        return Database::all('SELECT * FROM users ORDER BY name');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE user_id = :id', ['id' => $id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = :e', ['e' => $email]);
    }

    public static function create(array $d): int
    {
        return Database::insert('users', [
            'name'          => $d['name'],
            'email'         => $d['email'],
            'password_hash' => password_hash($d['password'], PASSWORD_BCRYPT),
            'role'          => $d['role'],
            'phone'         => $d['phone'] ?? null,
            'active'        => 1,
        ]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int)Database::scalar(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_flag = 0',
            ['u' => $userId]
        );
    }

}
