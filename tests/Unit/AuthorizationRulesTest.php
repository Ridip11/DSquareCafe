<?php
declare(strict_types=1);

namespace DSquare\Tests\Unit;

use DSquare\AdminAuth;
use DSquare\OrderService;
use PHPUnit\Framework\TestCase;

final class AuthorizationRulesTest extends TestCase
{
    public function testManagerPermissions(): void
    {
        foreach (array_keys(AdminAuth::PERMISSIONS) as $permission) {
            self::assertTrue(AdminAuth::roleCan('MANAGER', $permission), $permission);
        }
    }

    public function testStaffPermissions(): void
    {
        self::assertTrue(AdminAuth::roleCan('STAFF', 'orders.view'));
        self::assertTrue(AdminAuth::roleCan('STAFF', 'orders.update'));
        self::assertFalse(AdminAuth::roleCan('STAFF', 'orders.cancel'));
        self::assertFalse(AdminAuth::roleCan('STAFF', 'reviews.moderate'));
    }

    public function testUnknownRolesAndPermissionsAreDenied(): void
    {
        self::assertFalse(AdminAuth::roleCan('CUSTOMER', 'orders.view'));
        self::assertFalse(AdminAuth::roleCan('', 'orders.view'));
        self::assertFalse(AdminAuth::roleCan('MANAGER', 'database.drop'));
    }

    public function testOrderStatusTransitions(): void
    {
        self::assertTrue(OrderService::canTransition('WAITING PAYMENT', 'PAID'));
        self::assertTrue(OrderService::canTransition('PAID', 'SHIPPED'));
        self::assertTrue(OrderService::canTransition('WAITING PAYMENT', 'CANCELLED'));
        self::assertFalse(OrderService::canTransition('WAITING PAYMENT', 'SHIPPED'), 'cannot deliver before payment');
        self::assertFalse(OrderService::canTransition('SHIPPED', 'CANCELLED'));
        self::assertFalse(OrderService::canTransition('CANCELLED', 'PAID'));
        self::assertFalse(OrderService::canTransition('PAID', 'PAID'));
        self::assertFalse(OrderService::canTransition('PAID', 'REFUNDED'));
    }

    public function testOrderReferencesAreUnguessableFormat(): void
    {
        $refs = [];
        for ($i = 0; $i < 200; $i++) {
            $ref = OrderService::newReference();
            self::assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{12}$/', $ref);
            $refs[$ref] = true;
        }
        self::assertCount(200, $refs);
    }
}
