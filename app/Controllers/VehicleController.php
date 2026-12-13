<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\Vehicle;

class VehicleController extends Controller
{
    // READ - list the whole fleet
    public function index(): void
    {
        $this->requireRole(['Administrator']);
        $this->view('vehicles/index', [
            'pageTitle' => 'Vehicles',
            'vehicles'  => Vehicle::all(),
        ]);
    }

    // CREATE - show the empty form (GET) or validate and insert (POST)
    public function create(): void
    {
        $this->requireRole(['Administrator']);
        $errors = [];
        $old    = ['status' => 'Available', 'year' => date('Y'), 'current_odometer' => 0];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            [$data, $errors] = Vehicle::validate($_POST);
            $old = $data;
            if (!$errors) {
                try {
                    Vehicle::create($data);
                    Flash::set('success', "Vehicle {$data['reg_no']} added.");
                    $this->redirect('/vehicles');
                } catch (\PDOException $e) {
                    // safety net: another admin saved the same reg. no. a moment ago
                    $errors = $this->dbError($e, $data);
                }
            }
        }
        $this->view('vehicles/form', [
            'pageTitle' => 'Add vehicle',
            'vehicle'   => null,
            'old'       => $old,
            'errors'    => $errors,
        ]);
    }

    // UPDATE - show the form filled from the database (GET) or validate and save (POST)
    public function edit(array $params): void
    {
        $this->requireRole(['Administrator']);
        $id = (int)$params['id'];
        $v  = Vehicle::find($id);
        if (!$v) { http_response_code(404); die('Not found'); }

        $errors = [];
        $old    = $v;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            [$data, $errors] = Vehicle::validate($_POST, $v);
            $old = $data;
            if (!$errors) {
                try {
                    Vehicle::update($id, $data);
                    Flash::set('success', "Vehicle {$data['reg_no']} updated.");
                    $this->redirect('/vehicles');
                } catch (\PDOException $e) {
                    $errors = $this->dbError($e, $data);
                }
            }
        }
        $this->view('vehicles/form', [
            'pageTitle' => 'Edit vehicle',
            'vehicle'   => $v,
            'old'       => $old,
            'errors'    => $errors,
        ]);
    }

    // DELETE - remove a vehicle, or retire it if it has booking history
    public function delete(array $params): void
    {
        $this->requireRole(['Administrator']);
        $this->csrfCheck();
        $id = (int)$params['id'];
        $v = Vehicle::find($id);
        if (!$v) { http_response_code(404); die('Not found'); }

        // can't delete if the vehicle has booking records
        if (Vehicle::hasHistory($id)) {
            Flash::set('warning', "Vehicle {$v['reg_no']} has booking history — marked Out of Service instead of deleting.");
            Vehicle::setStatus($id, 'Out of Service');
        } else {
            Vehicle::delete($id);
            Flash::set('success', "Vehicle {$v['reg_no']} deleted.");
        }
        $this->redirect('/vehicles');
    }

    // Turn a database error into a message for the form; never show raw SQL to the user
    private function dbError(\PDOException $e, array $data): array
    {
        error_log('[vehicles] ' . $e->getMessage());
        if (($e->errorInfo[1] ?? 0) === 1062) {
            return ['reg_no' => "Registration {$data['reg_no']} is already in the fleet."];
        }
        return ['_form' => 'The vehicle could not be saved. Please try again.'];
    }
}
