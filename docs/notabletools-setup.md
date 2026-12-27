# Using Curato for Notable Tools (`notabletools.com`)

Curato stays white-label and reusable. You apply Notable Tools' structure, branding, and content compatibility via configuration rather than hardcoding brand values into the theme.

## 1. Preserve Existing URLs & SEO Structure

`notabletools.com` currently serves directory content via:

- Archive: `/tools/`
- Single listing: `/tools/<slug>/`
- Categories: `/tool-category/<slug>/`

Configure these in **WP Admin → Directory** (under the theme's settings menu) or in `wp-config.php`:

```php
define('CURATO_RESOURCE_POST_TYPE', 'tools');
define('CURATO_COLLECTION_TAXONOMY', 'tool-category');
define('CURATO_TAG_TAXONOMY', 'tool-tag');
define('CURATO_WEBSITE_META_KEY', ''); // Set to your JetEngine website/affiliate URL meta key if different
```

### Coexisting with JetEngine vs. Replacing It

- **Option A — Keep JetEngine active during transition:** Set `CURATO_REGISTER_DIRECTORY_TYPES` to `false` (or check *External CPT registration* in the Directory settings tab). Curato will use JetEngine's existing `tools` CPT and `tool-category` taxonomy without registration conflicts.
- **Option B — Replace JetEngine:** Leave `CURATO_REGISTER_DIRECTORY_TYPES` as `true`. Once JetEngine is deactivated, Curato registers `tools` and `tool-category` with matching rewrite slugs (`with_front => false`).

After saving either option, go to **Settings → Permalinks → Save Changes** to flush WordPress rewrite rules.

## 2. Branding via Customizer

In **Appearance → Customize**:

- **Site Identity:** Upload the Notable Tools logo (`https://notabletools.com/wp-content/uploads/2025/02/21.png` or an updated SVG/PNG).
- **Theme Options:**
  - Set Copyright text (e.g., `All Rights Reserved | A Part of Newleaf Networks`).
  - Toggle theme credits as desired.
- **Menus:**
  - Assign Header nav (`nav-primary`) with your **Free Tools** dropdown (`QR Code Generator`, `Free Developer Tools`, `Free Policy Page Generator`), **Categories**, **Blog**, and **Submit Your Tool**.
- **SEO / Open Graph:**
  - Because `notabletools.com` already runs **Rank Math SEO**, enable **Disable Open Graph tags** in Curato's Customizer so Rank Math remains the single source of OG/Twitter metadata.

## 3. Dependency & Build Notes

- Run `npm install && npm run build` from the theme root to rebuild `static/dist/` on Node 18+/22.
- The legacy `vendor/chipmunk-theme/almond/gulpfile.js` is only Almond's upstream Gulp 3 config and is no longer needed.
- Bundled ACF Pro (`vendor/advanced-custom-fields-pro/`, v6.6.2) is loaded only when no standalone ACF plugin is active. If you later want zero ACF Pro dependency, the remaining theme uses are limited to `get_field`/`have_rows`/`update_field` on `links`, `submitter`, `is_featured`, and collection `image`.
