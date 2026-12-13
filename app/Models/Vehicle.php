<?php
namespace App\Models;

use App\Core\Database;

class Vehicle
{
    public const TYPES    = ['Car', 'Van', 'SUV', 'Truck', 'Bus', 'Bike'];
    public const STATUSES = ['Available', 'In Use', 'In Service', 'Out of Service'];

    // Sri Lankan plates, e.g. "CAB-1234", "WP CAB-1234", "KA-5678", "65-4321"
    private const REG_PATTERN = '/^([A-Z]{2} )?[A-Z0-9]{2,3}-[0-9]{4}$/';

    public static function all(): array
    {
        return Database::all('SELECT * FROM vehicles ORDER BY reg_no');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM vehicles WHERE vehicle_id = :id', ['id' => $id]);
    }

    /**
     * Server-side validation for create and update.
     * Returns [cleanData, errors]; errors is field => message, empty when valid.
     * $current is the existing row when editing, null when creating.
     */
    public static function validate(array $in, ?array $current = null): array
    {
        $e = [];
        $d = [];

        // Registration number: trim, upper-case, collapse spaces, then check format and uniqueness
        $d['reg_no'] = strtoupper(preg_replace('/\s+/', ' ', trim((string)($in['reg_no'] ?? ''))));
        if ($d['reg_no'] === '') {
            $e['reg_no'] = 'Registration number is required.';
        } elseif (!preg_match(self::REG_PATTERN, $d['reg_no'])) {
            $e['reg_no'] = 'Use the format CAB-1234 or WP CAB-1234.';
        } elseif (self::regNoTaken($d['reg_no'], $current ? (int)$current['vehicle_id'] : null)) {
            $e['reg_no'] = "Registration {$d['reg_no']} is already in the fleet.";
        }

        // Make and model: required, 2-40 characters, letters/digits/space/-/.
        foreach (['make' => 'Make', 'model' => 'Model'] as $f => $label) {
            $d[$f] = trim((string)($in[$f] ?? ''));
            $len = mb_strlen($d[$f]);
            if ($d[$f] === '') {
                $e[$f] = "$label is required.";
            } elseif ($len < 2 || $len > 40) {
                $e[$f] = "$label must be 2 to 40 characters.";
            } elseif (!preg_match('/^[\p{L}0-9 .\-]+$/u', $d[$f])) {
                $e[$f] = "$label may contain only letters, numbers, spaces, '-' and '.'.";
            }
        }

        // Year: whole number between 1980 and next year
        $year = trim((string)($in['year'] ?? ''));
        $max  = (int)date('Y') + 1;
        if (!ctype_digit($year) || (int)$year < 1980 || (int)$year > $max) {
            $e['year'] = "Year must be a whole number from 1980 to $max.";
        }
        $d['year'] = (int)$year;

        // Type and status: only the values the database ENUM allows
        $d['type'] = (string)($in['type'] ?? '');
        if (!in_array($d['type'], self::TYPES, true)) {
            $e['type'] = 'Choose a valid vehicle type.';
        }
        $d['status'] = (string)($in['status'] ?? 'Available');
        if (!in_array($d['status'], self::STATUSES, true)) {
            $e['status'] = 'Choose a valid status.';
        } elseif ($d['status'] === 'In Use' && ($current['status'] ?? null) !== 'In Use') {
            // 'In Use' is set only when a trip starts, never by hand
            $e['status'] = "'In Use' is set automatically when a trip starts.";
        }

        // Odometer: whole number 0 - 2,000,000 and never lower than the recorded reading
        $odo = trim((string)($in['current_odometer'] ?? '0'));
        if ($odo === '') $odo = '0';
        if (!ctype_digit($odo) || (int)$odo > 2000000) {
            $e['current_odometer'] = 'Odometer must be a whole number from 0 to 2,000,000 km.';
        } elseif ($current && (int)$odo < (int)$current['current_odometer']) {
            $e['current_odometer'] = 'Odometer cannot go below the recorded ' .
                number_format((int)$current['current_odometer']) . ' km.';
        }
        $d['current_odometer'] = (int)$odo;

        return [$d, $e];
    }

    public static function regNoTaken(string $regNo, ?int $exceptId = null): bool
    {
        return (int)Database::scalar(
            'SELECT COUNT(*) FROM vehicles WHERE reg_no = :r AND vehicle_id <> :id',
            ['r' => $regNo, 'id' => $exceptId ?? 0]
        ) > 0;
    }

    // $d must already have passed validate()
    public static function create(array $d): int
    {
        return Database::insert('vehicles', [
            'reg_no'           => $d['reg_no'],
            'make'             => $d['make'],
            'model'            => $d['model'],
            'year'             => $d['year'],
            'type'             => $d['type'],
            'status'           => $d['status'],
            'current_odometer' => $d['current_odometer'],
        ]);
    }

    // $d must already have passed validate()
    public static function update(int $id, array $d): int
    {
        return Database::update('vehicles', 'vehicle_id', $id, [
            'reg_no'           => $d['reg_no'],
            'make'             => $d['make'],
            'model'            => $d['model'],
            'year'             => $d['year'],
            'type'             => $d['type'],
            'status'           => $d['status'],
            'current_odometer' => $d['current_odometer'],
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
