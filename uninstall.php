<?php
/**
 * Uninstall: discontinued products get back the catalog visibility they had, then the plugin's meta is removed.
 *
 * existing-checked: sunsetvane.php - WordPress runs uninstall.php without loading the plugin, so this lives apart.
 *
 * @package Sunsetvane
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

if (function_exists('wc_get_product')) {
    // Batches of 200; each pass removes the flag it reads, so the next pass sees the rest. The pass cap stops a loop
    // if a flag cannot be removed.
    for ($sunsetvane_pass = 0; $sunsetvane_pass < 500; ++$sunsetvane_pass) {
        $sunsetvane_ids = get_posts(
            [
                'post_type'      => 'product',
                'post_status'    => array_keys(get_post_stati()), // 'any' would skip trashed products.
                'fields'         => 'ids',
                'posts_per_page' => 200,
                'no_found_rows'  => true,
                'meta_key'       => '_sunsetvane_discontinued', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- indexed meta_key, uninstall only.
            ]
        );
        if ($sunsetvane_ids === []) {
            break;
        }
        foreach ($sunsetvane_ids as $sunsetvane_id) {
            $sunsetvane_product = wc_get_product($sunsetvane_id);
            if ($sunsetvane_product instanceof WC_Product) {
                $sunsetvane_prior = (string) $sunsetvane_product->get_meta('_sunsetvane_prior_visibility');
                $sunsetvane_product->set_catalog_visibility(in_array($sunsetvane_prior, ['visible', 'catalog', 'search', 'hidden'], true) ? $sunsetvane_prior : 'visible');
                $sunsetvane_product->save();
            }
            delete_post_meta($sunsetvane_id, '_sunsetvane_discontinued');
            delete_post_meta($sunsetvane_id, '_sunsetvane_prior_visibility');
        }
    }
}

delete_post_meta_by_key('_sunsetvane_replacement');
