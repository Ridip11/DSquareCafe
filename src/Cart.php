<?php
/**
 * NEW IN 2026 RESTORATION (completes the unfinished cart in legacy/cart.php).
 *
 * The cart lives in the session as [product_id => quantity]. It never stores
 * prices: totals are always calculated from current database prices.
 */
declare(strict_types=1);

namespace DSquare;

final class Cart
{
    public const MAX_QUANTITY = 50;
    public const MAX_LINES = 20;
    private const KEY = 'cart';

    /** @param array<string,mixed> $session */
    public function __construct(private array &$session)
    {
        if (!isset($this->session[self::KEY]) || !is_array($this->session[self::KEY])) {
            $this->session[self::KEY] = [];
        }
    }

    /** Adds to the existing quantity (capped). Returns false if the cart is full. */
    public function add(int $productId, int $quantity): bool
    {
        $this->assertId($productId);
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least 1.');
        }
        $items = &$this->session[self::KEY];
        if (!isset($items[$productId]) && count($items) >= self::MAX_LINES) {
            return false;
        }
        $items[$productId] = min(self::MAX_QUANTITY, ($items[$productId] ?? 0) + $quantity);
        return true;
    }

    /** Sets an exact quantity; 0 removes the line. */
    public function set(int $productId, int $quantity): void
    {
        $this->assertId($productId);
        if ($quantity <= 0) {
            $this->remove($productId);
            return;
        }
        if (isset($this->session[self::KEY][$productId])) {
            $this->session[self::KEY][$productId] = min(self::MAX_QUANTITY, $quantity);
        }
    }

    public function remove(int $productId): void
    {
        unset($this->session[self::KEY][$productId]);
    }

    public function clear(): void
    {
        $this->session[self::KEY] = [];
    }

    /** @return array<int,int> product_id => quantity */
    public function items(): array
    {
        return $this->session[self::KEY];
    }

    public function isEmpty(): bool
    {
        return $this->session[self::KEY] === [];
    }

    /** Total number of pieces (for the header badge). */
    public function count(): int
    {
        return array_sum($this->session[self::KEY]);
    }

    /**
     * Joins cart quantities with product rows from the database.
     * Products that no longer exist or are discontinued are dropped from the cart.
     *
     * @param array<int,array<string,mixed>> $productsById rows keyed by PRODUCT_ID
     * @return array{lines: list<array{product: array<string,mixed>, quantity: int, unit_cents: int, line_cents: int}>, subtotal_cents: int, removed: list<int>}
     */
    public function summarize(array $productsById): array
    {
        $lines = [];
        $removed = [];
        $subtotal = 0;
        foreach ($this->items() as $id => $qty) {
            $product = $productsById[$id] ?? null;
            if ($product === null || ($product['PRODCUT_STATUS'] ?? 'ACTIVE') !== 'ACTIVE') {
                $removed[] = (int) $id;
                $this->remove((int) $id);
                continue;
            }
            $unit = Money::toCents((string) $product['PRODUCT_PRICE']);
            $line = $unit * $qty;
            $subtotal += $line;
            $lines[] = ['product' => $product, 'quantity' => $qty, 'unit_cents' => $unit, 'line_cents' => $line];
        }
        return ['lines' => $lines, 'subtotal_cents' => $subtotal, 'removed' => $removed];
    }

    private function assertId(int $productId): void
    {
        if ($productId < 1) {
            throw new \InvalidArgumentException('Invalid product id.');
        }
    }
}
