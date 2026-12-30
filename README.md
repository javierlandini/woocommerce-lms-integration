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

## Courses from Litmos

Courses are imported from Litmos into the `course` post type:

```bash
ddev wp lmscc courses sync            # uses the feed cached for an hour (transient)
ddev wp lmscc courses sync --force    # fetch the feed again
ddev wp lmscc courses sync --dry-run  # show what would change
ddev wp lmscc courses clear-cache
```

Without credentials it reads a local mock of the Litmos API
(`/wp-json/lmscc-mock/v1/courses`, served from `data/litmos-courses.json`, enabled only when
`WP_ENVIRONMENT_TYPE` is `local` or `development`). To use a real Litmos account, set
`LITMOS_API_BASE` and `LITMOS_API_KEY` in the gitignored `.ddev/.env` and run `ddev restart`.

Litmos owns a course's title, descriptions and active status (inactive courses become drafts).
WordPress owns price, member price and eligibility: the feed price only seeds a new course.
Each post stores a hash of its source record, so a sync with no changes writes nothing.

Catalog: https://lms-commerce.ddev.site/courses/ (schema.org `ItemList`), and one page per
course with schema.org `Course` JSON-LD including the offer.

## Theme

`catalog-child` is a child of Storefront (WooCommerce's free classic theme). It only presents
data, read through the plugin's `lmscc_get_course()` and `lmscc_format_price()` helpers, and the
JSON-LD comes from the plugin. To run it on Divi, change `Template: storefront` to `Template: Divi`
in `style.css`; the PHP templates keep working unless a Divi Theme Builder template overrides them.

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
2. Mock Litmos feed, WP-CLI sync, catalog templates with schema.org JSON-LD ✅
3. Courses as WooCommerce virtual products, member pricing, Litmos ID on order items
4. Stripe test mode via WooCommerce Stripe Gateway, refunds via Stripe CLI
5. Action Scheduler jobs: Litmos enrollment and HubSpot contact + deal upsert
6. Feature flag, Playwright purchase test, architecture write-up
