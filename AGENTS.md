# Agent Instructions

This document contains instructions for AI agents working on the Anypay WooCommerce plugin.

## Verify CI locally before pushing

Before pushing any changes, run all CI checks locally to ensure they pass:

### 1. PHP Lint (all supported versions)

```bash
cd trunk
find . -name "*.php" -not -path "*/vendor/*" -not -path "*/node_modules/*" -print0 | xargs -0 -n1 php -l
```

If you have multiple PHP versions installed (via phpenv, phpbrew, or Docker):

```bash
# PHP 7.4
php7.4 -l trunk/anypay_woocommerce.php

# PHP 8.0
php8.0 -l trunk/anypay_woocommerce.php

# PHP 8.1
php8.1 -l trunk/anypay_woocommerce.php

# PHP 8.2
php8.2 -l trunk/anypay_woocommerce.php

# PHP 8.3
php8.3 -l trunk/anypay_woocommerce.php
```

### 2. PHPCS (WordPress and WooCommerce coding standards)

```bash
# Install dependencies if not already installed
composer install

# Configure PHPCS
vendor/bin/phpcs --config-set installed_paths vendor/wp-coding-standards/wpcs,vendor/phpcompatibility/phpcompatibility-wp,vendor/woocommerce/woocommerce-sniffs

# Run WordPress-Extra standards
vendor/bin/phpcs --standard=WordPress-Extra --ignore=*/vendor/*,*/node_modules/*,*/build/* trunk

# Run PHP compatibility check
vendor/bin/phpcs --standard=PHPCompatibility --runtime-set testVersion 7.4- --ignore=*/vendor/*,*/node_modules/*,*/build/* trunk
```

### 3. Build WooCommerce Blocks JavaScript

```bash
cd trunk
npm ci
npm run build

# Verify build artifacts exist
ls -la build/index.js build/index.asset.php
```

### 4. WordPress Plugin Check (requires WordPress environment)

If you have wp-env or a local WordPress install:

```bash
# Using wp-env (recommended)
npx @wordpress/env start
npx @wordpress/env run cli wp plugin install plugin-check --activate
npx @wordpress/env run cli wp plugin-check run anypay-woocommerce

# Or with WP-CLI on local WordPress:
wp plugin install plugin-check --activate
wp plugin-check run anypay-woocommerce
```

### 5. Manual testing checklist

Before pushing, verify:

- [ ] PHP syntax check passes on PHP 7.4, 8.0, 8.1, 8.2, 8.3
- [ ] PHPCS passes with WordPress-Extra and PHPCompatibility
- [ ] WooCommerce Blocks JS builds without errors
- [ ] Plugin activates without errors
- [ ] No PHP notices or warnings on activation
- [ ] Admin settings page loads and saves correctly
- [ ] Test checkout flow (can use test mode if Anypay supports it)
- [ ] Webhook endpoint responds correctly to test payloads

## WordPress.org Deployment

**IMPORTANT**: Nothing deploys to WordPress.org automatically. A merge to `master` does NOT deploy to the plugin directory. Resubmitting needs Steven's explicit OK.

To deploy to WordPress.org after this PR is merged:

1. Verify the plugin works in a production-like environment
2. Run the manual **Deploy to WordPress.org** GitHub Actions workflow (`.github/workflows/deploy-wordpress.yml`) from `master`: type the confirmation text, run once with dry run on to review the SVN change set, then again with dry run off. It calls `bin/deploy-wordpress.sh`.
3. Or manually check out the WordPress.org SVN repo and commit:

```bash
# Checkout the SVN repo
svn co https://plugins.svn.wordpress.org/anypay-woocommerce anypay-svn

# Copy trunk to SVN trunk
cp -r trunk/* anypay-svn/trunk/

# Copy assets
cp -r assets anypay-svn/

# Commit to SVN
cd anypay-svn
svn add trunk/* --force
svn ci -m "Release version 1.0.0 - Major security and compliance update"

# Tag the release
svn cp trunk tags/1.0.0
svn ci -m "Tagging version 1.0.0"
```

## Development Workflow

1. Create a feature branch: `git checkout -b cursor/feature-name-97fa`
2. Make changes in `trunk/`
3. Run all local checks (see above)
4. Build JavaScript: `cd trunk && npm run build && cd ..`
5. Commit built files: `git add trunk/build/`
6. Push: `git push -u origin cursor/feature-name-97fa`
7. Create PR via ManagePullRequest tool

## Common Issues

### PHPCS Warnings

Some PHPCS warnings may be acceptable if properly justified:

- **WordPress.WP.AlternativeFunctions**: Acceptable for `wp_remote_post()` and `file_get_contents('php://input')` in webhook handler
- **WordPress.DB.PreparedSQL**: Acceptable if using `$wpdb->prepare()` or typed format strings

### Plugin Check Warnings

Acceptable warnings that may appear:

- External service calls (documented in readme.txt External Services section)
- Use of WooCommerce functions (expected for a WooCommerce extension)

## Testing with wp-env

The easiest way to test locally is with wp-env:

```bash
# From project root
npx @wordpress/env start

# Install WooCommerce
npx @wordpress/env run cli wp plugin install woocommerce --activate

# Access at http://localhost:8888
# Admin: http://localhost:8888/wp-admin (admin/password)
```
