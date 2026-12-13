<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\Notification;

class NotificationController extends Controller
{
    public function index(): void
    {
        $u = $this->requireLogin();
        $this->view('notifications/index', [
            'pageTitle'     => 'Notifications',
            'notifications' => Notification::forUser((int)$u['user_id']),
        ]);
    }

    public function markRead(): void
    {
        $u = $this->requireLogin();
        $this->csrfCheck();
        Notification::markAllRead((int)$u['user_id']);
        Flash::set('info', 'Marked all as read.');
        $this->redirect('/notifications');
    }
}
