<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ==========================================
// 1. PUBLIC & AUTHENTICATION ROUTES
// ==========================================
$routes->get('/', 'Home::index');

$routes->get('login', 'Auth::login');
$routes->post('auth/attempt', 'Auth::attemptLogin');
$routes->post('logout', 'Auth::logout');
$routes->get('account/profile', 'Profile::index', ['filter' => 'auth_satpam']);
$routes->post('account/profile', 'Profile::update', ['filter' => 'auth_satpam']);

$routes->get('register', 'Auth::register');
$routes->post('auth/register', 'Auth::attemptRegister');
$routes->get('register/owner', 'Auth::register/owner');
$routes->post('auth/register/owner', 'Auth::attemptOwnerRegister');

// ==========================================
// 2. TENANT (PENYEWA) ROUTES
// ==========================================
$routes->group('', ['filter' => 'auth_satpam:tenant'], static function (RouteCollection $routes): void {
    $routes->get('tenant/dashboard', 'Tenant::index');
    $routes->get('tenant/files/booking/(:num)/identity/preview', 'PrivateFiles::tenantIdentityPreview/$1');
    $routes->get('tenant/files/booking/(:num)/identity', 'PrivateFiles::tenantIdentity/$1');
    $routes->get('tenant/files/payment/(:num)/preview', 'PrivateFiles::tenantPaymentPreview/$1');
    $routes->get('tenant/files/payment/(:num)', 'PrivateFiles::tenantPayment/$1');
    $routes->post('booking/submit', 'Booking::submit');
    $routes->post('tenant/payment/upload', 'Tenant::uploadPayment');
    $routes->post('tenant/termination/request', 'Tenant::requestTermination');
});

$routes->group('superadmin', ['filter' => 'auth_satpam:superadmin'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'VerificationAdmin::superadmin');
    $routes->post('association/create', 'VerificationAdmin::createAssociation');
    $routes->post('association/verifier/(:num)/revoke', 'VerificationAdmin::revokeVerifier/$1');
    $routes->post('review/(:num)', 'VerificationAdmin::review/$1');
    $routes->get('files/(:num)/preview', 'VerificationFiles::preview/$1');
    $routes->get('files/(:num)', 'VerificationFiles::view/$1');
});

$routes->group('association', ['filter' => 'auth_satpam:association_admin'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'VerificationAdmin::association');
    $routes->post('review/(:num)', 'VerificationAdmin::review/$1');
    $routes->get('files/(:num)/preview', 'VerificationFiles::preview/$1');
    $routes->get('files/(:num)', 'VerificationFiles::view/$1');
});

$routes->group('owner', ['filter' => 'auth_satpam:owner'], static function (RouteCollection $routes): void {
    $routes->get('verification', 'OwnerVerification::index');
    $routes->post('verification/submit', 'OwnerVerification::submit');
    $routes->get('files/verification/(:num)/preview', 'VerificationFiles::preview/$1');
    $routes->get('files/verification/(:num)', 'VerificationFiles::view/$1');
});

// ==========================================
// 3. OWNER (PEMILIK KOST) ROUTES GROUP
// ==========================================
$routes->group('owner', ['filter' => 'auth_satpam:owner'], static function (RouteCollection $routes): void {

    // Halaman Utama & Dashboard Owner
    $routes->get('/', 'Adminkost::index');
    $routes->get('dashboard', 'Adminkost::index');
    $routes->get('files/booking/(:num)/identity', 'PrivateFiles::ownerIdentity/$1');
    $routes->get('files/booking/(:num)/identity/preview', 'PrivateFiles::ownerIdentityPreview/$1');
    $routes->get('files/payment/(:num)/preview', 'PrivateFiles::ownerPaymentPreview/$1');
    $routes->get('files/payment/(:num)', 'PrivateFiles::ownerPayment/$1');

    // Pengurusan Properti Kost
    $routes->post('save', 'Adminkost::save');
    $routes->post('update/(:num)', 'Adminkost::update/$1');
    $routes->post('delete/(:num)', 'Adminkost::delete/$1');
    $routes->post('toggle-status/(:num)', 'Adminkost::toggleStatus/$1');

    // Pengurusan Kelulusan Booking & Verifikasi Pembayaran
    $routes->post('booking/handle/(:num)/(:segment)', 'Adminkost::handleBooking/$1/$2');
    $routes->post('payment/handle/(:num)/(:segment)', 'Adminkost::handlePayment/$1/$2');

    // Pengurusan Berhenti Sewa (Termination)
    $routes->post('booking/termination/(:num)/(:segment)', 'Adminkost::handleTermination/$1/$2');
});
