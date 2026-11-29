<?php
/**
 * Storefront side: a discontinued product cannot be bought and its page says so, with a link to the replacement.
 *
 * existing-checked: woocommerce woocommerce_template_single_add_to_cart and the add-to-cart blocks - core has no
 * "discontinued" state, so the add-to-cart area is swapped for the notice here; hiding from lists is core's own
 * catalog visibility "hidden", set by Admin::apply().
 *
 * @package Sunsetvane
 */

declare(strict_types=1);

namespace Sunsetvane;

defined('ABSPATH') || exit;

final class Storefront
{
    private const ADD_TO_CART_BLOCKS = ['woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options'];

    public static function register(): void
    {
        add_filter('woocommerce_is_purchasable', [self::class, 'purchasable'], 20, 2);
        add_filter('woocommerce_variation_is_purchasable', [self::class, 'purchasable'], 20, 2);
        add_action('woocommerce_single_product_summary', [self::class, 'classicSummary'], 1);
        add_filter('render_block', [self::class, 'block'], 10, 3);
        add_filter('woocommerce_structured_data_product_offer', [self::class, 'offer'], 10, 2);
        add_action('wp_enqueue_scripts', [self::class, 'styles']);
    }

    /** A variation follows the switch on its parent product. */
    public static function isDiscontinued(mixed $product): bool
    {
        if (! $product instanceof \WC_Product) {
            return false;
        }
        $id = $product->get_parent_id() ?: $product->get_id();
        return get_post_meta($id, Rules::META_FLAG, true) === 'yes';
    }

    public static function purchasable(mixed $purchasable, mixed $product): bool
    {
        return Rules::purchasable((bool) $purchasable, self::isDiscontinued($product));
    }

    /** Classic template: the notice takes the place of the add-to-cart form. */
    public static function classicSummary(): void
    {
        global $product;
        // Block themes replay this hook for compatibility; there the add-to-cart block carries the notice instead.
        if (wp_is_block_theme() || ! self::isDiscontinued($product)) {
            return;
        }
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
        add_action('woocommerce_single_product_summary', [self::class, 'printNotice'], 30);
    }

    public static function printNotice(): void
    {
        global $product;
        echo self::notice($product); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts and filtered through wp_kses_post() in notice().
    }

    /**
     * Block themes: the add-to-cart block of a discontinued product renders the notice instead.
     *
     * @param mixed                $content  Rendered block.
     * @param array<string, mixed> $block    Parsed block.
     * @param mixed                $instance Block instance.
     */
    public static function block(mixed $content, array $block, mixed $instance = null): mixed
    {
        if (! in_array($block['blockName'] ?? '', self::ADD_TO_CART_BLOCKS, true)) {
            return $content;
        }
        $id      = $instance instanceof \WP_Block ? (int) ($instance->context['postId'] ?? 0) : 0;
        $product = wc_get_product($id ?: get_the_ID());
        return $product instanceof \WC_Product && self::isDiscontinued($product) ? self::notice($product) : $content;
    }

    /**
     * Search engines read the product as discontinued, not as out of stock.
     *
     * @param mixed $markup  Offer markup.
     * @param mixed $product The product.
     * @return mixed
     */
    public static function offer(mixed $markup, mixed $product): mixed
    {
        if (is_array($markup) && self::isDiscontinued($product)) {
            $markup['availability'] = 'https://schema.org/Discontinued';
        }
        return $markup;
    }

    public static function styles(): void
    {
        if (is_singular('product') && self::isDiscontinued(wc_get_product(get_queried_object_id()))) {
            wp_enqueue_style('sunsetvane', plugins_url('assets/sunsetvane.css', __DIR__), [], VERSION);
        }
    }

    public static function notice(\WC_Product $product): string
    {
        $html        = '<p class="sunsetvane-notice__title">' . esc_html__('This product is discontinued.', 'sunsetvane') . '</p>';
        $replacement = self::replacement($product);
        if ($replacement instanceof \WC_Product) {
            $html .= '<p class="sunsetvane-notice__next">' . esc_html__('Its replacement:', 'sunsetvane') . ' <a href="'
                . esc_url($replacement->get_permalink()) . '">' . esc_html($replacement->get_name()) . '</a></p>';
        }
        /**
         * Filters the inner HTML of the discontinued notice, on classic and block themes alike.
         *
         * @param string           $html        Escaped HTML: the title line and, when there is one, the replacement link.
         * @param \WC_Product      $product     The discontinued product.
         * @param \WC_Product|null $replacement The replacement shown, or null when there is none.
         */
        $html = wp_kses_post((string) apply_filters('sunsetvane/notice_html', $html, $product, $replacement));
        return '<div class="woocommerce-info sunsetvane-notice" role="status">' . $html . '</div>';
    }

    /** The replacement, only when it can be shown and bought: published and not discontinued itself. */
    public static function replacement(\WC_Product $product): ?\WC_Product
    {
        $id          = $product->get_parent_id() ?: $product->get_id();
        $replacement = wc_get_product(Rules::replacementId(get_post_meta($id, Rules::META_REPLACEMENT, true), $id));
        if (! $replacement instanceof \WC_Product || self::isDiscontinued($replacement)) {
            return null;
        }
        $statusId = $replacement->get_parent_id() ?: $replacement->get_id();
        return get_post_status($statusId) === 'publish' ? $replacement : null;
    }
}
