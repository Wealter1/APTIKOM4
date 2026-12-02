<?php
/**
 * Master Data Model (Strictly NO hard delete - uses is_active soft-toggle)
 */

declare(strict_types=1);

final class MasterDataModel
{
    public const ALLOWED_TABLES = [
        'cities',
        'campuses',
        'study_programs',
        'academic_positions',
        'structural_positions',
        'expertise_areas',
        'research_interests',
        'roles',
    ];

    public static function getCatalogs(PDO $pdo, bool $activeOnly = true): array
    {
        $cond = $activeOnly ? 'WHERE is_active = 1' : '';
        $condAlias = static fn(string $alias): string => $activeOnly ? "WHERE {$alias}.is_active = 1" : '';

        return [
            'cities' => $pdo->query("SELECT * FROM cities {$cond} ORDER BY province_name, city_type, name")->fetchAll(),
            'campuses' => $pdo->query(
                "SELECT c.*, ct.city_type, ct.name AS city_name, ct.province_name
                 FROM campuses c
                 JOIN cities ct ON ct.id = c.city_id
                 {$condAlias('c')}
                 ORDER BY c.name ASC"
            )->fetchAll(),
            'study_programs' => $pdo->query(
                "SELECT sp.*, c.name AS campus_name, c.institution_code
                 FROM study_programs sp
                 JOIN campuses c ON c.id = sp.campus_id
                 {$condAlias('sp')}
                 ORDER BY c.name ASC, sp.degree_level ASC, sp.name ASC"
            )->fetchAll(),
            'academic_positions' => $pdo->query(
                "SELECT * FROM academic_positions {$cond} ORDER BY sort_order ASC, name ASC"
            )->fetchAll(),
            'structural_positions' => $pdo->query(
                "SELECT * FROM structural_positions {$cond} ORDER BY name ASC"
            )->fetchAll(),
            'expertise_areas' => $pdo->query(
                "SELECT ea.*, p.name AS parent_name
                 FROM expertise_areas ea
                 LEFT JOIN expertise_areas p ON p.id = ea.parent_id
                 {$condAlias('ea')}
                 ORDER BY ea.name ASC"
            )->fetchAll(),
            'research_topics' => $pdo->query(
                "SELECT ri.*, p.name AS parent_name
                 FROM research_interests ri
                 LEFT JOIN research_interests p ON p.id = ri.parent_id
                 WHERE ri.interest_type = 'RESEARCH'" . ($activeOnly ? ' AND ri.is_active = 1' : '') . "
                 ORDER BY ri.name ASC"
            )->fetchAll(),
            'pkm_topics' => $pdo->query(
                "SELECT ri.*, p.name AS parent_name
                 FROM research_interests ri
                 LEFT JOIN research_interests p ON p.id = ri.parent_id
                 WHERE ri.interest_type = 'PKM'" . ($activeOnly ? ' AND ri.is_active = 1' : '') . "
                 ORDER BY ri.name ASC"
            )->fetchAll(),
            'roles' => $pdo->query("SELECT * FROM roles {$cond} ORDER BY id ASC")->fetchAll(),
        ];
    }

    public static function getStudyProgramsByCampus(PDO $pdo, int $campusId, bool $activeOnly = true): array
    {
        $sql = "SELECT id, campus_id, program_code, degree_level, name, is_active
                FROM study_programs
                WHERE campus_id = ?";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY degree_level ASC, name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$campusId]);
        return $stmt->fetchAll();
    }

    public static function createCity(PDO $pdo, array $data, int $actorUserId): int
    {
        $prov = trim((string)($data['province_name'] ?? ''));
        $type = strtoupper(trim((string)($data['city_type'] ?? '')));
        $name = trim((string)($data['name'] ?? ''));
        if ($prov === '' || $name === '' || !in_array($type, ['KABUPATEN', 'KOTA'], true)) {
            throw new InvalidArgumentException('Data wilayah (provinsi, tipe KABUPATEN/KOTA, nama) wajib diisi.');
        }

        $stmt = $pdo->prepare("INSERT INTO cities (province_name, city_type, name, is_active) VALUES (?, ?, ?, 1)");
        $stmt->execute([$prov, $type, $name]);
        $id = (int)$pdo->lastInsertId();
        AuditLogModel::record($pdo, [
            'actor_user_id' => $actorUserId, 'action' => 'MASTER_CITY_CREATED',
            'entity_type' => 'cities', 'entity_id' => $id, 'after_data' => compact('prov', 'type', 'name'),
        ]);
        return $id;
    }

    public static function createCampus(PDO $pdo, array $data, int $actorUserId): int
    {
        $code = strtoupper(trim((string)($data['institution_code'] ?? '')));
        $name = trim((string)($data['name'] ?? ''));
        $acronym = trim((string)($data['acronym'] ?? ''));
        $type = strtoupper(trim((string)($data['institution_type'] ?? 'PTS')));
        $cityId = (int)($data['city_id'] ?? 0);
        if ($code === '' || $name === '' || $cityId <= 0) {
            throw new InvalidArgumentException('Kode kampus, nama kampus, dan wilayah wajib diisi.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO campuses (institution_code, name, acronym, institution_type, city_id, is_active)
             VALUES (?, ?, ?, ?, ?, 1)"
        );
        $stmt->execute([$code, $name, $acronym !== '' ? $acronym : null, $type, $cityId]);
        $id = (int)$pdo->lastInsertId();
        AuditLogModel::record($pdo, [
            'actor_user_id' => $actorUserId, 'action' => 'MASTER_CAMPUS_CREATED',
            'entity_type' => 'campuses', 'entity_id' => $id, 'after_data' => compact('code', 'name', 'cityId'),
        ]);
        return $id;
    }

    public static function createStudyProgram(PDO $pdo, array $data, int $actorUserId): int
    {
        $campusId = (int)($data['campus_id'] ?? 0);
        $code = strtoupper(trim((string)($data['program_code'] ?? '')));
        $degree = strtoupper(trim((string)($data['degree_level'] ?? 'S1')));
        $name = trim((string)($data['name'] ?? ''));
        if ($campusId <= 0 || $code === '' || $name === '') {
            throw new InvalidArgumentException('Kampus, kode prodi, jenjang, dan nama prodi wajib diisi.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO study_programs (campus_id, program_code, degree_level, name, is_active)
             VALUES (?, ?, ?, ?, 1)"
        );
        $stmt->execute([$campusId, $code, $degree, $name]);
        $id = (int)$pdo->lastInsertId();
        AuditLogModel::record($pdo, [
            'actor_user_id' => $actorUserId, 'action' => 'MASTER_PROGRAM_CREATED',
            'entity_type' => 'study_programs', 'entity_id' => $id, 'after_data' => compact('campusId', 'code', 'degree', 'name'),
        ]);
        return $id;
    }

    public static function createPosition(PDO $pdo, string $table, array $data, int $actorUserId): int
    {
        if (!in_array($table, ['academic_positions', 'structural_positions'], true)) {
            throw new InvalidArgumentException('Tabel jabatan tidak valid.');
        }
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $name = trim((string)($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new InvalidArgumentException('Kode dan nama jabatan wajib diisi.');
        }

        if ($table === 'academic_positions') {
            $sort = (int)($data['sort_order'] ?? 0);
            $stmt = $pdo->prepare("INSERT INTO academic_positions (code, name, sort_order, is_active) VALUES (?, ?, ?, 1)");
            $stmt->execute([$code, $name, $sort]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO structural_positions (code, name, is_active) VALUES (?, ?, 1)");
            $stmt->execute([$code, $name]);
        }
        $id = (int)$pdo->lastInsertId();
        AuditLogModel::record($pdo, [
            'actor_user_id' => $actorUserId, 'action' => 'MASTER_POSITION_CREATED',
            'entity_type' => $table, 'entity_id' => $id, 'after_data' => compact('code', 'name'),
        ]);
        return $id;
    }

    public static function createTaxonomy(PDO $pdo, string $kind, array $data, int $actorUserId): int
    {
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $name = trim((string)($data['name'] ?? ''));
        $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
        if ($code === '' || $name === '') {
            throw new InvalidArgumentException('Kode dan nama katalog wajib diisi.');
        }

        if ($kind === 'EXPERTISE') {
            $stmt = $pdo->prepare("INSERT INTO expertise_areas (code, name, parent_id, is_active) VALUES (?, ?, ?, 1)");
            $stmt->execute([$code, $name, $parentId]);
            $table = 'expertise_areas';
        } elseif (in_array($kind, ['RESEARCH', 'PKM'], true)) {
            $stmt = $pdo->prepare(
                "INSERT INTO research_interests (interest_type, code, name, parent_id, is_active) VALUES (?, ?, ?, ?, 1)"
            );
            $stmt->execute([$kind, $code, $name, $parentId]);
            $table = 'research_interests';
        } else {
            throw new InvalidArgumentException('Jenis taksonomi tidak valid.');
        }

        $id = (int)$pdo->lastInsertId();
        AuditLogModel::record($pdo, [
            'actor_user_id' => $actorUserId, 'action' => 'MASTER_TAXONOMY_CREATED',
            'entity_type' => $table, 'entity_id' => $id, 'after_data' => compact('kind', 'code', 'name', 'parentId'),
        ]);
        return $id;
    }

    /**
     * Soft-toggle is_active instead of hard-deleting master records (BR-09).
     */
    public static function toggleActive(PDO $pdo, string $table, int $id, bool $isActive, int $actorUserId): void
    {
        if (!in_array($table, self::ALLOWED_TABLES, true)) {
            throw new InvalidArgumentException('Tabel master tidak dikenali.');
        }

        $stmt = $pdo->prepare("SELECT id, is_active FROM {$table} WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $before = $stmt->fetch();
        if (!$before) {
            throw new RuntimeException('Data master tidak ditemukan.');
        }

        $newVal = $isActive ? 1 : 0;
        $pdo->prepare("UPDATE {$table} SET is_active = ? WHERE id = ?")->execute([$newVal, $id]);

        AuditLogModel::record($pdo, [
            'actor_user_id' => $actorUserId,
            'action'        => 'MASTER_STATUS_TOGGLED',
            'entity_type'   => $table,
            'entity_id'     => $id,
            'before_data'   => ['is_active' => (int)$before['is_active']],
            'after_data'    => ['is_active' => $newVal],
        ]);
    }
}
