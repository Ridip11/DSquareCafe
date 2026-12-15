<?php
declare(strict_types=1);

namespace DSquare\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEscapingNeutralisesHtml(): void
    {
        self::assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        self::assertSame('O&apos;Brien', e("O'Brien"));
    }

    public function testProductImageOnlyAllowsLocalAssetPaths(): void
    {
        $GLOBALS['BASE_URL'] = '';
        self::assertSame('/assets/images/products/momo.jpg', product_img('assets/images/products/momo.jpg'));
        self::assertSame('/assets/images/ui/placeholder.svg', product_img('https://images.pexels.com/photos/1/x.jpeg'));
        self::assertSame('/assets/images/ui/placeholder.svg', product_img('javascript:alert(1)'));
        self::assertSame('/assets/images/ui/placeholder.svg', product_img('assets/images/../../config/config.php'));
        self::assertSame('/assets/images/ui/placeholder.svg', product_img(null));
    }

    public function testInitialsAndStars(): void
    {
        self::assertSame('C2', initials('Customer 2'));
        self::assertSame('?', initials('   '));
        self::assertSame('★★★☆☆', stars(3));
        self::assertSame('★★★★★', stars(9));
    }

    public function testPrice(): void
    {
        self::assertSame('$ 12.35', price('12.35'));
    }
}
