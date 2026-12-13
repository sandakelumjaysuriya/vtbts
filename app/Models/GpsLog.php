<?php
namespace App\Models;

use App\Core\Database;

class GpsLog
{
    public static function insertBatch(array $points): int
    {
        if (!$points) return 0;
        $sql = 'INSERT INTO gps_logs (device_id, vehicle_id, gps_ts, gsm_ts, lat, lon, speed_kmh, direction_deg) VALUES ';
        $chunks = [];
        $params = [];
        $i = 0;
        foreach ($points as $p) {
            $chunks[] = "(:d$i, :v$i, :g$i, :gs$i, :la$i, :lo$i, :sp$i, :dr$i)";
            $params["d$i"]  = $p['device_id'];
            $params["v$i"]  = $p['vehicle_id'];
            $params["g$i"]  = $p['gps_ts'];
            $params["gs$i"] = $p['gsm_ts'];
            $params["la$i"] = $p['lat'];
            $params["lo$i"] = $p['lon'];
            $params["sp$i"] = $p['speed_kmh'];
            $params["dr$i"] = $p['direction_deg'];
            $i++;
        }
        $sql .= implode(',', $chunks);
        Database::query($sql, $params);
        return count($points);
    }

    public static function latestPerDevice(): array
    {
        return Database::all(
            'SELECT g.*, d.mac_id, d.label, v.reg_no
             FROM gps_logs g
             JOIN devices d  ON d.device_id = g.device_id
             LEFT JOIN vehicles v ON v.vehicle_id = g.vehicle_id
             JOIN (
                SELECT device_id, MAX(gps_ts) mx FROM gps_logs GROUP BY device_id
             ) m ON m.device_id = g.device_id AND m.mx = g.gps_ts
             ORDER BY g.gps_ts DESC'
        );
    }

    public static function todayCount(): int
    {
        return (int)Database::scalar(
            'SELECT COUNT(*) FROM gps_logs WHERE DATE(received_at) = CURDATE()'
        );
    }

    public static function totalCount(): int
    {
        return (int)Database::scalar('SELECT COUNT(*) FROM gps_logs');
    }
}
