# Sunsetvane

- **Plugin page:** https://plogins.com/sunsetvane/
- **Documentation:** https://plogins.com/sunsetvane/docs/

WooCommerce: mark a product as discontinued instead of deleting it. It leaves the shop, search and related lists and
cannot be bought; its URL still answers 200 with a notice and an optional link to a replacement product.

- Hiding is core's catalog visibility `hidden` (`src/Admin.php::apply`); the visibility the product had is kept in
  `_sunsetvane_prior_visibility` and restored when the switch goes off. Decisions live in `src/Rules.php`.
- Sales stop through `woocommerce_is_purchasable` / `woocommerce_variation_is_purchasable` (variations follow the parent).
- Product page: classic themes swap `woocommerce_template_single_add_to_cart` for the notice; block themes filter
  `render_block` for `woocommerce/add-to-cart-form` and `woocommerce/add-to-cart-with-options`. Block themes replay the
  classic summary hook, so the classic swap is skipped there to avoid a second notice.
- Admin: Inventory tab field (own nonce), post state label, list filter `?sunsetvane=yes|no`, bulk actions.
- `uninstall.php` restores visibility in batches of 200 and removes the meta.

## Develop

```
composer install
composer cs        # PHPCS
composer analyse   # PHPStan
composer test      # php tests/rules-check.php
```

Demo data inside wp-env: `npx @wordpress/env run cli wp eval-file wp-content/plugins/sunsetvane/tests/integration/seed.php`
