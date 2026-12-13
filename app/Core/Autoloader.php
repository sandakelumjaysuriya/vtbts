<?php
namespace App\Core;

class Autoloader
{
    public static function register(): void
    {
        spl_autoload_register(function ($class) {
            if (strpos($class, 'App\\') !== 0) return;
            $rel = str_replace('\\', '/', substr($class, 4)) . '.php';
            $file = __DIR__ . '/../' . $rel;
            if (file_exists($file)) {
                require $file;
            }
        });
    }
}
