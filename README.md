<p align="center">
  <img src="docs/assets/banner.svg" alt="WooCommerce Anypay — Anypay" width="100%" />
</p>

<p align="center">
  <a href="https://www.anypayx.com"><img src="https://img.shields.io/badge/Anypay-Bitcoin%20%26%20Stablecoin%20Payments-00AB55?style=for-the-badge&labelColor=161C24" alt="Anypay" /></a>
  <img src="https://img.shields.io/badge/WordPress-4.0%2B-00AB55?style=for-the-badge&labelColor=161C24&logo=wordpress" alt="WordPress 4.0+" />
  <img src="https://img.shields.io/badge/WooCommerce-Required-00AB55?style=for-the-badge&labelColor=161C24" alt="WooCommerce Required" />
  <img src="https://img.shields.io/badge/PHP-5.6%2B-00AB55?style=for-the-badge&labelColor=161C24&logo=php" alt="PHP 5.6+" />
  <img src="https://img.shields.io/badge/Version-1.7.2-00AB55?style=for-the-badge&labelColor=161C24" alt="Version 1.7.2" />
</p>

<p align="center">
  <a href="https://www.anypayx.com">Website</a> ·
  <a href="https://www.anypayx.com/docs">Docs</a> ·
  <a href="https://api.anypayx.com/api">API</a> ·
  <a href="https://www.anypayx.com/woocommerce">WooCommerce</a> ·
  <a href="https://github.com/anypay">GitHub</a>
</p>

---

## What It Is & Purpose

**WooCommerce Anypay** is the official WordPress plugin that adds Bitcoin and cryptocurrency payment processing to any WooCommerce store. It transforms your checkout into a crypto-ready payment gateway, letting customers pay with Bitcoin while you receive settlement in your preferred denomination — eliminating volatility risk and opening your store to the global cryptocurrency economy.

This plugin integrates directly with the Anypay invoice API, automatically creating payment requests, handling currency conversion, and confirming transactions via webhooks. No complex blockchain infrastructure or wallet management required on your side — just install, configure your Anypay account, and start accepting Bitcoin payments alongside traditional payment methods.

Built for WordPress merchants who want the simplest path to cryptocurrency payments without sacrificing the familiar WooCommerce checkout experience their customers expect.

## Why Use It

**WooCommerce Anypay** bridges the gap between traditional e-commerce and cryptocurrency payments, letting you tap into a growing market of Bitcoin users without technical complexity.

- **Who it's for:** WooCommerce store owners who want to accept Bitcoin payments, expand to international crypto customers, or offer payment alternatives beyond credit cards and PayPal.
- **Where it fits:** Integrates as a native WooCommerce payment gateway, sitting alongside existing payment methods. The plugin handles invoice creation, payment detection, and order completion through the Anypay platform, while your store continues operating exactly as it always has. Bitcoin payments flow through `api.anypay.global`, customer wallets connect via the Anypay POS interface, and your WooCommerce orders complete automatically when payment is confirmed on-chain.

**Key advantages:**

- **Zero blockchain expertise** — Anypay handles all cryptocurrency complexity
- **Automatic currency conversion** — Display prices in your store currency (USD, EUR, etc.), settle in Bitcoin
- **Webhook-based confirmation** — Orders complete automatically when payment is detected
- **Instant Anypay account** — Plugin creates anonymous accounts automatically; upgrade to full merchant accounts anytime
- **Familiar checkout flow** — Customers see Bitcoin as a payment option alongside credit cards and other gateways

## How It Works

<p align="center">
  <img src="docs/assets/architecture.svg" alt="How WooCommerce Anypay payment processing works in the Anypay stack" width="100%" />
</p>

The payment flow is straightforward and automated:

1. **Customer Checkout** — Shopper selects Anypay/Bitcoin as payment method at WooCommerce checkout. Plugin shows the Bitcoin amount due (converted from store currency via `api.anypay.global/convert`).

2. **Anypay Invoice** — Plugin creates an invoice via `POST api.anypay.global/invoices` with order total, merchant's configured Bitcoin address, and webhook/redirect URLs. Anypay returns a unique invoice UID and redirects customer to `pos.anypay.global/invoices/{uid}`.

3. **Bitcoin Payment** — Customer pays the invoice from their Bitcoin wallet. Anypay monitors the blockchain for the transaction and verifies payment against the invoice amount.

4. **Order Completed** — Once payment is confirmed, Anypay fires a webhook to your WooCommerce site at `/?wc-api=wc_gateway_anypay`. The plugin validates the payload, marks the order as `payment_complete`, and stores transaction details (hash, amount paid, status) in the `wp_woocommerce_anypay_invoices` table.

The plugin also auto-provisions anonymous Anypay accounts on first setup, so merchants can start accepting Bitcoin in under two minutes without pre-registering.

## Quickstart / How to Use It

### Prerequisites

- **WordPress 4.0+** running on a server with **PHP 5.6+**
- **WooCommerce plugin** installed and activated
- A Bitcoin (BSV) address where you want to receive payments

### Installation

1. **Upload the plugin:**

   ```bash
   # Option A: Clone directly into plugins directory
   cd /path/to/wordpress/wp-content/plugins/
   git clone https://github.com/anypay/woocommerce.anypay.global.git
   
   # Option B: Download and extract
   # Download this repository as a ZIP
   # Upload via WordPress Admin → Plugins → Add New → Upload Plugin
   ```

2. **Activate the plugin:**

   Navigate to **WordPress Admin → Plugins** and activate **Anypay WooCommerce**.

3. **Configure the gateway:**

   Go to **WooCommerce → Settings → Payments → Anypay Gateway** and configure:

   - **On/off:** Enable the payment method
   - **BSV Address:** Your Bitcoin SV address where payments will be sent (e.g., `1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa`)
   - **Store name:** Your business name (displayed on invoices)
   - **Email:** Optional — allows Anypay to contact you with updates and promote your store to Bitcoin users

   The plugin auto-creates an anonymous Anypay account on first save and stores the access token in `woocommerce_anypay_settings`.

4. **Test a payment:**

   Add a product to cart, proceed to checkout, select **Anypay** as payment method, and complete the order. You'll be redirected to `pos.anypay.global/invoices/{uid}` to pay with Bitcoin. Once paid, the order status updates automatically via webhook.

### Key Files

- **`wordpress-html/wp-content/plugins/anypay_woocommerce.php`** — Main plugin file (gateway class, invoice creation, webhook handler)
- **`wordpress-html/wp-content/plugins/anypay_logo.png`** — Gateway icon displayed at checkout

### API Endpoints Used

- `POST https://api.anypay.global/invoices` — Create payment invoice
- `POST https://api.anypay.global/anonymous-accounts` — Auto-provision merchant account
- `PUT https://api.anypay.global/addresses/BSV` — Configure Bitcoin address
- `PUT https://api.anypay.global/account` — Update merchant profile
- `GET https://api.anypay.global/convert/{value}-{currency}/to-BSV` — Currency conversion

### Webhook

WooCommerce receives payment confirmations at:

```
https://your-store.com/?wc-api=wc_gateway_anypay
```

Ensure this URL is publicly accessible (not behind HTTP auth or firewall rules that block Anypay's servers).

## Next Moves for Growth

This plugin is a proven Bitcoin payment integration, but several high-leverage improvements would bring it current with modern WordPress, WooCommerce, and Anypay platform capabilities:

1. **Update WordPress compatibility** — Plugin header lists "Tested up to: 4.9.7" (released 2018). Test and certify against WordPress 6.x and WooCommerce 8.x/9.x. Update `Requires at least`, `Tested up to`, and `Requires PHP` to current stable versions. Modern WooCommerce requires PHP 7.4+ and WordPress 6.0+ as minimums.

2. **Expand cryptocurrency support** — Code currently hardcodes `currency: 'BSV'` throughout. The Anypay platform supports Bitcoin (BTC), Ethereum, Litecoin, Dogecoin, Dash, and stablecoins (USDC, USDT, RLUSD, NUSD) across multiple chains. Add multi-currency selection in plugin settings, letting merchants accept any supported coin. This aligns with the brand tagline "Bitcoin & Stablecoin Payments For Business" and unlocks international markets where specific coins dominate.

3. **Migrate to updated Anypay API domain** — Plugin uses `api.anypay.global` and `pos.anypay.global`, while current marketing and documentation reference `api.anypayx.com` and `checkout.anypayx.com`. Verify which endpoints are canonical production, update accordingly, and ensure the invoice redirect uses the actively maintained checkout UI. Add graceful fallback if legacy endpoints are deprecated.

4. **Add proper error handling and logging** — Current webhook handler at line 108 has minimal validation (sanitizes fields, checks `paid`/`overpaid` status) but doesn't log failures or surface errors to merchants. Implement WooCommerce logger integration (`wc_get_logger()`) to record invoice creation failures, webhook delivery issues, and payment mismatches. Surface critical errors in the WooCommerce admin dashboard so merchants know when payments aren't flowing.

5. **Security audit and sanitization review** — Plugin uses `sanitize_text_field()`, `esc_sql()`, and WordPress nonces, which is good baseline practice. However, modern WordPress security standards also recommend prepared statements for all database queries (replace `esc_sql()` + string interpolation with `$wpdb->prepare()`), capability checks before admin actions, and CSRF token validation on webhook endpoints. Run the plugin through the WordPress.org plugin review guidelines and address any flagged issues. Consider adding signature verification to webhooks (HMAC or similar) to prevent spoofed payment confirmations.

6. **WooCommerce Blocks checkout compatibility** — WooCommerce 8.0+ introduced a new block-based checkout experience. Classic payment gateways (like this one, extending `WC_Payment_Gateway`) still work but won't render in Blocks checkout without additional integration. Add `supports` declarations for cart/checkout blocks and implement the payment method registration for the new editor. This ensures the plugin works in both classic and modern WooCommerce stores.

7. **Publish to WordPress.org plugin repository** — Plugin URI lists `http://wordpress.org/plugins/anypay-woocommerce/` but it doesn't appear in the official directory. Submit the plugin for review and listing in the WordPress.org plugin repo, which provides automatic update delivery, centralized support forums, and discoverability. This requires meeting WordPress.org guidelines (naming, licensing, security, accessibility), but dramatically lowers friction for new merchants who prefer one-click installs over manual uploads.

8. **Localization and internationalization** — Code includes `__()` and `_e()` calls for translatable strings (good!), but there's no `.pot` translation template file or declared text domain in the plugin header. Add `Text Domain: anypay-woocommerce` and `Domain Path: /languages` to the plugin header, generate the `.pot` file with WP-CLI or Poedit, and optionally provide baseline translations for key markets (Spanish, French, German, Portuguese, Chinese, Japanese). Bitcoin payments are global by nature; localized UI removes adoption friction for non-English merchants.

## Anypay Ecosystem & License

**WooCommerce Anypay** is part of [Anypay](https://www.anypayx.com) — Bitcoin & Stablecoin payments for business. Merchants and developers use Anypay to accept BTC, ETH, and stablecoins such as USDC, USDT, RLUSD, and NUSD through invoices, APIs, SDKs, webhooks, WooCommerce, and mobile POS.

| Project | Role |
| --- | --- |
| [anypay](https://github.com/anypay/anypay) | Invoice & payments platform / API (`@anypay/server`) |
| [anypay-sdk](https://github.com/anypay/anypay-sdk) | TypeScript SDK for browser & Node.js (`@anypay/client`) |
| [web3-checkout-vite](https://github.com/anypay/web3-checkout-vite) | Current checkout UI (`checkout.anypayx.com`) |
| [walletbot](https://github.com/anypay/walletbot) | Self-custody headless wallet (`@anypay/walletbot`) |
| [anypayx.com](https://github.com/anypay/anypayx.com) | Marketing site, merchant dashboard, and developer docs |
| [merchant-app](https://github.com/anypay/merchant-app) | iOS & Android point-of-sale |

**Related WooCommerce & WordPress integrations:**

| Project | Role |
| --- | --- |
| **woocommerce.anypay.global** (this repo) | Official WooCommerce plugin for Bitcoin payments |
| [wordpress.anypay.global](https://github.com/anypay/wordpress.anypay.global) | Standalone WordPress Anypay integration (non-WooCommerce) |

**License:** [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html) (as declared in plugin header). This is consistent with WordPress.org plugin repository requirements. The repository does not include a separate `LICENSE` or `COPYING` file, but the plugin header at line 16 of `anypay_woocommerce.php` explicitly states the license URI.

---

<p align="center">
  <a href="https://www.anypayx.com"><img src="https://raw.githubusercontent.com/anypay/anypayx.com/master/public/logo/logo_single.svg" alt="Anypay" width="56" /></a><br/>
  <sub>Bitcoin & Stablecoin Payments For Business · <a href="https://www.anypayx.com">anypayx.com</a> · <a href="https://x.com/xanypay">@xanypay</a></sub>
</p>
