<?php
namespace App\Models;

use App\Core\Database;

class Maintenance
{
    public static function allSchedules(): array
    {
        return Database::all(
            'SELECT m.*, v.reg_no, v.current_odometer
             FROM maintenance_schedules m
             JOIN vehicles v ON v.vehicle_id = m.vehicle_id
             ORDER BY m.due_date ASC'
        );
    }

    public static function createSchedule(array $d): int
    {
        return Database::insert('maintenance_schedules', [
            'vehicle_id'  => (int)$d['vehicle_id'],
            'type'        => $d['type'],
            'due_date'    => $d['due_date'] ?: null,
            'due_mileage' => $d['due_mileage'] !== '' ? (int)$d['due_mileage'] : null,
            'status'      => 'Upcoming',
        ]);
    }

    public static function markCompleted(int $maintId): void
    {
        Database::update('maintenance_schedules', 'maint_id', $maintId, ['status' => 'Completed']);
    }

    /** Refresh schedule statuses (Upcoming -> Due) based on today + odometer. */
    public static function refreshStatuses(): void
    {
        Database::query(
            "UPDATE maintenance_schedules m
             JOIN vehicles v ON v.vehicle_id = m.vehicle_id
             SET m.status = 'Due'
             WHERE m.status = 'Upcoming'
               AND ((m.due_date IS NOT NULL AND m.due_date <= CURDATE())
                 OR (m.due_mileage IS NOT NULL AND v.current_odometer >= m.due_mileage))"
        );
    }

    public static function dueCount(): int
    {
        return (int)Database::scalar("SELECT COUNT(*) FROM maintenance_schedules WHERE status='Due'");
    }

    public static function dueList(int $limit = 10): array
    {
        return Database::all(
            "SELECT m.*, v.reg_no
             FROM maintenance_schedules m
             JOIN vehicles v ON v.vehicle_id = m.vehicle_id
             WHERE m.status IN ('Due','Upcoming')
             ORDER BY (m.status='Due') DESC, m.due_date ASC
             LIMIT $limit"
        );
    }

    public static function records(): array
    {
        return Database::all(
            'SELECT r.*, v.reg_no FROM maintenance_records r
             JOIN vehicles v ON v.vehicle_id = r.vehicle_id
             ORDER BY r.service_date DESC'
        );
    }
}
