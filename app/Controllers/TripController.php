<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\TripLog;
use App\Models\Vehicle;
use App\Models\Notification;

class TripController extends Controller
{
    public function assignments(): void
    {
        $u = $this->requireRole(['Driver']);
        $d = Driver::findByUserId((int)$u['user_id']);
        $this->view('trips/assignments', [
            'pageTitle'   => 'My assignments',
            'driver'      => $d,
            'assignments' => $d ? Booking::byDriver((int)$d['driver_id']) : [],
        ]);
    }

    public function log(array $params = []): void
    {
        $u = $this->requireRole(['Driver']);
        $driver = Driver::findByUserId((int)$u['user_id']);
        if (!$driver) { Flash::set('warning','No driver profile linked.'); $this->redirect('/dashboard'); }

        $active = \App\Core\Database::all(
            "SELECT b.*, v.reg_no, v.make, v.model
             FROM bookings b JOIN vehicles v ON v.vehicle_id = b.vehicle_id
             WHERE b.driver_id = :d AND b.status = 'In Progress'
             ORDER BY b.start_dt ASC",
            ['d' => (int)$driver['driver_id']]
        );

        $selId = isset($params['id']) ? (int)$params['id']
               : (isset($_GET['booking_id']) ? (int)$_GET['booking_id']
               : (isset($_POST['booking_id']) ? (int)$_POST['booking_id']
               : ($active[0]['booking_id'] ?? 0)));

        $booking = $selId ? Booking::find($selId) : null;
        if ($booking && ((int)$booking['driver_id'] !== (int)$driver['driver_id'] || $booking['status'] !== 'In Progress')) {
            Flash::set('warning', 'Trip is not in progress for you.');
            $this->redirect('/assignments');
        }

        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action']==='submit') {
            $this->csrfCheck();
            if (!$booking) {
                $err = 'Pick a booking.';
            } else {
                $start = (int)$this->post('start_odometer');
                $end   = (int)$this->post('end_odometer');
                $fuel  = (float)$this->post('fuel_litres');
                $notes = trim((string)$this->post('notes',''));
                $veh   = Vehicle::find((int)$booking['vehicle_id']);
                if ($start < ($veh['current_odometer'] ?? 0)) {
                    $err = 'Start odometer cannot be less than the vehicle\'s current reading (' . number_format((int)$veh['current_odometer']) . ' km).';
                } elseif ($end <= $start) {
                    $err = 'End odometer must be greater than start odometer.';
                } elseif ($fuel < 0) {
                    $err = 'Fuel cannot be negative.';
                } else {
                    TripLog::create([
                        'booking_id'     => (int)$booking['booking_id'],
                        'start_odometer' => $start,
                        'end_odometer'   => $end,
                        'fuel_litres'    => $fuel,
                        'notes'          => $notes,
                    ]);
                    Vehicle::setOdometer((int)$booking['vehicle_id'], $end);
                    Vehicle::setStatus((int)$booking['vehicle_id'], 'Available');
                    Booking::setStatus((int)$booking['booking_id'], 'Completed');
                    Notification::send((int)$booking['requester_id'], 'trip_logged',
                        "Trip #{$booking['booking_id']} completed — " . number_format($end - $start) . ' km');
                    Flash::set('success', 'Trip log submitted. Thanks!');
                    $this->redirect('/assignments');
                }
            }
        }

        $this->view('trips/log', [
            'pageTitle' => 'Trip log',
            'driver'    => $driver,
            'active'    => $active,
            'booking'   => $booking,
            'err'       => $err,
        ]);
    }
}
