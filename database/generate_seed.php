<?php
/**
 * Excel V2 Master Data -> database/seed.sql Generator
 *
 * Reads all 9 master sheets from APTIKOM_V2_Contoh_Data_Master.xlsx using native PHP
 * ZipArchive + SimpleXMLElement and outputs deterministic MySQL 8.0+ seed SQL along
 * with demo accounts (5+ roles) and sample operational records.
 *
 * Usage:
 *   php database/generate_seed.php [path/to/APTIKOM_V2_Contoh_Data_Master.xlsx]
 */

declare(strict_types=1);

$appConfig = require dirname(__DIR__) . '/config/app.php';
$xlsxPath  = $argv[1] ?? $appConfig['paths']['excel_seed'];
$outPath   = __DIR__ . '/seed.sql';

if (!is_file($xlsxPath)) {
    fwrite(STDERR, "Error: Excel file not found at {$xlsxPath}\n");
    exit(1);
}

/**
 * Convert Excel column letters (e.g. 'A', 'B', 'AA') to 0-based index.
 */
function colLettersToIndex(string $letters): int
{
    $letters = strtoupper($letters);
    $len = strlen($letters);
    $idx = 0;
    for ($i = 0; $i < $len; $i++) {
        $idx = $idx * 26 + (ord($letters[$i]) - ord('A') + 1);
    }
    return $idx - 1;
}

/**
 * Parse all sheets from an .xlsx file into [sheetName => [rows...]].
 */
function readXlsxSheets(string $filePath): array
{
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new RuntimeException("Failed to open XLSX archive: {$filePath}");
    }

    $sharedStrings = [];
    $ssXmlStr = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXmlStr !== false) {
        $ssXml = simplexml_load_string($ssXmlStr);
        foreach ($ssXml->si as $si) {
            if (isset($si->t)) {
                $sharedStrings[] = (string)$si->t;
            } elseif (isset($si->r)) {
                $combined = '';
                foreach ($si->r as $run) {
                    $combined .= (string)$run->t;
                }
                $sharedStrings[] = $combined;
            } else {
                $sharedStrings[] = '';
            }
        }
    }

    $wbXml = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
    $relsXml = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));

    $relMap = [];
    foreach ($relsXml->Relationship as $rel) {
        $relMap[(string)$rel['Id']] = (string)$rel['Target'];
    }

    $sheets = [];
    foreach ($wbXml->sheets->sheet as $sheet) {
        $sheetName = (string)$sheet['name'];
        $rId = (string)$sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $target = ltrim($relMap[$rId], '/');
        if (!str_starts_with($target, 'xl/')) {
            $target = 'xl/' . $target;
        }

        $sheetXmlStr = $zip->getFromName($target);
        if ($sheetXmlStr === false) {
            continue;
        }

        $sheetXml = simplexml_load_string($sheetXmlStr);
        $rows = [];

        foreach ($sheetXml->sheetData->row as $row) {
            $rowIdx = (int)$row['r'];
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                preg_match('/^([A-Z]+)/i', $ref, $m);
                $colIdx = isset($m[1]) ? colLettersToIndex($m[1]) : count($cells);

                $type = (string)$c['t'];
                $val = '';
                if ($type === 's') {
                    $val = $sharedStrings[(int)$c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string)$c->is->t;
                } else {
                    $val = isset($c->v) ? (string)$c->v : '';
                }
                $cells[$colIdx] = trim($val);
            }
            if (!empty(array_filter($cells, static fn($v) => $v !== ''))) {
                $rows[$rowIdx] = $cells;
            }
        }
        $sheets[$sheetName] = $rows;
    }

    $zip->close();
    return $sheets;
}

/**
 * Extract tabular records starting from the header row (row 4 in Excel V2 format).
 */
function extractTableRows(array $rawRows, array $expectedHeaders): array
{
    $headerRowIdx = null;
    foreach ($rawRows as $rIdx => $cells) {
        $first = strtoupper($cells[0] ?? '');
        if ($first === strtoupper($expectedHeaders[0])) {
            $headerRowIdx = $rIdx;
            break;
        }
    }
    if ($headerRowIdx === null) {
        throw new RuntimeException('Header row not found for expected column: ' . $expectedHeaders[0]);
    }

    $headerMap = [];
    foreach ($rawRows[$headerRowIdx] as $colIdx => $colName) {
        $headerMap[$colIdx] = strtoupper(trim($colName));
    }

    $records = [];
    foreach ($rawRows as $rIdx => $cells) {
        if ($rIdx <= $headerRowIdx) {
            continue;
        }
        $record = [];
        foreach ($headerMap as $colIdx => $colName) {
            $record[$colName] = trim($cells[$colIdx] ?? '');
        }
        if (($record[$expectedHeaders[0]] ?? '') !== '') {
            $records[] = $record;
        }
    }

    return $records;
}

function sqlVal(?string $val): string
{
    if ($val === null || $val === '') {
        return 'NULL';
    }
    $escaped = str_replace(
        ['\\', "'", "\r", "\n", "\0"],
        ['\\\\', "''", '\\r', '\\n', '\\0'],
        $val
    );
    return "'" . $escaped . "'";
}

function sqlInt(int $val): string
{
    return (string)$val;
}

$sheets = readXlsxSheets($xlsxPath);

$rolesData      = extractTableRows($sheets['09_Role_Pengguna'] ?? [], ['CODE', 'NAME', 'DESCRIPTION']);
$citiesData     = extractTableRows($sheets['01_Wilayah'] ?? [], ['PROVINCE_NAME', 'CITY_TYPE', 'NAME']);
$campusesData   = extractTableRows($sheets['02_Kampus'] ?? [], ['INSTITUTION_CODE', 'NAME', 'ACRONYM', 'INSTITUTION_TYPE', 'CITY_TYPE', 'CITY_NAME']);
$prodiData      = extractTableRows($sheets['03_Prodi'] ?? [], ['INSTITUTION_CODE', 'DEGREE_LEVEL', 'NAME', 'PROGRAM_CODE']);
$academicData   = extractTableRows($sheets['04_Jabatan_Akademik'] ?? [], ['CODE', 'NAME', 'SORT_ORDER']);
$structuralData = extractTableRows($sheets['05_Jabatan_Struktural'] ?? [], ['CODE', 'NAME']);
$expertiseData  = extractTableRows($sheets['06_Keahlian'] ?? [], ['CODE', 'NAME', 'PARENT_CODE']);
$researchData   = extractTableRows($sheets['07_Topik_Penelitian'] ?? [], ['CODE', 'NAME', 'PARENT_CODE']);
$pkmData        = extractTableRows($sheets['08_Topik_PkM'] ?? [], ['CODE', 'NAME', 'PARENT_CODE']);

$algo = $appConfig['security']['password_algo'];
$demoPasswordHash = password_hash('Password123!', $algo);

$lines = [];
$lines[] = "-- ============================================================================";
$lines[] = "-- Smart Member Directory APTIKOM - Generated Seed Data";
$lines[] = "-- Source Excel : " . basename($xlsxPath);
$lines[] = "-- Generated At : " . date('Y-m-d H:i:s P');
$lines[] = "-- Demo Account Password (all dummy accounts): Password123!";
$lines[] = "-- Demo Pending Activation Raw Token        : DEMO_ACTIVATE_TOKEN_2026";
$lines[] = "-- ============================================================================";
$lines[] = "";
$lines[] = "USE `aptikom_directory`;";
$lines[] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;";
$lines[] = "";
$lines[] = "-- Idempotent cleanup so seed.sql can be re-imported safely in phpMyAdmin without #1062 errors";
$lines[] = "DELETE FROM `notification_logs`;";
$lines[] = "DELETE FROM `profile_audit_logs`;";
$lines[] = "DELETE FROM `change_request_attachments`;";
$lines[] = "DELETE FROM `profile_change_requests`;";
$lines[] = "DELETE FROM `verifier_scopes`;";
$lines[] = "DELETE FROM `activation_tokens`;";
$lines[] = "DELETE FROM `member_research_interests`;";
$lines[] = "DELETE FROM `member_expertise`;";
$lines[] = "DELETE FROM `member_affiliations`;";
$lines[] = "DELETE FROM `user_accounts`;";
$lines[] = "DELETE FROM `members`;";
$lines[] = "DELETE FROM `study_programs` WHERE `program_code` LIKE 'DEMO-%';";
$lines[] = "DELETE FROM `campuses` WHERE `institution_code` LIKE 'DEMO-%';";
$lines[] = "";
$lines[] = "ALTER TABLE `members` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `user_accounts` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `member_affiliations` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `member_expertise` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `member_research_interests` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `activation_tokens` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `verifier_scopes` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `profile_change_requests` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `change_request_attachments` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `profile_audit_logs` AUTO_INCREMENT = 1;";
$lines[] = "ALTER TABLE `notification_logs` AUTO_INCREMENT = 1;";
$lines[] = "";
$lines[] = "START TRANSACTION;";
$lines[] = "";

// 1. roles
$lines[] = "-- 1. Master 09_Role_Pengguna (" . count($rolesData) . " rows)";
foreach ($rolesData as $r) {
    $lines[] = sprintf(
        "INSERT INTO `roles` (`code`, `name`, `description`, `is_active`) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = 1;",
        sqlVal($r['CODE']),
        sqlVal($r['NAME']),
        sqlVal($r['DESCRIPTION'])
    );
}
$lines[] = "";

// 2. cities (35 Jawa Tengah cities from Excel 01_Wilayah + Bogor, Surabaya, Bandung)
$extraCities = [
    ['PROVINCE_NAME' => 'Jawa Barat', 'CITY_TYPE' => 'KOTA',      'NAME' => 'Bogor'],
    ['PROVINCE_NAME' => 'Jawa Timur', 'CITY_TYPE' => 'KOTA',      'NAME' => 'Surabaya'],
    ['PROVINCE_NAME' => 'Jawa Barat', 'CITY_TYPE' => 'KABUPATEN', 'NAME' => 'Bandung'],
];
$allCitiesData = array_merge($citiesData, $extraCities);
$lines[] = "-- 2. Master 01_Wilayah (" . count($allCitiesData) . " rows)";
foreach ($allCitiesData as $c) {
    $lines[] = sprintf(
        "INSERT INTO `cities` (`province_name`, `city_type`, `name`, `is_active`) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE `is_active` = 1;",
        sqlVal($c['PROVINCE_NAME']),
        sqlVal(strtoupper($c['CITY_TYPE'])),
        sqlVal($c['NAME'])
    );
}
$lines[] = "";

// 3. campuses (Replaced Universitas Contoh with IPB University, Universitas Airlangga, Telkom University)
$realCampuses = [
    [
        'INSTITUTION_CODE' => 'PTN-IPB',
        'NAME'             => 'IPB University',
        'ACRONYM'          => 'IPB',
        'INSTITUTION_TYPE' => 'PTN',
        'CITY_TYPE'        => 'KOTA',
        'CITY_NAME'        => 'Bogor',
    ],
    [
        'INSTITUTION_CODE' => 'PTN-UNAIR',
        'NAME'             => 'Universitas Airlangga',
        'ACRONYM'          => 'UNAIR',
        'INSTITUTION_TYPE' => 'PTN',
        'CITY_TYPE'        => 'KOTA',
        'CITY_NAME'        => 'Surabaya',
    ],
    [
        'INSTITUTION_CODE' => 'PTS-TELU',
        'NAME'             => 'Telkom University',
        'ACRONYM'          => 'Tel-U',
        'INSTITUTION_TYPE' => 'PTS',
        'CITY_TYPE'        => 'KABUPATEN',
        'CITY_NAME'        => 'Bandung',
    ],
];
$lines[] = "-- 3. Master Kampus (" . count($realCampuses) . " rows: IPB University, Universitas Airlangga, Telkom University)";
foreach ($realCampuses as $k) {
    $citySubquery = sprintf(
        "(SELECT `id` FROM `cities` WHERE `city_type` = %s AND `name` = %s LIMIT 1)",
        sqlVal(strtoupper($k['CITY_TYPE'])),
        sqlVal($k['CITY_NAME'])
    );
    $lines[] = sprintf(
        "INSERT INTO `campuses` (`institution_code`, `name`, `acronym`, `institution_type`, `city_id`, `is_active`) VALUES (%s, %s, %s, %s, %s, 1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `acronym` = VALUES(`acronym`), `institution_type` = VALUES(`institution_type`), `city_id` = VALUES(`city_id`), `is_active` = 1;",
        sqlVal($k['INSTITUTION_CODE']),
        sqlVal($k['NAME']),
        sqlVal($k['ACRONYM']),
        sqlVal($k['INSTITUTION_TYPE']),
        $citySubquery
    );
}
$lines[] = "";

// 4. study_programs (15 programs across IPB University, Universitas Airlangga, Telkom University)
$realProdi = [
    ['INSTITUTION_CODE' => 'PTN-IPB',   'DEGREE_LEVEL' => 'S1', 'NAME' => 'Sistem Informasi',                     'PROGRAM_CODE' => 'IPB-S1-SI'],
    ['INSTITUTION_CODE' => 'PTN-IPB',   'DEGREE_LEVEL' => 'S1', 'NAME' => 'Ilmu Komputer',                        'PROGRAM_CODE' => 'IPB-S1-IK'],
    ['INSTITUTION_CODE' => 'PTN-IPB',   'DEGREE_LEVEL' => 'S2', 'NAME' => 'Ilmu Komputer',                        'PROGRAM_CODE' => 'IPB-S2-IK'],
    ['INSTITUTION_CODE' => 'PTN-IPB',   'DEGREE_LEVEL' => 'S1', 'NAME' => 'Sains Data',                           'PROGRAM_CODE' => 'IPB-S1-SD'],
    ['INSTITUTION_CODE' => 'PTN-IPB',   'DEGREE_LEVEL' => 'D4', 'NAME' => 'Teknologi Rekayasa Perangkat Lunak',   'PROGRAM_CODE' => 'IPB-D4-TRPL'],
    ['INSTITUTION_CODE' => 'PTN-UNAIR', 'DEGREE_LEVEL' => 'S1', 'NAME' => 'Sistem Informasi',                     'PROGRAM_CODE' => 'UNAIR-S1-SI'],
    ['INSTITUTION_CODE' => 'PTN-UNAIR', 'DEGREE_LEVEL' => 'S1', 'NAME' => 'Teknik Informatika',                   'PROGRAM_CODE' => 'UNAIR-S1-TI'],
    ['INSTITUTION_CODE' => 'PTN-UNAIR', 'DEGREE_LEVEL' => 'S1', 'NAME' => 'Teknologi Sains Data',                 'PROGRAM_CODE' => 'UNAIR-S1-TSD'],
    ['INSTITUTION_CODE' => 'PTN-UNAIR', 'DEGREE_LEVEL' => 'S2', 'NAME' => 'Sistem Informasi',                     'PROGRAM_CODE' => 'UNAIR-S2-SI'],
    ['INSTITUTION_CODE' => 'PTN-UNAIR', 'DEGREE_LEVEL' => 'S3', 'NAME' => 'Ilmu Komputer dan Informatika',        'PROGRAM_CODE' => 'UNAIR-S3-IKI'],
    ['INSTITUTION_CODE' => 'PTS-TELU',  'DEGREE_LEVEL' => 'S1', 'NAME' => 'Informatika',                          'PROGRAM_CODE' => 'TELU-S1-IF'],
    ['INSTITUTION_CODE' => 'PTS-TELU',  'DEGREE_LEVEL' => 'S1', 'NAME' => 'Sistem Informasi',                     'PROGRAM_CODE' => 'TELU-S1-SI'],
    ['INSTITUTION_CODE' => 'PTS-TELU',  'DEGREE_LEVEL' => 'S1', 'NAME' => 'Rekayasa Perangkat Lunak',             'PROGRAM_CODE' => 'TELU-S1-RPL'],
    ['INSTITUTION_CODE' => 'PTS-TELU',  'DEGREE_LEVEL' => 'S1', 'NAME' => 'Bisnis Digital',                       'PROGRAM_CODE' => 'TELU-S1-BD'],
    ['INSTITUTION_CODE' => 'PTS-TELU',  'DEGREE_LEVEL' => 'S2', 'NAME' => 'Informatika',                          'PROGRAM_CODE' => 'TELU-S2-IF'],
];
$lines[] = "-- 4. Master Prodi (" . count($realProdi) . " rows across IPB University, UNAIR, Telkom University)";
foreach ($realProdi as $p) {
    $campusSubquery = sprintf(
        "(SELECT `id` FROM `campuses` WHERE `institution_code` = %s LIMIT 1)",
        sqlVal($p['INSTITUTION_CODE'])
    );
    $lines[] = sprintf(
        "INSERT INTO `study_programs` (`campus_id`, `program_code`, `degree_level`, `name`, `is_active`) VALUES (%s, %s, %s, %s, 1) ON DUPLICATE KEY UPDATE `campus_id` = VALUES(`campus_id`), `degree_level` = VALUES(`degree_level`), `name` = VALUES(`name`), `is_active` = 1;",
        $campusSubquery,
        sqlVal($p['PROGRAM_CODE']),
        sqlVal($p['DEGREE_LEVEL']),
        sqlVal($p['NAME'])
    );
}
$lines[] = "";

// 5. academic_positions
$lines[] = "-- 5. Master 04_Jabatan_Akademik (" . count($academicData) . " rows)";
foreach ($academicData as $a) {
    $lines[] = sprintf(
        "INSERT INTO `academic_positions` (`code`, `name`, `sort_order`, `is_active`) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `is_active` = 1;",
        sqlVal($a['CODE']),
        sqlVal($a['NAME']),
        sqlInt((int)$a['SORT_ORDER'])
    );
}
$lines[] = "";

// 6. structural_positions
$lines[] = "-- 6. Master 05_Jabatan_Struktural (" . count($structuralData) . " rows)";
foreach ($structuralData as $s) {
    $lines[] = sprintf(
        "INSERT INTO `structural_positions` (`code`, `name`, `is_active`) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `is_active` = 1;",
        sqlVal($s['CODE']),
        sqlVal($s['NAME'])
    );
}
$lines[] = "";

// 7. expertise_areas (two-pass for safe forward-reference PARENT_CODE linking)
$lines[] = "-- 7. Master 06_Keahlian (" . count($expertiseData) . " rows, 2-pass hierarchy)";
foreach ($expertiseData as $e) {
    $lines[] = sprintf(
        "INSERT INTO `expertise_areas` (`code`, `name`, `parent_id`, `is_active`) VALUES (%s, %s, NULL, 1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `is_active` = 1;",
        sqlVal($e['CODE']),
        sqlVal($e['NAME'])
    );
}
foreach ($expertiseData as $e) {
    if ($e['PARENT_CODE'] !== '') {
        $lines[] = sprintf(
            "UPDATE `expertise_areas` AS child JOIN `expertise_areas` AS parent ON parent.`code` = %s SET child.`parent_id` = parent.`id` WHERE child.`code` = %s;",
            sqlVal($e['PARENT_CODE']),
            sqlVal($e['CODE'])
        );
    }
}
$lines[] = "";

// 8. research_interests: 07_Topik_Penelitian (RESEARCH) & 08_Topik_PkM (PKM)
$lines[] = "-- 8A. Master 07_Topik_Penelitian (" . count($researchData) . " rows)";
foreach ($researchData as $t) {
    $lines[] = sprintf(
        "INSERT INTO `research_interests` (`interest_type`, `code`, `name`, `parent_id`, `is_active`) VALUES ('RESEARCH', %s, %s, NULL, 1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `is_active` = 1;",
        sqlVal($t['CODE']),
        sqlVal($t['NAME'])
    );
}
foreach ($researchData as $t) {
    if ($t['PARENT_CODE'] !== '') {
        $lines[] = sprintf(
            "UPDATE `research_interests` AS child JOIN `research_interests` AS parent ON parent.`interest_type` = 'RESEARCH' AND parent.`code` = %s SET child.`parent_id` = parent.`id` WHERE child.`interest_type` = 'RESEARCH' AND child.`code` = %s;",
            sqlVal($t['PARENT_CODE']),
            sqlVal($t['CODE'])
        );
    }
}
$lines[] = "";

$lines[] = "-- 8B. Master 08_Topik_PkM (" . count($pkmData) . " rows)";
foreach ($pkmData as $t) {
    $lines[] = sprintf(
        "INSERT INTO `research_interests` (`interest_type`, `code`, `name`, `parent_id`, `is_active`) VALUES ('PKM', %s, %s, NULL, 1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `is_active` = 1;",
        sqlVal($t['CODE']),
        sqlVal($t['NAME'])
    );
}
foreach ($pkmData as $t) {
    if ($t['PARENT_CODE'] !== '') {
        $lines[] = sprintf(
            "UPDATE `research_interests` AS child JOIN `research_interests` AS parent ON parent.`interest_type` = 'PKM' AND parent.`code` = %s SET child.`parent_id` = parent.`id` WHERE child.`interest_type` = 'PKM' AND child.`code` = %s;",
            sqlVal($t['PARENT_CODE']),
            sqlVal($t['CODE'])
        );
    }
}
$lines[] = "";

// 9. Demo Members, User Accounts (5 Roles), Scopes, Affiliations, Competencies, Requests
$lines[] = "-- ============================================================================";
$lines[] = "-- 9. Demo Accounts (5 Roles) & Sample Member Directory Dataset";
$lines[] = "-- ============================================================================";
$lines[] = "";

$demoMembers = [
    [
        'member_number'      => 'APT-JTG-2026-0001',
        'full_name'          => 'Budi Santoso',
        'front_title'        => 'Dr.',
        'back_title'         => 'M.Kom.',
        'nidn_nuptk'         => '0615048501',
        'email'              => 'anggota@aptikom.example',
        'phone'              => '081234567890',
        'bio'                => 'Dosen dan peneliti di bidang Artificial Intelligence, Machine Learning, serta tata kelola sistem informasi perguruan tinggi.',
        'orcid_url'          => 'https://orcid.org/0000-0002-1825-0097',
        'linkedin_url'       => 'https://www.linkedin.com/in/budi-santoso-aptikom',
        'google_scholar_url' => 'https://scholar.google.com/citations?user=demo_budi',
        'profile_visibility' => 'PUBLIC',
        'email_visibility'   => 'PRIVATE',
        'phone_visibility'   => 'PRIVATE',
        'membership_status'  => 'ACTIVE',
    ],
    [
        'member_number'      => 'APT-JTG-2026-0002',
        'full_name'          => 'Siti Aminah',
        'front_title'        => 'Prof. Dr.',
        'back_title'         => 'M.T.',
        'nidn_nuptk'         => '0620087902',
        'email'              => 'siti.aminah@aptikom.example',
        'phone'              => '081298765432',
        'bio'                => 'Guru Besar bidang Keamanan Siber dan Jaringan Komputer dengan fokus kolaborasi penelitian Smart City.',
        'orcid_url'          => 'https://orcid.org/0000-0001-9000-1111',
        'linkedin_url'       => 'https://www.linkedin.com/in/siti-aminah-aptikom',
        'google_scholar_url' => 'https://scholar.google.com/citations?user=demo_siti',
        'profile_visibility' => 'PUBLIC',
        'email_visibility'   => 'PUBLIC',
        'phone_visibility'   => 'PUBLIC',
        'membership_status'  => 'ACTIVE',
    ],
    [
        'member_number'      => 'APT-JTG-2026-0003',
        'full_name'          => 'Hendra Wijaya',
        'front_title'        => null,
        'back_title'         => 'S.Kom., M.Cs.',
        'nidn_nuptk'         => '0609119003',
        'email'              => 'hendra.wijaya@aptikom.example',
        'phone'              => '085611223344',
        'bio'                => 'Praktisi dan akademisi Rekayasa Perangkat Lunak serta pengembangan ekosistem digitalisasi UMKM.',
        'orcid_url'          => null,
        'linkedin_url'       => 'https://www.linkedin.com/in/hendra-wijaya-aptikom',
        'google_scholar_url' => null,
        'profile_visibility' => 'PUBLIC',
        'email_visibility'   => 'MEMBERS_ONLY',
        'phone_visibility'   => 'PRIVATE',
        'membership_status'  => 'ACTIVE',
    ],
    [
        'member_number'      => 'APT-JTG-2026-0004',
        'full_name'          => 'Ratna Kusuma',
        'front_title'        => null,
        'back_title'         => 'S.T., M.Kom.',
        'nidn_nuptk'         => '0611029204',
        'email'              => 'ratna.kusuma@aptikom.example',
        'phone'              => '085722334455',
        'bio'                => 'Anggota aktif yang belum memiliki afiliasi utama terverifikasi (contoh kasus pemantauan kualitas data).',
        'orcid_url'          => null,
        'linkedin_url'       => null,
        'google_scholar_url' => null,
        'profile_visibility' => 'PUBLIC',
        'email_visibility'   => 'PRIVATE',
        'phone_visibility'   => 'PRIVATE',
        'membership_status'  => 'ACTIVE',
    ],
    [
        'member_number'      => 'APT-JTG-2026-0005',
        'full_name'          => 'Calon Anggota Demo',
        'front_title'        => null,
        'back_title'         => 'S.Kom., M.Kom.',
        'nidn_nuptk'         => '0618079505',
        'email'              => 'calon.anggota@aptikom.example',
        'phone'              => '081355667788',
        'bio'                => 'Akun menunggu aktivasi mandiri melalui token undangan sekali pakai.',
        'orcid_url'          => null,
        'linkedin_url'       => null,
        'google_scholar_url' => null,
        'profile_visibility' => 'PUBLIC',
        'email_visibility'   => 'PRIVATE',
        'phone_visibility'   => 'PRIVATE',
        'membership_status'  => 'PENDING',
    ],
];

// Additional 35 realistic members (#6 .. #40) -> Total 40 members (+ 4 staff accounts = 44 users)
// All affiliated across IPB University, Universitas Airlangga, and Telkom University
$extraSeedSpecs = [
    ['Agus Prasetyo',       'Dr.',       'S.Kom., M.Kom.', 'PTN-IPB',   'IPB-S1-IK',    'LEKTOR_KEPALA', 'KETUA_JURUSAN',         'PUBLIC',       'PRIVATE', 'ACTIVE',  ['DATA_SCIENCE', 'DATA_MINING'],                   ['PREDICTIVE_ANALYTICS'],              ['LITERASI_DIGITAL']],
    ['Dewi Lestari',        null,        'S.Kom., M.Cs.',  'PTN-IPB',   'IPB-S2-IK',    'LEKTOR',        'SEKPRODI',              'PRIVATE',      'PRIVATE', 'ACTIVE',  ['ENTERPRISE_ARCHITECTURE', 'IT_GOVERNANCE'],      ['IT_SERVICE_MANAGEMENT'],             ['LAYANAN_PUBLIK_DIGITAL']],
    ['Rizky Ramadhan',      null,        'S.T., M.Kom.',   'PTN-IPB',   'IPB-S1-SI',    'ASISTEN_AHLI',  'DOSEN',                 'PUBLIC',       'PRIVATE', 'ACTIVE',  ['WEB_DEVELOPMENT', 'UI_UX'],                      ['RECOMMENDER_SYSTEM'],                ['DIGITALISASI_UMKM']],
    ['Endah Wulandari',     'Dr.',       'S.Si., M.T.',    'PTN-IPB',   'IPB-S1-SD',    'LEKTOR_KEPALA', 'KEPALA_PUSAT_STUDI',    'PUBLIC',       'PUBLIC',  'ACTIVE',  ['DATA_ENGINEERING', 'BUSINESS_INTELLIGENCE'],     ['PROCESS_MINING'],                    ['MANAJEMEN_DATA_DESA']],
    ['Fajar Nugroho',       null,        'S.Kom., M.Eng.', 'PTN-IPB',   'IPB-D4-TRPL',  'LEKTOR',        'KEPALA_LAB',            'MEMBERS_ONLY', 'PRIVATE', 'ACTIVE',  ['CLOUD_COMPUTING', 'SOFTWARE_ENGINEERING'],       ['SUSTAINABLE_IT'],                    ['PENDAMPINGAN_TECHPRENEUR']],
    ['Nurul Hidayah',       'Dr.',       'M.Kom.',         'PTN-IPB',   'IPB-S1-IK',    'LEKTOR_KEPALA', 'DEKAN',                 'PUBLIC',       'PRIVATE', 'ACTIVE',  ['DIGITAL_TRANSFORMATION', 'IT_AUDIT'],            ['DIGITAL_TRANSFORMATION_EDUCATION'],  ['INKLUSI_DIGITAL']],
    ['Bagus Setiawan',      null,        'S.Kom., M.T.',   'PTS-TELU',  'TELU-S1-IF',   'LEKTOR',        'KAPRODI',               'PUBLIC',       'PRIVATE', 'ACTIVE',  ['CYBERSECURITY', 'INFORMATION_SECURITY'],         ['NETWORK_SECURITY'],                  ['KEAMANAN_SIBER_SEKOLAH']],
    ['Putri Maharani',      null,        'S.E., M.Kom.',   'PTS-TELU',  'TELU-S1-BD',   'ASISTEN_AHLI',  'DOSEN',                 'PUBLIC',       'PUBLIC',  'ACTIVE',  ['BUSINESS_INTELLIGENCE', 'DIGITAL_TRANSFORMATION'],['GREEN_SUPPLY_CHAIN'],               ['PELATIHAN_E_COMMERCE']],
    ['Eko Wahyudi',         'Ir.',       'M.Cs.',          'PTS-TELU',  'TELU-S2-IF',   'LEKTOR',        'PENELITI',              'PRIVATE',      'PRIVATE', 'ACTIVE',  ['INTERNET_OF_THINGS', 'WIRELESS_SENSOR_NETWORKS'],['WSN_ENERGY_OPTIMIZATION'],          ['SMART_VILLAGE']],
    ['Maya Sari',           null,        'S.Kom., M.Kom.', 'PTS-TELU',  'TELU-S1-SI',   'ASISTEN_AHLI',  'PRAKTISI',              'PUBLIC',       'PRIVATE', 'ACTIVE',  ['UI_UX', 'HUMAN_COMPUTER_INTERACTION'],           ['AI_IN_EDUCATION'],                   ['PENDAMPINGAN_STARTUP']],
    ['Teguh Santosa',       'Prof. Dr.', 'M.T.',           'PTN-UNAIR', 'UNAIR-S3-IKI', 'GURU_BESAR',    'DIREKTUR_PASCASARJANA', 'PUBLIC',       'PUBLIC',  'ACTIVE',  ['DATABASE_ENGINEERING', 'DATA_SCIENCE'],          ['KNOWLEDGE_GRAPH'],                   ['PEMBERDAYAAN_MASYARAKAT']],
    ['Sri Mulyani',         'Dr.',       'M.Kom.',         'PTN-UNAIR', 'UNAIR-S1-SI',  'LEKTOR_KEPALA', 'KETUA_LPPM',            'PUBLIC',       'PRIVATE', 'ACTIVE',  ['SISTEM_INFORMASI', 'DECISION_SUPPORT'],          ['MULTI_CRITERIA_DECISION'],           ['SISTEM_INFORMASI_DESA']],
    ['Wahyu Kurniawan',     null,        'S.Kom., M.Cs.',  'PTN-UNAIR', 'UNAIR-S1-TI',  'LEKTOR',        'KEPALA_LAB',            'PRIVATE',      'PRIVATE', 'ACTIVE',  ['COMPUTER_NETWORKS', 'CLOUD_COMPUTING'],          ['FEDERATED_LEARNING'],                ['CYBER_HYGIENE']],
    ['Anita Rahmawati',     null,        'S.T., M.Kom.',   'PTN-UNAIR', 'UNAIR-S1-TSD', 'LEKTOR',        'SEKPRODI',              'PUBLIC',       'PRIVATE', 'ACTIVE',  ['DATA_MINING', 'DATABASE_ENGINEERING'],           ['EDUCATIONAL_DATA_MINING'],           ['AI_PENDIDIKAN_MASYARAKAT']],
    ['Yusuf Maulana',       null,        'S.Kom., M.T.',   'PTN-UNAIR', 'UNAIR-S2-SI',  'ASISTEN_AHLI',  'DOSEN',                 'PUBLIC',       'PRIVATE', 'ACTIVE',  ['SOFTWARE_ENGINEERING', 'WEB_DEVELOPMENT'],       ['SMART_CITY'],                        ['PELATIHAN_KODING_REMAJA']],
    ['Kartika Sari',        'Dr.',       'M.Kom.',         'PTS-TELU',  'TELU-S1-RPL',  'LEKTOR_KEPALA', 'WAKIL_REKTOR',          'PUBLIC',       'PRIVATE', 'ACTIVE',  ['IT_GOVERNANCE', 'ENTERPRISE_ARCHITECTURE'],      ['IT_SERVICE_MANAGEMENT'],             ['DIGITALISASI_KOPERASI']],
    ['Dimas Prakoso',       null,        'S.ST., M.Tr.Kom','PTS-TELU',  'TELU-S1-RPL',  'LEKTOR',        'KAPRODI',               'PUBLIC',       'PUBLIC',  'ACTIVE',  ['SOFTWARE_ENGINEERING', 'CLOUD_COMPUTING'],       ['RECOMMENDER_SYSTEM'],                ['PENDAMPINGAN_STARTUP']],
    ['Lestari Handayani',   null,        'S.Kom., M.Kom.', 'PTS-TELU',  'TELU-S1-BD',   'ASISTEN_AHLI',  'DOSEN',                 'MEMBERS_ONLY', 'PRIVATE', 'ACTIVE',  ['UI_UX', 'WEB_DEVELOPMENT'],                      ['DIGITAL_TRANSFORMATION_EDUCATION'],  ['PELATIHAN_GURU_TIK']],
    ['Rudi Hartono',        null,        'S.T., M.Eng.',   'PTS-TELU',  'TELU-S1-IF',   'LEKTOR',        'KEPALA_LAB',            'PRIVATE',      'PRIVATE', 'ACTIVE',  ['INFORMATION_SECURITY', 'CYBERSECURITY'],         ['PRIVACY_PRESERVING_ML'],             ['KEAMANAN_SIBER_SEKOLAH']],
    ['Nadia Permata',       null,        'S.Kom., M.Cs.',  'PTN-IPB',   'IPB-S1-SD',    'TANPA_JAFA',    'DOSEN',                 'PUBLIC',       'PRIVATE', 'ACTIVE',  ['GEOGRAPHIC_INFORMATION_SYSTEMS', 'SISTEM_INFORMASI'],['SMART_AGRICULTURE'],             ['SMART_VILLAGE']],
    ['Hadi Suprapto',       'Dr.',       'M.T.',           'PTN-UNAIR', 'UNAIR-S2-SI',  'LEKTOR_KEPALA', 'WAKIL_REKTOR',          'PUBLIC',       'PRIVATE', 'ACTIVE',  ['IT_AUDIT', 'IT_GOVERNANCE'],                     ['PROCESS_MINING'],                    ['LAYANAN_PUBLIK_DIGITAL']],
    ['Rina Oktaviani',      null,        'S.Kom., M.Kom.', 'PTN-IPB',   'IPB-S1-IK',    'LEKTOR',        'KAPRODI',               'PUBLIC',       'PUBLIC',  'ACTIVE',  ['INTERNET_OF_THINGS', 'COMPUTER_NETWORKS'],       ['SMART_AGRICULTURE'],                 ['SMART_VILLAGE']],
    ['Bambang Hermawan',    null,        'S.Si., M.Kom.',  'PTN-UNAIR', 'UNAIR-S1-TSD', 'LEKTOR',        'DOSEN',                 'PRIVATE',      'PRIVATE', 'ACTIVE',  ['DECISION_SUPPORT', 'BUSINESS_INTELLIGENCE'],     ['MULTI_CRITERIA_DECISION'],           ['DIGITALISASI_KOPERASI']],
    ['Siska Amelia',        null,        'S.Kom., M.T.',   'PTS-TELU',  'TELU-S1-SI',   'ASISTEN_AHLI',  'SEKPRODI',              'PUBLIC',       'PRIVATE', 'ACTIVE',  ['HUMAN_COMPUTER_INTERACTION', 'UI_UX'],           ['AI_IN_EDUCATION'],                   ['LITERASI_DIGITAL']],
    ['Dedi Kusuma',         null,        'S.T., M.Cs.',    'PTN-IPB',   'IPB-D4-TRPL',  'ASISTEN_AHLI',  'PENELITI',              'PUBLIC',       'PRIVATE', 'ACTIVE',  ['DATA_ENGINEERING', 'DATABASE_ENGINEERING'],      ['PREDICTIVE_ANALYTICS'],              ['MANAJEMEN_DATA_DESA']],
    ['Taufik Hidayat',      'Dr.',       'M.Kom.',         'PTN-UNAIR', 'UNAIR-S1-SI',  'LEKTOR_KEPALA', 'DEKAN',                 'PUBLIC',       'PUBLIC',  'ACTIVE',  ['ENTERPRISE_ARCHITECTURE', 'SISTEM_INFORMASI'],   ['SUSTAINABLE_IT'],                    ['SISTEM_INFORMASI_DESA']],
    ['Fitri Anggraini',     null,        'S.Kom., M.Cs.',  'PTN-IPB',   'IPB-S2-IK',    'LEKTOR',        'KAPRODI',               'PUBLIC',       'PRIVATE', 'ACTIVE',  ['DATA_SCIENCE', 'DATA_ENGINEERING'],              ['EDUCATIONAL_DATA_MINING'],           ['PELATIHAN_GURU_TIK']],
    ['Arif Budiman',        null,        'S.T., M.Kom.',   'PTS-TELU',  'TELU-S2-IF',   'LEKTOR',        'WAKIL_DEKAN',           'PRIVATE',      'PRIVATE', 'ACTIVE',  ['WIRELESS_SENSOR_NETWORKS', 'INTERNET_OF_THINGS'],['WSN_ENERGY_OPTIMIZATION'],          ['PEMBERDAYAAN_MASYARAKAT']],
    ['Lina Marlina',        null,        'S.Kom., M.M.',   'PTS-TELU',  'TELU-S1-BD',   'ASISTEN_AHLI',  'DOSEN',                 'PUBLIC',       'PRIVATE', 'ACTIVE',  ['DIGITAL_TRANSFORMATION', 'WEB_DEVELOPMENT'],     ['GREEN_SUPPLY_CHAIN'],                ['PELATIHAN_E_COMMERCE']],
    ['Guntur Wibowo',       null,        'S.Kom., M.Kom.', 'PTN-UNAIR', 'UNAIR-S1-TI',  'TANPA_JAFA',    'DOSEN',                 'PUBLIC',       'PRIVATE', 'ACTIVE',  ['GEOGRAPHIC_INFORMATION_SYSTEMS', 'CLOUD_COMPUTING'],['SMART_CITY'],                      ['INKLUSI_DIGITAL']],
    ['Mega Puspita',        'Dr.',       'Ph.D.',          'PTN-IPB',   'IPB-S1-SD',    'LEKTOR_KEPALA', 'KEPALA_PUSAT_STUDI',    'PUBLIC',       'PUBLIC',  'ACTIVE',  ['DATA_MINING', 'DATA_SCIENCE'],                   ['FEDERATED_LEARNING'],                ['AI_PENDIDIKAN_MASYARAKAT']],
    ['Ilham Akbar',         null,        'S.Kom., M.T.',   'PTS-TELU',  'TELU-S1-SI',   'LEKTOR',        'KETUA_JURUSAN',         'PUBLIC',       'PRIVATE', 'ACTIVE',  ['IT_GOVERNANCE', 'DATABASE_ENGINEERING'],         ['KNOWLEDGE_GRAPH'],                   ['DIGITALISASI_UMKM']],
    ['Vina Febrianti',      null,        'S.Kom., M.Cs.',  'PTN-UNAIR', 'UNAIR-S1-TI',  'ASISTEN_AHLI',  'DOSEN',                 'MEMBERS_ONLY', 'PRIVATE', 'ACTIVE',  ['CYBERSECURITY', 'COMPUTER_NETWORKS'],            ['PRIVACY_PRESERVING_ML'],             ['CYBER_HYGIENE']],
    ['Galih Pratama',       null,        'S.T., M.Kom.',   'PTN-IPB',   'IPB-S1-SI',    'ASISTEN_AHLI',  'DOSEN',                 'PUBLIC',       'PRIVATE', 'PENDING', ['SOFTWARE_ENGINEERING'],                          ['RECOMMENDER_SYSTEM'],                ['PELATIHAN_KODING_REMAJA']],
    ['Zulfa Nabila',        null,        'S.Kom., M.Kom.', 'PTS-TELU',  'TELU-S1-RPL',  'TANPA_JAFA',    'LAINNYA',               'PRIVATE',      'PRIVATE', 'INACTIVE',['UI_UX'],                                         ['AI_IN_EDUCATION'],                   ['LITERASI_DIGITAL']],
];

// Normalize member #39 display name properly (fix slug-like placeholder above)
$extraSeedSpecs[33][0] = 'Galih Pratama';

// Map any structural code not in 05_Jabatan_Struktural cleanly (e.g. WAKIL_DIREKTUR -> WAKIL_REKTOR)
$structuralFallback = ['WAKIL_DIREKTUR' => 'WAKIL_REKTOR'];

$extraMembersMeta = [];
foreach ($extraSeedSpecs as $idx => $spec) {
    $num = 6 + $idx;
    $memberNumber = sprintf('APT-JTG-2026-%04d', $num);
    $fullName = $spec[0];
    $slug = strtolower((string)preg_replace('/[^a-z0-9]+/i', '.', $fullName));
    $slug = trim($slug, '.');
    $email = $slug . '@aptikom.example';
    $nidn = sprintf('06%02d058%03d', ($num % 28) + 1, $num + 100);
    $phone = sprintf('081%d%07d', ($num % 7) + 2, 1000000 + $num * 713);
    $structCode = $structuralFallback[$spec[6]] ?? $spec[6];
    $membershipStatus = $spec[9];
    $profileVis = ($num % 11 === 0) ? 'MEMBERS_ONLY' : (($num % 17 === 0) ? 'PRIVATE' : 'PUBLIC');

    $bio = sprintf(
        'Akademisi & anggota APTIKOM Jawa Tengah dengan fokus pada %s dan pengembangan kolaborasi riset serta pengabdian masyarakat.',
        implode(', ', array_map(static fn($c) => ucwords(strtolower(str_replace('_', ' ', $c))), $spec[10]))
    );

    $demoMembers[] = [
        'member_number'      => $memberNumber,
        'full_name'          => $fullName,
        'front_title'        => $spec[1],
        'back_title'         => $spec[2],
        'nidn_nuptk'         => $nidn,
        'email'              => $email,
        'phone'              => $phone,
        'bio'                => $bio,
        'orcid_url'          => ($num % 3 === 0) ? sprintf('https://orcid.org/0000-0002-%04d-%04d', 1000 + $num, 2000 + $num) : null,
        'linkedin_url'       => ($num % 2 === 0) ? "https://www.linkedin.com/in/{$slug}-aptikom" : null,
        'google_scholar_url' => ($num % 4 === 0) ? "https://scholar.google.com/citations?user=demo_{$num}" : null,
        'profile_visibility' => $profileVis,
        'email_visibility'   => $spec[7],
        'phone_visibility'   => $spec[8],
        'membership_status'  => $membershipStatus,
    ];

    $extraMembersMeta[] = [
        'member_number'    => $memberNumber,
        'email'            => $email,
        'campus_code'      => $spec[3],
        'program_code'     => $spec[4],
        'academic_code'    => $spec[5],
        'structural_code'  => $structCode,
        'membership_status'=> $membershipStatus,
        'expertise_codes'  => $spec[10],
        'research_codes'   => $spec[11],
        'pkm_codes'        => $spec[12],
        'num'              => $num,
    ];
}

foreach ($demoMembers as $m) {
    $lines[] = sprintf(
        "INSERT INTO `members` (`member_number`, `full_name`, `front_title`, `back_title`, `nidn_nuptk`, `email`, `phone`, `bio`, `orcid_url`, `linkedin_url`, `google_scholar_url`, `profile_visibility`, `email_visibility`, `phone_visibility`, `membership_status`) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s);",
        sqlVal($m['member_number']),
        sqlVal($m['full_name']),
        sqlVal($m['front_title']),
        sqlVal($m['back_title']),
        sqlVal($m['nidn_nuptk']),
        sqlVal($m['email']),
        sqlVal($m['phone']),
        sqlVal($m['bio']),
        sqlVal($m['orcid_url']),
        sqlVal($m['linkedin_url']),
        sqlVal($m['google_scholar_url']),
        sqlVal($m['profile_visibility']),
        sqlVal($m['email_visibility']),
        sqlVal($m['phone_visibility']),
        sqlVal($m['membership_status'])
    );
}
$lines[] = "";

$demoAccounts = [
    ['member_number' => null,               'email' => 'superadmin@aptikom.example',    'role' => 'SUPER_ADMIN',     'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => null,               'email' => 'admin@aptikom.example',         'role' => 'APTIKOM_ADMIN',   'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => null,               'email' => 'verifikator@aptikom.example',   'role' => 'VERIFIER',        'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => null,               'email' => 'operator.ucs@aptikom.example',  'role' => 'CAMPUS_OPERATOR', 'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => 'APT-JTG-2026-0001','email' => 'anggota@aptikom.example',       'role' => 'MEMBER',          'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => 'APT-JTG-2026-0002','email' => 'siti.aminah@aptikom.example',   'role' => 'MEMBER',          'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => 'APT-JTG-2026-0003','email' => 'hendra.wijaya@aptikom.example', 'role' => 'MEMBER',          'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => 'APT-JTG-2026-0004','email' => 'ratna.kusuma@aptikom.example',  'role' => 'MEMBER',          'status' => 'ACTIVE',  'has_pass' => true],
    ['member_number' => 'APT-JTG-2026-0005','email' => 'calon.anggota@aptikom.example', 'role' => 'MEMBER',          'status' => 'PENDING', 'has_pass' => false],
];

foreach ($extraMembersMeta as $em) {
    $accStatus = $em['membership_status'] === 'PENDING'
        ? 'PENDING'
        : ($em['membership_status'] === 'INACTIVE' ? 'SUSPENDED' : 'ACTIVE');
    $demoAccounts[] = [
        'member_number' => $em['member_number'],
        'email'         => $em['email'],
        'role'          => 'MEMBER',
        'status'        => $accStatus,
        'has_pass'      => $accStatus !== 'PENDING',
    ];
}

foreach ($demoAccounts as $acc) {
    $memberSub = $acc['member_number']
        ? sprintf("(SELECT `id` FROM `members` WHERE `member_number` = %s LIMIT 1)", sqlVal($acc['member_number']))
        : 'NULL';
    $passSql = $acc['has_pass'] ? sqlVal($demoPasswordHash) : 'NULL';

    $lines[] = sprintf(
        "INSERT INTO `user_accounts` (`member_id`, `email`, `password_hash`, `role_code`, `account_status`) VALUES (%s, %s, %s, %s, %s);",
        $memberSub,
        sqlVal($acc['email']),
        $passSql,
        sqlVal($acc['role']),
        sqlVal($acc['status'])
    );
}
$lines[] = "";

// Verifier & Campus Operator scopes (Verifier: Kota Bogor & Kota Surabaya; Campus Operator: IPB University)
$lines[] = "-- Verifier & Campus Operator Scopes";
$lines[] = "INSERT INTO `verifier_scopes` (`user_account_id`, `scope_type`, `city_id`, `is_active`) VALUES ((SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), 'CITY', (SELECT `id` FROM `cities` WHERE `city_type` = 'KOTA' AND `name` = 'Bogor' LIMIT 1), 1);";
$lines[] = "INSERT INTO `verifier_scopes` (`user_account_id`, `scope_type`, `city_id`, `is_active`) VALUES ((SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), 'CITY', (SELECT `id` FROM `cities` WHERE `city_type` = 'KOTA' AND `name` = 'Surabaya' LIMIT 1), 1);";
$lines[] = "INSERT INTO `verifier_scopes` (`user_account_id`, `scope_type`, `campus_id`, `is_active`) VALUES ((SELECT `id` FROM `user_accounts` WHERE `email` = 'operator.ucs@aptikom.example'), 'CAMPUS', (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-IPB' LIMIT 1), 1);";
$lines[] = "";

// Activation token for pending account (raw token: DEMO_ACTIVATE_TOKEN_2026)
$demoTokenHash = hash('sha256', 'DEMO_ACTIVATE_TOKEN_2026');
$lines[] = "-- Activation token for calon.anggota@aptikom.example (raw token: DEMO_ACTIVATE_TOKEN_2026)";
$lines[] = sprintf(
    "INSERT INTO `activation_tokens` (`user_account_id`, `token_hash`, `expires_at`, `created_by`) VALUES ((SELECT `id` FROM `user_accounts` WHERE `email` = 'calon.anggota@aptikom.example'), %s, DATE_ADD(NOW(), INTERVAL 48 HOUR), (SELECT `id` FROM `user_accounts` WHERE `email` = 'admin@aptikom.example'));",
    sqlVal($demoTokenHash)
);
$lines[] = "";

// Member affiliations (valid primary, secondary, and near-expiry)
$lines[] = "-- Member Affiliations (Composite FK + Primary Guard)";
$lines[] = "INSERT INTO `member_affiliations` (`member_id`, `campus_id`, `study_program_id`, `academic_position_id`, `structural_position_id`, `is_primary`, `verification_status`, `valid_from`, `valid_until`, `verified_by`, `verified_at`, `notes`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'),
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-IPB'),
  (SELECT `id` FROM `study_programs` WHERE `program_code` = 'IPB-S1-SI'),
  (SELECT `id` FROM `academic_positions` WHERE `code` = 'LEKTOR_KEPALA'),
  (SELECT `id` FROM `structural_positions` WHERE `code` = 'KAPRODI'),
  1, 'VERIFIED', '2024-01-01', DATE_ADD(CURDATE(), INTERVAL 365 DAY),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW(), 'SK Pengangkatan Kaprodi SI IPB University'
);";

$lines[] = "INSERT INTO `member_affiliations` (`member_id`, `campus_id`, `study_program_id`, `academic_position_id`, `structural_position_id`, `is_primary`, `verification_status`, `valid_from`, `valid_until`, `verified_by`, `verified_at`, `notes`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'),
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTS-TELU'),
  (SELECT `id` FROM `study_programs` WHERE `program_code` = 'TELU-S1-IF'),
  (SELECT `id` FROM `academic_positions` WHERE `code` = 'LEKTOR_KEPALA'),
  (SELECT `id` FROM `structural_positions` WHERE `code` = 'PENELITI'),
  0, 'VERIFIED', '2025-01-01', NULL,
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'admin@aptikom.example'), NOW(), 'Peneliti tamu kolaborasi Telkom University'
);";

$lines[] = "INSERT INTO `member_affiliations` (`member_id`, `campus_id`, `study_program_id`, `academic_position_id`, `structural_position_id`, `is_primary`, `verification_status`, `valid_from`, `valid_until`, `verified_by`, `verified_at`, `notes`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0002'),
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-UNAIR'),
  (SELECT `id` FROM `study_programs` WHERE `program_code` = 'UNAIR-S1-TI'),
  (SELECT `id` FROM `academic_positions` WHERE `code` = 'GURU_BESAR'),
  (SELECT `id` FROM `structural_positions` WHERE `code` = 'DEKAN'),
  1, 'VERIFIED', '2023-06-01', DATE_ADD(CURDATE(), INTERVAL 730 DAY),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW(), 'SK Dekan Universitas Airlangga'
);";

$lines[] = "INSERT INTO `member_affiliations` (`member_id`, `campus_id`, `study_program_id`, `academic_position_id`, `structural_position_id`, `is_primary`, `verification_status`, `valid_from`, `valid_until`, `verified_by`, `verified_at`, `notes`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0003'),
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTS-TELU'),
  (SELECT `id` FROM `study_programs` WHERE `program_code` = 'TELU-S1-RPL'),
  (SELECT `id` FROM `academic_positions` WHERE `code` = 'ASISTEN_AHLI'),
  (SELECT `id` FROM `structural_positions` WHERE `code` = 'DOSEN'),
  1, 'VERIFIED', '2024-02-01', DATE_ADD(CURDATE(), INTERVAL 14 DAY),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'admin@aptikom.example'), NOW(), 'Afiliasi mendekati kedaluwarsa (demo monitoring)'
);";

// Affiliations for members #6 .. #40 across IPB University, Universitas Airlangga, Telkom University
$secondaryPairs = [
    ['PTN-IPB',   'IPB-S2-IK',    'PENELITI'],
    ['PTN-UNAIR', 'UNAIR-S2-SI',  'DOSEN'],
    ['PTS-TELU',  'TELU-S1-SI',   'PENELITI'],
    ['PTN-IPB',   'IPB-S1-SD',    'PRAKTISI'],
    ['PTN-UNAIR', 'UNAIR-S1-TSD', 'PENELITI'],
    ['PTS-TELU',  'TELU-S1-BD',   'PRAKTISI'],
];

foreach ($extraMembersMeta as $em) {
    $mNum = $em['member_number'];
    $n = $em['num'];
    if ($em['membership_status'] === 'PENDING') {
        $lines[] = sprintf(
            "INSERT INTO `member_affiliations` (`member_id`, `campus_id`, `study_program_id`, `academic_position_id`, `structural_position_id`, `is_primary`, `verification_status`, `valid_from`, `valid_until`, `notes`)
VALUES ((SELECT `id` FROM `members` WHERE `member_number` = %s), (SELECT `id` FROM `campuses` WHERE `institution_code` = %s), (SELECT `id` FROM `study_programs` WHERE `program_code` = %s), (SELECT `id` FROM `academic_positions` WHERE `code` = %s), (SELECT `id` FROM `structural_positions` WHERE `code` = %s), 0, 'PENDING', '2026-01-15', NULL, 'Menunggu verifikasi SK awal');",
            sqlVal($mNum), sqlVal($em['campus_code']), sqlVal($em['program_code']), sqlVal($em['academic_code']), sqlVal($em['structural_code'])
        );
        continue;
    }

    $validUntilSql = ($n % 12 === 0)
        ? 'DATE_ADD(CURDATE(), INTERVAL 22 DAY)'
        : (($n % 3 === 0) ? 'NULL' : 'DATE_ADD(CURDATE(), INTERVAL 540 DAY)');

    $lines[] = sprintf(
        "INSERT INTO `member_affiliations` (`member_id`, `campus_id`, `study_program_id`, `academic_position_id`, `structural_position_id`, `is_primary`, `verification_status`, `valid_from`, `valid_until`, `verified_by`, `verified_at`, `notes`)
VALUES ((SELECT `id` FROM `members` WHERE `member_number` = %s), (SELECT `id` FROM `campuses` WHERE `institution_code` = %s), (SELECT `id` FROM `study_programs` WHERE `program_code` = %s), (SELECT `id` FROM `academic_positions` WHERE `code` = %s), (SELECT `id` FROM `structural_positions` WHERE `code` = %s), 1, 'VERIFIED', '2024-01-10', %s, (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW(), 'SK Penugasan Resmi');",
        sqlVal($mNum), sqlVal($em['campus_code']), sqlVal($em['program_code']), sqlVal($em['academic_code']), sqlVal($em['structural_code']), $validUntilSql
    );

    // Give every 4th active member a verified secondary affiliation at another campus
    if ($em['membership_status'] === 'ACTIVE' && $n % 4 === 0) {
        $sec = $secondaryPairs[$n % count($secondaryPairs)];
        if ($sec[0] !== $em['campus_code']) {
            $lines[] = sprintf(
                "INSERT INTO `member_affiliations` (`member_id`, `campus_id`, `study_program_id`, `academic_position_id`, `structural_position_id`, `is_primary`, `verification_status`, `valid_from`, `valid_until`, `verified_by`, `verified_at`, `notes`)
VALUES ((SELECT `id` FROM `members` WHERE `member_number` = %s), (SELECT `id` FROM `campuses` WHERE `institution_code` = %s), (SELECT `id` FROM `study_programs` WHERE `program_code` = %s), (SELECT `id` FROM `academic_positions` WHERE `code` = %s), (SELECT `id` FROM `structural_positions` WHERE `code` = %s), 0, 'VERIFIED', '2025-02-01', NULL, (SELECT `id` FROM `user_accounts` WHERE `email` = 'admin@aptikom.example'), NOW(), 'Kolaborasi dosen/peneliti lintas kampus');",
                sqlVal($mNum), sqlVal($sec[0]), sqlVal($sec[1]), sqlVal($em['academic_code']), sqlVal($sec[2])
            );
        }
    }
}
$lines[] = "";

// Activation token for #39 pending member
$galihTokenHash = hash('sha256', 'DEMO_GALIH_TOKEN_2026');
$lines[] = sprintf(
    "INSERT INTO `activation_tokens` (`user_account_id`, `token_hash`, `expires_at`, `created_by`) VALUES ((SELECT `id` FROM `user_accounts` WHERE `email` = 'galih.pratama@aptikom.example'), %s, DATE_ADD(NOW(), INTERVAL 48 HOUR), (SELECT `id` FROM `user_accounts` WHERE `email` = 'admin@aptikom.example'));",
    sqlVal($galihTokenHash)
);
$lines[] = "";

// Member expertise & research/pkm interests
$lines[] = "-- Member Expertise & Research/PkM Interests";
$lines[] = "INSERT INTO `member_expertise` (`member_id`, `expertise_id`, `declaration_status`, `verified_by`, `verified_at`) VALUES
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'), (SELECT `id` FROM `expertise_areas` WHERE `code` = 'MACHINE_LEARNING'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'), (SELECT `id` FROM `expertise_areas` WHERE `code` = 'SISTEM_INFORMASI'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0002'), (SELECT `id` FROM `expertise_areas` WHERE `code` = 'CYBERSECURITY'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0002'), (SELECT `id` FROM `expertise_areas` WHERE `code` = 'COMPUTER_NETWORKS'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0003'), (SELECT `id` FROM `expertise_areas` WHERE `code` = 'SOFTWARE_ENGINEERING'), 'SELF_DECLARED', NULL, NULL),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0003'), (SELECT `id` FROM `expertise_areas` WHERE `code` = 'WEB_DEVELOPMENT'), 'SELF_DECLARED', NULL, NULL);";

$lines[] = "INSERT INTO `member_research_interests` (`member_id`, `research_interest_id`, `declaration_status`, `verified_by`, `verified_at`) VALUES
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'), (SELECT `id` FROM `research_interests` WHERE `interest_type` = 'RESEARCH' AND `code` = 'EXPLAINABLE_AI'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'), (SELECT `id` FROM `research_interests` WHERE `interest_type` = 'PKM' AND `code` = 'PELATIHAN_AI_UMKM'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0002'), (SELECT `id` FROM `research_interests` WHERE `interest_type` = 'RESEARCH' AND `code` = 'NETWORK_SECURITY'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0002'), (SELECT `id` FROM `research_interests` WHERE `interest_type` = 'PKM' AND `code` = 'CYBER_HYGIENE'), 'VERIFIED', (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()),
  ((SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0003'), (SELECT `id` FROM `research_interests` WHERE `interest_type` = 'PKM' AND `code` = 'DIGITALISASI_UMKM'), 'SELF_DECLARED', NULL, NULL);";

// Competencies for members #6 .. #40
foreach ($extraMembersMeta as $em) {
    $mNum = $em['member_number'];
    $decl = ($em['num'] % 3 === 0) ? 'SELF_DECLARED' : 'VERIFIED';
    $verSql = $decl === 'VERIFIED' ? "(SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'), NOW()" : "NULL, NULL";

    foreach ($em['expertise_codes'] as $ec) {
        $lines[] = sprintf(
            "INSERT INTO `member_expertise` (`member_id`, `expertise_id`, `declaration_status`, `verified_by`, `verified_at`) VALUES ((SELECT `id` FROM `members` WHERE `member_number` = %s), (SELECT `id` FROM `expertise_areas` WHERE `code` = %s), %s, %s);",
            sqlVal($mNum), sqlVal($ec), sqlVal($decl), $verSql
        );
    }
    foreach ($em['research_codes'] as $rc) {
        $lines[] = sprintf(
            "INSERT INTO `member_research_interests` (`member_id`, `research_interest_id`, `declaration_status`, `verified_by`, `verified_at`) VALUES ((SELECT `id` FROM `members` WHERE `member_number` = %s), (SELECT `id` FROM `research_interests` WHERE `interest_type` = 'RESEARCH' AND `code` = %s), %s, %s);",
            sqlVal($mNum), sqlVal($rc), sqlVal($decl), $verSql
        );
    }
    foreach ($em['pkm_codes'] as $pc) {
        $lines[] = sprintf(
            "INSERT INTO `member_research_interests` (`member_id`, `research_interest_id`, `declaration_status`, `verified_by`, `verified_at`) VALUES ((SELECT `id` FROM `members` WHERE `member_number` = %s), (SELECT `id` FROM `research_interests` WHERE `interest_type` = 'PKM' AND `code` = %s), %s, %s);",
            sqlVal($mNum), sqlVal($pc), sqlVal($decl), $verSql
        );
    }
}
$lines[] = "";

// Sample Pending Change Request (aged 5 days for queue & aging monitoring)
$lines[] = "-- Sample Pending Change Request (for Verifier Queue & Aging Anomaly Demo)";
$lines[] = "INSERT INTO `profile_change_requests` (`member_id`, `submitted_by`, `request_type`, `target_table`, `target_record_id`, `campus_id`, `old_payload`, `change_payload`, `status`, `created_at`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'anggota@aptikom.example'),
  'ACADEMIC_POSITION_UPDATE',
  'member_affiliations',
  (SELECT `id` FROM `member_affiliations` WHERE `member_id` = (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001') AND `is_primary` = 1 LIMIT 1),
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-IPB'),
  JSON_OBJECT('academic_position_code', 'LEKTOR_KEPALA'),
  JSON_OBJECT(
    'affiliation_id', (SELECT `id` FROM `member_affiliations` WHERE `member_id` = (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001') AND `is_primary` = 1 LIMIT 1),
    'academic_position_id', (SELECT `id` FROM `academic_positions` WHERE `code` = 'GURU_BESAR'),
    'academic_position_code', 'GURU_BESAR',
    'notes', 'Pengajuan kenaikan jabatan akademik ke Guru Besar sesuai SK Dikti'
  ),
  'PENDING',
  DATE_SUB(NOW(), INTERVAL 5 DAY)
);";

$lines[] = "INSERT INTO `profile_change_requests` (`member_id`, `submitted_by`, `request_type`, `target_table`, `campus_id`, `change_payload`, `status`, `created_at`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0016'),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'teguh.santosa@aptikom.example'),
  'AFFILIATION_CREATE',
  'member_affiliations',
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-UNAIR'),
  JSON_OBJECT(
    'campus_id', (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-UNAIR'),
    'study_program_id', (SELECT `id` FROM `study_programs` WHERE `program_code` = 'UNAIR-S1-SI'),
    'academic_position_id', (SELECT `id` FROM `academic_positions` WHERE `code` = 'GURU_BESAR'),
    'valid_from', '2026-01-01',
    'make_primary', 0,
    'notes', 'Penugasan pengampu tambahan S1 Sistem Informasi Universitas Airlangga'
  ),
  'PENDING',
  DATE_SUB(NOW(), INTERVAL 10 HOUR)
);";

$lines[] = "INSERT INTO `profile_change_requests` (`member_id`, `submitted_by`, `request_type`, `target_table`, `campus_id`, `old_payload`, `change_payload`, `status`, `reviewed_by`, `reviewed_at`, `review_note`, `created_at`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0006'),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'agus.prasetyo@aptikom.example'),
  'ACADEMIC_POSITION_UPDATE',
  'member_affiliations',
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-IPB'),
  JSON_OBJECT('academic_position_code', 'LEKTOR'),
  JSON_OBJECT('academic_position_code', 'LEKTOR_KEPALA', 'notes', 'SK Lektor Kepala disetujui'),
  'APPROVED',
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'),
  DATE_SUB(NOW(), INTERVAL 2 DAY),
  'SK Kemendikbudristek terverifikasi valid.',
  DATE_SUB(NOW(), INTERVAL 4 DAY)
);";

$lines[] = "INSERT INTO `profile_change_requests` (`member_id`, `submitted_by`, `request_type`, `target_table`, `campus_id`, `old_payload`, `change_payload`, `status`, `reviewed_by`, `reviewed_at`, `review_note`, `created_at`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0008'),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'rizky.ramadhan@aptikom.example'),
  'PROFILE_SENSITIVE_UPDATE',
  'members',
  (SELECT `id` FROM `campuses` WHERE `institution_code` = 'PTN-IPB'),
  JSON_OBJECT('nidn_nuptk', '0609058108'),
  JSON_OBJECT('nidn_nuptk', '0609058999'),
  'REJECTED',
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'),
  DATE_SUB(NOW(), INTERVAL 1 DAY),
  'Nomor NIDN tidak cocok dengan lampiran PDDikti yang diunggah.',
  DATE_SUB(NOW(), INTERVAL 3 DAY)
);";
$lines[] = "";

// Initial audit log & sample failed notification log
$lines[] = "-- Initial Audit Log & Failed Notification Sample";
$lines[] = "INSERT INTO `profile_audit_logs` (`member_id`, `actor_user_id`, `action`, `entity_type`, `entity_id`, `after_data`, `ip_address`)
VALUES (
  (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001'),
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'verifikator@aptikom.example'),
  'AFFILIATION_SEED_VERIFIED',
  'member_affiliations',
  (SELECT `id` FROM `member_affiliations` WHERE `member_id` = (SELECT `id` FROM `members` WHERE `member_number` = 'APT-JTG-2026-0001') AND `is_primary` = 1 LIMIT 1),
  JSON_OBJECT('campus', 'PTN-IPB', 'program', 'IPB-S1-SI', 'status', 'VERIFIED'),
  '127.0.0.1'
);";

$lines[] = "INSERT INTO `notification_logs` (`user_account_id`, `recipient_email`, `subject`, `body`, `status`, `attempts`, `last_error`)
VALUES (
  (SELECT `id` FROM `user_accounts` WHERE `email` = 'calon.anggota@aptikom.example'),
  'calon.anggota@aptikom.example',
  'Undangan Aktivasi Akun Smart Member Directory APTIKOM',
  'Gunakan token aktivasi: DEMO_ACTIVATE_TOKEN_2026',
  'FAILED',
  1,
  'SMTP relay belum dikonfigurasi pada environment lokal (simulasi retry queue)'
);";
$lines[] = "";
$lines[] = "COMMIT;";
$lines[] = "";

file_put_contents($outPath, implode("\n", $lines));

echo "Generated {$outPath} successfully!\n";
echo "Summary from Excel V2 + Real Campus Mapping:\n";
echo "  roles                : " . count($rolesData) . "\n";
echo "  cities               : " . count($allCitiesData) . "\n";
echo "  campuses             : " . count($realCampuses) . "\n";
echo "  study_programs       : " . count($realProdi) . "\n";
echo "  academic_positions   : " . count($academicData) . "\n";
echo "  structural_positions : " . count($structuralData) . "\n";
echo "  expertise_areas      : " . count($expertiseData) . "\n";
echo "  research_interests   : " . (count($researchData) + count($pkmData)) . " (RESEARCH=" . count($researchData) . ", PKM=" . count($pkmData) . ")\n";
echo "  demo user_accounts   : " . count($demoAccounts) . " (covering all 5 roles)\n";
