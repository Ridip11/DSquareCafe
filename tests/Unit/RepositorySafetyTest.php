<?php
/**
 * Static checks on the repository itself:
 *  - legacy code cannot be executed through the web root
 *  - no credentials in tracked files
 *  - every SQL statement in src/ and public/ goes through prepared statements
 */
declare(strict_types=1);

namespace DSquare\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class RepositorySafetyTest extends TestCase
{
    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    /** @return list<string> */
    private static function files(string $dir, string $pattern = '/\.(php|sql|js|css|md|env|example|json|xml|sh|txt|html)$/'): array
    {
        $out = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $path = $f->getPathname();
            if (str_contains($path, '/vendor/') || str_contains($path, '/.git/') || str_contains($path, '/.phpunit.cache/')) {
                continue;
            }
            if (preg_match($pattern, $path) || basename($path) === '.env.example') {
                $out[] = $path;
            }
        }
        return $out;
    }

    public function testLegacyCodeIsOutsideTheWebRoot(): void
    {
        self::assertDirectoryExists(self::root() . '/legacy');
        self::assertDirectoryDoesNotExist(self::root() . '/public/legacy');
        foreach (self::files(self::root() . '/public', '/\.php$/') as $file) {
            self::assertDoesNotMatchRegularExpression('/(require|include)(_once)?[^;]*legacy/i', (string) file_get_contents($file), "$file must not include legacy code");
        }
    }

    public function testApacheFallbackDeniesEverythingOutsidePublic(): void
    {
        $root = (string) file_get_contents(self::root() . '/.htaccess');
        self::assertStringContainsString('RewriteRule ^(legacy|src|config|database|templates|tests|bin|vendor|docs)(/|$) - [F,L]', $root);
        self::assertStringContainsString('Require all denied', (string) file_get_contents(self::root() . '/legacy/.htaccess'));
    }

    public function testOriginalPasswordWasRedacted(): void
    {
        $legacy = (string) file_get_contents(self::root() . '/legacy/assets/backend/db_connect.php');
        self::assertMatchesRegularExpression('/private \$password = "\[REDACTED\]";/', $legacy);
    }

    public function testNoHardcodedCredentialsInSource(): void
    {
        foreach (self::files(self::root()) as $file) {
            $text = (string) file_get_contents($file);
            // mysqli_connect / new mysqli with a literal password string
            self::assertDoesNotMatchRegularExpression('/mysqli(_connect)?\s*\(\s*["\'][^"\']*["\']\s*,\s*["\'][^"\']+["\']\s*,\s*["\'][^"\']+["\']/', $text, $file);
            self::assertDoesNotMatchRegularExpression('/^\s*private \$password\s*=\s*"(?!\[REDACTED\])[^"]+"/m', $text, $file);
        }
        self::assertFileDoesNotExist(self::root() . '/.env.dist');
        self::assertStringContainsString('.env', (string) file_get_contents(self::root() . '/.gitignore'));
    }

    public function testNoQueryIsBuiltFromRequestData(): void
    {
        foreach (array_merge(self::files(self::root() . '/src', '/\.php$/'), self::files(self::root() . '/public', '/\.php$/')) as $file) {
            $text = (string) file_get_contents($file);
            self::assertDoesNotMatchRegularExpression('/(runQuery|execute|insert|query)\s*\([^;]*\$_(GET|POST|REQUEST|COOKIE)/s', $text, $file);
            self::assertStringNotContainsString('mysqli_query(', $text, $file);
        }
    }

    public function testEveryPostFormCarriesACsrfToken(): void
    {
        foreach (array_merge(self::files(self::root() . '/public', '/\.php$/'), self::files(self::root() . '/templates', '/\.php$/')) as $file) {
            $text = (string) file_get_contents($file);
            $forms = preg_match_all('/<form[^>]*method="post"/i', $text);
            $tokens = substr_count($text, '$csrf->field()');
            self::assertGreaterThanOrEqual($forms, $tokens, "$file: every POST form needs \$csrf->field()");
        }
    }
}
