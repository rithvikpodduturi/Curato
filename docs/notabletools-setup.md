# Using Curato for Notable Tools (`notabletools.com`)

Curato stays white-label and reusable. You can set up Notable Tools completely inside WordPress Admin—no coding or `wp-config.php` edits required.

## 1. Connect Existing `/tools/` Listings (2 Clicks)

1. Activate **Curato** under **Appearance → Themes**.
2. Go to **WP Admin → Curato → Directory**.
3. Select **Connect Existing Listings**:
   - Curato auto-detects JetEngine's `tools` post type and `tool-category` taxonomy.
   - Pick **Tools** as the listings type, **Tool Category** as the category taxonomy, and choose your website/affiliate URL field from the dropdown suggestions.
4. Click **Save Directory Settings**. Permalinks refresh automatically—your `/tools/` and `/tool-category/` URLs keep working immediately.

> Want to deactivate JetEngine later? Switch to **Custom Slugs (Advanced)**, enter `tools` and `tool-category`, uncheck *Do not register post type/taxonomies in Curato*, and save.

## 2. Create Essential Pages & Enable Launch View

Open **WP Admin → Curato → Quick Setup**:
- Click **Enable Launch View** to turn on the Product Hunt-style rows (rank, logo, pricing badge, tagline, comment count, vertical upvote button).
- Click **Create Missing Page(s)** to create and wire **Submit**, **Top Launches**, **Browse All**, **Categories**, and **Blog** automatically.
- To add sections anywhere else, click **`+`** in the WordPress Block Editor and search for **Curato** (or copy a shortcode from the Quick Setup tab for Elementor).

## 3. Branding & SEO in Customizer

In **Appearance → Customize**:
- **Site Identity:** Upload the Notable Tools logo.
- **Theme Options:** Set Copyright text (e.g., `All Rights Reserved | A Part of Newleaf Networks`).
- **Menus:** Assign your header menu (**Free Tools** dropdown, **Categories**, **Blog**, **Submit**).
- **SEO / Open Graph:** Because `notabletools.com` uses **Rank Math SEO**, enable **Disable Open Graph tags** so Rank Math remains the single source of OG/Twitter metadata.
