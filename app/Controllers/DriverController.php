<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Models\Driver;

class DriverController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['Administrator']);
        $this->view('drivers/index', [
            'pageTitle' => 'Drivers',
            'drivers'   => Driver::all(),
        ]);
    }

    public function create(): void
    {
        $this->requireRole(['Administrator']);
        $err = null;

        // Users with role=Driver who don't yet have a driver profile
        $candidates = Database::all(
            "SELECT u.user_id, u.name, u.email
             FROM users u
             LEFT JOIN drivers d ON d.user_id = u.user_id
             WHERE u.role = 'Driver' AND u.active = 1 AND d.driver_id IS NULL
             ORDER BY u.name"
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            try {
                Driver::create($_POST);
                Flash::set('success', 'Driver profile added.');
                $this->redirect('/drivers');
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }
        }
        $this->view('drivers/form', [
            'pageTitle'  => 'Add driver',
            'driver'     => null,
            'candidates' => $candidates,
            'err'        => $err,
        ]);
    }

    public function edit(array $params): void
    {
        $this->requireRole(['Administrator']);
        $id = (int)$params['id'];
        $d = Driver::find($id);
        if (!$d) { http_response_code(404); die('Not found'); }

        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            try {
                Driver::update($id, $_POST);
                Flash::set('success', 'Driver updated.');
                $this->redirect('/drivers');
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }
        }
        $this->view('drivers/form', [
            'pageTitle'  => 'Edit driver',
            'driver'     => $d,
            'candidates' => [],
            'err'        => $err,
        ]);
    }

    public function delete(array $params): void
    {
        $this->requireRole(['Administrator']);
        $this->csrfCheck();
        $id = (int)$params['id'];
        $d = Driver::find($id);
        if (!$d) { http_response_code(404); die('Not found'); }

        // keep audit trail if driver has trips
        if (Driver::hasHistory($id)) {
            Flash::set('warning', "{$d['name']} has trip history — marked Inactive instead of deleting.");
            Database::query(
                "UPDATE drivers SET availability='Inactive' WHERE driver_id=:id",
                ['id' => $id]
            );
        } else {
            Driver::delete($id);
            Flash::set('success', "Driver {$d['name']} deleted.");
        }
        $this->redirect('/drivers');
    }
}
