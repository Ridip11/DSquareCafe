<?php
/** NEW IN 2026 RESTORATION. Synchronizer-token CSRF protection for every POST form. */
declare(strict_types=1);

namespace DSquare;

final class Csrf
{
    private const KEY = '_csrf_token';

    /** @param array<string,mixed> $session */
    public function __construct(private array &$session)
    {
    }

    public function token(): string
    {
        if (empty($this->session[self::KEY]) || !is_string($this->session[self::KEY])) {
            $this->session[self::KEY] = bin2hex(random_bytes(32));
        }
        return $this->session[self::KEY];
    }

    public function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($this->token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public function verify(mixed $submitted): bool
    {
        $expected = $this->session[self::KEY] ?? null;
        return is_string($expected) && $expected !== '' && is_string($submitted) && hash_equals($expected, $submitted);
    }

    /** New token, e.g. after login. */
    public function rotate(): void
    {
        $this->session[self::KEY] = bin2hex(random_bytes(32));
    }
}
