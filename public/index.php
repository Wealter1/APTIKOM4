<?php
/**
 * Front Controller & Router - Smart Member Directory APTIKOM
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Bootstrap.php';

$pdo = Database::connection();

// Security Headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Verify CSRF on state-changing requests
CsrfMiddleware::verify();

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$requestUri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath !== '' && $basePath !== '/' && str_starts_with($requestUri, $basePath)) {
    $route = substr($requestUri, strlen($basePath));
} else {
    $route = $requestUri;
}
$route = '/' . trim($route, '/');

// Route Dispatch
if ($method === 'GET' && $route === '/') {
    DirectoryController::index($pdo);
} elseif ($method === 'GET' && preg_match('#^/members/(\d+)$#', $route, $m)) {
    DirectoryController::show($pdo, (int)$m[1]);
} elseif ($method === 'GET' && $route === '/api/study-programs') {
    ApiController::studyPrograms($pdo);
} elseif ($method === 'GET' && $route === '/api/directory') {
    ApiController::directory($pdo);
} elseif ($method === 'GET' && $route === '/login') {
    AuthController::showLogin($pdo);
} elseif ($method === 'POST' && $route === '/login') {
    AuthController::login($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/logout') {
    AuthController::logout($pdo);
} elseif ($method === 'GET' && $route === '/activate') {
    AuthController::showActivate($pdo);
} elseif ($method === 'POST' && $route === '/activate') {
    AuthController::activate($pdo, $appConfig);
} elseif ($method === 'GET' && $route === '/member/dashboard') {
    MemberController::dashboard($pdo);
} elseif ($method === 'GET' && $route === '/member/profile') {
    MemberController::editProfile($pdo);
} elseif ($method === 'POST' && $route === '/member/profile') {
    MemberController::updateProfile($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/member/profile/sensitive') {
    MemberController::submitSensitiveProfileRequest($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/member/email') {
    MemberController::updateLoginEmail($pdo);
} elseif ($method === 'POST' && $route === '/member/expertise/add') {
    MemberController::addExpertise($pdo);
} elseif ($method === 'POST' && $route === '/member/expertise/remove') {
    MemberController::removeExpertise($pdo);
} elseif ($method === 'POST' && $route === '/member/interests/add') {
    MemberController::addInterest($pdo);
} elseif ($method === 'POST' && $route === '/member/interests/remove') {
    MemberController::removeInterest($pdo);
} elseif ($method === 'GET' && $route === '/member/requests') {
    MemberController::requests($pdo);
} elseif ($method === 'GET' && $route === '/member/affiliations') {
    AffiliationController::index($pdo);
} elseif ($method === 'POST' && $route === '/member/affiliations/create') {
    AffiliationController::submitCreate($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/member/affiliations/position-update') {
    AffiliationController::submitPositionUpdate($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/member/affiliations/set-primary') {
    AffiliationController::setPrimary($pdo);
} elseif ($method === 'GET' && $route === '/verifier/queue') {
    VerifierController::queue($pdo);
} elseif ($method === 'GET' && preg_match('#^/verifier/review/(\d+)$#', $route, $m)) {
    VerifierController::reviewDetail($pdo, (int)$m[1]);
} elseif ($method === 'POST' && preg_match('#^/verifier/approve/(\d+)$#', $route, $m)) {
    VerifierController::approve($pdo, (int)$m[1]);
} elseif ($method === 'POST' && preg_match('#^/verifier/reject/(\d+)$#', $route, $m)) {
    VerifierController::reject($pdo, (int)$m[1]);
} elseif ($method === 'GET' && $route === '/admin/members') {
    AdminController::members($pdo);
} elseif ($method === 'POST' && $route === '/admin/members/invite') {
    AdminController::inviteMember($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/admin/members/reissue-token') {
    AdminController::reissueToken($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/admin/members/status') {
    AdminController::updateMembershipStatus($pdo);
} elseif ($method === 'GET' && $route === '/admin/master-data') {
    MasterDataController::index($pdo);
} elseif ($method === 'POST' && $route === '/admin/master-data/create') {
    MasterDataController::create($pdo);
} elseif ($method === 'POST' && $route === '/admin/master-data/toggle') {
    MasterDataController::toggleActive($pdo);
} elseif ($method === 'GET' && $route === '/admin/anomalies') {
    AdminController::anomalies($pdo, $appConfig);
} elseif ($method === 'POST' && $route === '/admin/notifications/retry') {
    AdminController::retryNotification($pdo);
} elseif ($method === 'GET' && $route === '/admin/audit-logs') {
    AdminController::auditLogs($pdo);
} elseif ($method === 'GET' && $route === '/admin/roles') {
    AdminController::rolesAndScopes($pdo);
} elseif ($method === 'POST' && $route === '/admin/roles/update') {
    AdminController::updateAccountRole($pdo);
} elseif ($method === 'POST' && $route === '/admin/scopes/add') {
    AdminController::addScope($pdo);
} elseif ($method === 'POST' && $route === '/admin/scopes/toggle') {
    AdminController::toggleScope($pdo);
} elseif ($method === 'GET' && preg_match('#^/files/sk/(\d+)$#', $route, $m)) {
    FileController::downloadSk($pdo, (int)$m[1], $appConfig);
} else {
    Response::abort(404, 'Halaman tidak ditemukan.');
}
