=== Sunsetvane - Discontinued Products for WooCommerce ===
Contributors: motylanogha
Tags: woocommerce, discontinued, product visibility, archive products, seo
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Mark a product as discontinued instead of deleting it: it leaves the shop and cannot be bought, while its page, reviews and order history stay.

== Description ==

Deleting an old product breaks its link in past orders, takes its reviews with it and turns a page that ranks in search into a 404. Sunsetvane adds a "Discontinued" switch instead. The product stays published, so its address keeps working and its history stays intact.

= What a discontinued product does =

* It disappears from the shop page, category and tag pages, the product search and the related products and upsell lists.
* It can no longer be bought: the add-to-cart form is gone and a direct add-to-cart link is refused.
* Its own page still opens (HTTP 200) and says "This product is discontinued." Pick a replacement product and the notice links to it.
* Orders, reviews and reports keep the product. Its status stays Published; nothing is moved to draft or trash.
* The structured data on the page marks the offer as discontinued (schema.org/Discontinued) instead of in stock.
* A variable product is switched as a whole: all its variations stop selling with it.

= What WooCommerce already does, and what Sunsetvane adds (checked in WooCommerce 11.3.1) =

* **Catalog visibility "Hidden"** in core already removes a product from the shop, archives, search, related products and upsells, and keeps its URL working. Sunsetvane uses exactly that: switching a product to discontinued sets its visibility to Hidden, and switching it back restores the visibility it had before (for example "Search results only").
* **Hidden is not the end of sales.** A hidden product in core can still be bought from its page or through an add-to-cart link. Sunsetvane makes it not purchasable and replaces the add-to-cart form with the notice.
* **"Out of stock"** in core stops sales too, but keeps the product in the shop unless you hide every out-of-stock item, and tells search engines it is out of stock, which reads as "back later". Discontinued means it will not come back.
* **Core has no replacement link**, no "discontinued" label or filter on the products list and no bulk action for it. Sunsetvane adds all four.

= In the admin =

* The switch and the replacement product sit at the bottom of the Inventory tab of the product data box, for simple and variable products.
* The products list shows a "Discontinued" label next to the name and has a filter "Discontinued / Not discontinued" next to the stock filter.
* Bulk actions "Mark as discontinued" and "Bring back from discontinued" switch the selected products in one go.
* The Plugins screen has a "Discontinued products" link to the filtered list.

= Themes =

* Block themes: the notice replaces the "Add to Cart with Options" or "Add to Cart Form" block on the single product template.
* Classic themes: the notice replaces the add-to-cart form in the product summary.

= Performance and data =

The switch is one product meta value, read from the meta cache WordPress already loads with each product. The list filter adds one meta condition to the paged products list query. Sunsetvane adds no settings page, no tables and sends nothing anywhere.

On uninstall, every discontinued product gets back the catalog visibility it had and the plugin's meta values are removed. Deactivating without uninstalling leaves discontinued products hidden but purchasable again.

Reporting a security issue: email security@wppoland.com, and under our [coordinated disclosure policy](https://plogins.com/security/) we acknowledge reports within 72 hours, assess within 5 working days, and aim to patch or withdraw a confirmed critical issue within 7 days. Security updates are provided for 5 years from the release of each major version.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/sunsetvane`, or install it from Plugins, Add New.
2. Activate it. WooCommerce must be active.
3. Edit a product, open the Inventory tab, tick "Discontinued" and, if you like, pick a replacement.

== Frequently Asked Questions ==

= Does it require WooCommerce? =

Yes, 8.9 or newer.

= Does it redirect the old page to the replacement? =

No. The old page stays and links to the replacement, so its reviews and search ranking stay with it.

= Can I discontinue a single variation? =

No, the switch is per product. To stop one variation, set it to out of stock or disable it in WooCommerce.

= What if I change the catalog visibility of a discontinued product by hand? =

It shows in the shop again but still cannot be bought. Switching it off and on again sets it back to Hidden.

= Is the product removed from carts that already contain it? =

Yes, WooCommerce itself removes products that can no longer be bought when the cart is checked.

== Screenshots ==

1. A discontinued product page with the notice and a link to its replacement.
2. The Discontinued switch and the replacement product on the Inventory tab.
3. The products list with the Discontinued label, filter and bulk action.

== Privacy ==

Sunsetvane stores per-product flags (discontinued, prior catalog visibility, replacement product ID) as product meta in your WordPress database; it holds no visitor data, sets no cookies and sends nothing off-site.

Full details: [plogins.com/sunsetvane/privacy/](https://plogins.com/sunsetvane/privacy/)

== Changelog ==

= 0.1.3 =
* Packaging: local session notes and agent config are excluded from the plugin zip.

= 0.1.2 =
* The notice HTML returned by the `sunsetvane/notice_html` filter is passed through wp_kses_post() before output.

= 0.1.1 =
* Developer: filter `sunsetvane/notice_html` changes the discontinued notice on classic and block themes; it receives the HTML, the product and the replacement (or null).

= 0.1.0 =
* Discontinued switch per product, replacement link, products list label, filter and bulk actions, block and classic themes.
