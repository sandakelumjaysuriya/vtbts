<?php
namespace App\Models;

use App\Core\Database;

class TripLog
{
    public static function forBooking(int $bookingId): ?array
    {
        return Database::one(
            'SELECT * FROM trip_logs WHERE booking_id = :b ORDER BY trip_id DESC LIMIT 1',
            ['b' => $bookingId]
        );
    }

    public static function create(array $d): int
    {
        return Database::insert('trip_logs', [
            'booking_id'     => (int)$d['booking_id'],
            'start_odometer' => (int)$d['start_odometer'],
            'end_odometer'   => (int)$d['end_odometer'],
            'fuel_litres'    => (float)$d['fuel_litres'],
            'notes'          => $d['notes'] ?? null,
            'completed_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public static function totalKmByVehicle(int $days = 30): array
    {
        return Database::all(
            "SELECT v.reg_no, COALESCE(SUM(t.end_odometer - t.start_odometer),0) km
             FROM vehicles v
             LEFT JOIN bookings b ON b.vehicle_id = v.vehicle_id
             LEFT JOIN trip_logs t ON t.booking_id = b.booking_id AND t.completed_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
             GROUP BY v.vehicle_id, v.reg_no
             ORDER BY v.reg_no"
        );
    }
}
