<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Models\User;

class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::user()) $this->redirect('/dashboard');

        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            $email = trim((string)$this->post('email', ''));
            $pwd   = (string)$this->post('password', '');
            $u = Auth::login($email, $pwd);
            if ($u) {
                Flash::set('success', 'Welcome back, ' . $u['name'] . '.');
                $this->redirect('/dashboard');
            }
            $err = 'Invalid email or password.';
        }
        $this->view('auth/login', ['pageTitle' => 'Sign in', 'err' => $err]);
    }

    public function register(): void
    {
        if (Auth::user()) $this->redirect('/dashboard');

        $err = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfCheck();
            $name  = trim((string)$this->post('name', ''));
            $email = trim((string)$this->post('email', ''));
            $pwd   = (string)$this->post('password', '');
            $role  = (string)$this->post('role', 'Requester');
            $phone = trim((string)$this->post('phone', ''));

            if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pwd) < 6) {
                $err = 'Please provide a name, a valid email and a password of at least 6 characters.';
            } elseif (User::findByEmail($email)) {
                $err = 'That email is already registered.';
            } elseif (!in_array($role, ['Requester','Driver','Administrator'], true)) {
                $err = 'Invalid role.';
            } else {
                User::create(compact('name','email','pwd','role','phone') + ['password' => $pwd]);
                Flash::set('success', 'Account created — please sign in.');
                $this->redirect('/login');
            }
        }
        $this->view('auth/register', ['pageTitle' => 'Register', 'err' => $err]);
    }

    public function logout(): void
    {
        Auth::logout();
        session_start();
        Flash::set('info', 'You have been signed out.');
        $this->redirect('/login');
    }
}
