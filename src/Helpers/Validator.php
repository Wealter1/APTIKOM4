<?php
/**
 * Input & JSON Payload Whitelist Validator
 */

declare(strict_types=1);

final class Validator
{
    public static function isEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 180;
    }

    public static function isHttpUrl(?string $url): bool
    {
        if ($url === null || $url === '') {
            return true;
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false || mb_strlen($url) > 255) {
            return false;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    public static function isOrcidUrl(?string $url): bool
    {
        if ($url === null || $url === '') {
            return true;
        }
        return (bool)preg_match('#^https://orcid\.org/\d{4}-\d{4}-\d{4}-\d{3}[\dX]$#i', $url);
    }

    public static function isValidDate(?string $date): bool
    {
        if ($date === null || $date === '') {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    public static function isDateRangeValid(string $validFrom, ?string $validUntil): bool
    {
        if (!self::isValidDate($validFrom)) {
            return false;
        }
        if ($validUntil === null || $validUntil === '') {
            return true;
        }
        if (!self::isValidDate($validUntil)) {
            return false;
        }
        return $validUntil >= $validFrom;
    }

    public static function isStrongPassword(string $password): bool
    {
        if (strlen($password) < 8 || strlen($password) > 128) {
            return false;
        }
        return (bool)(preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password));
    }

    /**
     * Whitelist keys allowed inside profile_change_requests.change_payload per request_type.
     *
     * @throws InvalidArgumentException when unexpected keys or invalid types are detected
     */
    public static function sanitizeChangePayload(string $requestType, array $payload): array
    {
        $whitelists = [
            'AFFILIATION_CREATE' => [
                'campus_id', 'study_program_id', 'academic_position_id',
                'structural_position_id', 'valid_from', 'valid_until',
                'make_primary', 'notes',
            ],
            'AFFILIATION_UPDATE' => [
                'affiliation_id', 'campus_id', 'study_program_id', 'academic_position_id',
                'structural_position_id', 'valid_from', 'valid_until',
                'make_primary', 'notes',
            ],
            'ACADEMIC_POSITION_UPDATE' => [
                'affiliation_id', 'academic_position_id', 'structural_position_id',
                'valid_from', 'valid_until', 'notes',
            ],
            'PROFILE_SENSITIVE_UPDATE' => [
                'full_name', 'front_title', 'back_title', 'nidn_nuptk', 'email',
            ],
            'EXPERTISE_UPDATE' => [
                'expertise_id', 'action', 'notes',
            ],
            'INTEREST_UPDATE' => [
                'research_interest_id', 'action', 'notes',
            ],
        ];

        if (!isset($whitelists[$requestType])) {
            throw new InvalidArgumentException("Unsupported request_type: {$requestType}");
        }

        $allowed = array_flip($whitelists[$requestType]);
        $clean = [];
        foreach ($payload as $key => $value) {
            if (!isset($allowed[$key])) {
                throw new InvalidArgumentException("Disallowed payload field '{$key}' for {$requestType}");
            }
            $clean[$key] = is_string($value) ? trim($value) : $value;
        }

        return $clean;
    }
}
