<?php
declare(strict_types=1);

namespace DSquare\Tests\Http;

use DSquare\Tests\Integration\DatabaseTestCase;
use PHPUnit\Framework\TestCase;

/**
 * Starts PHP's built-in web server on public/ against the dsquare_test
 * database and talks to it over HTTP, like a browser would (cookies included).
 */
abstract class WebTestCase extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static int $port = 0;

    /** @var array<string,string> */
    protected array $cookies = [];

    public static function setUpBeforeClass(): void
    {
        $admin = DatabaseTestCase::connectAdmin();
        if ($admin === null) {
            return;
        }
        DatabaseTestCase::freshDatabase($admin);
        $admin->close();

        $c = DatabaseTestCase::dbConfig();
        self::$port = random_int(20000, 40000);
        $env = array_merge(getenv(), [
            'DB_HOST' => $c['host'], 'DB_PORT' => (string) $c['port'], 'DB_NAME' => $c['name'],
            'DB_USER' => $c['user'], 'DB_PASS' => $c['password'] === '' ? ' ' : $c['password'],
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false',
        ]);
        if ($c['password'] === '') {
            $env['DB_PASS'] = '';
        }
        $cmd = [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, '-t', dirname(__DIR__, 2) . '/public', dirname(__DIR__, 2) . '/router.php'];
        self::$server = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null, $env);
        for ($i = 0; $i < 50; $i++) {
            if (@fsockopen('127.0.0.1', self::$port)) {
                return;
            }
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server) {
            proc_terminate(self::$server);
            proc_close(self::$server);
            self::$server = null;
        }
    }

    protected function setUp(): void
    {
        if (self::$server === null) {
            self::markTestSkipped('No MySQL test server (set DSQ_TEST_DB_ADMIN_USER / DSQ_TEST_DB_ADMIN_PASS).');
        }
        $this->cookies = [];
    }

    /**
     * @param array<string,string|int> $form
     * @return array{status:int, headers:array<string,string>, body:string}
     */
    protected function request(string $method, string $path, array $form = []): array
    {
        $headers = ['Host: 127.0.0.1:' . self::$port];
        if ($this->cookies !== []) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(fn ($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
        }
        $opts = ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10];
        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $opts['content'] = http_build_query($form);
        }
        $opts['header'] = implode("\r\n", $headers);
        $body = (string) file_get_contents('http://127.0.0.1:' . self::$port . '/' . ltrim($path, '/'), false, stream_context_create(['http' => $opts]));
        $raw = $http_response_header ?? [];
        preg_match('#HTTP/\S+ (\d{3})#', $raw[0] ?? '', $m);
        $out = [];
        foreach (array_slice($raw, 1) as $line) {
            [$k, $v] = array_map('trim', explode(':', $line, 2)) + [1 => ''];
            if (strcasecmp($k, 'Set-Cookie') === 0) {
                [$pair] = explode(';', $v, 2);
                [$ck, $cv] = explode('=', $pair, 2);
                $this->cookies[$ck] = $cv;
            }
            $out[strtolower($k)] = $v;
        }
        return ['status' => (int) ($m[1] ?? 0), 'headers' => $out, 'body' => $body];
    }

    protected function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /** @param array<string,string|int> $form */
    protected function post(string $path, array $form): array
    {
        return $this->request('POST', $path, $form);
    }

    /** CSRF token from the most recent page that rendered a form. */
    protected function token(string $html): string
    {
        self::assertSame(1, preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $m), 'page has a CSRF token');
        return $m[1];
    }

    protected function db(): \DSquare\DBController
    {
        return new \DSquare\DBController(DatabaseTestCase::dbConfig());
    }
}
