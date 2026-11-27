<p align="center">
  <img src="docs/assets/banner.svg" alt="Anypay WooCommerce — Anypay" width="100%" />
</p>

<p align="center">
  <a href="https://www.anypayx.com"><img src="https://img.shields.io/badge/Anypay-Bitcoin%20%26%20Stablecoin%20Payments-00AB55?style=for-the-badge&labelColor=161C24" alt="Anypay" /></a>
  <a href="https://wordpress.org/plugins/anypay-woocommerce/"><img src="https://img.shields.io/badge/WordPress-Plugin-21759B?style=for-the-badge&logo=wordpress&logoColor=white" alt="WordPress Plugin" /></a>
  <a href="https://woocommerce.com"><img src="https://img.shields.io/badge/WooCommerce-Compatible-96588A?style=for-the-badge&logo=woocommerce&logoColor=white" alt="WooCommerce" /></a>
  <img src="https://img.shields.io/badge/Maintained-yes-00AB55?style=for-the-badge&labelColor=161C24" alt="Maintained" />
</p>

<p align="center">
  <a href="https://www.anypayx.com">Website</a> ·
  <a href="https://www.anypayx.com/docs">Docs</a> ·
  <a href="https://api.anypayx.com/api">API</a> ·
  <a href="https://www.anypayx.com/walletbot">WalletBot</a> ·
  <a href="https://www.anypayx.com/woocommerce">WooCommerce</a> ·
  <a href="https://github.com/anypay">GitHub</a>
</p>

---

## What It Is &amp; Purpose

**Anypay WooCommerce** is a custom payment gateway plugin that brings Bitcoin and stablecoin payments directly to your WooCommerce store. Built on the [Anypay payments API](https://api.anypayx.com/api), it eliminates traditional payment processor fees and volatility risk while expanding your customer base to include cryptocurrency users worldwide.

The plugin handles everything from invoice generation to payment confirmation through automated webhooks. When a customer chooses "Pay with Bitcoin" at checkout, they're redirected to a secure Anypay invoice page where they can pay with their wallet. Once payment is confirmed on-chain, your WooCommerce order status updates automatically and the funds arrive directly in your configured Bitcoin address.

This is the official WooCommerce integration maintained by the Anypay team. It's designed for merchants who want simple, reliable crypto payments without touching complicated infrastructure or trusting custodial processors.

## Why Use It

**Accept crypto payments the right way.** Traditional payment processors charge 2–3% fees, hold your funds for days, and can freeze accounts without warning. Anypay WooCommerce gives you direct access to Bitcoin and stablecoin revenue with zero processing fees, instant settlement, and complete control over your money.

- **Who it's for:** WooCommerce store owners, online merchants accepting cryptocurrency, e-commerce businesses seeking lower fees, and anyone building a Bitcoin-first retail experience.
- **Where it fits:** This plugin sits between your WooCommerce checkout flow and the Anypay invoice API. It converts order totals to Bitcoin values using live exchange rates, creates payment invoices with webhooks configured for your store, and updates order statuses automatically when payments confirm. It integrates seamlessly with your existing WordPress and WooCommerce setup — no server changes or blockchain node required.

**Benefits at a glance:**

- **Zero payment processing fees** — keep 100% of your revenue
- **Instant cryptocurrency settlement** — funds hit your wallet immediately, not in 3–5 business days
- **No chargebacks** — Bitcoin payments are final and irreversible
- **Privacy-preserving** — no KYC forms, account approval delays, or customer data harvested by payment processors
- **Expand your market** — tap into the global Bitcoin economy and crypto-native customers
- **Simple installation** — single PHP file, works with standard WordPress/WooCommerce hosting

## How It Works

<p align="center">
  <img src="docs/assets/architecture.svg" alt="How Anypay WooCommerce works in the Anypay stack" width="100%" />
</p>

The payment flow has four stages, all automated:

1. **Customer Checkout** — Shopper selects the "Anypay" payment method and clicks "Place order." The plugin calculates the Bitcoin equivalent of their cart total using the [Anypay conversion API](https://api.anypay.global/convert) and displays the amount due in BTC before final confirmation.

2. **Invoice Created** — When the order is submitted, the plugin calls the Anypay invoice API (`POST /invoices`) with the order total, your configured Bitcoin address, a redirect URL back to your store, and a webhook URL for payment notifications. The API returns a unique invoice UID.

3. **Customer Pays** — The shopper is redirected to `https://pos.anypay.global/invoices/{uid}`, where they scan a QR code or copy a payment URI to send Bitcoin from any wallet. The invoice page shows real-time payment status and confirms when the transaction is seen on-chain.

4. **Order Confirmed** — Anypay monitors the blockchain and sends a webhook to your store when payment is confirmed. The plugin's callback handler (`wc-api=wc_gateway_anypay`) verifies the invoice UID, updates the WooCommerce order to "Processing," and marks it as paid. The customer is redirected to your order confirmation page.

All invoice records are stored in a custom WordPress database table (`wp_woocommerce_anypay_invoices`) so you can reconcile payments and troubleshoot if needed.

## Quickstart / How to Use It

### Prerequisites

- WordPress 4.0 or later
- [WooCommerce](https://woocommerce.com) installed and activated
- PHP 5.6 or later
- A Bitcoin address where you want to receive payments

### Manual Installation

1. **Download the plugin file:**

   ```bash
   curl -o anypay_woocommerce.php \
     https://raw.githubusercontent.com/anypay/woocommerce/master/trunk/anypay_woocommerce.php
   ```

2. **Place the file in your WordPress plugins folder:**

   ```bash
   # Example path — adjust for your WordPress installation
   mv anypay_woocommerce.php /var/www/html/wp-content/plugins/
   ```

3. **Activate the plugin:**

   Log in to your WordPress admin dashboard, navigate to **Plugins**, find "Anypay WooCommerce," and click **Activate**.

4. **Configure your Bitcoin address:**

   - Go to **WooCommerce → Settings → Payments**
   - Click **Anypay Gateway**
   - Enter your **BSV Address** (or Bitcoin address — the plugin currently defaults to Bitcoin SV but works with any Bitcoin-compatible address)
   - Optionally add your **Store Name** and **Email** for support and promotion
   - Click **Save changes**

5. **Test a purchase:**

   Add a product to your cart, proceed to checkout, select "Anypay" as the payment method, and complete the order. You'll be redirected to an Anypay invoice. Pay from a test wallet to confirm the flow works end-to-end.

### Configuration Notes

- The plugin auto-generates an anonymous Anypay API access token on first setup and stores it in your WordPress options table. This token is used to authenticate invoice creation and address updates.
- Real-time currency conversion from your WooCommerce store currency (USD, EUR, etc.) to Bitcoin is handled by `https://api.anypay.global/convert/{amount}-{currency}/to-BSV`.
- Webhook callbacks are sent to `https://yourstore.com/?wc-api=wc_gateway_anypay` — ensure this URL is publicly accessible and not blocked by firewalls or security plugins.

## Next Moves for Growth

This repository is **actively maintained** but has several high-leverage opportunities for improvement:

1. **Multi-chain support** — The plugin currently defaults to Bitcoin SV (BSV) in the API calls. Update the plugin to let merchants choose their preferred coin (BTC, ETH, BCH, LTC, stablecoins like USDC or USDT) from the settings page and pass the selected currency to the Anypay invoice API. This aligns with Anypay's current multi-chain positioning and the brand tagline "Bitcoin &amp; Stablecoin Payments For Business."

2. **WordPress Plugin Directory submission** — The plugin references `http://wordpress.org/plugins/anypay-woocommerce/` in its header but isn't yet published there. Publish to the official directory to make installation a one-click process via the WordPress admin UI and reach thousands more WooCommerce merchants.

3. **Modern WordPress compatibility testing** — The plugin header states "Tested up to: 4.9.7" (WordPress from 2018). Test with current WordPress (6.x) and WooCommerce (8.x) versions, update the compatibility metadata, and add automated compatibility checks in CI.

4. **Security hardening review** — Audit SQL queries, sanitization, and nonce checks. The plugin already uses `esc_sql()`, `sanitize_text_field()`, and `intval()` throughout, but a formal security review and WordPress.org Plugins Team vetting would increase merchant confidence.

5. **Add invoice management UI** — The plugin stores invoices in `wp_woocommerce_anypay_invoices` but doesn't expose them in the admin dashboard. Add a simple admin page under WooCommerce to list and filter invoices, show payment status, and link to Anypay's invoice viewer for support troubleshooting.

6. **Internationalization (i18n)** — The plugin uses hardcoded English strings. Wrap all user-facing text in WordPress translation functions (`__()`, `_e()`) with the `anypay` text domain so the plugin can be translated into other languages through translate.wordpress.org.

7. **GitHub Actions CI** — Add automated testing (PHP linting, WordPress Coding Standards checks, and basic WooCommerce integration tests) on every push to catch regressions early and signal plugin quality to prospective users.

## Anypay Ecosystem &amp; License

**Anypay WooCommerce** is part of [Anypay](https://www.anypayx.com) — Bitcoin &amp; Stablecoin payments for business. Merchants and developers use Anypay to accept BTC, ETH, and stablecoins such as USDC, USDT, RLUSD, and NUSD through invoices, APIs, SDKs, webhooks, WooCommerce, and mobile POS.

| Project | Role |
| --- | --- |
| [anypay](https://github.com/anypay/anypay) | Invoice &amp; payments platform / API (`@anypay/server`) |
| [anypay-sdk](https://github.com/anypay/anypay-sdk) | TypeScript SDK for browser &amp; Node.js (`@anypay/client`) |
| [web3-checkout-vite](https://github.com/anypay/web3-checkout-vite) | Current checkout UI (`checkout.anypayx.com`) |
| [walletbot](https://github.com/anypay/walletbot) | Self-custody headless wallet (`@anypay/walletbot`) |
| [anypayx.com](https://github.com/anypay/anypayx.com) | Marketing site, merchant dashboard, and developer docs |
| [merchant-app](https://github.com/anypay/merchant-app) | iOS &amp; Android point-of-sale |
| **anypay-woocommerce** (this repo) | Official WooCommerce payment gateway plugin |

**Related plugins and integrations:**

| Project | Description |
| --- | --- |
| [prices](https://github.com/anypay/prices) | Real-time cryptocurrency price feeds and conversion APIs |
| [plugin-shopify](https://github.com/anypay/plugin-shopify) | Anypay for Shopify stores |

### License

This plugin is licensed under the [GNU General Public License v2.0 or later](https://www.gnu.org/licenses/gpl-2.0.html).

You are free to use, modify, and distribute this software under the terms of the GPL. See the plugin header in [`trunk/anypay_woocommerce.php`](trunk/anypay_woocommerce.php) for full license details.

---

<p align="center">
  <a href="https://www.anypayx.com"><img src="https://raw.githubusercontent.com/anypay/anypayx.com/master/public/logo/logo_single.svg" alt="Anypay" width="56" /></a><br/>
  <sub>Bitcoin &amp; Stablecoin Payments For Business · <a href="https://www.anypayx.com">anypayx.com</a> · <a href="https://x.com/xanypay">@xanypay</a></sub>
</p>
