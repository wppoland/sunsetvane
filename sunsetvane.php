<?php
/**
 * Plugin Name:       Sunsetvane - Discontinued Products for WooCommerce
 * Plugin URI:        https://plogins.com/sunsetvane/
 * Description:       Mark a product as discontinued instead of deleting it: it leaves the shop and cannot be bought, while its page, reviews and order history stay.
 * Version:           0.1.2
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            WPPoland
 * Author URI:        https://plogins.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sunsetvane
 * Domain Path:       /languages
 * WC requires at least: 8.9
 *
 * existing-checked: plogins-plugins/seekvane/seekvane.php - new plugin with its own repo, nothing to extend.
 *
 * @package Sunsetvane
 */

declare(strict_types=1);

namespace Sunsetvane;

defined('ABSPATH') || exit;

const VERSION = '0.1.2';

require_once __DIR__ . '/src/Rules.php';
require_once __DIR__ . '/src/Storefront.php';
require_once __DIR__ . '/src/Admin.php';

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

add_action('plugins_loaded', static function (): void {
    if (! class_exists('WooCommerce')) {
        return;
    }
    Storefront::register();
    if (is_admin()) {
        Admin::register(plugin_basename(__FILE__));
    }
});
