=== Rewuu Feedback Forms for WooCommerce ===
Contributors: madashti
Tags: woocommerce, feedback, customer feedback, customer experience, order follow-up
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Requests an individual Rewuu feedback link when a WooCommerce order reaches a chosen status.

== Description ==

Rewuu Feedback Forms is AI customer feedback software. A business shares a form, a customer has a short conversation with it, and the business reads what the customer said in its Rewuu Inbox.

This plugin connects a WooCommerce store to a published Rewuu form. When an order enters a status you choose, the store sends the order's facts to a Rewuu app address. Rewuu checks the event against the form's rules and, when a rule matches, makes an individual feedback link. The link is valid for 14 days, or until the form's end date, whichever comes first.

Rewuu never messages the customer, and neither does this plugin. The link appears in the form's Share tab in Rewuu, and you send it your own way.

= What is sent =

Only the fields Rewuu's WooCommerce address reads:

* The order ID and status.
* The order's created and modified times.
* Up to 20 product IDs from the order's line items.
* The customer ID, when the customer was signed in to the store.
* The billing email address or phone number, when the order has one.

Billing names, street addresses, order notes and everything else stay in the store. Guest orders qualify when they carry a billing email address or phone number.

= How orders are chosen =

Pick one or more statuses under WooCommerce → Settings → Rewuu. Completed is the default. The plugin sends an event when an order enters a chosen status. You can also send an event when an order is created, for forms that should invite the customer straight after checkout.

Every event is checked against the form's rules in Rewuu, so a form can still stay quiet for orders that do not match. Rewuu also avoids asking the same customer about the same form again for 30 days by default.

= Reliable delivery =

* The customer's request never waits for Rewuu: each event is scheduled and sent in the background.
* Requests time out after 8 seconds and are retried twice after a temporary failure.
* Every request is signed with your signing secret, so Rewuu can refuse anything that did not come from your store.
* A repeated delivery of the same order change does not make a second request.
* Results are written to WooCommerce → Status → Logs under the `rewuu-feedback-forms` source.

= Requirements =

* WordPress 6.5 or later.
* WooCommerce 8.2 or later.
* PHP 7.4 or later.
* A Rewuu account with a published feedback form and an app address.

== Installation ==

1. Install the plugin through Plugins → Add New, or upload the ZIP under Plugins → Add New → Upload Plugin.
2. Activate it. WooCommerce must be active.
3. In Rewuu, open Settings → Integrations → App addresses, choose Add address, pick your published form and WooCommerce, and copy the Delivery URL.
4. Set a strong signing secret for the address, and copy the same value.
5. In WordPress, open WooCommerce → Settings → Rewuu. Paste the Delivery URL and the signing secret, choose the statuses to send on, and save.
6. Select Send a test notification. Rewuu acknowledges it without making a link.
7. Place a test order with your own billing email address, move it to a chosen status, and look in the form's Share tab in Rewuu.

== Frequently Asked Questions ==

= Do I need a Rewuu account? =

Yes. The plugin sends events to an app address that Rewuu makes for a published form. You can create an account at https://rewuu.com.

= Which status should I choose? =

Completed is the usual choice. Any status WooCommerce offers can be chosen, and the event carries the order's current status so your form's rules can decide what to do with it.

= Does the plugin email the customer? =

No. Rewuu returns no message to the customer and this plugin sends none. You send the link from Rewuu or from your own tools.

= What happens if Rewuu is unreachable? =

The order is unaffected. The event is retried twice, then left in the WooCommerce log. The next order change schedules a new event.

= Is the plugin compatible with WooCommerce's high-performance order storage? =

Yes. The plugin declares compatibility with WooCommerce's custom order tables and reads orders through WooCommerce's own functions.

= Can I change the form later? =

Yes. Make a new app address for the other form in Rewuu, then paste its Delivery URL and signing secret here and save. Events already sent stay with the form they reached.

= Does the plugin work on a multisite network? =

Yes. Each site has its own settings, and deleting the plugin removes each site's settings.

== External services ==

This plugin connects to Rewuu, a service operated by Rewuu (https://rewuu.com).

It sends the order facts listed above to the delivery URL you create in your own Rewuu account, when an order enters a status you choose. It sends nothing else and nowhere else. The optional API key is used only by the connection test, to call `GET https://rewuu.com/api/rest/v1/me`.

* Rewuu terms of service: https://rewuu.com/terms
* Rewuu privacy policy: https://rewuu.com/privacy
* Rewuu API documentation: https://rewuu.com/docs/api

== Changelog ==

= 1.0.2 =
* Removed the WordPress.org directory icon files from the plugin package.
* Corrected the Text Domain header to match the assigned slug.

= 1.0.1 =
* Deleting the plugin now also removes scheduled retries and the transients that record delivered events, so nothing is left behind in the database.

= 1.0.0 =
* First release.
* Sends `order.updated` when an order enters a chosen status, and optionally `order.created`.
* Signed, background delivery with retries and a WooCommerce log.
* Settings under WooCommerce → Settings → Rewuu, with a connection test.
* Declares compatibility with WooCommerce's high-performance order storage.

== Upgrade Notice ==

= 1.0.2 =
Removed directory icon files from the plugin package.

= 1.0.1 =
Cleaner removal of the plugin's scheduled events and delivery records.

= 1.0.0 =
First release.
