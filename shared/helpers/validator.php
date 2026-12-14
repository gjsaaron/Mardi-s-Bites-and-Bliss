<?php
/**
 * Input validation, normalization, and secure upload validation helpers.
 */

if (!function_exists('normalizePhone')) {
    /**
     * Normalize Philippine mobile/phone numbers (e.g. +63917... -> 0917...).
     */
    function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '639') && strlen($digits) === 12) {
            return '0' . substr($digits, 2);
        }
        return $digits;
    }
}

if (!function_exists('validateRequiredString')) {
    /**
     * Validate a non-empty string field within max length.
     *
     * @param array<string, mixed> $data
     */
    function validateRequiredString(array $data, string $key, string $label, int $maxLen = 255): string
    {
        if (!isset($data[$key]) || is_array($data[$key])) {
            throw new InvalidArgumentException("{$label} is required.");
        }

        $value = trim((string) $data[$key]);
        if ($value === '') {
            throw new InvalidArgumentException("{$label} is required.");
        }

        if (mb_strlen($value) > $maxLen) {
            throw new InvalidArgumentException("{$label} must not exceed {$maxLen} characters.");
        }

        return $value;
    }
}

if (!function_exists('validateOptionalString')) {
    /**
     * Validate an optional string field, returning null when blank.
     *
     * @param array<string, mixed> $data
     */
    function validateOptionalString(array $data, string $key, int $maxLen = 1000): ?string
    {
        if (!isset($data[$key]) || is_array($data[$key])) {
            return null;
        }

        $value = trim((string) $data[$key]);
        if ($value === '') {
            return null;
        }

        if (mb_strlen($value) > $maxLen) {
            throw new InvalidArgumentException("{$key} must not exceed {$maxLen} characters.");
        }

        return $value;
    }
}

if (!function_exists('validateEmail')) {
    /**
     * Validate an email address.
     */
    function validateEmail(?string $email, bool $required = false): ?string
    {
        $trimmed = trim((string) $email);
        if ($trimmed === '') {
            if ($required) {
                throw new InvalidArgumentException('Email is required.');
            }
            return null;
        }

        if (!filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address format.');
        }

        return strtolower($trimmed);
    }
}

if (!function_exists('validateDate')) {
    /**
     * Validate a YYYY-MM-DD calendar date.
     */
    function validateDate(string $date, string $label = 'Date'): string
    {
        $trimmed = trim($date);
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);
        if (!$dt || $dt->format('Y-m-d') !== $trimmed) {
            throw new InvalidArgumentException("{$label} must be a valid YYYY-MM-DD date.");
        }
        return $trimmed;
    }
}

if (!function_exists('validateTime')) {
    /**
     * Validate an optional HH:MM or HH:MM:SS time string.
     */
    function validateTime(?string $time): ?string
    {
        $trimmed = trim((string) $time);
        if ($trimmed === '') {
            return null;
        }

        foreach (['H:i', 'H:i:s'] as $format) {
            $dt = DateTimeImmutable::createFromFormat($format, $trimmed);
            if ($dt && $dt->format($format) === $trimmed) {
                return $dt->format('H:i:s');
            }
        }

        throw new InvalidArgumentException('Event time must be a valid HH:MM time.');
    }
}

if (!function_exists('validatePositiveInt')) {
    /**
     * Validate an integer strictly greater than zero.
     */
    function validatePositiveInt(mixed $val, string $label): int
    {
        if (is_bool($val) || is_array($val) || filter_var($val, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException("{$label} must be a positive integer.");
        }

        $intVal = (int) $val;
        if ($intVal <= 0) {
            throw new InvalidArgumentException("{$label} must be greater than zero.");
        }

        return $intVal;
    }
}

if (!function_exists('validateNonNegativeNumber')) {
    /**
     * Validate a finite numeric value within [0, max].
     */
    function validateNonNegativeNumber(mixed $val, string $label, float $max = 99999999.99): float
    {
        if (is_bool($val) || is_array($val) || !is_numeric($val)) {
            throw new InvalidArgumentException("{$label} must be a valid number.");
        }

        $num = (float) $val;
        if (!is_finite($num) || $num < 0) {
            throw new InvalidArgumentException("{$label} must be a valid non-negative number.");
        }
        if ($num > $max) {
            throw new InvalidArgumentException("{$label} must not exceed " . number_format($max, 2) . '.');
        }

        return round($num, 2);
    }
}

if (!function_exists('validateEnum')) {
    /**
     * Validate that a value belongs to an allowed set of strings.
     *
     * @param array<int, string> $allowed
     */
    function validateEnum(mixed $val, array $allowed, string $label): string
    {
        $str = is_scalar($val) ? trim((string) $val) : '';
        if (!in_array($str, $allowed, true)) {
            throw new InvalidArgumentException("{$label} must be one of: " . implode(', ', $allowed) . '.');
        }
        return $str;
    }
}

if (!function_exists('validatePagination')) {
    /**
     * Extract and bound pagination limit and offset from query parameters.
     *
     * @param array<string, mixed> $query
     * @return array{limit:int, offset:int}
     */
    function validatePagination(array $query, int $defaultLimit = 20, int $maxLimit = 100): array
    {
        $limit = isset($query['limit']) && $query['limit'] !== ''
            ? (int) $query['limit']
            : $defaultLimit;
        $offset = isset($query['offset']) && $query['offset'] !== ''
            ? (int) $query['offset']
            : 0;

        if ($limit < 1) {
            $limit = $defaultLimit;
        }
        if ($limit > $maxLimit) {
            $limit = $maxLimit;
        }
        if ($offset < 0) {
            $offset = 0;
        }

        return [
            'limit'  => $limit,
            'offset' => $offset,
        ];
    }
}

if (!function_exists('validateReceiptUpload')) {
    /**
     * Validate an uploaded payment receipt image using finfo_file() and size limits.
     *
     * @param array<string, mixed> $file
     * @return array{tmp_name:string, mime:string, extension:string, size:int}
     */
    function validateReceiptUpload(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new InvalidArgumentException('Invalid file upload payload.');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new InvalidArgumentException('Receipt file exceeds the maximum allowed size of 5 MB.');
            case UPLOAD_ERR_NO_FILE:
                throw new InvalidArgumentException('Receipt image file is required.');
            default:
                throw new InvalidArgumentException('Failed to upload receipt file.');
        }

        $maxBytes = 5 * 1024 * 1024;
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidArgumentException('Receipt file must be between 1 byte and 5 MB.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            throw new InvalidArgumentException('Uploaded receipt file is missing.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!is_string($mime) || !array_key_exists($mime, $allowedMimes)) {
            throw new InvalidArgumentException('Receipt must be a valid JPEG, PNG, or WEBP image.');
        }

        return [
            'tmp_name'  => $tmpName,
            'mime'      => $mime,
            'extension' => $allowedMimes[$mime],
            'size'      => $size,
        ];
    }
}


if (!function_exists('validatePositiveIntRange')) {
    /**
     * Validate an integer within an inclusive [min, max] range.
     */
    function validatePositiveIntRange(mixed $val, string $label, int $min = 1, int $max = 500): int
    {
        if (is_bool($val) || is_array($val) || filter_var($val, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException("{$label} must be a whole number.");
        }

        $intVal = (int) $val;
        if ($intVal < $min || $intVal > $max) {
            throw new InvalidArgumentException("{$label} must be between {$min} and {$max}.");
        }

        return $intVal;
    }
}

if (!function_exists('validatePhone')) {
    /**
     * Normalize and validate a Philippine mobile number (canonical 09XXXXXXXXX).
     */
    function validatePhone(string $phoneRaw, string $label = 'Phone number'): string
    {
        $stripped = preg_replace('/[\s\-\(\)]+/', '', trim($phoneRaw)) ?? '';
        if (str_starts_with($stripped, '+')) {
            $stripped = substr($stripped, 1);
        }
        if ($stripped === '' || !ctype_digit($stripped)) {
            throw new InvalidArgumentException("{$label} must be a valid Philippine mobile number (e.g. 09171234567 or +639171234567).");
        }

        if (str_starts_with($stripped, '639') && strlen($stripped) === 12) {
            $normalized = '0' . substr($stripped, 2);
        } else {
            $normalized = $stripped;
        }

        if (!preg_match('/^09[0-9]{9}$/', $normalized)) {
            throw new InvalidArgumentException("{$label} must be a valid 11-digit Philippine mobile number starting with 09 (or +639).");
        }

        return $normalized;
    }
}
