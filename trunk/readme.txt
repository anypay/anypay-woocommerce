=== Anypay for WooCommerce ===
Contributors: brandonbryant, owenkellogg, eddiewillers
Tags: bitcoin, payments, cryptocurrency, ethereum, stablecoins
Requires PHP: 7.4
Requires at least: 6.4
Tested up to: 6.7
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Bitcoin, Ethereum, and stablecoins (USDC, USDT) directly on your WooCommerce store. Instant settlement, no custody, no chargebacks.

== Description ==

**Anypay for WooCommerce** enables WordPress merchants to accept cryptocurrency payments directly from customers' wallets. Payments flow peer-to-peer from customer to merchant with instant settlement and a fixed 0.1% platform fee.

= Supported Cryptocurrencies =

* Bitcoin (BTC)
* Bitcoin Cash (BCH)
* Bitcoin SV (BSV)
* Ethereum (ETH)
* Litecoin (LTC)
* Dogecoin (DOGE)
* Dash (DASH)
* Stellar (XLM)
* Solana (SOL)
* Polygon (MATIC)
* Avalanche (AVAX)
* Binance Chain (BNB)
* Stablecoins: USDC, USDT, RLUSD, NUSD

= Key Features =

* **Direct wallet-to-wallet payments** – No custody, no KYC friction
* **Instant stablecoin settlement** – Zero volatility risk
* **Automatic order completion** – Webhooks update orders in real-time
* **No chargebacks** – Crypto payments are final
* **Fixed low fee** – 0.1% platform fee, no percentage of sales
* **Easy setup** – Just paste your Anypay API key
* **WooCommerce HPOS compatible** – Fully supports High-Performance Order Storage
* **WooCommerce Blocks ready** – Works with the new checkout experience

= How It Works =

1. Customer selects "Cryptocurrency (Anypay)" at checkout
2. Plugin creates an invoice via the Anypay API
3. Customer is redirected to Anypay Checkout to complete payment
4. When payment is confirmed, a webhook updates the order status automatically
5. Funds arrive directly in your wallet

= External Services =

This plugin relies on the following external services operated by Anypay:

**Anypay Invoice API** (`https://api.anypayx.com`)
* **Purpose**: Creates payment invoices when customers check out
* **Data sent**: Order total, order ID, return URL, webhook URL, WordPress site URL
* **When**: Every time a customer selects Anypay as payment method
* **Terms**: [https://anypayx.com/terms](https://anypayx.com/terms)
* **Privacy**: [https://anypayx.com/privacy](https://anypayx.com/privacy)

**Anypay Checkout** (`https://anypayx.com`)
* **Purpose**: Displays payment options and processes cryptocurrency transactions
* **Data sent**: Invoice UID (redirected from your store)
* **When**: After invoice creation, customer is redirected to complete payment
* **Terms**: [https://anypayx.com/terms](https://anypayx.com/terms)
* **Privacy**: [https://anypayx.com/privacy](https://anypayx.com/privacy)

Your Anypay API key is transmitted via HTTP Basic Authentication to authenticate invoice creation requests. No customer personal data is stored or transmitted to Anypay beyond the order total and order ID.

== Installation ==

= Minimum Requirements =

* WordPress 5.8 or higher
* WooCommerce 7.0 or higher
* PHP 7.4 or higher
* An Anypay account with API key

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to **Plugins → Add New**
3. Search for "Anypay for WooCommerce"
4. Click **Install Now** and then **Activate**

= Manual Installation =

1. Download the plugin ZIP file
2. Upload to `/wp-content/plugins/` and extract
3. Activate the plugin through the **Plugins** menu in WordPress

= Configuration =

1. Go to **WooCommerce → Settings → Payments**
2. Find **Anypay** and click **Manage**
3. Enable the payment method
4. Enter your **Anypay API key** (get yours at [anypayx.com](https://anypayx.com))
5. Customize the title and description if desired
6. Save changes

Your webhook endpoint is automatically registered at:
`https://your-site.com/?wc-api=wc_gateway_anypay`

== Frequently Asked Questions ==

= Do I need an Anypay account? =

Yes. Register for free at [https://anypayx.com/auth/register/](https://anypayx.com/auth/register/). You'll receive an API key to paste into the plugin settings.

= Which cryptocurrencies can I accept? =

Bitcoin (BTC), Bitcoin Cash (BCH), Bitcoin SV (BSV), Ethereum (ETH), Litecoin (LTC), Dogecoin (DOGE), Dash (DASH), Stellar (XLM), Solana (SOL), Polygon (MATIC), Avalanche (AVAX), Binance Chain (BNB), and stablecoins USDC, USDT, RLUSD, and NUSD across supported networks.

= Are there transaction fees? =

Anypay charges a fixed 0.1% platform fee, automatically taken as a multi-output split when payments are made. No monthly fees, no percentage of sales.

= Do payments go through Anypay or directly to my wallet? =

Payments go directly from your customer's wallet to your wallet. Anypay does not custody funds. The 0.1% fee is taken automatically as part of the transaction.

= What about chargebacks? =

Cryptocurrency payments are final and irreversible. There are no chargebacks.

= Is this compatible with WooCommerce High-Performance Order Storage (HPOS)? =

Yes. This plugin declares full HPOS compatibility.

= Does this work with WooCommerce Blocks checkout? =

Yes. This plugin includes a WooCommerce Blocks integration for the new block-based Cart and Checkout experience.

= How do I test the plugin? =

Create a test order in WooCommerce, select Anypay as the payment method, and complete a small transaction using a test wallet. The plugin includes detailed order notes and a local invoice tracking table for reconciliation.

= Where can I get support? =

For plugin support, use the [WordPress.org support forum](https://wordpress.org/support/plugin/anypay-woocommerce/). For Anypay account or API questions, contact [support@anypayx.com](mailto:support@anypayx.com).

== Screenshots ==

1. Admin settings panel
2. Customer checkout experience

== Changelog ==

= 1.0.1 - TBD =
* Security: Webhook handler now re-fetches invoice from API to verify status before completing orders
* Security: Reject forged webhook payloads that claim paid status when API says unpaid
* Tests: Add security tests for forged webhook scenarios and API verification

= 1.0.0 - 2026-11-28 =
* **Major security and compliance update for WordPress.org resubmission**
* Added: External services disclosure section in readme
* Added: WooCommerce High-Performance Order Storage (HPOS) compatibility
* Added: WooCommerce Blocks payment method integration
* Added: Proper text domain and translatable strings throughout
* Added: Direct file access protection
* Added: Nonce and capability checks (implicit via WooCommerce core)
* Fixed: Version mismatch (Stable tag now matches plugin Version header)
* Fixed: Hardcoded external icon URL replaced with local asset
* Fixed: Database queries now use prepared statements with type formatting
* Fixed: Webhook handler validates all inputs and returns proper HTTP status codes
* Fixed: API error handling with proper user-facing messages
* Fixed: Removed debug console.log output of sensitive data
* Security: Sanitization and escaping on all user inputs and outputs
* Security: Webhook handler validates request structure before processing
* Security: API key stored as password field type in settings
* Updated: Minimum requirements to WordPress 6.4+ (Nov 2023), PHP 7.4+, WooCommerce 8.0+ for modern API compatibility
* Updated: Tested up to WordPress 6.7 and WooCommerce 9.4
* Testing: 75%+ code coverage with comprehensive PHPUnit and Jest test suites
* Testing: Automated CI pipeline with PHP lint, PHPCS, WordPress Plugin Check, PHPUnit (PHP 7.4-8.3), Jest, and build validation
* Improved: Order notes now include invoice UID and transaction hash
* Improved: Better error messages for customers when payment fails

= 0.7.0 - 2023-06-07 =
* Fix plugin error processing checkout
* Migrate to Anypay API keys instead of email-based authentication

= 0.6.2 =
* Escape some user variables before output

= 0.6.1 =
* Updated API endpoint

= 0.6.0 =
* Use Anypay logo instead of multi-coin logo on checkout

= 0.5.1 =
* Update supported WordPress version to 5.9

= 0.5.0 =
* Direct payments to anypay.sv instead of anypayapp.com

= 0.4.0 =
* Report WordPress site URL to Anypay

= 0.3.1 =
* Remove comment of invalid object

= 0.3.0 =
* Change registration to support existing Anypay email addresses
* Old installations must enter Anypay account email to continue

= 0.2.0 =
* Update README to reflect multi-coin support
* Correct version number for upgrades

= 0.1.1 =
* Add 32x32 payment icon
* Rename checkout option to "Anypay (Bitcoin SV)"

= 0.1.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Major security and WordPress.org compliance update. This version adds HPOS and WooCommerce Blocks support, fixes all security issues, and includes proper external services disclosure. Recommended for all users. After upgrading, verify your API key is still configured under WooCommerce → Settings → Payments → Anypay.
