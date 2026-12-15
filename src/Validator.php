<?php
/** NEW IN 2026 RESTORATION. Server-side input validation (browsers' HTML checks are only a convenience). */
declare(strict_types=1);

namespace DSquare;

final class Validator
{
    /** Positive integer from a request value, or null. */
    public static function positiveInt(mixed $value, int $max = PHP_INT_MAX): ?int
    {
        if (is_int($value)) {
            return $value >= 1 && $value <= $max ? $value : null;
        }
        if (!is_string($value) || !preg_match('/^\s*[1-9]\d{0,9}\s*$/', $value)) {
            return null;
        }
        $int = (int) trim($value);
        return $int <= $max ? $int : null;
    }

    /** Trimmed single-line text with control characters removed. */
    public static function text(mixed $value, int $maxLength): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        return mb_substr($value, 0, $maxLength);
    }

    /** Multi-line text: keeps line breaks, strips other control characters. */
    public static function multiline(mixed $value, int $maxLength): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $value) ?? '';
        return mb_substr(trim($value), 0, $maxLength);
    }

    /**
     * Validates the checkout form.
     *
     * @param array<string,mixed> $input  raw $_POST
     * @return array{data: array<string,string>, errors: array<string,string>}
     */
    public static function checkout(array $input, \DateTimeImmutable $today): array
    {
        $data = [
            'name'    => self::text($input['name'] ?? '', 255),
            'email'   => self::text($input['email'] ?? '', 255),
            'phone'   => self::text($input['phone'] ?? '', 32),
            'address' => self::text($input['address'] ?? '', 255),
            'date'    => self::text($input['date'] ?? '', 10),
            'notes'   => self::multiline($input['notes'] ?? '', 500),
        ];
        $errors = [];

        if (mb_strlen($data['name']) < 2) {
            $errors['name'] = 'Please enter your name.';
        } elseif (!preg_match("/^[\p{L}\p{M}' .-]+$/u", $data['name'])) {
            $errors['name'] = 'Names may contain letters, spaces, apostrophes, dots and hyphens.';
        }
        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $data['phone']) || preg_match_all('/\d/', $data['phone']) < 7) {
            $errors['phone'] = 'Please enter a phone number (7 to 15 digits).';
        }
        if (mb_strlen($data['address']) < 5) {
            $errors['address'] = 'Please enter a delivery address in Bhaktapur.';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['date']);
        $latest = $today->modify('+30 days');
        if ($date === false || $date->format('Y-m-d') !== $data['date']) {
            $errors['date'] = 'Please choose a delivery date.';
        } elseif ($date < $today->setTime(0, 0) || $date > $latest) {
            $errors['date'] = 'Delivery dates can be from today up to 30 days ahead.';
        }

        return ['data' => $data, 'errors' => $errors];
    }

    /**
     * Validates the review form.
     *
     * @param array<string,mixed> $input
     * @return array{data: array<string,string|int>, errors: array<string,string>}
     */
    public static function review(array $input): array
    {
        $data = [
            'name'     => self::text($input['name'] ?? '', 80),
            'location' => self::text($input['location'] ?? '', 80),
            'text'     => self::text($input['text'] ?? '', 500),
            'rating'   => self::positiveInt($input['rating'] ?? null, 5) ?? 0,
        ];
        $errors = [];
        if (mb_strlen($data['name']) < 2) {
            $errors['name'] = 'Please enter your name.';
        }
        if (mb_strlen($data['text']) < 3) {
            $errors['text'] = 'Please write a short review.';
        }
        if ($data['rating'] < 1) {
            $errors['rating'] = 'Please choose a rating from 1 to 5.';
        }
        return ['data' => $data, 'errors' => $errors];
    }
}
