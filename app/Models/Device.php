<?php
namespace App\Models;

use App\Core\Database;

class Device
{
    public static function all(): array
    {
        return Database::all(
            'SELECT d.*, v.reg_no FROM devices d
             LEFT JOIN vehicles v ON v.vehicle_id = d.vehicle_id
             ORDER BY d.mac_id'
        );
    }

    public static function findByMac(string $mac): ?array
    {
        return Database::one('SELECT * FROM devices WHERE mac_id = :m', ['m' => $mac]);
    }

    public static function touch(int $deviceId): void
    {
        Database::query('UPDATE devices SET last_seen_at = NOW() WHERE device_id = :d', ['d' => $deviceId]);
    }
}
