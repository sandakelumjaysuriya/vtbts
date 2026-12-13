<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\GpsLog;

class DashboardController extends Controller
{
    public function index(): void
    {
        $u = $this->requireLogin();
        Maintenance::refreshStatuses();

        $data = ['pageTitle' => 'Dashboard'];

        if ($u['role'] === 'Administrator') {
            $data += [
                'vehCount'    => (int)Database::scalar('SELECT COUNT(*) FROM vehicles'),
                'vehAvailable'=> (int)Database::scalar("SELECT COUNT(*) FROM vehicles WHERE status='Available'"),
                'pending'     => Booking::pendingCount(),
                'dueMaint'    => Maintenance::dueCount(),
                'driverCount' => (int)Database::scalar('SELECT COUNT(*) FROM drivers'),
                'gpsPoints'   => GpsLog::todayCount(),
                'upcoming'    => Booking::upcoming(8),
                'dueList'     => Maintenance::dueList(6),
            ];
            $this->view('dashboard/admin', $data);
            return;
        }

        if ($u['role'] === 'Driver') {
            $driver = Driver::findByUserId((int)$u['user_id']);
            $assignments = $driver ? Booking::byDriver((int)$driver['driver_id']) : [];
            $data += [
                'driver'      => $driver,
                'assignments' => $assignments,
                'activeCount' => count(array_filter($assignments, fn($b) => in_array($b['status'], ['Driver Assigned','In Progress']))),
                'completed'   => count(array_filter($assignments, fn($b) => $b['status'] === 'Completed')),
            ];
            $this->view('dashboard/driver', $data);
            return;
        }

        // Requester
        $mine = Booking::byRequester((int)$u['user_id']);
        $data += [
            'mine'      => $mine,
            'pending'   => count(array_filter($mine, fn($b) => $b['status'] === 'Pending Approval')),
            'approved'  => count(array_filter($mine, fn($b) => in_array($b['status'], ['Approved','Driver Assigned','In Progress']))),
            'completed' => count(array_filter($mine, fn($b) => $b['status'] === 'Completed')),
        ];
        $this->view('dashboard/requester', $data);
    }
}
