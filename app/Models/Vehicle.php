<?php
namespace App\Models;

use App\Core\Database;

class Vehicle
{
    public static function all(): array
    {
        return Database::all('SELECT * FROM vehicles ORDER BY reg_no');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM vehicles WHERE vehicle_id = :id', ['id' => $id]);
    }

    public static function create(array $d): int
    {
        return Database::insert('vehicles', [
            'reg_no'           => $d['reg_no'],
            'make'             => $d['make'],
            'model'            => $d['model'],
            'year'             => (int)$d['year'],
            'type'             => $d['type'],
            'status'           => $d['status'] ?? 'Available',
            'current_odometer' => (int)($d['current_odometer'] ?? 0),
        ]);
    }

    public static function update(int $id, array $d): int
    {
        return Database::update('vehicles', 'vehicle_id', $id, [
            'reg_no'           => $d['reg_no'],
            'make'             => $d['make'],
            'model'            => $d['model'],
            'year'             => (int)$d['year'],
            'type'             => $d['type'],
            'status'           => $d['status'],
            'current_odometer' => (int)$d['current_odometer'],
        ]);
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::update('vehicles', 'vehicle_id', $id, ['status' => $status]);
    }

    // used by any booking? if yes, don't let admin delete it
    public static function hasHistory(int $id): bool
    {
        return (int)Database::scalar(
            'SELECT COUNT(*) FROM bookings WHERE vehicle_id = :id', ['id' => $id]
        ) > 0;
    }

    public static function delete(int $id): int
    {
        return Database::delete('vehicles', 'vehicle_id', $id);
    }

    public static function setOdometer(int $id, int $km): void
    {
        Database::update('vehicles', 'vehicle_id', $id, ['current_odometer' => $km]);
    }

    public static function label(?int $id): string
    {
        if (!$id) return '—';
        $v = self::find($id);
        return $v ? "{$v['reg_no']} ({$v['make']} {$v['model']})" : "Vehicle #$id";
    }
}
