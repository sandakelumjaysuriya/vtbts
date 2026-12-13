<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\TripLog;

class ReportController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['Administrator']);
        $days = max(1, min(365, (int)($_GET['days'] ?? 30)));
        $util = TripLog::totalKmByVehicle($days);

        $byStatus = Database::all(
            'SELECT status, COUNT(*) c FROM bookings GROUP BY status ORDER BY c DESC'
        );
        $byType = Database::all(
            'SELECT type, COUNT(*) c FROM vehicles GROUP BY type ORDER BY c DESC'
        );
        $maintCost = Database::all(
            'SELECT v.reg_no, COALESCE(SUM(r.cost),0) cost
             FROM vehicles v LEFT JOIN maintenance_records r ON r.vehicle_id = v.vehicle_id
             GROUP BY v.vehicle_id, v.reg_no ORDER BY v.reg_no'
        );

        $this->view('reports/index', [
            'pageTitle' => 'Reports',
            'days'      => $days,
            'util'      => $util,
            'byStatus'  => $byStatus,
            'byType'    => $byType,
            'maintCost' => $maintCost,
        ]);
    }

    public function utilisationCsv(): void
    {
        $this->requireRole(['Administrator']);
        $days = max(1, min(365, (int)($_GET['days'] ?? 30)));
        $rows = TripLog::totalKmByVehicle($days);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=utilisation_last_' . $days . 'd.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['reg_no', 'km_in_last_' . $days . '_days']);
        foreach ($rows as $r) fputcsv($out, [$r['reg_no'], (int)$r['km']]);
        fclose($out);
        exit;
    }
}
