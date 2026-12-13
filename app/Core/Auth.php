<?php
namespace App\Core;

use App\Models\User;

class Auth
{
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) return null;
        return User::find((int)$_SESSION['user_id']);
    }

    public static function login(string $email, string $password): ?array
    {
        $u = User::findByEmail($email);
        if (!$u || empty($u['active'])) return null;
        if (!password_verify($password, $u['password_hash'])) return null;
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['user_id'];
        return $u;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
