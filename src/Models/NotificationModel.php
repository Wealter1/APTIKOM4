<?php
/**
 * Async Notification & Retry Queue Model
 * Note: Delivery failure is recorded in notification_logs and NEVER rolls back committed data.
 */

declare(strict_types=1);

final class NotificationModel
{
    public static function enqueueAndSend(
        PDO $pdo,
        ?int $userAccountId,
        string $recipientEmail,
        string $subject,
        string $body,
        bool $simulateSmtpUnavailable = false
    ): int {
        $stmt = $pdo->prepare(
            "INSERT INTO notification_logs (user_account_id, recipient_email, subject, body, status, attempts)
             VALUES (?, ?, ?, ?, 'PENDING', 0)"
        );
        $stmt->execute([$userAccountId, $recipientEmail, $subject, $body]);
        $logId = (int)$pdo->lastInsertId();

        self::attemptDispatch($pdo, $logId, $recipientEmail, $subject, $body, $simulateSmtpUnavailable);
        return $logId;
    }

    public static function attemptDispatch(
        PDO $pdo,
        int $logId,
        string $recipientEmail,
        string $subject,
        string $body,
        bool $simulateFailure = false
    ): bool {
        try {
            if ($simulateFailure) {
                throw new RuntimeException('Simulasi gagal kirim email (SMTP tidak terjangkau).');
            }

            // Local environments without SMTP relay record a structured mail log and mark SENT in local mode,
            // or mark FAILED if SMTP_HOST is configured and unreachable.
            $smtpHost = getenv('SMTP_HOST') ?: '';
            if ($smtpHost !== '') {
                $sent = @mail($recipientEmail, $subject, $body, 'From: noreply@aptikom.example');
                if (!$sent) {
                    throw new RuntimeException('Fungsi mail() gagal mengirim ke ' . $recipientEmail);
                }
            } else {
                $logDir = dirname(__DIR__, 2) . '/storage/logs';
                if (!is_dir($logDir)) {
                    mkdir($logDir, 0750, true);
                }
                $line = sprintf("[%s] TO=%s | SUBJECT=%s | BODY=%s\n", date('c'), $recipientEmail, $subject, str_replace("\n", ' ', $body));
                file_put_contents($logDir . '/mail_outbox.log', $line, FILE_APPEND | LOCK_EX);
            }

            $upd = $pdo->prepare(
                "UPDATE notification_logs
                 SET status = 'SENT', attempts = attempts + 1, last_error = NULL, sent_at = NOW()
                 WHERE id = ?"
            );
            $upd->execute([$logId]);
            return true;
        } catch (Throwable $e) {
            $upd = $pdo->prepare(
                "UPDATE notification_logs
                 SET status = 'FAILED', attempts = attempts + 1, last_error = ?
                 WHERE id = ?"
            );
            $upd->execute([substr($e->getMessage(), 0, 500), $logId]);
            return false;
        }
    }

    public static function retry(PDO $pdo, int $logId): bool
    {
        $stmt = $pdo->prepare("SELECT * FROM notification_logs WHERE id = ? LIMIT 1");
        $stmt->execute([$logId]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }
        return self::attemptDispatch(
            $pdo,
            (int)$row['id'],
            (string)$row['recipient_email'],
            (string)$row['subject'],
            (string)$row['body'],
            false
        );
    }

    public static function listByStatus(PDO $pdo, ?string $status = null, int $limit = 50): array
    {
        if ($status !== null && $status !== '') {
            $stmt = $pdo->prepare(
                "SELECT nl.*, ua.role_code
                 FROM notification_logs nl
                 LEFT JOIN user_accounts ua ON ua.id = nl.user_account_id
                 WHERE nl.status = ?
                 ORDER BY nl.created_at DESC
                 LIMIT ?"
            );
            $stmt->bindValue(1, $status);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $stmt = $pdo->prepare(
            "SELECT nl.*, ua.role_code
             FROM notification_logs nl
             LEFT JOIN user_accounts ua ON ua.id = nl.user_account_id
             ORDER BY nl.created_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
