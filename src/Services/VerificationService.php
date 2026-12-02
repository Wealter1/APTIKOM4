<?php
/**
 * Profile Change Request Submission & Transactional Approval/Rejection Service
 *
 * Strict Guardrails:
 *   - Enforces payload column whitelist
 *   - Enforces SELECT ... FOR UPDATE locking on approval/rejection (prevents race condition)
 *   - Enforces Verifier Scope & RBAC
 *   - Applies official changes + updates request + inserts profile_audit_logs inside ONE transaction
 *   - Sends notifications asynchronously AFTER commit (failure never rolls back DB commit)
 */

declare(strict_types=1);

final class VerificationService
{
    public static function submitChangeRequest(
        PDO $pdo,
        int $memberId,
        int $submittedByUserId,
        string $requestType,
        array $rawPayload,
        ?array $uploadedAttachment = null
    ): int {
        $payload = Validator::sanitizeChangePayload($requestType, $rawPayload);
        $targetTable = null;
        $targetRecordId = null;
        $campusId = null;
        $oldPayload = null;

        if ($requestType === 'AFFILIATION_CREATE') {
            $targetTable = 'member_affiliations';
            $campusId = (int)($payload['campus_id'] ?? 0);
            $prodiId  = (int)($payload['study_program_id'] ?? 0);
            $acadId   = (int)($payload['academic_position_id'] ?? 0);
            $validFrom  = (string)($payload['valid_from'] ?? '');
            $validUntil = !empty($payload['valid_until']) ? (string)$payload['valid_until'] : null;

            if ($campusId <= 0 || $prodiId <= 0 || $acadId <= 0) {
                throw new InvalidArgumentException('Kampus, program studi, dan jabatan akademik wajib dipilih.');
            }
            if (!AffiliationModel::verifyProgramBelongsToCampus($pdo, $prodiId, $campusId)) {
                throw new InvalidArgumentException('Program studi tidak valid atau bukan milik kampus yang dipilih.');
            }
            if (!Validator::isDateRangeValid($validFrom, $validUntil)) {
                throw new InvalidArgumentException('Rentang tanggal berlaku afiliasi tidak valid (tanggal berakhir tidak boleh lebih awal dari tanggal mulai).');
            }
            $payload['campus_id'] = $campusId;
            $payload['study_program_id'] = $prodiId;
            $payload['academic_position_id'] = $acadId;
            $payload['structural_position_id'] = !empty($payload['structural_position_id']) ? (int)$payload['structural_position_id'] : null;
            $payload['valid_until'] = $validUntil;
            $payload['make_primary'] = !empty($payload['make_primary']) ? 1 : 0;
        } elseif ($requestType === 'AFFILIATION_UPDATE' || $requestType === 'ACADEMIC_POSITION_UPDATE') {
            $targetTable = 'member_affiliations';
            $affId = (int)($payload['affiliation_id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM member_affiliations WHERE id = ? AND member_id = ? LIMIT 1");
            $stmt->execute([$affId, $memberId]);
            $existing = $stmt->fetch();
            if (!$existing) {
                throw new RuntimeException('Afiliasi target tidak ditemukan atau bukan milik anggota ini.');
            }

            $targetRecordId = $affId;
            $campusId = !empty($payload['campus_id']) ? (int)$payload['campus_id'] : (int)$existing['campus_id'];
            $prodiId  = !empty($payload['study_program_id']) ? (int)$payload['study_program_id'] : (int)$existing['study_program_id'];

            if (!AffiliationModel::verifyProgramBelongsToCampus($pdo, $prodiId, $campusId)) {
                throw new InvalidArgumentException('Program studi tidak berasal dari kampus yang dipilih.');
            }

            $validFrom  = (string)($payload['valid_from'] ?? $existing['valid_from']);
            $validUntil = array_key_exists('valid_until', $payload)
                ? ($payload['valid_until'] !== '' && $payload['valid_until'] !== null ? (string)$payload['valid_until'] : null)
                : $existing['valid_until'];

            if (!Validator::isDateRangeValid($validFrom, $validUntil)) {
                throw new InvalidArgumentException('Rentang tanggal afiliasi tidak valid.');
            }

            $payload['affiliation_id'] = $affId;
            $payload['campus_id'] = $campusId;
            $payload['study_program_id'] = $prodiId;
            $payload['academic_position_id'] = !empty($payload['academic_position_id']) ? (int)$payload['academic_position_id'] : (int)$existing['academic_position_id'];
            if (array_key_exists('structural_position_id', $payload)) {
                $payload['structural_position_id'] = !empty($payload['structural_position_id']) ? (int)$payload['structural_position_id'] : null;
            }
            $payload['valid_from'] = $validFrom;
            $payload['valid_until'] = $validUntil;

            $oldPayload = [
                'campus_id'              => (int)$existing['campus_id'],
                'study_program_id'       => (int)$existing['study_program_id'],
                'academic_position_id'   => (int)$existing['academic_position_id'],
                'structural_position_id' => $existing['structural_position_id'] !== null ? (int)$existing['structural_position_id'] : null,
                'valid_from'             => $existing['valid_from'],
                'valid_until'            => $existing['valid_until'],
                'verification_status'    => $existing['verification_status'],
            ];
        } elseif ($requestType === 'PROFILE_SENSITIVE_UPDATE') {
            $targetTable = 'members';
            $targetRecordId = $memberId;
            $m = MemberModel::findById($pdo, $memberId);
            if (!$m) {
                throw new RuntimeException('Anggota tidak ditemukan.');
            }
            // Route to primary campus if exists so scoped verifiers can review
            $cStmt = $pdo->prepare(
                "SELECT campus_id FROM member_affiliations WHERE member_id = ? ORDER BY is_primary DESC, id DESC LIMIT 1"
            );
            $cStmt->execute([$memberId]);
            $cId = $cStmt->fetchColumn();
            $campusId = $cId ? (int)$cId : null;

            $oldPayload = [];
            foreach (array_keys($payload) as $k) {
                $oldPayload[$k] = $m[$k] ?? null;
            }
            if (isset($payload['email']) && !Validator::isEmail((string)$payload['email'])) {
                throw new InvalidArgumentException('Format email usulan tidak valid.');
            }
        } elseif ($requestType === 'EXPERTISE_UPDATE') {
            $targetTable = 'member_expertise';
            $expId = (int)($payload['expertise_id'] ?? 0);
            if ($expId <= 0) {
                throw new InvalidArgumentException('Bidang keahlian wajib dipilih.');
            }
            $cStmt = $pdo->prepare("SELECT campus_id FROM member_affiliations WHERE member_id = ? ORDER BY is_primary DESC, id DESC LIMIT 1");
            $cStmt->execute([$memberId]);
            $cId = $cStmt->fetchColumn();
            $campusId = $cId ? (int)$cId : null;
        } elseif ($requestType === 'INTEREST_UPDATE') {
            $targetTable = 'member_research_interests';
            $intId = (int)($payload['research_interest_id'] ?? 0);
            if ($intId <= 0) {
                throw new InvalidArgumentException('Topik minat penelitian/PkM wajib dipilih.');
            }
            $cStmt = $pdo->prepare("SELECT campus_id FROM member_affiliations WHERE member_id = ? ORDER BY is_primary DESC, id DESC LIMIT 1");
            $cStmt->execute([$memberId]);
            $cId = $cStmt->fetchColumn();
            $campusId = $cId ? (int)$cId : null;
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO profile_change_requests
                 (member_id, submitted_by, request_type, target_table, target_record_id, campus_id, old_payload, change_payload, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')"
            );
            $stmt->execute([
                $memberId,
                $submittedByUserId,
                $requestType,
                $targetTable,
                $targetRecordId,
                $campusId,
                $oldPayload !== null ? json_encode($oldPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $requestId = (int)$pdo->lastInsertId();

            if ($uploadedAttachment !== null) {
                $att = $pdo->prepare(
                    "INSERT INTO change_request_attachments
                     (change_request_id, original_filename, stored_filename, storage_path, mime_type, file_size, checksum_sha256, uploaded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $att->execute([
                    $requestId,
                    $uploadedAttachment['original_filename'],
                    $uploadedAttachment['stored_filename'],
                    $uploadedAttachment['storage_path'],
                    $uploadedAttachment['mime_type'],
                    $uploadedAttachment['file_size'],
                    $uploadedAttachment['checksum_sha256'],
                    $submittedByUserId,
                ]);
            }

            AuditLogModel::record($pdo, [
                'member_id'         => $memberId,
                'actor_user_id'     => $submittedByUserId,
                'action'            => 'CHANGE_REQUEST_SUBMITTED',
                'entity_type'       => 'profile_change_requests',
                'entity_id'         => $requestId,
                'change_request_id' => $requestId,
                'after_data'        => ['request_type' => $requestType, 'change_payload' => $payload],
            ]);

            $pdo->commit();
            return $requestId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Transactional Approval with Row-Level Locking (SELECT ... FOR UPDATE).
     */
    public static function approveRequest(
        PDO $pdo,
        int $requestId,
        array $reviewerUser,
        string $reviewNote = '',
        bool $simulateNotifFailure = false
    ): array {
        if (!in_array($reviewerUser['role_code'], ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)) {
            throw new RuntimeException('Hanya Verifikator atau Admin APTIKOM yang berwenang menyetujui pengajuan.');
        }

        $reviewerId = (int)$reviewerUser['id'];
        $recipientEmail = null;
        $memberId = null;

        $pdo->beginTransaction();
        try {
            // Lock change request row exclusively
            $lockStmt = $pdo->prepare("SELECT * FROM profile_change_requests WHERE id = ? FOR UPDATE");
            $lockStmt->execute([$requestId]);
            $req = $lockStmt->fetch();

            if (!$req) {
                throw new RuntimeException('Pengajuan perubahan tidak ditemukan.');
            }
            if ($req['status'] !== 'PENDING') {
                throw new RuntimeException('Konflik status: pengajuan sudah diproses (' . $req['status'] . ').');
            }

            $campusId = $req['campus_id'] !== null ? (int)$req['campus_id'] : null;
            if ($reviewerUser['role_code'] === 'VERIFIER' && !ScopeMiddleware::canAccessCampus($pdo, $reviewerUser, $campusId)) {
                throw new RuntimeException('Akses ditolak: pengajuan berada di luar wilayah/kampus tugas verifikator.');
            }

            $memberId = (int)$req['member_id'];
            $payload = json_decode((string)$req['change_payload'], true) ?: [];
            $oldPayload = $req['old_payload'] ? (json_decode((string)$req['old_payload'], true) ?: []) : null;

            // Load attachment path if present
            $attStmt = $pdo->prepare("SELECT storage_path FROM change_request_attachments WHERE change_request_id = ? ORDER BY id DESC LIMIT 1");
            $attStmt->execute([$requestId]);
            $evidencePath = $attStmt->fetchColumn() ?: null;

            $appliedEntityId = $req['target_record_id'] !== null ? (int)$req['target_record_id'] : null;
            $today = date('Y-m-d');

            switch ($req['request_type']) {
                case 'AFFILIATION_CREATE':
                    $makePrimary = !empty($payload['make_primary'])
                        && (string)$payload['valid_from'] <= $today
                        && ($payload['valid_until'] === null || (string)$payload['valid_until'] >= $today);

                    if ($makePrimary) {
                        $pdo->prepare("SELECT id FROM member_affiliations WHERE member_id = ? FOR UPDATE")->execute([$memberId]);
                        $pdo->prepare("UPDATE member_affiliations SET is_primary = 0 WHERE member_id = ? AND is_primary = 1")->execute([$memberId]);
                    }

                    $ins = $pdo->prepare(
                        "INSERT INTO member_affiliations
                         (member_id, campus_id, study_program_id, academic_position_id, structural_position_id,
                          is_primary, verification_status, valid_from, valid_until, evidence_file_path, verified_by, verified_at, notes)
                         VALUES (?, ?, ?, ?, ?, ?, 'VERIFIED', ?, ?, ?, ?, NOW(), ?)"
                    );
                    $ins->execute([
                        $memberId,
                        (int)$payload['campus_id'],
                        (int)$payload['study_program_id'],
                        (int)$payload['academic_position_id'],
                        $payload['structural_position_id'] ?? null,
                        $makePrimary ? 1 : 0,
                        $payload['valid_from'],
                        $payload['valid_until'] ?? null,
                        $evidencePath,
                        $reviewerId,
                        $payload['notes'] ?? null,
                    ]);
                    $appliedEntityId = (int)$pdo->lastInsertId();
                    break;

                case 'AFFILIATION_UPDATE':
                case 'ACADEMIC_POSITION_UPDATE':
                    $affId = (int)($payload['affiliation_id'] ?? $req['target_record_id'] ?? 0);
                    $affLock = $pdo->prepare("SELECT * FROM member_affiliations WHERE id = ? AND member_id = ? FOR UPDATE");
                    $affLock->execute([$affId, $memberId]);
                    $aff = $affLock->fetch();
                    if (!$aff) {
                        throw new RuntimeException('Data afiliasi target tidak ditemukan.');
                    }

                    $newCampus = (int)($payload['campus_id'] ?? $aff['campus_id']);
                    $newProdi  = (int)($payload['study_program_id'] ?? $aff['study_program_id']);
                    $newAcad   = (int)($payload['academic_position_id'] ?? $aff['academic_position_id']);
                    $newStruct = array_key_exists('structural_position_id', $payload)
                        ? ($payload['structural_position_id'] !== null ? (int)$payload['structural_position_id'] : null)
                        : ($aff['structural_position_id'] !== null ? (int)$aff['structural_position_id'] : null);
                    $newFrom   = (string)($payload['valid_from'] ?? $aff['valid_from']);
                    $newUntil  = array_key_exists('valid_until', $payload) ? $payload['valid_until'] : $aff['valid_until'];
                    $newNotes  = $payload['notes'] ?? $aff['notes'];
                    $newEvid   = $evidencePath ?? $aff['evidence_file_path'];

                    $makePrimary = !empty($payload['make_primary'])
                        && $newFrom <= $today
                        && ($newUntil === null || (string)$newUntil >= $today);

                    if ($makePrimary && (int)$aff['is_primary'] !== 1) {
                        $pdo->prepare("SELECT id FROM member_affiliations WHERE member_id = ? FOR UPDATE")->execute([$memberId]);
                        $pdo->prepare("UPDATE member_affiliations SET is_primary = 0 WHERE member_id = ? AND is_primary = 1")->execute([$memberId]);
                    }

                    $upd = $pdo->prepare(
                        "UPDATE member_affiliations
                         SET campus_id = ?, study_program_id = ?, academic_position_id = ?, structural_position_id = ?,
                             is_primary = ?, verification_status = 'VERIFIED', valid_from = ?, valid_until = ?,
                             evidence_file_path = ?, verified_by = ?, verified_at = NOW(), notes = ?
                         WHERE id = ? AND member_id = ?"
                    );
                    $upd->execute([
                        $newCampus, $newProdi, $newAcad, $newStruct,
                        $makePrimary ? 1 : (int)$aff['is_primary'],
                        $newFrom, $newUntil, $newEvid, $reviewerId, $newNotes, $affId, $memberId
                    ]);
                    $appliedEntityId = $affId;
                    break;

                case 'PROFILE_SENSITIVE_UPDATE':
                    $mLock = $pdo->prepare("SELECT * FROM members WHERE id = ? FOR UPDATE");
                    $mLock->execute([$memberId]);
                    $mRow = $mLock->fetch();
                    if (!$mRow) {
                        throw new RuntimeException('Data anggota tidak ditemukan.');
                    }
                    $allowedCols = ['full_name', 'front_title', 'back_title', 'nidn_nuptk', 'email'];
                    $sets = [];
                    $vals = [];
                    foreach ($allowedCols as $col) {
                        if (array_key_exists($col, $payload)) {
                            $sets[] = "{$col} = ?";
                            $vals[] = $payload[$col] !== '' ? $payload[$col] : null;
                        }
                    }
                    if ($sets) {
                        $vals[] = $memberId;
                        $pdo->prepare("UPDATE members SET " . implode(', ', $sets) . " WHERE id = ?")->execute($vals);
                        if (!empty($payload['email'])) {
                            $pdo->prepare("UPDATE user_accounts SET email = ? WHERE member_id = ?")->execute([strtolower((string)$payload['email']), $memberId]);
                        }
                    }
                    $appliedEntityId = $memberId;
                    break;

                case 'EXPERTISE_UPDATE':
                    $expId = (int)$payload['expertise_id'];
                    $chk = $pdo->prepare("SELECT id FROM member_expertise WHERE member_id = ? AND expertise_id = ? FOR UPDATE");
                    $chk->execute([$memberId, $expId]);
                    if ($exId = $chk->fetchColumn()) {
                        $pdo->prepare("UPDATE member_expertise SET declaration_status = 'VERIFIED', verified_by = ?, verified_at = NOW() WHERE id = ?")
                            ->execute([$reviewerId, (int)$exId]);
                        $appliedEntityId = (int)$exId;
                    } else {
                        $pdo->prepare("INSERT INTO member_expertise (member_id, expertise_id, declaration_status, verified_by, verified_at) VALUES (?, ?, 'VERIFIED', ?, NOW())")
                            ->execute([$memberId, $expId, $reviewerId]);
                        $appliedEntityId = (int)$pdo->lastInsertId();
                    }
                    break;

                case 'INTEREST_UPDATE':
                    $intId = (int)$payload['research_interest_id'];
                    $chk = $pdo->prepare("SELECT id FROM member_research_interests WHERE member_id = ? AND research_interest_id = ? FOR UPDATE");
                    $chk->execute([$memberId, $intId]);
                    if ($miId = $chk->fetchColumn()) {
                        $pdo->prepare("UPDATE member_research_interests SET declaration_status = 'VERIFIED', verified_by = ?, verified_at = NOW() WHERE id = ?")
                            ->execute([$reviewerId, (int)$miId]);
                        $appliedEntityId = (int)$miId;
                    } else {
                        $pdo->prepare("INSERT INTO member_research_interests (member_id, research_interest_id, declaration_status, verified_by, verified_at) VALUES (?, ?, 'VERIFIED', ?, NOW())")
                            ->execute([$memberId, $intId, $reviewerId]);
                        $appliedEntityId = (int)$pdo->lastInsertId();
                    }
                    break;

                default:
                    throw new RuntimeException('Tipe pengajuan tidak didukung: ' . $req['request_type']);
            }

            // Update request status -> APPROVED
            $pdo->prepare(
                "UPDATE profile_change_requests
                 SET status = 'APPROVED', reviewed_by = ?, reviewed_at = NOW(), review_note = ?, target_record_id = COALESCE(target_record_id, ?)
                 WHERE id = ?"
            )->execute([$reviewerId, trim($reviewNote) !== '' ? trim($reviewNote) : 'Disetujui oleh verifikator.', $appliedEntityId, $requestId]);

            // Record append-only audit log inside SAME transaction
            AuditLogModel::record($pdo, [
                'member_id'         => $memberId,
                'actor_user_id'     => $reviewerId,
                'action'            => 'CHANGE_REQUEST_APPROVED',
                'entity_type'       => (string)($req['target_table'] ?: 'profile_change_requests'),
                'entity_id'         => $appliedEntityId ?? $requestId,
                'change_request_id' => $requestId,
                'before_data'       => $oldPayload,
                'after_data'        => $payload,
            ]);

            $emStmt = $pdo->prepare("SELECT email, (SELECT id FROM user_accounts WHERE member_id = members.id LIMIT 1) AS ua_id FROM members WHERE id = ? LIMIT 1");
            $emStmt->execute([$memberId]);
            $mInfo = $emStmt->fetch();
            $recipientEmail = $mInfo['email'] ?? null;
            $recipientUaId  = isset($mInfo['ua_id']) ? (int)$mInfo['ua_id'] : null;

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Async post-commit notification (never rolls back committed change)
        $notifSent = true;
        if ($recipientEmail !== null) {
            try {
                NotificationModel::enqueueAndSend(
                    $pdo,
                    $recipientUaId,
                    $recipientEmail,
                    'Pengajuan Perubahan Profil Disetujui',
                    "Pengajuan #{$requestId} ({$req['request_type']}) telah disetujui. Catatan: " . ($reviewNote ?: '-'),
                    $simulateNotifFailure
                );
            } catch (Throwable $ignored) {
                $notifSent = false;
            }
        }

        return [
            'request_id'        => $requestId,
            'status'            => 'APPROVED',
            'applied_entity_id' => $appliedEntityId,
            'notification_ok'   => $notifSent,
        ];
    }

    /**
     * Transactional Rejection (official tables stay untouched; review_note is mandatory).
     */
    public static function rejectRequest(
        PDO $pdo,
        int $requestId,
        array $reviewerUser,
        string $reviewNote,
        bool $simulateNotifFailure = false
    ): array {
        if (!in_array($reviewerUser['role_code'], ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)) {
            throw new RuntimeException('Hanya Verifikator atau Admin APTIKOM yang berwenang menolak pengajuan.');
        }

        $reviewNote = trim($reviewNote);
        if ($reviewNote === '') {
            throw new InvalidArgumentException('Catatan alasan penolakan (review_note) wajib diisi.');
        }

        $reviewerId = (int)$reviewerUser['id'];
        $recipientEmail = null;
        $recipientUaId = null;

        $pdo->beginTransaction();
        try {
            $lockStmt = $pdo->prepare("SELECT * FROM profile_change_requests WHERE id = ? FOR UPDATE");
            $lockStmt->execute([$requestId]);
            $req = $lockStmt->fetch();

            if (!$req) {
                throw new RuntimeException('Pengajuan perubahan tidak ditemukan.');
            }
            if ($req['status'] !== 'PENDING') {
                throw new RuntimeException('Konflik status: pengajuan sudah diproses (' . $req['status'] . ').');
            }

            $campusId = $req['campus_id'] !== null ? (int)$req['campus_id'] : null;
            if ($reviewerUser['role_code'] === 'VERIFIER' && !ScopeMiddleware::canAccessCampus($pdo, $reviewerUser, $campusId)) {
                throw new RuntimeException('Akses ditolak: pengajuan berada di luar wilayah/kampus tugas verifikator.');
            }

            $pdo->prepare(
                "UPDATE profile_change_requests
                 SET status = 'REJECTED', reviewed_by = ?, reviewed_at = NOW(), review_note = ?
                 WHERE id = ?"
            )->execute([$reviewerId, $reviewNote, $requestId]);

            AuditLogModel::record($pdo, [
                'member_id'         => (int)$req['member_id'],
                'actor_user_id'     => $reviewerId,
                'action'            => 'CHANGE_REQUEST_REJECTED',
                'entity_type'       => 'profile_change_requests',
                'entity_id'         => $requestId,
                'change_request_id' => $requestId,
                'before_data'       => ['status' => 'PENDING'],
                'after_data'        => ['status' => 'REJECTED', 'review_note' => $reviewNote],
            ]);

            $emStmt = $pdo->prepare("SELECT email, (SELECT id FROM user_accounts WHERE member_id = members.id LIMIT 1) AS ua_id FROM members WHERE id = ? LIMIT 1");
            $emStmt->execute([(int)$req['member_id']]);
            $mInfo = $emStmt->fetch();
            $recipientEmail = $mInfo['email'] ?? null;
            $recipientUaId  = isset($mInfo['ua_id']) ? (int)$mInfo['ua_id'] : null;

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        if ($recipientEmail !== null) {
            try {
                NotificationModel::enqueueAndSend(
                    $pdo,
                    $recipientUaId,
                    $recipientEmail,
                    'Pengajuan Perubahan Profil Ditolak',
                    "Pengajuan #{$requestId} ({$req['request_type']}) ditolak. Alasan: {$reviewNote}",
                    $simulateNotifFailure
                );
            } catch (Throwable $ignored) {
            }
        }

        return [
            'request_id' => $requestId,
            'status'     => 'REJECTED',
            'review_note'=> $reviewNote,
        ];
    }
}
