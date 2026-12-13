<?php
namespace App\Models;

use App\Core\Database;

class Driver
{
    public static function all(): array
    {
        return Database::all(
            'SELECT d.*, u.name, u.email, u.phone, u.active
             FROM drivers d JOIN users u ON u.user_id = d.user_id
             ORDER BY u.name'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT d.*, u.name, u.email, u.phone
             FROM drivers d JOIN users u ON u.user_id = d.user_id
             WHERE d.driver_id = :id',
            ['id' => $id]
        );
    }

    public static function findByUserId(int $userId): ?array
    {
        return Database::one(
            'SELECT d.*, u.name FROM drivers d JOIN users u ON u.user_id = d.user_id
             WHERE d.user_id = :u',
            ['u' => $userId]
        );
    }

    public static function availableFor(string $start, string $end): array
    {
        // Drivers whose licence is valid for the booking window
        // and who are not already assigned to an overlapping booking.
        return Database::all(
            "SELECT d.*, u.name
             FROM drivers d JOIN users u ON u.user_id = d.user_id
             WHERE u.active = 1
               AND d.availability = 'Available'
               AND d.license_expiry >= :end_date
               AND NOT EXISTS (
                   SELECT 1 FROM bookings b
                   WHERE b.driver_id = d.driver_id
                     AND b.status IN ('Driver Assigned','In Progress')
                     AND NOT (b.end_dt <= :start_dt OR b.start_dt >= :end_dt)
               )
             ORDER BY u.name",
            ['start_dt' => $start, 'end_dt' => $end, 'end_date' => substr($end, 0, 10)]
        );
    }

    public static function create(array $d): int
    {
        $userId = (int)$d['user_id'];
        // save mobile on the user row if given
        if (isset($d['phone']) && $d['phone'] !== '') {
            Database::update('users', 'user_id', $userId, ['phone' => trim((string)$d['phone'])]);
        }
        return Database::insert('drivers', [
            'user_id'        => $userId,
            'license_no'     => $d['license_no'],
            'license_expiry' => $d['license_expiry'],
            'availability'   => $d['availability'] ?? 'Available',
        ]);
    }

    public static function update(int $id, array $d): int
    {
        // phone lives on users, not drivers - update both
        $row = self::find($id);
        if ($row && isset($d['phone'])) {
            Database::update('users', 'user_id', (int)$row['user_id'], ['phone' => trim((string)$d['phone'])]);
        }
        return Database::update('drivers', 'driver_id', $id, [
            'license_no'     => $d['license_no'],
            'license_expiry' => $d['license_expiry'],
            'availability'   => $d['availability'],
        ]);
    }

    // driver can't be deleted if they have past or current trips
    public static function hasHistory(int $id): bool
    {
        return (int)Database::scalar(
            'SELECT COUNT(*) FROM bookings WHERE driver_id = :id', ['id' => $id]
        ) > 0;
    }

    public static function delete(int $id): int
    {
        return Database::delete('drivers', 'driver_id', $id);
    }

    public static function label(?int $driverId): string
    {
        if (!$driverId) return 'Unassigned';
        $d = self::find($driverId);
        return $d ? "{$d['name']} — Lic {$d['license_no']}" : "Driver #$driverId";
    }
}
