<?php
/**
 * The decisions, kept free of WordPress so tests/rules-check.php can run them under plain php.
 *
 * existing-checked: woocommerce WC_Product::is_visible / catalog visibility "hidden" - core already hides a product
 * from the shop, archives, search and related lists and keeps its URL; this class only decides when to switch it.
 *
 * @package Sunsetvane
 */

declare(strict_types=1);

namespace Sunsetvane;

defined('ABSPATH') || exit;

final class Rules
{
    public const META_FLAG        = '_sunsetvane_discontinued';
    public const META_REPLACEMENT = '_sunsetvane_replacement';
    /** Catalog visibility the product had before it was discontinued, restored when it is brought back. */
    public const META_PRIOR = '_sunsetvane_prior_visibility';

    private const VISIBILITIES = ['visible', 'catalog', 'search', 'hidden'];

    /**
     * What to store when the switch is saved.
     *
     * @param bool   $was     Discontinued before this save.
     * @param bool   $now     Discontinued after this save.
     * @param string $current Catalog visibility the product has now (as posted or stored).
     * @param string $prior   Visibility remembered when it was discontinued ('' when none).
     * @return array{visibility: string, prior: string} The visibility to set and the prior value to keep ('' = delete).
     */
    public static function onSave(bool $was, bool $now, string $current, string $prior): array
    {
        $current = in_array($current, self::VISIBILITIES, true) ? $current : 'visible';
        if ($now) {
            // Remember the shop visibility only when it is switched on, so a second save keeps the first value.
            $keep = $was && in_array($prior, self::VISIBILITIES, true) ? $prior : $current;
            return ['visibility' => 'hidden', 'prior' => $keep];
        }
        if ($was) {
            return ['visibility' => in_array($prior, self::VISIBILITIES, true) ? $prior : 'visible', 'prior' => ''];
        }
        return ['visibility' => $current, 'prior' => ''];
    }

    /** A discontinued product is never purchasable; anything else keeps the answer WooCommerce gave. */
    public static function purchasable(bool $purchasable, bool $discontinued): bool
    {
        return $discontinued ? false : $purchasable;
    }

    /** A replacement must be another product id; the product itself or a non-number means none. */
    public static function replacementId(mixed $raw, int $productId): int
    {
        $id = is_numeric($raw) ? (int) $raw : 0;
        return $id > 0 && $id !== $productId ? $id : 0;
    }
}
