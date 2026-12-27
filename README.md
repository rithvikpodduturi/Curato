# Curato

**A white-label WordPress theme for software directories and product launch leaderboards.**

![Curato Theme Preview](screenshot.png)

Curato combines a structured directory CMS with Product Hunt-style discovery mechanics—tabbed launch leaderboards, vertical upvote buttons, pricing badges, Maker attribution, ratings, bookmarks, and spam-protected community submissions—while staying fast and configurable through the WordPress Customizer.

---

## Features

- **Product Launch Leaderboard** — Tabbed `Today`, `This Week`, `This Month`, and `All Time` rankings ordered by upvotes, with automatic fallback to the first non-empty window. Available on the homepage and anywhere via `[curato-leaderboard]`.
- **Launch List & Multiple Layouts** — Choose between `Launch List (Product Hunt style)`, `Card`, `Card (blank)`, `Tile`, or `List` views in **Appearance → Customize → Resources**.
- **Timestamped Upvotes & Rate Limiting** — AJAX upvote toggles with live counter sync across all buttons on the page, UTC vote logs (`_curato_upvote_log`), and per-voter transient rate limiting.
- **Native Launch Details Meta Box** — Works with or without ACF Pro: one-line tagline, pricing model badge (`Free`, `Freemium`, `Paid`, `One-time`, `Open Source`), website URL fallback, Maker account linking, and Verified Maker badge.
- **Highlighted Maker Replies** — Comments from the listing's Maker or author are automatically highlighted with a `Maker` badge.
- **Spam-Protected Community Engagement** — **Submissions, upvotes, comments, and bookmarks are all login-only by default** (with Customizer toggles if you ever want to open them to guests). Includes nonce verification, honeypot fields, optional reCAPTCHA v2, pending moderation queue, and Open Graph thumbnail auto-fetch.
- **Zero-Migration CPT & Taxonomy Slugs** — Match any existing WordPress directory structure (such as `/tools/` and `/tool-category/` from JetEngine or CPT UI) without losing URLs or SEO, either by registering the slugs in Curato or reusing an external plugin's registration.
- **Built-in Members & Ratings Addons** — Enable frontend login, registration, profile editing, member dashboard (`Upvoted`, `Bookmarked`, `Submitted`), and 5-star ratings with `Product` JSON-LD schema under **WP Admin → Curato → Addons**.
- **Modern Asset Pipeline** — Root-level Node build powered by **Dart Sass** and **esbuild** with pre-built assets committed in `static/dist/`.

---

## Requirements

- WordPress >= 6.0 (minimum 5.0)
- PHP >= 8.0 (minimum 7.4)
- Node.js >= 18.0 & npm *(only required when rebuilding SCSS/JS)*

---

## Installation

1. Clone or download this repository into `wp-content/themes/curato`.
2. Activate **Curato** under **Appearance → Themes**.
3. Configure your site identity, colors, fonts, layout, and spam protection under **Appearance → Customize**.
4. *(Optional)* Enable **Members** and **Ratings** under **WP Admin → Curato → Addons**.

> `vendor/` and compiled assets in `static/dist/` are already included, so no `composer install` or `npm run build` step is required just to activate the theme.

---

## Configuring Post Types & Taxonomies

By default, Curato registers `resource`, `resource-collection`, and `resource-tag`. To match an existing directory site (for example, `tools` and `tool-category` on a site using JetEngine or CPT UI), configure them in **WP Admin → Curato → Directory** or in `wp-config.php`:

```php
define('CURATO_RESOURCE_POST_TYPE', 'tools');
define('CURATO_COLLECTION_TAXONOMY', 'tool-category');
define('CURATO_TAG_TAXONOMY', 'tool-tag');
define('CURATO_WEBSITE_META_KEY', 'tool_url');       // optional fallback post meta key
define('CURATO_REGISTER_DIRECTORY_TYPES', true);     // set false if JetEngine/CPT UI registers them
```

After updating slugs, visit **Settings → Permalinks** and click **Save Changes** to flush rewrite rules.

For a full walkthrough using `notabletools.com` as an example, see [`docs/notabletools-setup.md`](docs/notabletools-setup.md).

---

## Shortcodes

| Shortcode | Description |
| --- | --- |
| `[curato-leaderboard title="Top Launches" period="today" limit="10"]` | Renders the tabbed upvote leaderboard (`today`, `week`, `month`, `all`). |
| `[curato-submit title="Submit a Tool"]` | Renders the frontend submission form (login-only by default). |
| `[curato-counter]` | Displays the total count of published directory items. |

---

## Development

Install Node dependencies and rebuild assets from the theme root:

```bash
npm install
npm run build     # one-time production build to static/dist/
npm run watch     # watch static/src/ and rebuild on change
```

The build script ([`scripts/build.mjs`](scripts/build.mjs)) compiles:
- `static/src/styles/theme.scss` → `static/dist/css/theme.css`
- `static/src/styles/admin.scss` → `static/dist/css/admin.css`
- `static/src/scripts/theme.js` → `static/dist/js/theme.js`
- `static/src/assets/` → `static/dist/assets/`
- `static/dist/manifest.json` & `static/dist/entrypoints.json`

### Key Project Structure

```text
curato/
├── includes/
│   ├── Extensions/       # Launches, Upvotes, Bookmarks, Submissions, Views
│   ├── Addons/           # Members & Ratings addons
│   ├── Settings/         # Admin tabs (Directory, Addons, Faker)
│   ├── Config/           # Admin, Assets, Misc (auth guards), Nav, Query
│   ├── Vendors/          # ACF, Almond onboarding, OpenGraph
│   ├── Customizer.php    # WordPress Customizer options
│   ├── Helpers.php       # Slug helpers, template loader, comment template
│   ├── Query.php         # Directory WP_Query helpers
│   ├── Actions.php       # AJAX endpoints (with login-only 403 guards)
│   └── Shortcodes.php    # [curato-leaderboard], [curato-submit], [curato-counter]
├── templates/
│   ├── sections/         # tile-launch, leaderboard, entry-resource, submit, etc.
│   ├── partials/         # stats, icons, filters, header/footer
│   ├── shortcodes/       # Shortcode templates
│   └── addons/           # Members & Ratings views
├── static/
│   ├── src/              # SCSS, JS, logo assets
│   └── dist/             # Compiled production assets & manifest
├── scripts/build.mjs     # Dart Sass + esbuild asset pipeline
├── docs/                 # Deployment & migration guides
└── languages/            # Translation .pot / .po / .mo files
```

---

## Anti-Spam Defaults

Out of the box, the following actions require a signed-in WordPress account:
- **Submissions** (`allow_guest_submissions` = `false`)
- **Upvotes** (`allow_guest_upvotes` = `false`, plus `30`/min transient rate limit)
- **Comments** (`allow_guest_comments` = `false`, enforced on both UI and `wp-comments-post.php`)
- **Bookmarks** (always require a logged-in user)

---

## Contributing

Contributions are welcome — see [`CONTRIBUTING.md`](CONTRIBUTING.md) for local setup, coding conventions, and pull request guidelines.

## License

Licensed under the [GNU General Public License v3.0](LICENSE.md).
