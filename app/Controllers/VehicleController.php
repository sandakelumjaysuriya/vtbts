<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\Vehicle;

class VehicleController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['Administrator']);
        $this->view('vehicles/index', [
            'pageTitle' => 'Vehicles',
            'vehicles'  => Vehicle::all(),
        ]);
    }

    public function create(): void
    {
        $this->requireRole(['Administrator']);
        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            try {
                Vehicle::create($_POST);
                Flash::set('success', 'Vehicle added.');
                $this->redirect('/vehicles');
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }
        }
        $this->view('vehicles/form', [
            'pageTitle' => 'Add vehicle',
            'vehicle'   => null,
            'err'       => $err,
        ]);
    }

    public function edit(array $params): void
    {
        $this->requireRole(['Administrator']);
        $id = (int)$params['id'];
        $v = Vehicle::find($id);
        if (!$v) { http_response_code(404); die('Not found'); }

        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            try {
                Vehicle::update($id, $_POST);
                Flash::set('success', 'Vehicle updated.');
                $this->redirect('/vehicles');
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }
        }
        $this->view('vehicles/form', [
            'pageTitle' => 'Edit vehicle',
            'vehicle'   => $v,
            'err'       => $err,
        ]);
    }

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
}
