<?php
namespace App\Controllers;

use App\Core\Controller;

class HomeController extends Controller
{
    public function index(): void
    {
        $this->view('home/index', ['pageTitle' => 'Welcome']);
    }

    public function about(): void
    {
        $this->view('home/about', ['pageTitle' => 'About the project']);
    }
}
