<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\Maintenance;
use App\Models\Vehicle;

class MaintenanceController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['Administrator']);
        Maintenance::refreshStatuses();
        $this->view('maintenance/index', [
            'pageTitle' => 'Maintenance',
            'schedules' => Maintenance::allSchedules(),
            'records'   => Maintenance::records(),
        ]);
    }

    public function create(): void
    {
        $this->requireRole(['Administrator']);
        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            if (!$this->post('vehicle_id') || !$this->post('type')) {
                $err = 'Vehicle and type are required.';
            } elseif (!$this->post('due_date') && !$this->post('due_mileage')) {
                $err = 'Provide a due date, a due mileage, or both.';
            } else {
                Maintenance::createSchedule($_POST);
                Flash::set('success', 'Maintenance schedule added.');
                $this->redirect('/maintenance');
            }
        }
        $this->view('maintenance/form', [
            'pageTitle' => 'New maintenance schedule',
            'vehicles'  => Vehicle::all(),
            'err'       => $err,
        ]);
    }

    public function done(array $params): void
    {
        $this->requireRole(['Administrator']);
        $this->csrfCheck();
        Maintenance::markCompleted((int)$params['id']);
        Flash::set('success', 'Marked as completed.');
        $this->redirect('/maintenance');
    }
}
