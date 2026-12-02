<?php

use CodeIgniter\Router\RouteCollection;

/**
 * tix.ly — routing (PRD 10)
 *
 * @var RouteCollection $routes
 */

// ---------------------------------------------------------------- Public
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');
$routes->get('about', 'HomeController::about');

// ---------------------------------------------------------------- Authentication (FR-001..FR-004)
$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('auth/login', 'AuthController::processLogin');
    $routes->get('register', 'AuthController::register');
    $routes->post('auth/register', 'AuthController::processRegister');
    $routes->get('forgot-password', 'AuthController::forgot');
    $routes->post('auth/forgot', 'AuthController::processForgot');
    $routes->get('reset-password/(:segment)', 'AuthController::reset/$1');
    $routes->post('auth/reset', 'AuthController::processReset');
});
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

// ---------------------------------------------------------------- Customer portal
$routes->group('customer', ['filter' => ['auth', 'role:customer,admin']], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Customer\DashboardController::index');
    $routes->get('checkout/(:segment)', 'Customer\BookingController::checkout/$1');
    $routes->get('bookings', 'Customer\BookingController::index');
    $routes->post('bookings', 'Customer\BookingController::store');
    $routes->get('bookings/(:segment)/receipt', 'Customer\BookingController::receipt/$1');
    $routes->post('bookings/(:segment)/cancel', 'Customer\BookingController::cancel/$1');
    $routes->get('bookings/(:segment)', 'Customer\BookingController::show/$1');
    $routes->post('payments', 'Customer\PaymentController::store');
    $routes->get('tickets', 'Customer\ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'Customer\ETicketController::pdf/$1');
    $routes->get('tickets/(:segment)', 'Customer\ETicketController::show/$1');
});

// Profil — semua role
$routes->group('profile', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->get('/', 'Customer\ProfileController::index');
    $routes->post('/', 'Customer\ProfileController::update');
    $routes->post('password', 'Customer\ProfileController::password');
});

// ---------------------------------------------------------------- tix.ly Pay (simulator payment gateway / sandbox)
$routes->group('pay', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->get('(:segment)', 'GatewaySimulatorController::show/$1');
    $routes->get('(:segment)/status', 'GatewaySimulatorController::status/$1');
    $routes->post('(:segment)', 'GatewaySimulatorController::simulate/$1');
});

// Webhook — tanpa sesi & tanpa CSRF, diverifikasi dengan signature (PRD 11.5)
$routes->post('webhooks/payment', 'PaymentWebhookController::receive');

// ---------------------------------------------------------------- Ticket Officer (FR-052..FR-059)
$routes->group('officer', ['filter' => ['auth', 'role:officer,admin,organizer']], static function (RouteCollection $routes) {
    $routes->get('scan', 'Officer\ScanController::index');
    $routes->post('scan/validate', 'Officer\ScanController::validateTicket');
    $routes->get('history', 'Officer\ScanController::history');
});

// ---------------------------------------------------------------- Management portal (Admin & Organizer)
$manage = static function (RouteCollection $routes) {
    $routes->get('/', 'Manage\DashboardController::index');
    $routes->get('dashboard', 'Manage\DashboardController::index');

    // Events (FR-008..FR-017)
    $routes->get('events', 'Manage\EventController::index');
    $routes->get('events/new', 'Manage\EventController::new');
    $routes->post('events', 'Manage\EventController::create');
    $routes->get('events/(:num)', 'Manage\EventController::show/$1');
    $routes->get('events/(:num)/edit', 'Manage\EventController::edit/$1');
    $routes->put('events/(:num)', 'Manage\EventController::update/$1');
    $routes->delete('events/(:num)', 'Manage\EventController::delete/$1');
    $routes->post('events/(:num)/status', 'Manage\EventController::status/$1');

    // Ticket categories (FR-018..FR-025)
    $routes->post('events/(:num)/tickets', 'Manage\TicketCategoryController::create/$1');
    $routes->put('tickets/(:num)', 'Manage\TicketCategoryController::update/$1');
    $routes->delete('tickets/(:num)', 'Manage\TicketCategoryController::delete/$1');

    // Officers per event
    $routes->post('events/(:num)/officers', 'Manage\EventController::assignOfficer/$1');
    $routes->delete('events/(:num)/officers/(:num)', 'Manage\EventController::removeOfficer/$1/$2');

    // Transactions
    $routes->get('bookings', 'Manage\BookingController::index');
    $routes->get('bookings/(:segment)', 'Manage\BookingController::show/$1');
    $routes->post('bookings/(:segment)/confirm', 'Manage\BookingController::confirm/$1');
    $routes->post('bookings/(:segment)/cancel', 'Manage\BookingController::cancel/$1');
    $routes->post('bookings/(:segment)/refund', 'Manage\BookingController::refund/$1');
    $routes->get('payments', 'Manage\PaymentController::index');
    $routes->get('etickets', 'Manage\ETicketController::index');
    $routes->get('checkins', 'Manage\ETicketController::checkins');

    // Reports (FR-061..FR-068)
    $routes->get('reports', 'Manage\ReportController::index');
    $routes->get('reports/export', 'Manage\ReportController::export');
};

$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function (RouteCollection $routes) use ($manage) {
    $manage($routes);
    // Khusus Super Admin
    $routes->get('users', 'Manage\UserController::index');
    $routes->get('users/new', 'Manage\UserController::new');
    $routes->post('users', 'Manage\UserController::create');
    $routes->get('users/(:num)/edit', 'Manage\UserController::edit/$1');
    $routes->put('users/(:num)', 'Manage\UserController::update/$1');
    $routes->post('users/(:num)/toggle', 'Manage\UserController::toggle/$1');
    $routes->delete('users/(:num)', 'Manage\UserController::delete/$1');

    $routes->get('categories', 'Manage\CategoryController::index');
    $routes->post('categories', 'Manage\CategoryController::create');
    $routes->put('categories/(:num)', 'Manage\CategoryController::update/$1');
    $routes->delete('categories/(:num)', 'Manage\CategoryController::delete/$1');

    $routes->get('logs', 'Manage\LogController::index');
    $routes->get('settings', 'Manage\SettingController::index');
    $routes->post('settings', 'Manage\SettingController::update');
});

$routes->group('organizer', ['filter' => ['auth', 'role:organizer']], $manage);
