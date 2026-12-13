<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Notification;
use App\Models\TripLog;

class BookingController extends Controller
{
    public function index(): void
    {
        $u = $this->requireRole(['Administrator','Requester']);
        if ($u['role'] === 'Requester') { $this->redirect('/bookings/mine'); return; }

        $status = $this->query('status');
        $allowed = ['Pending Approval','Approved','Driver Assigned','In Progress','Completed','Rejected','Cancelled'];
        $status = in_array($status, $allowed, true) ? $status : null;

        $this->view('bookings/index', [
            'pageTitle' => 'Bookings',
            'bookings'  => Booking::all($status),
            'current'   => $status,
            'statuses'  => $allowed,
        ]);
    }

    public function mine(): void
    {
        $u = $this->requireRole(['Requester','Administrator']);
        $this->view('bookings/mine', [
            'pageTitle' => 'My bookings',
            'mine'      => Booking::byRequester((int)$u['user_id']),
        ]);
    }

    public function create(): void
    {
        $u = $this->requireRole(['Requester','Administrator']);
        $vehicles = Vehicle::all();
        $err = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            $vehId = (int)$this->post('vehicle_id');
            $start = (string)$this->post('start_dt');
            $end   = (string)$this->post('end_dt');
            $dest  = trim((string)$this->post('destination'));
            $purp  = trim((string)$this->post('purpose'));

            if (!$vehId || !$start || !$end || !$dest || !$purp) {
                $err = 'All fields are required.';
            } elseif (strtotime($end) <= strtotime($start)) {
                $err = 'End date-time must be after start date-time.';
            } elseif (Booking::hasConflict($vehId, $start, $end)) {
                $err = 'That vehicle is already booked for an overlapping window. Pick another vehicle or time.';
            } else {
                $id = Booking::create([
                    'requester_id' => (int)$u['user_id'],
                    'vehicle_id'   => $vehId,
                    'start_dt'     => $start,
                    'end_dt'       => $end,
                    'destination'  => $dest,
                    'purpose'      => $purp,
                ]);
                // Notify all administrators
                foreach (\App\Core\Database::all("SELECT user_id FROM users WHERE role='Administrator' AND active=1") as $a) {
                    Notification::send((int)$a['user_id'], 'approval', "New booking #$id — $dest ($start)");
                }
                Flash::set('success', "Booking #$id submitted. Awaiting approval.");
                $this->redirect("/bookings/$id");
            }
        }

        $this->view('bookings/new', [
            'pageTitle' => 'New booking',
            'vehicles'  => $vehicles,
            'err'       => $err,
        ]);
    }

    public function show(array $params): void
    {
        $u = $this->requireLogin();
        $id = (int)$params['id'];
        $b  = Booking::find($id);
        if (!$b) { http_response_code(404); die('Not found'); }

        if ($u['role'] === 'Requester' && (int)$b['requester_id'] !== (int)$u['user_id']) {
            http_response_code(403); die('Forbidden');
        }
        if ($u['role'] === 'Driver') {
            $driver = Driver::findByUserId((int)$u['user_id']);
            if (!$driver || (int)$b['driver_id'] !== (int)$driver['driver_id']) {
                http_response_code(403); die('Forbidden');
            }
        }

        $this->view('bookings/show', [
            'pageTitle' => "Booking #$id",
            'b'         => $b,
            'tripLog'   => TripLog::forBooking($id),
        ]);
    }

    public function approve(array $params): void
    {
        $u = $this->requireRole(['Administrator']);
        $this->csrfCheck();
        $id = (int)$params['id'];
        $b = Booking::find($id);
        if (!$b || $b['status'] !== 'Pending Approval') { Flash::set('warning','Not approvable.'); $this->redirect('/bookings'); }

        if (Booking::hasConflict((int)$b['vehicle_id'], $b['start_dt'], $b['end_dt'], $id)) {
            Flash::set('danger','Conflict: another approved booking overlaps this window.');
            $this->redirect("/bookings/$id");
        }
        Booking::setStatus($id, 'Approved', ['approved_by' => (int)$u['user_id']]);
        Notification::send((int)$b['requester_id'], 'approval', "Your booking #$id has been approved.");
        Flash::set('success', "Booking #$id approved. Assign a driver next.");
        $this->redirect("/bookings/$id/assign");
    }

    public function reject(array $params): void
    {
        $u = $this->requireRole(['Administrator']);
        $this->csrfCheck();
        $id = (int)$params['id'];
        $b = Booking::find($id);
        if (!$b) { http_response_code(404); die('Not found'); }

        $reason = trim((string)$this->post('reason', ''));
        if ($reason === '') {
            Flash::set('danger', 'Rejection reason is required.');
            $this->redirect("/bookings/$id");
        }
        Booking::setStatus($id, 'Rejected', ['rejection_reason' => $reason, 'approved_by' => (int)$u['user_id']]);
        Notification::send((int)$b['requester_id'], 'rejection', "Booking #$id rejected: $reason");
        Flash::set('info', "Booking #$id rejected.");
        $this->redirect('/bookings');
    }

    public function assign(array $params): void
    {
        $this->requireRole(['Administrator']);
        $id = (int)$params['id'];
        $b = Booking::find($id);
        if (!$b) { http_response_code(404); die('Not found'); }

        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            $driverId = (int)$this->post('driver_id');
            if (!$driverId) {
                $err = 'Please pick a driver.';
            } else {
                $d = Driver::find($driverId);
                if (!$d) { $err = 'Driver not found.'; }
                elseif (strtotime($d['license_expiry']) < strtotime($b['end_dt'])) {
                    $err = 'That driver\'s licence expires before the end of this trip.';
                } else {
                    Booking::assignDriver($id, $driverId);
                    Notification::send((int)$d['user_id'], 'assignment', "You have been assigned trip #$id — {$b['destination']}");
                    Flash::set('success', "Driver assigned to booking #$id.");
                    $this->redirect("/bookings/$id");
                }
            }
        }

        $drivers = Driver::availableFor($b['start_dt'], $b['end_dt']);
        $this->view('bookings/assign', [
            'pageTitle' => "Assign driver — #$id",
            'b'         => $b,
            'drivers'   => $drivers,
            'err'       => $err,
        ]);
    }

    public function start(array $params): void
    {
        $u = $this->requireRole(['Driver']);
        $this->csrfCheck();
        $id = (int)$params['id'];
        $b = Booking::find($id);
        $driver = Driver::findByUserId((int)$u['user_id']);
        if (!$b || !$driver || (int)$b['driver_id'] !== (int)$driver['driver_id']) {
            http_response_code(403); die('Forbidden');
        }
        if ($b['status'] !== 'Driver Assigned') {
            Flash::set('warning', 'Trip can only be started from Driver Assigned state.');
            $this->redirect('/assignments');
        }
        Booking::setStatus($id, 'In Progress');
        Vehicle::setStatus((int)$b['vehicle_id'], 'In Use');
        Flash::set('success', "Trip #$id started. Submit the log when you return.");
        $this->redirect('/assignments');
    }

    public function cancel(array $params): void
    {
        $u = $this->requireLogin();
        $this->csrfCheck();
        $id = (int)$params['id'];
        $b = Booking::find($id);
        if (!$b) { http_response_code(404); die('Not found'); }
        if ($u['role'] !== 'Administrator' && (int)$b['requester_id'] !== (int)$u['user_id']) {
            http_response_code(403); die('Forbidden');
        }
        if (in_array($b['status'], ['Completed','Cancelled','Rejected'], true)) {
            Flash::set('warning', 'This booking cannot be cancelled.');
            $this->redirect("/bookings/$id");
        }
        Booking::setStatus($id, 'Cancelled');
        if ($b['driver_id']) {
            $d = Driver::find((int)$b['driver_id']);
            if ($d) Notification::send((int)$d['user_id'], 'system', "Trip #$id was cancelled.");
        }
        Flash::set('info', "Booking #$id cancelled.");
        $this->redirect('/bookings');
    }
}
