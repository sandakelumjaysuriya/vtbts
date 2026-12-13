<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Device;
use App\Models\GpsLog;

class GpsController extends Controller
{
    /**
     * POST /gps  (also GET /gps?payload=<urlencoded-json> for GET-only GSM modules)
     *
     * X2150 payload:
     * { "id": "009BFEC1", "ts": 1786616856,
     *   "data": [ {"ts":1786616810,"la":6.82924,"lo":79.96832,"spd":0.0,"dir":0}, ... ] }
     */
    public function ingest(): void
    {
        // Log the raw payload for debugging (small, append-only).
        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '' && !empty($_GET['payload'])) $raw = (string)$_GET['payload'];
        if ($raw === '' && !empty($_POST['payload'])) $raw = (string)$_POST['payload'];

        $this->logRaw($raw);

        if ($raw === '') {
            $this->json(['status' => 'error', 'reason' => 'empty_payload'], 400);
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload) || empty($payload['id'])) {
            $this->json(['status' => 'error', 'reason' => 'invalid_json'], 400);
        }

        $mac = strtoupper(trim((string)$payload['id']));
        $device = Device::findByMac($mac);
        if (!$device) {
            $this->json(['status' => 'error', 'reason' => 'unknown_device', 'id' => $mac], 404);
        }
        if (empty($device['active'])) {
            $this->json(['status' => 'error', 'reason' => 'device_inactive'], 403);
        }

        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? ($_GET['key'] ?? ($payload['key'] ?? ''));
        if (!empty($device['api_key']) && $apiKey !== '' && !hash_equals((string)$device['api_key'], (string)$apiKey)) {
            $this->json(['status' => 'error', 'reason' => 'bad_api_key'], 401);
        }

        $gsmTs = isset($payload['ts']) ? date('Y-m-d H:i:s', (int)$payload['ts']) : null;
        $items = $payload['data'] ?? [];
        $points = [];
        $accepted = 0; $rejected = 0;

        foreach ((array)$items as $pt) {
            $ts  = (int)($pt['ts'] ?? 0);
            $la  = (float)($pt['la'] ?? 0);
            $lo  = (float)($pt['lo'] ?? 0);
            $spd = (float)($pt['spd'] ?? 0);
            $dir = (int)($pt['dir'] ?? 0);

            if ($ts <= 0 || $la < -90 || $la > 90 || $lo < -180 || $lo > 180) {
                $rejected++; continue;
            }
            $points[] = [
                'device_id'     => (int)$device['device_id'],
                'vehicle_id'    => $device['vehicle_id'] ? (int)$device['vehicle_id'] : null,
                'gps_ts'        => date('Y-m-d H:i:s', $ts),
                'gsm_ts'        => $gsmTs,
                'lat'           => $la,
                'lon'           => $lo,
                'speed_kmh'     => $spd,
                'direction_deg' => max(0, min(360, $dir)),
            ];
            $accepted++;
        }

        if ($points) {
            GpsLog::insertBatch($points);
        }
        Device::touch((int)$device['device_id']);

        $this->json([
            'status'   => 'ok',
            'device'   => $mac,
            'accepted' => $accepted,
            'rejected' => $rejected,
            'batches'  => count($items),
        ]);
    }

    public function tracking(): void
    {
        $this->requireRole(['Administrator']);
        $this->view('gps/tracking', [
            'pageTitle' => 'Live tracking',
            'latest'    => GpsLog::latestPerDevice(),
            'devices'   => Device::all(),
            'totalPts'  => GpsLog::totalCount(),
            'todayPts'  => GpsLog::todayCount(),
        ]);
    }

    public function devices(): void
    {
        $this->requireRole(['Administrator']);
        $this->view('gps/devices', [
            'pageTitle' => 'Devices',
            'devices'   => Device::all(),
        ]);
    }

    public function positionsJson(): void
    {
        $this->requireRole(['Administrator']);
        $this->json(['positions' => GpsLog::latestPerDevice()]);
    }

    private function logRaw(string $raw): void
    {
        $logFile = __DIR__ . '/../../logs/gps.log';
        $line = sprintf("[%s] %s %s\n", date('c'), $_SERVER['REMOTE_ADDR'] ?? '-', $raw);
        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }
}
