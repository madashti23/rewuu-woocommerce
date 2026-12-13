# Rewuu Feedback Forms for WooCommerce

A native WooCommerce plugin that asks Rewuu for an individual feedback link when an order reaches a status you choose.

Rewuu is a company that builds AI that asks follow-up questions. Its product, **Rewuu Feedback Forms**, is AI customer feedback software: a business shares a form, a customer has a short conversation with it, and the business reads what the customer said in its Inbox.

This plugin is the WordPress side of that connection. It sends order facts to a Rewuu app address; Rewuu checks them against the form's rules and, when a rule matches, makes the customer's link. The plugin never messages the customer.

- **Requires:** WordPress 6.5+, WooCommerce 8.2+, PHP 7.4+
- **License:** GPL-2.0-or-later
- **Plugin slug:** `rewuu-feedback-forms`

## What it does

- Hooks `woocommerce_order_status_changed` and sends an `order.updated` event when an order enters a chosen status. Completed is the default.
- Optionally hooks `woocommerce_new_order` and sends `order.created`.
- Schedules each delivery with WP-Cron, so checkout and order edits never wait for Rewuu.
- Signs every body with HMAC-SHA256 and sends it as `X-WC-Webhook-Signature`, exactly as WooCommerce signs its own webhooks.
- Times out after 8 seconds (filterable), retries twice after a transport error or a 429 or 5xx response, and writes results to WooCommerce → Status → Logs (`rewuu-feedback-forms`).
- Adds a settings tab under **WooCommerce → Settings → Rewuu**, with a reachability test and an optional API-key check.
- Declares HPOS (`custom_order_tables`) compatibility.

## Rewuu contract this matches

Rewuu's WooCommerce adapter is documented in the product help ("Receiving events from WooCommerce") and implemented in `server/src/services/linkDistribution/sources.ts` of the Rewuu codebase. This plugin sends the same delivery WooCommerce's own webhook would send.

**Delivery URL** (from Rewuu → Settings → Integrations → App addresses):

```
https://rewuu.com/api/incoming/forms/<token>
```

| Requirement | Value the plugin sends |
| --- | --- |
| Method | `POST` |
| `Content-Type` | `application/json; charset=utf-8` |
| Body | WooCommerce order object, trimmed to the fields Rewuu reads |
| `X-WC-Webhook-Topic` | `order.updated` for status changes; `order.created` only when enabled |
| `X-WC-Webhook-Source` | `home_url( '/' )`, used by Rewuu to scope repeat matching per store |
| `X-WC-Webhook-Signature` | `base64( HMAC-SHA256( raw body, signing secret ) )` |
| `X-WC-Webhook-Delivery-ID` | A UUID, for tracing only (unsigned, ignored by Rewuu) |

Rewuu only accepts the topics `order.created` and `order.updated`, so a status change is always sent as `order.updated`; the status travels in the body and the form's rules decide what happens.

Payload, trimmed to the contract:

```json
{
  "id": 1234,
  "status": "completed",
  "date_created_gmt": "2026-12-13T10:04:11",
  "date_modified_gmt": "2026-12-13T10:31:02",
  "line_items": [{ "product_id": "77" }, { "product_id": "91" }],
  "customer_id": 12,
  "billing": { "email": "customer@example.com", "phone": "+14155550100" }
}
```

Rewuu reads `id`, `status`, `date_created_gmt` / `date_modified_gmt`, up to 20 `line_items[].product_id`, `customer_id`, and `billing.email` / `billing.phone` (with `billing_address.*` as its fallback). Billing names, street addresses and order notes are never sent.

**Signature check.** Rewuu compares `X-WC-Webhook-Signature` with a Base64 HMAC-SHA256 of the raw body and refuses a mismatch with `401`. The same secret must be saved in Rewuu's **Signing secret** field.

**Reachability ping.** Saving a WooCommerce webhook sends a form-encoded `webhook_id=<id>` body with no signature; Rewuu acknowledges it without making a link. The plugin's **Send a test notification** button sends the same ping.

**Duplicates.** Rewuu keys a WooCommerce notice by the digest of the signed body plus the topic, so the same order change delivered twice makes at most one conversation. The plugin also refuses to schedule the same order change twice, and can remember a successful event for 7 days.

**Response.** The app address answers `200` with an empty body; the link is not in the HTTP response. It appears in the form's **Share** tab in Rewuu. Failures are `401` (signature), `404` (address), `413` (too large), `415` (not JSON), `429` (rate limited) and `503` (temporary).

## Installation

### From a ZIP

```bash
bin/build-plugin-zip.sh
```

Then upload `dist/rewuu-feedback-forms-1.0.0.zip` under **Plugins → Add New → Upload Plugin**.

### From this repository

```bash
git clone git@github.com:madashti23/rewuu-woocommerce.git \
  wp-content/plugins/rewuu-feedback-forms
```

The folder must be named `rewuu-feedback-forms` so the plugin's slug, text domain and WordPress.org submission match.

## Setup

1. In Rewuu, open **Settings → Integrations → App addresses → Add address**. Choose a published form and **WooCommerce**. Copy the **Delivery URL**.
2. Set a strong **Signing secret** on the address and copy the same value.
3. In WordPress, open **WooCommerce → Settings → Rewuu**. Paste both values.
4. Choose the statuses that should ask for feedback. Completed is the default.
5. Save, then select **Send a test notification**. A green line means Rewuu acknowledged the address.
6. Place a test order with your own billing email, move it to a chosen status, and check the form's **Share** tab in Rewuu.

The optional **API key** (`rwu_…`, from Rewuu → Settings → Integrations → API keys) is used only by the connection test, which calls `GET https://rewuu.com/api/rest/v1/me`.

## Privacy

Sent to the delivery URL you configure: order ID, status, created/modified times, up to 20 product IDs, customer ID (signed-in customers only), billing email and phone.

Never sent: billing or shipping names, street addresses, company names, order notes, cart contents beyond product IDs, payment details.

Settings are stored in `wp_options`: `rewuu_delivery_url`, `rewuu_signing_secret`, `rewuu_api_key`, `rewuu_statuses`, `rewuu_send_created`, `rewuu_send_once`. Deleting the plugin removes them on every site of a network; order data is untouched.

## Hooks and filters

| Hook | Purpose |
| --- | --- |
| `rewuu_wc_request_timeout` | Request timeout in seconds. Default `8`. |
| `rewuu_wc_settings` | The settings fields shown in WooCommerce → Settings → Rewuu. |
| `rewuu_wc_deliver_order_event` | The WP-Cron hook for one delivery. Not for direct calls. |

## Development

No build step. Plain PHP, WordPress APIs and WooCommerce APIs only.

```bash
# Syntax check every PHP file (needs PHP 7.4+)
find . -name '*.php' -not -path './dist/*' -print0 | xargs -0 -n1 php -l

# Build the installable ZIP
bin/build-plugin-zip.sh
```

Wording in this plugin follows Rewuu's public wording contract: Rewuu Feedback Forms, AI customer feedback software, conversations and links. No internal architecture, model names or provider details are public.

### Release checklist

1. Bump `Version:` in `rewuu-feedback-forms.php`, `REWUU_WC_VERSION`, and `Stable tag` in `readme.txt`.
2. Add a Changelog entry.
3. Run the syntax check and the ZIP build.
4. Push to `madashti23/rewuu-woocommerce` (Daddy QA first).
5. Submit `dist/rewuu-feedback-forms-<version>.zip` to WordPress.org; the archive root is already `rewuu-feedback-forms/`.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
