<?php
declare(strict_types=1);

namespace DSquare\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;

final class PagesTest extends WebTestCase
{
    /** @return array<string,array{string,int}> */
    public static function pages(): array
    {
        return [
            'home'          => ['index.php', 200],
            'menu'          => ['menu.php', 200],
            'menu search'   => ['menu.php?q=momo', 200],
            'product'       => ['product.php?product_id=13', 200],
            'blog list'     => ['news.php', 200],
            'blog post'     => ['news.php?post=momo-dumplings', 200],
            'reviews'       => ['reviews.php', 200],
            'about'         => ['about.php', 200],
            'cart'          => ['cart.php', 200],
            'staff login'   => ['admin/login.php', 200],
            'missing prod'  => ['product.php?product_id=9999', 404],
            'bad id'        => ['product.php?product_id=abc', 404],
            'sqli id'       => ["product.php?product_id=1'%20OR%20'1'='1", 404],
            'missing post'  => ['news.php?post=nope', 404],
        ];
    }

    #[DataProvider('pages')]
    public function testPagesRenderWithoutPhpErrors(string $path, int $status): void
    {
        $r = $this->get($path);
        self::assertSame($status, $r['status'], $path);
        self::assertDoesNotMatchRegularExpression('/(Warning|Notice|Fatal error|Deprecated|Uncaught)/', $r['body']);
        self::assertStringContainsString("D'Square Cafe", $r['body']);
    }

    public function testSecurityHeaders(): void
    {
        $h = $this->get('index.php')['headers'];
        self::assertStringContainsString("default-src 'self'", $h['content-security-policy']);
        self::assertStringContainsString("frame-ancestors 'none'", $h['content-security-policy']);
        self::assertSame('nosniff', $h['x-content-type-options']);
        self::assertSame('DENY', $h['x-frame-options']);
    }

    public function testSessionCookieFlags(): void
    {
        $r = $this->get('index.php');
        $raw = implode("\n", array_map(fn ($k, $v) => "$k: $v", array_keys($r['headers']), $r['headers']));
        self::assertMatchesRegularExpression('/set-cookie: DSQUARESESSID=[^;]+;.*HttpOnly/i', $raw);
        self::assertMatchesRegularExpression('/SameSite=Lax/i', $raw);
    }

    public function testLegacyAndPrivateFilesAreNotServed(): void
    {
        foreach (['legacy/index.php', '../legacy/index.php', 'src/bootstrap.php', 'config/config.php', '.env', 'assets/backend/db_connect.php'] as $path) {
            $r = $this->get($path);
            self::assertNotSame(200, $r['status'], $path);
            self::assertStringNotContainsString('DBController', $r['body'], $path);
        }
    }

    public function testOutputIsEscaped(): void
    {
        $this->db()->execute("UPDATE products SET PRODUCT_DESCRIPTION = '<script>alert(1)</script>' WHERE PRODUCT_ID = 1");
        $body = $this->get('product.php?product_id=1')['body'];
        self::assertStringNotContainsString('<script>alert(1)</script>', $body);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $body);
    }
}
