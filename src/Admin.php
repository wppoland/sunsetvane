<?php
/**
 * Admin side: the switch and the replacement on the product Inventory tab, a state label, a filter and bulk actions
 * on the products list.
 *
 * existing-checked: woocommerce WC_Meta_Box_Product_Data inventory panel - the field is added to it through its own
 * action; core has no discontinued flag to extend.
 *
 * @package Sunsetvane
 */

declare(strict_types=1);

namespace Sunsetvane;

defined('ABSPATH') || exit;

final class Admin
{
    private const NONCE  = 'sunsetvane_nonce';
    private const FILTER = 'sunsetvane';
    private const DONE   = 'sunsetvane_done';

    public static function register(string $basename): void
    {
        add_action('woocommerce_product_options_inventory_product_data', [self::class, 'field']);
        add_action('woocommerce_admin_process_product_object', [self::class, 'save']);
        add_filter('display_post_states', [self::class, 'postState'], 10, 2);
        add_action('restrict_manage_posts', [self::class, 'filterSelect'], 20);
        add_action('pre_get_posts', [self::class, 'filterQuery']);
        add_filter('bulk_actions-edit-product', [self::class, 'bulkActions']);
        add_filter('handle_bulk_actions-edit-product', [self::class, 'handleBulk'], 10, 3);
        add_filter('removable_query_args', [self::class, 'removableArgs']);
        add_action('admin_notices', [self::class, 'bulkNotice']);
        add_filter('plugin_action_links_' . $basename, [self::class, 'actionLinks']);
        add_action('admin_init', [self::class, 'addPrivacyPolicyContent']);
    }

    /** Switches the product on or off and keeps the catalog visibility it had, so switching back restores it. */
    public static function apply(\WC_Product $product, bool $now): void
    {
        $was    = $product->get_meta(Rules::META_FLAG) === 'yes';
        $result = Rules::onSave($was, $now, $product->get_catalog_visibility(), (string) $product->get_meta(Rules::META_PRIOR));
        $product->set_catalog_visibility($result['visibility']);
        if ($now) {
            $product->update_meta_data(Rules::META_FLAG, 'yes');
            $product->update_meta_data(Rules::META_PRIOR, $result['prior']);
            return;
        }
        $product->delete_meta_data(Rules::META_FLAG);
        $product->delete_meta_data(Rules::META_PRIOR);
    }

    public static function field(): void
    {
        global $product_object;
        if (! $product_object instanceof \WC_Product) {
            return;
        }
        $id          = Rules::replacementId($product_object->get_meta(Rules::META_REPLACEMENT), $product_object->get_id());
        $replacement = $id ? wc_get_product($id) : null;

        echo '<div class="options_group sunsetvane-field">';
        wp_nonce_field('sunsetvane_save', self::NONCE);
        woocommerce_wp_checkbox(
            [
                'id'          => 'sunsetvane_discontinued',
                'label'       => __('Discontinued', 'sunsetvane'),
                'value'       => $product_object->get_meta(Rules::META_FLAG) === 'yes' ? 'yes' : 'no',
                'description' => __('Hide it from the shop, search and related products and stop sales. The page, reviews and orders stay.', 'sunsetvane'),
            ]
        );
        ?>
        <p class="form-field sunsetvane-replacement">
            <label for="sunsetvane_replacement"><?php esc_html_e('Replacement', 'sunsetvane'); ?></label>
            <select class="wc-product-search" style="width: 50%;" id="sunsetvane_replacement" name="sunsetvane_replacement"
                data-placeholder="<?php esc_attr_e('Search for a product&hellip;', 'sunsetvane'); ?>"
                data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true"
                data-exclude="<?php echo esc_attr((string) $product_object->get_id()); ?>">
                <?php if ($replacement instanceof \WC_Product) : ?>
                    <option value="<?php echo esc_attr((string) $replacement->get_id()); ?>" selected="selected"><?php echo esc_html(wp_strip_all_tags($replacement->get_formatted_name())); ?></option>
                <?php endif; ?>
            </select>
            <?php echo wc_help_tip(__('Shown as a link in the discontinued notice on the product page. Leave it empty for no link.', 'sunsetvane')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_help_tip escapes. ?>
        </p>
        <?php
        echo '</div>';
    }

    public static function save(\WC_Product $product): void
    {
        if (! isset($_POST[self::NONCE]) || ! wp_verify_nonce(sanitize_key(wp_unslash($_POST[self::NONCE])), 'sunsetvane_save')) {
            return;
        }
        self::apply($product, isset($_POST['sunsetvane_discontinued']));
        $id = Rules::replacementId(isset($_POST['sunsetvane_replacement']) ? absint(wp_unslash($_POST['sunsetvane_replacement'])) : 0, $product->get_id());
        if ($id > 0) {
            $product->update_meta_data(Rules::META_REPLACEMENT, (string) $id);
        } else {
            $product->delete_meta_data(Rules::META_REPLACEMENT);
        }
    }

    /**
     * @param array<string, string> $states Post states.
     * @param mixed                 $post   The post.
     * @return array<string, string>
     */
    public static function postState(array $states, mixed $post): array
    {
        if ($post instanceof \WP_Post && $post->post_type === 'product' && get_post_meta($post->ID, Rules::META_FLAG, true) === 'yes') {
            $states['sunsetvane'] = __('Discontinued', 'sunsetvane');
        }
        return $states;
    }

    public static function filterSelect(mixed $postType): void
    {
        if ($postType !== 'product') {
            return;
        }
        $current = self::filterValue();
        echo '<label class="screen-reader-text" for="sunsetvane-filter">' . esc_html__('Filter by discontinued', 'sunsetvane') . '</label>';
        echo '<select name="' . esc_attr(self::FILTER) . '" id="sunsetvane-filter">';
        foreach (['' => __('Discontinued or not', 'sunsetvane'), 'yes' => __('Discontinued', 'sunsetvane'), 'no' => __('Not discontinued', 'sunsetvane')] as $value => $label) {
            printf('<option value="%s"%s>%s</option>', esc_attr($value), selected($current, $value, false), esc_html($label));
        }
        echo '</select>';
    }

    public static function filterQuery(\WP_Query $query): void
    {
        $value = self::filterValue();
        if ($value === '' || ! $query->is_main_query() || $query->get('post_type') !== 'product' || ! function_exists('get_current_screen')) {
            return;
        }
        $screen = get_current_screen();
        if (! $screen || $screen->id !== 'edit-product') {
            return;
        }
        $meta   = (array) $query->get('meta_query');
        $meta[] = $value === 'yes'
            ? ['key' => Rules::META_FLAG, 'value' => 'yes']
            : ['key' => Rules::META_FLAG, 'compare' => 'NOT EXISTS'];
        $query->set('meta_query', $meta);
    }

    /**
     * @param array<string, string> $actions Bulk actions.
     * @return array<string, string>
     */
    public static function bulkActions(array $actions): array
    {
        $actions['sunsetvane_mark']   = __('Mark as discontinued', 'sunsetvane');
        $actions['sunsetvane_unmark'] = __('Bring back from discontinued', 'sunsetvane');
        return $actions;
    }

    /**
     * Core checks the bulk-posts nonce before this runs; each product is checked against the user's rights.
     *
     * @param mixed      $redirect Redirect URL.
     * @param mixed      $action   Bulk action.
     * @param array<int> $ids      Selected product ids (one list page).
     */
    public static function handleBulk(mixed $redirect, mixed $action, array $ids): mixed
    {
        if (! in_array($action, ['sunsetvane_mark', 'sunsetvane_unmark'], true)) {
            return $redirect;
        }
        $done = 0;
        foreach ($ids as $id) {
            $product = wc_get_product(absint($id));
            if (! $product instanceof \WC_Product || $product->is_type('variation') || ! current_user_can('edit_product', $product->get_id())) {
                continue;
            }
            self::apply($product, $action === 'sunsetvane_mark');
            $product->save();
            ++$done;
        }
        return add_query_arg(self::DONE, $action === 'sunsetvane_mark' ? $done : -$done, (string) $redirect);
    }

    /**
     * @param array<string> $args Query args WordPress strips from the URL after a notice.
     * @return array<string>
     */
    public static function removableArgs(array $args): array
    {
        $args[] = self::DONE;
        return $args;
    }

    public static function bulkNotice(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only the count of a finished bulk action, printed as a number.
        $done = isset($_GET[self::DONE]) ? (int) $_GET[self::DONE] : 0;
        if ($done === 0) {
            return;
        }
        $message = $done > 0
            /* translators: %d: number of products. */
            ? _n('%d product marked as discontinued.', '%d products marked as discontinued.', $done, 'sunsetvane')
            /* translators: %d: number of products. */
            : _n('%d product brought back from discontinued.', '%d products brought back from discontinued.', abs($done), 'sunsetvane');
        printf('<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html(sprintf($message, abs($done))));
    }

    /**
     * @param array<string> $links Plugin row links.
     * @return array<string>
     */
    public static function actionLinks(array $links): array
    {
        $url = admin_url('edit.php?post_type=product&' . self::FILTER . '=yes');
        array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Discontinued products', 'sunsetvane') . '</a>');
        return $links;
    }

    private static function filterValue(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter, only "yes" or "no" is used.
        $value = isset($_GET[self::FILTER]) ? sanitize_key(wp_unslash($_GET[self::FILTER])) : '';
        return in_array($value, ['yes', 'no'], true) ? $value : '';
    }

    /**
     * Adds a pointer to the plugin's privacy notice to the Privacy Policy guide.
     */
    public static function addPrivacyPolicyContent(): void
    {
        if (! function_exists('wp_add_privacy_policy_content')) {
            return;
        }

        wp_add_privacy_policy_content(
            'Sunsetvane - Discontinued Products for WooCommerce',
            wp_kses_post(wpautop(sprintf(
                /* translators: %s: link to the privacy notice */
                __('What this plugin stores and sends is described at %s.', 'sunsetvane'),
                '<a href="https://plogins.com/sunsetvane/privacy/">plogins.com/sunsetvane/privacy/</a>',
            ))),
        );
    }
}
