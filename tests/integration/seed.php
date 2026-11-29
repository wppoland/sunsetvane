<?php
/**
 * Demo data for the wp-env checks: wp eval-file wp-content/plugins/sunsetvane/tests/integration/seed.php
 *
 * existing-checked: plogins-plugins/seekvane/tests/integration/search-check.php - same eval-file style, other data.
 *
 * @package Sunsetvane
 */


$cat = term_exists('Lamps', 'product_cat') ?: wp_insert_term('Lamps', 'product_cat');
$cid = (int) (is_array($cat) ? $cat['term_id'] : $cat);

$make = static function (string $name, string $sku, string $price) use ($cid): WC_Product_Simple {
    $id = wc_get_product_id_by_sku($sku);
    $p  = $id ? wc_get_product($id) : new WC_Product_Simple();
    $p->set_name($name);
    $p->set_sku($sku);
    $p->set_regular_price($price);
    $p->set_category_ids([$cid]);
    $p->set_status('publish');
    $p->save();
    return $p;
};

$old  = $make('Brass Desk Lamp 2023', 'LAMP-BRASS-23', '89.00');
$new  = $make('Brass Desk Lamp 2025', 'LAMP-BRASS-25', '95.00');
$make('Linen Floor Lamp', 'LAMP-LINEN', '129.00');
$make('Oak Wall Lamp', 'LAMP-OAK', '64.00');

$vid = wc_get_product_id_by_sku('SHADE-VAR');
if (! $vid) {
    $v = new WC_Product_Variable();
    $v->set_name('Paper Lamp Shade');
    $v->set_sku('SHADE-VAR');
    $v->set_category_ids([$cid]);
    $attr = new WC_Product_Attribute();
    $attr->set_name('Size');
    $attr->set_options(['Small', 'Large']);
    $attr->set_visible(true);
    $attr->set_variation(true);
    $v->set_attributes([$attr]);
    $v->set_status('publish');
    $vid = $v->save();
    foreach (['Small' => '19.00', 'Large' => '29.00'] as $size => $price) {
        $var = new WC_Product_Variation();
        $var->set_parent_id($vid);
        $var->set_attributes(['size' => $size]);
        $var->set_regular_price($price);
        $var->save();
    }
    WC_Product_Variable::sync($vid);
}

// The new lamp lists the old one as an upsell, so the upsell list is checked too.
$new->set_upsell_ids([$old->get_id()]);
$new->save();

if (! get_option('sunsetvane_seed_order')) {
    $order = wc_create_order();
    $order->add_product($old, 1);
    $order->set_address(['first_name' => 'Anna', 'last_name' => 'Nowak', 'email' => 'anna@example.com'], 'billing');
    $order->calculate_totals();
    $order->set_status('completed');
    $order->save();
    update_option('sunsetvane_seed_order', $order->get_id());
    wp_insert_comment(['comment_post_ID' => $old->get_id(), 'comment_author' => 'Anna', 'comment_content' => 'Solid lamp, warm light.', 'comment_type' => 'review', 'comment_approved' => 1]);
}

printf("old=%d new=%d variable=%d order=%d\n", $old->get_id(), $new->get_id(), $vid, (int) get_option('sunsetvane_seed_order'));
