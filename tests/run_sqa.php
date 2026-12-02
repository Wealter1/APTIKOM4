<?php
/**
 * Automated SQA Test Suite (TC-01 through TC-16 + Security + Concurrency)
 * Smart Member Directory APTIKOM
 *
 * Usage: php tests/run_sqa.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Bootstrap.php';

$passed = 0;
$failed = 0;
$failures = [];

function sqaAssert(bool $condition, string $tc, string $message): void
{
    global $passed, $failed, $failures;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$tc}: {$message}\n";
    } else {
        $failed++;
        $failures[] = "{$tc}: {$message}";
        echo "  [FAIL] {$tc}: {$message}\n";
    }
}

function sqaExpectException(callable $fn, string $tc, string $message, ?string $expectedMsgFragment = null): void
{
    global $passed, $failed, $failures;
    try {
        $fn();
        $failed++;
        $failures[] = "{$tc}: {$message} (expected exception, none thrown)";
        echo "  [FAIL] {$tc}: {$message} (expected exception, none thrown)\n";
    } catch (Throwable $e) {
        if ($expectedMsgFragment !== null && !str_contains($e->getMessage(), $expectedMsgFragment)) {
            $failed++;
            $msg = "{$tc}: {$message} (unexpected error: {$e->getMessage()})";
            $failures[] = $msg;
            echo "  [FAIL] {$msg}\n";
            return;
        }
        $passed++;
        echo "  [PASS] {$tc}: {$message} -> rejected (" . substr($e->getMessage(), 0, 90) . ")\n";
    }
}

echo "=================================================================\n";
echo "Smart Member Directory APTIKOM - Automated SQA Suite (TC-01..16)\n";
echo "=================================================================\n";

// Reset database cleanly using schema.sql + seed.sql before running tests
echo "[Setup] Resetting database from schema.sql & seed.sql...\n";
$migrateOut = [];
$migrateCode = 0;
exec('php ' . escapeshellarg(dirname(__DIR__) . '/database/migrate.php') . ' 2>&1', $migrateOut, $migrateCode);
if ($migrateCode !== 0) {
    fwrite(STDERR, "Migration failed before tests:\n" . implode("\n", $migrateOut) . "\n");
    exit(1);
}

$pdo = Database::connection();
$appConfig = require dirname(__DIR__) . '/config/app.php';

$adminUser    = UserAccountModel::findByEmail($pdo, 'admin@aptikom.example');
$verifierUser = UserAccountModel::findByEmail($pdo, 'verifikator@aptikom.example');
$superAdmin   = UserAccountModel::findByEmail($pdo, 'superadmin@aptikom.example');
$budiUser     = UserAccountModel::findByEmail($pdo, 'anggota@aptikom.example');
$sitiUser     = UserAccountModel::findByEmail($pdo, 'siti.aminah@aptikom.example');
$operatorUser = UserAccountModel::findByEmail($pdo, 'operator.ucs@aptikom.example');

// ---------------------------------------------------------------------------
// TC-01: Invitation & Single-Use Token Activation (Account vs Membership)
// ---------------------------------------------------------------------------
echo "\n--- TC-01: Account Invitation & Single-Use Token Activation ---\n";
$inv = ActivationService::inviteMember($pdo, [
    'member_number' => 'APT-SQA-0001',
    'full_name'     => 'SQA Test Member',
    'email'         => 'sqa.member@aptikom.example',
    'nidn_nuptk'    => '0699990001',
], (int)$adminUser['id'], $appConfig);

$beforeAcc = UserAccountModel::findById($pdo, $inv['user_account_id']);
$beforeMem = MemberModel::findById($pdo, $inv['member_id']);
sqaAssert($beforeAcc['account_status'] === 'PENDING', 'TC-01', 'Invited account starts PENDING');
sqaAssert($beforeMem['membership_status'] === 'PENDING', 'TC-01', 'Invited membership starts PENDING');

ActivationService::activateAccount($pdo, $inv['raw_token'], 'sqa.member@aptikom.example', 'SqaStrong123', $appConfig);

$afterAcc = UserAccountModel::findById($pdo, $inv['user_account_id']);
$afterMem = MemberModel::findById($pdo, $inv['member_id']);
sqaAssert($afterAcc['account_status'] === 'ACTIVE', 'TC-01', 'Account becomes ACTIVE after activation');
sqaAssert(Security::verifyPassword('SqaStrong123', (string)$afterAcc['password_hash']), 'TC-01', 'Argon2id password verified');
sqaAssert($afterMem['membership_status'] === 'PENDING', 'TC-01', 'Membership status remains PENDING (not auto-approved)');

sqaExpectException(
    static fn() => ActivationService::activateAccount($pdo, $inv['raw_token'], 'sqa.member@aptikom.example', 'AnotherPass123', $appConfig),
    'TC-01',
    'Single-use token cannot be reused'
);

// ---------------------------------------------------------------------------
// TC-02: Duplicate Member Number & Email Rejection
// ---------------------------------------------------------------------------
echo "\n--- TC-02: Duplicate Member Number & Email Rejection ---\n";
sqaExpectException(
    static fn() => ActivationService::inviteMember($pdo, [
        'member_number' => 'APT-SQA-0001',
        'full_name'     => 'Dup Number',
        'email'         => 'unique.sqa@aptikom.example',
    ], (int)$adminUser['id'], $appConfig),
    'TC-02',
    'Duplicate member_number rejected',
    'member_number'
);

sqaExpectException(
    static fn() => ActivationService::inviteMember($pdo, [
        'member_number' => 'APT-SQA-9999',
        'full_name'     => 'Dup Email',
        'email'         => 'sqa.member@aptikom.example',
    ], (int)$adminUser['id'], $appConfig),
    'TC-02',
    'Duplicate email rejected',
    'email'
);

// ---------------------------------------------------------------------------
// TC-03: Multi-Affiliation Support
// ---------------------------------------------------------------------------
echo "\n--- TC-03: Multi-Affiliation Support ---\n";
$budiAffs = AffiliationModel::listByMember($pdo, (int)$budiUser['member_id']);
sqaAssert(count($budiAffs) >= 2, 'TC-03', 'Member Budi holds multiple verified affiliations (' . count($budiAffs) . ')');

// ---------------------------------------------------------------------------
// TC-04: Reject Cross-Campus Study Program (App + Composite FK)
// ---------------------------------------------------------------------------
echo "\n--- TC-04: Cross-Campus Study Program Rejection (Composite FK) ---\n";
$ucsId     = (int)$pdo->query("SELECT id FROM campuses WHERE institution_code = 'PTN-IPB'")->fetchColumn();
$ucsProdi  = (int)$pdo->query("SELECT id FROM study_programs WHERE program_code = 'IPB-S1-SI'")->fetchColumn();
$skaProdi  = (int)$pdo->query("SELECT id FROM study_programs WHERE program_code = 'UNAIR-S1-TI'")->fetchColumn();
$lektorId  = (int)$pdo->query("SELECT id FROM academic_positions WHERE code = 'LEKTOR'")->fetchColumn();
$salatigaCampusId = (int)$pdo->query("SELECT id FROM campuses WHERE institution_code = 'PTS-TELU'")->fetchColumn();
$salatigaProdiId  = (int)$pdo->query("SELECT id FROM study_programs WHERE program_code = 'TELU-S1-RPL'")->fetchColumn();

sqaExpectException(
    static fn() => VerificationService::submitChangeRequest($pdo, (int)$budiUser['member_id'], (int)$budiUser['id'], 'AFFILIATION_CREATE', [
        'campus_id'            => $ucsId,
        'study_program_id'     => $skaProdi, // belongs to Surakarta, NOT Semarang!
        'academic_position_id' => $lektorId,
        'valid_from'           => '2026-01-01',
    ]),
    'TC-04',
    'Application layer rejects cross-campus study program'
);

sqaExpectException(
    static function () use ($pdo, $budiUser, $ucsId, $skaProdi, $lektorId): void {
        $stmt = $pdo->prepare(
            "INSERT INTO member_affiliations (member_id, campus_id, study_program_id, academic_position_id, is_primary, verification_status, valid_from)
             VALUES (?, ?, ?, ?, 0, 'VERIFIED', '2026-01-01')"
        );
        $stmt->execute([(int)$budiUser['member_id'], $ucsId, $skaProdi, $lektorId]);
    },
    'TC-04',
    'MySQL Composite FK (study_program_id, campus_id) blocks cross-campus insert'
);

// ---------------------------------------------------------------------------
// TC-05: Transactional Primary Affiliation Switch
// ---------------------------------------------------------------------------
echo "\n--- TC-05: Transactional Primary Affiliation Switch ---\n";
$secondaryAffId = null;
$originalPrimaryAffId = null;
foreach ($budiAffs as $a) {
    if ((int)$a['is_primary'] === 1) {
        $originalPrimaryAffId = (int)$a['id'];
    } else {
        $secondaryAffId = (int)$a['id'];
    }
}
AffiliationModel::setPrimaryAffiliationTransactional($pdo, (int)$budiUser['member_id'], $secondaryAffId, (int)$budiUser['id']);
$afterSwitch = AffiliationModel::listByMember($pdo, (int)$budiUser['member_id']);
$primaryCount = count(array_filter($afterSwitch, static fn($x) => (int)$x['is_primary'] === 1));
$newPrimaryId = null;
foreach ($afterSwitch as $x) {
    if ((int)$x['is_primary'] === 1) {
        $newPrimaryId = (int)$x['id'];
    }
}
sqaAssert($primaryCount === 1 && $newPrimaryId === $secondaryAffId, 'TC-05', 'Primary affiliation switched atomically to secondary verified affiliation');

// Switch back cleanly
AffiliationModel::setPrimaryAffiliationTransactional($pdo, (int)$budiUser['member_id'], $originalPrimaryAffId, (int)$budiUser['id']);

// ---------------------------------------------------------------------------
// TC-06: Reject Two Simultaneous Primary Affiliations (Generated Column + Unique Index)
// ---------------------------------------------------------------------------
echo "\n--- TC-06: Reject Two Primary Affiliations Simultaneously ---\n";
sqaExpectException(
    static function () use ($pdo, $secondaryAffId): void {
        $pdo->prepare("UPDATE member_affiliations SET is_primary = 1 WHERE id = ?")->execute([$secondaryAffId]);
    },
    'TC-06',
    'MySQL unique generated column uq_single_primary_affiliation blocks second primary affiliation'
);

// ---------------------------------------------------------------------------
// TC-07: Reject Setting PENDING Affiliation as Primary
// ---------------------------------------------------------------------------
echo "\n--- TC-07: Reject PENDING Affiliation as Primary ---\n";
$pdo->prepare(
    "INSERT INTO member_affiliations (member_id, campus_id, study_program_id, academic_position_id, is_primary, verification_status, valid_from)
     VALUES (?, ?, ?, ?, 0, 'PENDING', '2026-01-01')"
)->execute([(int)$budiUser['member_id'], $ucsId, $ucsProdi, $lektorId]);
$pendingAffId = (int)$pdo->lastInsertId();

sqaExpectException(
    static fn() => AffiliationModel::setPrimaryAffiliationTransactional($pdo, (int)$budiUser['member_id'], $pendingAffId, (int)$budiUser['id']),
    'TC-07',
    'Backend blocks setting PENDING affiliation as primary',
    'VERIFIED'
);

sqaExpectException(
    static function () use ($pdo, $inv, $ucsId, $ucsProdi, $lektorId): void {
        $pdo->prepare(
            "INSERT INTO member_affiliations (member_id, campus_id, study_program_id, academic_position_id, is_primary, verification_status, valid_from)
             VALUES (?, ?, ?, ?, 1, 'PENDING', '2026-01-01')"
        )->execute([$inv['member_id'], $ucsId, $ucsProdi, $lektorId]);
    },
    'TC-07',
    'MySQL CHECK constraint chk_aff_primary_verified blocks is_primary=1 with PENDING status'
);

// ---------------------------------------------------------------------------
// TC-08: Reject Invalid Date Range (valid_until < valid_from)
// ---------------------------------------------------------------------------
echo "\n--- TC-08: Reject valid_until < valid_from ---\n";
sqaExpectException(
    static fn() => VerificationService::submitChangeRequest($pdo, (int)$budiUser['member_id'], (int)$budiUser['id'], 'AFFILIATION_CREATE', [
        'campus_id'            => $ucsId,
        'study_program_id'     => $ucsProdi,
        'academic_position_id' => $lektorId,
        'valid_from'           => '2026-06-01',
        'valid_until'          => '2026-01-01',
    ]),
    'TC-08',
    'Application validator rejects valid_until earlier than valid_from'
);

sqaExpectException(
    static function () use ($pdo, $inv, $ucsId, $ucsProdi, $lektorId): void {
        $pdo->prepare(
            "INSERT INTO member_affiliations (member_id, campus_id, study_program_id, academic_position_id, is_primary, verification_status, valid_from, valid_until)
             VALUES (?, ?, ?, ?, 0, 'PENDING', '2026-06-01', '2026-01-01')"
        )->execute([$inv['member_id'], $ucsId, $ucsProdi, $lektorId]);
    },
    'TC-08',
    'MySQL CHECK constraint chk_aff_dates rejects valid_until < valid_from'
);

// ---------------------------------------------------------------------------
// TC-09 & TC-10: Reject Duplicate Expertise & Research/PkM Interest
// ---------------------------------------------------------------------------
echo "\n--- TC-09 & TC-10: Reject Duplicate Expertise & Research/PkM Interest ---\n";
$mlId = (int)$pdo->query("SELECT id FROM expertise_areas WHERE code = 'MACHINE_LEARNING'")->fetchColumn();
$exAiId = (int)$pdo->query("SELECT id FROM research_interests WHERE interest_type = 'RESEARCH' AND code = 'EXPLAINABLE_AI'")->fetchColumn();

sqaExpectException(
    static fn() => CompetencyModel::addExpertise($pdo, (int)$budiUser['member_id'], $mlId, (int)$budiUser['id']),
    'TC-09',
    'Duplicate expertise rejected by uq_member_expertise'
);

sqaExpectException(
    static fn() => CompetencyModel::addInterest($pdo, (int)$budiUser['member_id'], $exAiId, (int)$budiUser['id']),
    'TC-10',
    'Duplicate research interest rejected by uq_member_research_interest'
);

// ---------------------------------------------------------------------------
// TC-11: Transactional Approval + Audit Log + Post-Commit Notification Resilience
// ---------------------------------------------------------------------------
echo "\n--- TC-11: Transactional Approval & Post-Commit Notification Resilience ---\n";
$guruBesarId = (int)$pdo->query("SELECT id FROM academic_positions WHERE code = 'GURU_BESAR'")->fetchColumn();
$reqApproveId = VerificationService::submitChangeRequest($pdo, (int)$budiUser['member_id'], (int)$budiUser['id'], 'AFFILIATION_CREATE', [
    'campus_id'            => $ucsId,
    'study_program_id'     => $ucsProdi,
    'academic_position_id' => $guruBesarId,
    'valid_from'           => '2026-02-01',
    'valid_until'          => '2028-02-01',
    'notes'                => 'SQA Approved Test',
]);

$appResult = VerificationService::approveRequest($pdo, $reqApproveId, $verifierUser, 'SK Lengkap', true);
$approvedReq = ChangeRequestModel::findById($pdo, $reqApproveId);
$auditCnt = (int)$pdo->query("SELECT COUNT(*) FROM profile_audit_logs WHERE change_request_id = {$reqApproveId} AND action = 'CHANGE_REQUEST_APPROVED'")->fetchColumn();
$failedNotifCnt = (int)$pdo->query("SELECT COUNT(*) FROM notification_logs WHERE status = 'FAILED' AND recipient_email = 'anggota@aptikom.example'")->fetchColumn();

sqaAssert($approvedReq['status'] === 'APPROVED', 'TC-11', 'Change request marked APPROVED');
sqaAssert(!empty($appResult['applied_entity_id']), 'TC-11', 'Official affiliation row created/updated');
sqaAssert($auditCnt === 1, 'TC-11', 'Audit log CHANGE_REQUEST_APPROVED inserted in same transaction');
sqaAssert($failedNotifCnt >= 1 && $approvedReq['status'] === 'APPROVED', 'TC-11', 'Failed async notification did NOT roll back committed approval');

// ---------------------------------------------------------------------------
// TC-12: Transactional Rejection Leaves Official Data Untouched
// ---------------------------------------------------------------------------
echo "\n--- TC-12: Rejection Preserves Official Data ---\n";
$reqRejectId = VerificationService::submitChangeRequest($pdo, (int)$budiUser['member_id'], (int)$budiUser['id'], 'PROFILE_SENSITIVE_UPDATE', [
    'full_name' => 'Nama Seharusnya Ditolak',
]);

sqaExpectException(
    static fn() => VerificationService::rejectRequest($pdo, $reqRejectId, $verifierUser, ''),
    'TC-12',
    'Rejection without review_note rejected'
);

VerificationService::rejectRequest($pdo, $reqRejectId, $verifierUser, 'Berkas KTP/SK tidak terlampir.');
$rejectedReq = ChangeRequestModel::findById($pdo, $reqRejectId);
$budiOfficial = MemberModel::findById($pdo, (int)$budiUser['member_id']);
sqaAssert($rejectedReq['status'] === 'REJECTED' && $rejectedReq['review_note'] !== '', 'TC-12', 'Request marked REJECTED with review_note');
sqaAssert($budiOfficial['full_name'] === 'Budi Santoso', 'TC-12', 'Official member name stayed untouched after rejection');

// ---------------------------------------------------------------------------
// TC-13: Cross-Account Auth, Scope, Privacy, & Private File Download Control
// ---------------------------------------------------------------------------
echo "\n--- TC-13: Cross-Account Auth, Verifier Scope, Privacy & File Access ---\n";
$sitiAffId = (int)$pdo->query("SELECT id FROM member_affiliations WHERE member_id = " . (int)$sitiUser['member_id'] . " LIMIT 1")->fetchColumn();
sqaExpectException(
    static fn() => AffiliationModel::setPrimaryAffiliationTransactional($pdo, (int)$budiUser['member_id'], $sitiAffId, (int)$budiUser['id']),
    'TC-13',
    'Member Budi cannot switch primary affiliation to Siti affiliation ID'
);

// Out-of-scope verifier check (verifikator@aptikom.example is scoped to Semarang & Surakarta, NOT Salatiga)
$hendraUser = UserAccountModel::findByEmail($pdo, 'hendra.wijaya@aptikom.example');
$salatigaReqId = VerificationService::submitChangeRequest($pdo, (int)$hendraUser['member_id'], (int)$hendraUser['id'], 'AFFILIATION_CREATE', [
    'campus_id'            => $salatigaCampusId,
    'study_program_id'     => $salatigaProdiId,
    'academic_position_id' => $lektorId,
    'valid_from'           => '2026-03-01',
]);
sqaExpectException(
    static fn() => VerificationService::approveRequest($pdo, $salatigaReqId, $verifierUser, 'Out of scope test'),
    'TC-13',
    'Verifier outside campus/city scope blocked from approving Salatiga request',
    'luar wilayah'
);

// Backend privacy filtering
$publicBudi = MemberModel::findVisibleProfile($pdo, (int)$budiUser['member_id'], null);
sqaAssert($publicBudi['email'] === null && $publicBudi['phone'] === null, 'TC-13', 'Public viewer receives NULL email & phone for PRIVATE settings');

$publicHendra = MemberModel::findVisibleProfile($pdo, (int)$hendraUser['member_id'], null);
$memberViewerHendra = MemberModel::findVisibleProfile($pdo, (int)$hendraUser['member_id'], $budiUser);
sqaAssert($publicHendra['email'] === null && $memberViewerHendra['email'] !== null, 'TC-13', 'MEMBERS_ONLY email hidden from anonymous public and shown to logged-in member');

// ---------------------------------------------------------------------------
// TC-14: Inactive Member Excluded + Master Soft Toggle
// ---------------------------------------------------------------------------
echo "\n--- TC-14: Inactive Member Excluded & Master Soft-Toggle ---\n";
$ratna = MemberModel::findById($pdo, 4);
MemberModel::updateMembershipStatus($pdo, (int)$ratna['id'], 'INACTIVE', (int)$adminUser['id']);
$dirCheck = DirectorySearchModel::search($pdo, ['q' => 'Ratna Kusuma'], null, 1, 12);
sqaAssert($dirCheck['pagination']['total'] === 0, 'TC-14', 'INACTIVE member excluded from public directory search');

// Master soft-toggle test
$tempCityId = MasterDataModel::createCity($pdo, ['province_name' => 'Jawa Tengah', 'city_type' => 'KOTA', 'name' => 'SQA Kota Dummy'], (int)$adminUser['id']);
MasterDataModel::toggleActive($pdo, 'cities', $tempCityId, false, (int)$adminUser['id']);
$isCityActive = (int)$pdo->query("SELECT is_active FROM cities WHERE id = {$tempCityId}")->fetchColumn();
sqaAssert($isCityActive === 0, 'TC-14', 'Master record soft-deactivated (is_active=0) without physical delete');

// ---------------------------------------------------------------------------
// TC-15: Multi-Filter Smart Search & Same-Row Affiliation Match & Zero Duplication
// ---------------------------------------------------------------------------
echo "\n--- TC-15: Smart Search Multi-Filter & Zero Duplication ---\n";
// Budi has:
//   Aff1: PTN-IPB + IPB-S1-SI + LEKTOR_KEPALA
//   Aff2: PTS-TELU + TELU-S1-IF + LEKTOR_KEPALA
// Searching Campus = PTN-IPB + StudyProgram = TELU-S1-IF MUST return 0!
$itcsProdiId = (int)$pdo->query("SELECT id FROM study_programs WHERE program_code = 'TELU-S1-IF'")->fetchColumn();
$crossFilter = DirectorySearchModel::search($pdo, [
    'campus_id'        => $ucsId,
    'study_program_id' => $itcsProdiId,
], null, 1, 12);
sqaAssert($crossFilter['pagination']['total'] === 0, 'TC-15', 'Campus + StudyProgram filters match ONLY on the SAME affiliation row');

// Combined matching filter (Campus UCS + Prodi SI + Expertise ML + Research EXPLAINABLE_AI + PkM PELATIHAN_AI_UMKM)
$pkmUmkmId = (int)$pdo->query("SELECT id FROM research_interests WHERE interest_type = 'PKM' AND code = 'PELATIHAN_AI_UMKM'")->fetchColumn();
$validCombo = DirectorySearchModel::search($pdo, [
    'campus_id'            => $ucsId,
    'study_program_id'     => $ucsProdi,
    'expertise_id'         => $mlId,
    'research_interest_id' => $exAiId,
    'pkm_interest_id'      => $pkmUmkmId,
], null, 1, 12);
sqaAssert($validCombo['pagination']['total'] === 1 && $validCombo['items'][0]['member_number'] === 'APT-JTG-2026-0001', 'TC-15', 'Combined 5-filter Smart Search returns exact matching member without duplication');

// Parent taxonomy recursive filter test (ARTIFICIAL_INTELLIGENCE -> matches Budi's MACHINE_LEARNING)
$aiParentId = (int)$pdo->query("SELECT id FROM expertise_areas WHERE code = 'ARTIFICIAL_INTELLIGENCE'")->fetchColumn();
$hierSearch = DirectorySearchModel::search($pdo, [
    'expertise_id'     => $aiParentId,
    'include_children' => true,
], null, 1, 12);
sqaAssert($hierSearch['pagination']['total'] === 1, 'TC-15', 'Parent-child taxonomy search matches descendant skill MACHINE_LEARNING under ARTIFICIAL_INTELLIGENCE');

// ---------------------------------------------------------------------------
// TC-16: True Multi-Process Concurrency Double-Approval Simulation
// ---------------------------------------------------------------------------
echo "\n--- TC-16: True Multi-Process Concurrency Double-Approval (SELECT FOR UPDATE) ---\n";
$concurrentReqId = VerificationService::submitChangeRequest($pdo, (int)$budiUser['member_id'], (int)$budiUser['id'], 'AFFILIATION_CREATE', [
    'campus_id'            => $ucsId,
    'study_program_id'     => $ucsProdi,
    'academic_position_id' => $lektorId,
    'valid_from'           => '2026-04-01',
    'notes'                => 'Concurrency Test Request',
]);

$tmpDir = sys_get_temp_dir();
$ready1 = $tmpDir . DIRECTORY_SEPARATOR . 'aptikom_ready1_' . uniqid() . '.flag';
$ready2 = $tmpDir . DIRECTORY_SEPARATOR . 'aptikom_ready2_' . uniqid() . '.flag';
$goFile = $tmpDir . DIRECTORY_SEPARATOR . 'aptikom_go_' . uniqid() . '.flag';
@unlink($ready1); @unlink($ready2); @unlink($goFile);

$workerScript = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'worker_approve.php';
$cmd1 = 'php ' . escapeshellarg($workerScript) . ' ' . $concurrentReqId . ' verifikator@aptikom.example ' . escapeshellarg($ready1) . ' ' . escapeshellarg($goFile);
$cmd2 = 'php ' . escapeshellarg($workerScript) . ' ' . $concurrentReqId . ' admin@aptikom.example ' . escapeshellarg($ready2) . ' ' . escapeshellarg($goFile);

$desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
$p1 = proc_open($cmd1, $desc, $pipes1);
$p2 = proc_open($cmd2, $desc, $pipes2);

// Wait until both child processes have booted and connected to MySQL
$waitDeadline = microtime(true) + 5.0;
while ((!is_file($ready1) || !is_file($ready2)) && microtime(true) < $waitDeadline) {
    usleep(5000);
}
// Fire both workers simultaneously!
file_put_contents($goFile, 'GO');

$out1 = stream_get_contents($pipes1[1]);
$err1 = stream_get_contents($pipes1[2]);
fclose($pipes1[0]); fclose($pipes1[1]); fclose($pipes1[2]);
proc_close($p1);

$out2 = stream_get_contents($pipes2[1]);
$err2 = stream_get_contents($pipes2[2]);
fclose($pipes2[0]); fclose($pipes2[1]); fclose($pipes2[2]);
proc_close($p2);

@unlink($ready1); @unlink($ready2); @unlink($goFile);

$r1 = json_decode((string)$out1, true);
$r2 = json_decode((string)$out2, true);
$successCount = ((int)(!empty($r1['ok']))) + ((int)(!empty($r2['ok'])));
$failCount    = ((int)(empty($r1['ok']))) + ((int)(empty($r2['ok'])));
$concAuditCount = (int)$pdo->query("SELECT COUNT(*) FROM profile_audit_logs WHERE change_request_id = {$concurrentReqId} AND action = 'CHANGE_REQUEST_APPROVED'")->fetchColumn();

sqaAssert($successCount === 1 && $failCount === 1, 'TC-16', "Double-approval concurrency yielded 1 success and 1 rejection (w1=" . json_encode($r1) . ", w2=" . json_encode($r2) . ")");
sqaAssert($concAuditCount === 1, 'TC-16', 'Exactly 1 CHANGE_REQUEST_APPROVED audit log created for concurrent request');

// ---------------------------------------------------------------------------
// Extra Security Check: HTTP CSRF + Authorized Private File Download
// ---------------------------------------------------------------------------
echo "\n--- Security Checks: HTTP CSRF, Cross-Account POST & Private SK Download ---\n";
$srvDesc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
$srvPort = 8095;
$srvCmd = 'php -S 127.0.0.1:' . $srvPort . ' -t ' . escapeshellarg(dirname(__DIR__) . '/public');
$srvProc = proc_open($srvCmd, $srvDesc, $srvPipes);
usleep(450000);

try {
    $httpCall = static function (string $url, string $method = 'GET', ?array $post = null, array &$cookies = []): array {
        $headers = ['Accept: text/html'];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $k => $v) $pairs[] = "{$k}={$v}";
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $opts = [
            'http' => [
                'method'          => $method,
                'ignore_errors'   => true,
                'follow_location' => 0,
                'header'          => implode("\r\n", $headers),
            ],
        ];
        if ($post !== null) {
            $body = http_build_query($post);
            $opts['http']['header'] .= "\r\nContent-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($body);
            $opts['http']['content'] = $body;
        }
        $res = @file_get_contents($url, false, stream_context_create($opts));
        $code = 0;
        foreach (($http_response_header ?? []) as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $code = (int)$m[1];
            if (preg_match('#^Set-Cookie:\s*([^=;]+)=([^;]+)#i', $h, $cm)) $cookies[$cm[1]] = $cm[2];
        }
        return [$code, (string)$res];
    };

    $baseHttp = "http://127.0.0.1:{$srvPort}";
    $c = [];
    [$csrfRejectCode, $_] = $httpCall($baseHttp . '/login', 'POST', ['email' => 'anggota@aptikom.example', 'password' => 'Password123!'], $c);
    sqaAssert($csrfRejectCode === 403, 'SEC-CSRF', 'POST without CSRF token rejected with HTTP 403');

    // Create a private SK attachment owned by Siti and test cross-account download denial for Budi
    $tmpPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sqa_dummy_' . uniqid() . '.pdf';
    file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    $uploadedMeta = FileUpload::uploadPrivateSk([
        'name'     => 'sk_siti.pdf',
        'tmp_name' => $tmpPdf,
        'size'     => filesize($tmpPdf),
        'error'    => UPLOAD_ERR_OK,
    ], $appConfig);
    @unlink($tmpPdf);

    $skaCampusId = (int)$pdo->query("SELECT id FROM campuses WHERE institution_code = 'PTN-UNAIR'")->fetchColumn();
    $sitiReqId = VerificationService::submitChangeRequest($pdo, (int)$sitiUser['member_id'], (int)$sitiUser['id'], 'AFFILIATION_CREATE', [
        'campus_id'            => $skaCampusId,
        'study_program_id'     => $skaProdi,
        'academic_position_id' => $lektorId,
        'valid_from'           => '2026-05-01',
    ], $uploadedMeta);
    $attId = (int)$pdo->query("SELECT id FROM change_request_attachments WHERE change_request_id = {$sitiReqId} LIMIT 1")->fetchColumn();

    // Login as Budi via HTTP
    $budiCookies = [];
    [, $loginHtml] = $httpCall($baseHttp . '/login', 'GET', null, $budiCookies);
    preg_match('/name="_csrf"\s+value="([^"]+)"/', $loginHtml, $m);
    $httpCall($baseHttp . '/login', 'POST', ['_csrf' => $m[1], 'email' => 'anggota@aptikom.example', 'password' => 'Password123!'], $budiCookies);

    [$budiDownloadCode, $_] = $httpCall($baseHttp . '/files/sk/' . $attId, 'GET', null, $budiCookies);
    sqaAssert($budiDownloadCode === 403, 'SEC-FILE', 'Member Budi blocked (HTTP 403) from downloading Siti private SK file');

    // Login as Verifier (scoped to Surakarta) -> allowed HTTP 200
    $verCookies = [];
    [, $vLoginHtml] = $httpCall($baseHttp . '/login', 'GET', null, $verCookies);
    preg_match('/name="_csrf"\s+value="([^"]+)"/', $vLoginHtml, $vm);
    $httpCall($baseHttp . '/login', 'POST', ['_csrf' => $vm[1], 'email' => 'verifikator@aptikom.example', 'password' => 'Password123!'], $verCookies);
    [$verDownloadCode, $verPdfBody] = $httpCall($baseHttp . '/files/sk/' . $attId, 'GET', null, $verCookies);
    sqaAssert($verDownloadCode === 200 && str_starts_with($verPdfBody, '%PDF-'), 'SEC-FILE', 'Scoped Verifier allowed (HTTP 200) to stream private SK PDF');

    // Cleanup uploaded test SK file
    @unlink($appConfig['paths']['root'] . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $uploadedMeta['storage_path']));
} finally {
    if (is_resource($srvProc)) {
        proc_terminate($srvProc);
        proc_close($srvProc);
    }
}

// Restore clean seeded database state after SQA suite
echo "\n[Cleanup] Restoring clean seeded state...\n";
exec('php ' . escapeshellarg(dirname(__DIR__) . '/database/migrate.php') . ' 2>&1');

echo "\n=================================================================\n";
echo "SQA RESULT: {$passed} PASSED, {$failed} FAILED\n";
echo "=================================================================\n";

if ($failed > 0) {
    foreach ($failures as $f) {
        echo "  * {$f}\n";
    }
    exit(1);
}
