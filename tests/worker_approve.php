<?php
/**
 * Child Worker for TC-16 Concurrency Double-Approval Test
 * Usage: php tests/worker_approve.php <request_id> <reviewer_email> <ready_file> <go_file>
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Bootstrap.php';

$requestId     = (int)($argv[1] ?? 0);
$reviewerEmail = (string)($argv[2] ?? 'verifikator@aptikom.example');
$readyFile     = (string)($argv[3] ?? '');
$goFile        = (string)($argv[4] ?? '');

$pdo = Database::newConnection();
$reviewer = UserAccountModel::findByEmail($pdo, $reviewerEmail);
if (!$reviewer) {
    echo json_encode(['ok' => false, 'error' => 'Reviewer not found']);
    exit(1);
}

if ($readyFile !== '') {
    file_put_contents($readyFile, '1');
}

// Wait at barrier so both processes fire BEGIN + SELECT ... FOR UPDATE concurrently
if ($goFile !== '') {
    $deadline = microtime(true) + 5.0;
    while (!is_file($goFile) && microtime(true) < $deadline) {
        usleep(5000);
    }
}

try {
    $res = VerificationService::approveRequest($pdo, $requestId, $reviewer, 'Concurrent approval attempt');
    echo json_encode(['ok' => true, 'result' => $res]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
