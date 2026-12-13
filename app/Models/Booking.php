<?php
namespace App\Models;

use App\Core\Database;

class Booking
{
    public static function all(?string $status = null): array
    {
        $sql = 'SELECT b.*, v.reg_no, v.make, v.model, u.name requester_name
                FROM bookings b
                JOIN vehicles v ON v.vehicle_id = b.vehicle_id
                JOIN users u ON u.user_id = b.requester_id';
        $params = [];
        if ($status) { $sql .= ' WHERE b.status = :s'; $params['s'] = $status; }
        $sql .= ' ORDER BY b.start_dt DESC';
        return Database::all($sql, $params);
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT b.*, v.reg_no, v.make, v.model, u.name requester_name, u.email requester_email
             FROM bookings b
             JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             JOIN users u    ON u.user_id    = b.requester_id
             WHERE b.booking_id = :id',
            ['id' => $id]
        );
    }

    public static function byRequester(int $userId): array
    {
        return Database::all(
            'SELECT b.*, v.reg_no, v.make, v.model
             FROM bookings b JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             WHERE b.requester_id = :u
             ORDER BY b.start_dt DESC',
            ['u' => $userId]
        );
    }

    public static function byDriver(int $driverId): array
    {
        return Database::all(
            'SELECT b.*, v.reg_no, v.make, v.model, u.name requester_name
             FROM bookings b
             JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             JOIN users u    ON u.user_id    = b.requester_id
             WHERE b.driver_id = :d
             ORDER BY b.start_dt DESC',
            ['d' => $driverId]
        );
    }

    public static function hasConflict(int $vehicleId, string $start, string $end, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM bookings
                WHERE vehicle_id = :v
                  AND status IN ('Approved','Driver Assigned','In Progress')
                  AND NOT (end_dt <= :s OR start_dt >= :e)";
        $params = ['v' => $vehicleId, 's' => $start, 'e' => $end];
        if ($ignoreId !== null) {
            $sql .= ' AND booking_id <> :i';
            $params['i'] = $ignoreId;
        }
        return (int)Database::scalar($sql, $params) > 0;
    }

    public static function create(array $d): int
    {
        return Database::insert('bookings', [
            'requester_id' => (int)$d['requester_id'],
            'vehicle_id'   => (int)$d['vehicle_id'],
            'start_dt'     => $d['start_dt'],
            'end_dt'       => $d['end_dt'],
            'destination'  => $d['destination'],
            'purpose'      => $d['purpose'],
            'status'       => 'Pending Approval',
        ]);
    }

    public static function setStatus(int $id, string $status, array $extra = []): void
    {
        Database::update('bookings', 'booking_id', $id, array_merge(['status' => $status], $extra));
    }

    public static function assignDriver(int $id, int $driverId): void
    {
        Database::update('bookings', 'booking_id', $id, [
            'driver_id' => $driverId,
            'status'    => 'Driver Assigned',
        ]);
    }

    public static function pendingCount(): int
    {
        return (int)Database::scalar("SELECT COUNT(*) FROM bookings WHERE status='Pending Approval'");
    }

    public static function upcoming(int $limit = 10): array
    {
        // upcoming OR active: trip hasn't ended yet
        return Database::all(
            "SELECT b.*, v.reg_no, u.name requester_name
             FROM bookings b
             JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             JOIN users u    ON u.user_id    = b.requester_id
             WHERE b.end_dt >= NOW()
               AND b.status IN ('Approved','Driver Assigned','In Progress','Pending Approval')
             ORDER BY b.start_dt ASC
             LIMIT $limit"
        );
    }
}
