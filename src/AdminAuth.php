<?php
/**
 * NEW IN 2026 RESTORATION. Staff authentication and authorization.
 *
 *  - passwords stored with password_hash() (bcrypt/argon, rehashed on login)
 *  - login rate limiting: 5 failures per IP or per username in 15 minutes
 *  - session id regenerated on login; idle timeout 30 min, absolute 8 h
 *  - the account is re-read on every request, so deactivation and role
 *    changes take effect immediately
 *  - role-based permissions (MANAGER, STAFF)
 */
declare(strict_types=1);

namespace DSquare;

final class AdminAuth
{
    public const MAX_ATTEMPTS = 5;
    public const ATTEMPT_WINDOW = 900;      // 15 minutes
    public const IDLE_TIMEOUT = 1800;       // 30 minutes
    public const ABSOLUTE_TIMEOUT = 28800;  // 8 hours

    public const PERMISSIONS = [
        'orders.view'      => ['MANAGER', 'STAFF'],
        'orders.update'    => ['MANAGER', 'STAFF'],
        'orders.cancel'    => ['MANAGER'],
        'reviews.moderate' => ['MANAGER'],
    ];

    private const KEY = 'admin';
    /** Hash of a random throw-away string, used to keep timing equal for unknown users. */
    private const DUMMY_HASH = '$2y$10$VMyMOAQWxWbeVWBjZ6MWoubKzIBrfMIF/cpLWZ8WbzoqUdyxRWeHe';

    /** @var callable():void */
    private $regenerate;
    /** @var callable():int */
    private $clock;

    /** @param array<string,mixed> $session */
    public function __construct(
        private DBController $db,
        private array &$session,
        ?callable $regenerateSessionId = null,
        ?callable $clock = null
    ) {
        $this->regenerate = $regenerateSessionId ?? static function (): void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
        };
        $this->clock = $clock ?? static fn (): int => time();
    }

    /** @return 'ok'|'invalid'|'locked' */
    public function attempt(string $username, string $password, string $ip): string
    {
        $username = mb_substr(trim($username), 0, 60);
        if ($this->isLocked($username, $ip)) {
            return 'locked';
        }

        $user = $username === '' ? null : $this->db->runQueryOne(
            'SELECT ADMIN_ID, USERNAME, PASSWORD_HASH, ROLE, IS_ACTIVE FROM admin_users WHERE USERNAME = ?',
            's',
            [$username]
        );
        // Always run password_verify so response time does not reveal whether the user exists.
        $hash = $user['PASSWORD_HASH'] ?? self::DUMMY_HASH;
        $valid = password_verify($password, (string) $hash) && $user !== null && (int) $user['IS_ACTIVE'] === 1;

        if (!$valid) {
            $this->db->execute(
                'INSERT INTO admin_login_attempts (IP_ADDRESS, USERNAME, ATTEMPTED_AT) VALUES (?, ?, FROM_UNIXTIME(?))',
                'ssi',
                [$ip, $username, ($this->clock)()]
            );
            return 'invalid';
        }

        if (password_needs_rehash((string) $user['PASSWORD_HASH'], PASSWORD_DEFAULT)) {
            $this->db->execute('UPDATE admin_users SET PASSWORD_HASH = ? WHERE ADMIN_ID = ?', 'si', [password_hash($password, PASSWORD_DEFAULT), (int) $user['ADMIN_ID']]);
        }
        $this->db->execute('DELETE FROM admin_login_attempts WHERE IP_ADDRESS = ? OR USERNAME = ?', 'ss', [$ip, $username]);
        $this->db->execute('UPDATE admin_users SET LAST_LOGIN_AT = FROM_UNIXTIME(?) WHERE ADMIN_ID = ?', 'ii', [($this->clock)(), (int) $user['ADMIN_ID']]);

        ($this->regenerate)();
        $now = ($this->clock)();
        $this->session[self::KEY] = [
            'id'        => (int) $user['ADMIN_ID'],
            'username'  => (string) $user['USERNAME'],
            'role'      => (string) $user['ROLE'],
            'login_at'  => $now,
            'last_seen' => $now,
        ];
        return 'ok';
    }

    public function isLocked(string $username, string $ip): bool
    {
        $since = ($this->clock)() - self::ATTEMPT_WINDOW;
        $row = $this->db->runQueryOne(
            'SELECT
                SUM(IP_ADDRESS = ?) AS BY_IP,
                SUM(USERNAME = ?)   AS BY_USER
             FROM admin_login_attempts WHERE ATTEMPTED_AT >= FROM_UNIXTIME(?) AND (IP_ADDRESS = ? OR USERNAME = ?)',
            'ssiss',
            [$ip, $username, $since, $ip, $username]
        );
        return (int) ($row['BY_IP'] ?? 0) >= self::MAX_ATTEMPTS || ($username !== '' && (int) ($row['BY_USER'] ?? 0) >= self::MAX_ATTEMPTS);
    }

    /** The signed-in, active staff member, or null (also ends expired sessions). @return array{id:int,username:string,role:string}|null */
    public function user(): ?array
    {
        $s = $this->session[self::KEY] ?? null;
        if (!is_array($s) || !isset($s['id'], $s['login_at'], $s['last_seen'])) {
            return null;
        }
        $now = ($this->clock)();
        if ($now - (int) $s['last_seen'] > self::IDLE_TIMEOUT || $now - (int) $s['login_at'] > self::ABSOLUTE_TIMEOUT) {
            $this->logout();
            return null;
        }
        $row = $this->db->runQueryOne('SELECT ADMIN_ID, USERNAME, ROLE, IS_ACTIVE FROM admin_users WHERE ADMIN_ID = ?', 'i', [(int) $s['id']]);
        if ($row === null || (int) $row['IS_ACTIVE'] !== 1) {
            $this->logout();
            return null;
        }
        $this->session[self::KEY]['last_seen'] = $now;
        $this->session[self::KEY]['role'] = (string) $row['ROLE'];
        return ['id' => (int) $row['ADMIN_ID'], 'username' => (string) $row['USERNAME'], 'role' => (string) $row['ROLE']];
    }

    public function can(string $permission): bool
    {
        $user = $this->user();
        return $user !== null && self::roleCan($user['role'], $permission);
    }

    public static function roleCan(string $role, string $permission): bool
    {
        return in_array($role, self::PERMISSIONS[$permission] ?? [], true);
    }

    public function logout(): void
    {
        unset($this->session[self::KEY]);
        ($this->regenerate)();
    }

    /** Creates a staff account. Used by bin/create-admin.php and tests. */
    public static function createUser(DBController $db, string $username, string $password, string $role = 'STAFF'): int
    {
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
            throw new \InvalidArgumentException('Username: 3-60 letters, digits, dot, dash or underscore.');
        }
        if (strlen($password) < 12) {
            throw new \InvalidArgumentException('Password must be at least 12 characters.');
        }
        if (!in_array($role, ['MANAGER', 'STAFF'], true)) {
            throw new \InvalidArgumentException('Role must be MANAGER or STAFF.');
        }
        return $db->insert(
            'INSERT INTO admin_users (USERNAME, PASSWORD_HASH, ROLE) VALUES (?, ?, ?)',
            'sss',
            [$username, password_hash($password, PASSWORD_DEFAULT), $role]
        );
    }
}
