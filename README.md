# WooCommerce LMS Integration (demo)

A small WordPress plugin and child theme that sell Litmos courses through WooCommerce
(Stripe in test mode) and sync buyers to HubSpot. Built as an interview portfolio project.

> Work in progress. The full architecture write-up comes in milestone 6.

## Requirements

- [DDEV](https://ddev.com) and Docker

## Setup

```bash
ddev start
ddev setup              # downloads WordPress + WooCommerce, installs the site, activates the plugin
ddev composer install   # dev tools: PHPCS with WordPress Coding Standards
```

Site: https://lms-commerce.ddev.site. Admin: https://lms-commerce.ddev.site/wp-admin,
local-only login `admin` / `admin` (created by `ddev setup`; never use it outside DDEV).

## Coding standards

```bash
ddev composer lint       # phpcs
ddev composer lint:fix   # phpcbf
```

## What's committed

Only project code is in git: `.ddev/`, the plugin in `web/wp-content/plugins/lms-course-commerce/`
and (from milestone 2) the child theme. WordPress core, WooCommerce and other third-party
code are installed by `ddev setup`. Secrets never go in git: they live in a gitignored `.ddev/.env`.

## Milestones

1. DDEV + WooCommerce + PHPCS, plugin skeleton, `course` post type with meta ✅
2. Mock Litmos feed, WP-CLI sync, catalog templates with schema.org JSON-LD
3. Courses as WooCommerce virtual products, member pricing, Litmos ID on order items
4. Stripe test mode via WooCommerce Stripe Gateway, refunds via Stripe CLI
5. Action Scheduler jobs: Litmos enrollment and HubSpot contact + deal upsert
6. Feature flag, Playwright purchase test, architecture write-up
