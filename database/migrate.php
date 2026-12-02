<?php
/**
 * CLI Database Migration & Seeder Runner
 * Usage:
 *   php database/migrate.php          # runs schema.sql + seed.sql
 *   php database/migrate.php --schema # runs schema.sql only
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$cfg = Database::config();
$dsnNoDb = sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']);

try {
    $pdo = new PDO($dsnNoDb, $cfg['username'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, "MySQL connection failed ({$cfg['host']}:{$cfg['port']}): " . $e->getMessage() . "\n");
    exit(1);
}

function executeSqlFile(PDO $pdo, string $filePath): void
{
    if (!is_file($filePath)) {
        throw new RuntimeException("SQL file not found: {$filePath}");
    }
    $sql = file_get_contents($filePath);
    if ($sql === false) {
        throw new RuntimeException("Unable to read SQL file: {$filePath}");
    }

    // Split statements safely outside quoted strings and line comments
    $statements = [];
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $inLineComment = false;
    $inBlockComment = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
            }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble) {
            if ($ch === '-' && $next === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($ch === "'" && !$inDouble) {
            $escaped = false;
            $j = $i - 1;
            while ($j >= 0 && $sql[$j] === '\\') {
                $escaped = !$escaped;
                $j--;
            }
            if (!$escaped) {
                $inSingle = !$inSingle;
            }
        } elseif ($ch === '"' && !$inSingle) {
            $escaped = false;
            $j = $i - 1;
            while ($j >= 0 && $sql[$j] === '\\') {
                $escaped = !$escaped;
                $j--;
            }
            if (!$escaped) {
                $inDouble = !$inDouble;
            }
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    foreach ($statements as $stmt) {
        $pdo->exec($stmt);
    }
}

$schemaOnly = in_array('--schema', $argv, true);

echo "Applying schema.sql...\n";
executeSqlFile($pdo, __DIR__ . '/schema.sql');
echo "Schema applied.\n";

if (!$schemaOnly) {
    echo "Applying seed.sql...\n";
    executeSqlFile($pdo, __DIR__ . '/seed.sql');
    echo "Seed applied.\n";
}

$pdo->exec("USE `{$cfg['dbname']}`");
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "\nVerification (" . count($tables) . " tables in `{$cfg['dbname']}`):\n";
foreach ($tables as $t) {
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    printf("  %-28s : %d rows\n", $t, $cnt);
}
