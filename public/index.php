<?php
// VTBTS — Front controller
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

$GLOBALS['APP_CONFIG'] = require __DIR__ . '/../config/config.php';
date_default_timezone_set($GLOBALS['APP_CONFIG']['app']['timezone']);

require __DIR__ . '/../app/Core/Autoloader.php';
\App\Core\Autoloader::register();

$router = new \App\Core\Router();

// Public
$router->get('/',          'HomeController@index');
$router->get('/about',     'HomeController@about');

// Auth
$router->any('/login',     'AuthController@login');
$router->any('/register',  'AuthController@register');
$router->get('/logout',    'AuthController@logout');

// Dashboard
$router->get('/dashboard', 'DashboardController@index');

// Vehicles
$router->get('/vehicles',             'VehicleController@index');
$router->any('/vehicles/new',         'VehicleController@create');
$router->any('/vehicles/{id}/edit',   'VehicleController@edit');
$router->post('/vehicles/{id}/delete','VehicleController@delete');

// Drivers
$router->get('/drivers',              'DriverController@index');
$router->any('/drivers/new',          'DriverController@create');
$router->any('/drivers/{id}/edit',    'DriverController@edit');
$router->post('/drivers/{id}/delete', 'DriverController@delete');

// Bookings
$router->get('/bookings',                   'BookingController@index');
$router->get('/bookings/mine',              'BookingController@mine');
$router->any('/bookings/new',               'BookingController@create');
$router->get('/bookings/{id}',              'BookingController@show');
$router->post('/bookings/{id}/approve',     'BookingController@approve');
$router->post('/bookings/{id}/reject',      'BookingController@reject');
$router->any('/bookings/{id}/assign',       'BookingController@assign');
$router->post('/bookings/{id}/start',       'BookingController@start');
$router->post('/bookings/{id}/cancel',      'BookingController@cancel');

// Trip log (driver)
$router->get('/assignments',          'TripController@assignments');
$router->any('/trip_log',             'TripController@log');
$router->any('/bookings/{id}/log',    'TripController@log');

// Maintenance
$router->get('/maintenance',          'MaintenanceController@index');
$router->any('/maintenance/new',      'MaintenanceController@create');
$router->post('/maintenance/{id}/done','MaintenanceController@done');

// Reports
$router->get('/reports',              'ReportController@index');
$router->get('/reports/utilisation.csv', 'ReportController@utilisationCsv');

// Notifications
$router->get('/notifications',        'NotificationController@index');
$router->post('/notifications/read',  'NotificationController@markRead');

// IoT: X2150 GPS ingestion (POST JSON) + GET fallback for GSM
$router->any('/gps',                  'GpsController@ingest');
$router->get('/tracking',             'GpsController@tracking');
$router->get('/devices',              'GpsController@devices');
$router->get('/api/positions',        'GpsController@positionsJson');

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
