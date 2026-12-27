# Chipmunk Theme
 
<p>
  <strong>A free and open-source WordPress theme for directory websites</strong>
</p>
 
<p>
  <a href="https://github.com/chipmunktheme/chipmunk/blob/main/LICENSE">
      <img src="https://img.shields.io/badge/license-GPL--3.0-blue.svg" alt="License">
    </a>
    <a href="https://github.com/chipmunktheme/chipmunk/releases">
      <img src="https://img.shields.io/badge/version-2.0.0-green.svg" alt="Version">
    </a>
  </p>
 
---
 
## Overview
 
Chipmunk is a clean, modern WordPress theme built specifically for **content curation websites**. Whether you're building a marketing resource hub, establishing authority in your niche, or creating a community-driven collection, Chipmunk makes it ridiculously easy—no coding skills required.
 
Built with professional development practices and optimized for speed, Chipmunk combines powerful curation features with a highly customizable interface that both site owners and visitors will love.
 
## Features

- **Custom Resource Post Type** - Dedicated post type with hierarchical collections and flexible tags
- **AJAX-Powered Browsing** - Infinite scroll with advanced filtering and sorting options
- **Community Engagement** - Bookmarks, upvotes, ratings, and user submissions
- **Visual Customizer** - 80+ theme options for colors, typography, and layout
- **Fully Responsive** - Mobile-first design that looks great on all devices
- **Modern Build Tools** - Gulp-based asset pipeline with SCSS and PSR-4 autoloading
- **Translation Ready** - Full i18n support with .pot files
- **SEO & Social** - Open Graph meta tags and semantic HTML5 markup
 
## Requirements
 
- PHP >= 7.4
- WordPress >= 5.0
- [Composer](https://getcomposer.org/) (for dependency management)
- [Node.js](https://nodejs.org/) >= 12.0 (for local development)
- MySQL >= 5.7 OR MariaDB >= 10.2
 
### Recommended
- PHP >= 8.0
- MySQL >= 8.0
- WordPress >= 6.0
 
## Installation
 
### Standard Installation
 
1. **Download the theme**
   ```bash
      git clone https://github.com/chipmunktheme/chipmunk.git
      cd chipmunk
      ```
    
2. **Install PHP dependencies**
   ```bash
      composer install --no-dev
      ```
    
   > **Note:** You'll need an Advanced Custom Fields Pro license key. Set it in your environment or use composer config:
      > ```bash
      > composer config http-basic.connect.advancedcustomfields.com your-key your-key
      > ```
    
3. **Upload to WordPress**
   - Copy the entire theme folder to `wp-content/themes/chipmunk`
      - Activate the theme in WordPress Admin → Appearance → Themes
    
4. **Configure the theme**
   - Navigate to Appearance → Customize
      - Configure your logo, colors, fonts, and features
      - Save and publish your changes
    
### Quick Start with Pre-built Assets
 
If you just want to use the theme without building assets:
 
1. Download or clone the repository
2. Run `composer install --no-dev`
3. Upload to `wp-content/themes/`
4. Activate and configure
 
The theme comes with pre-built assets in `static/dist/`, so you can use it immediately.
 
## Local Development
 
### Prerequisites
 
- PHP >= 7.4 with Composer
- Node.js >= 18.0 with npm
- Local WordPress development environment ([Local](https://localwp.com/), [XAMPP](https://www.apachefriends.org/), [MAMP](https://www.mamp.info/), etc.)
- Git
 
### Setup
 
1. **Install Node dependencies** (from the theme root)
   ```bash
   npm install
   ```

2. **PHP / Vendor dependencies**
   This repository commits `vendor/` (including `chipmunk-theme/almond` and `advanced-custom-fields-pro`), so you do **not** need to run `composer install` unless you are intentionally updating PHP packages (which requires an ACF Pro license key).

3. **Activate the theme**
   - Log in to WordPress Admin
   - Go to Appearance → Themes
   - Activate the theme
 
### Development Workflow
 
The theme uses a root-level Node build pipeline ([`scripts/build.mjs`](scripts/build.mjs)) powered by **Dart Sass** and **esbuild**:

- `npm run build` - Compile SCSS, bundle/minify JS, copy static assets, and regenerate `static/dist/manifest.json` + `static/dist/entrypoints.json`
- `npm run watch` - Watch `static/src/` and rebuild automatically on change

> **Note:** `vendor/chipmunk-theme/almond/gulpfile.js` is an upstream legacy Gulp 3 build file for Almond itself and does **not** build this theme's `static/src/` assets.

### Custom Post Type & Taxonomy Slugs (Zero-Migration Support)

By default, Curato registers `resource`, `resource-collection`, and `resource-tag`. To match an existing directory site (e.g., `tools` / `tool-category` on a site migrating from JetEngine or CPT UI), configure them under **WordPress Admin → Chipmunk → Directory** or define constants in `wp-config.php`:

```php
define('CURATO_RESOURCE_POST_TYPE', 'tools');
define('CURATO_COLLECTION_TAXONOMY', 'tool-category');
define('CURATO_TAG_TAXONOMY', 'tool-tag');
define('CURATO_WEBSITE_META_KEY', 'tool_url'); // optional fallback meta key
define('CURATO_REGISTER_DIRECTORY_TYPES', true); // set false if JetEngine/CPT UI registers them
```

After changing slugs, go to **Settings → Permalinks** and click **Save Changes** to flush rewrite rules.
 
### File Structure
 
```
chipmunk/
├── includes/                   # PHP classes (PSR-4 autoloaded)
│   ├── Setup.php              # Theme initialization
│   ├── Assets.php             # Asset management
│   ├── Features.php           # Post types, taxonomies, menus
│   ├── Customizer.php         # Theme customization options
│   ├── Helpers.php            # Utility functions
│   ├── Query.php              # Custom database queries
│   ├── Actions.php            # AJAX handlers
│   ├── Extensions/            # Core features (bookmarks, upvotes, etc.)
│   ├── Addons/                # Optional addons (members, ratings)
│   └── Vendors/               # Third-party integrations
│
├── templates/                 # Template partials
│   ├── partials/             # Reusable components
│   ├── sections/             # Content sections
│   ├── shortcodes/           # Shortcode templates
│   └── addons/               # Addon templates
│
├── static/
│   ├── src/                  # Source files (for development)
│   │   ├── styles/          # SCSS files
│   │   └── scripts/         # JavaScript modules
│   └── dist/                # Compiled assets (for production)
│       ├── css/
│       ├── js/
│       └── manifest.json    # Asset version map
│
├── vendor/                    # Composer dependencies
│   └── chipmunk-theme/
│       └── almond/           # Build system
│           ├── gulpfile.js
│           └── package.json
│
├── functions.php             # Theme entry point
├── style.css                 # Theme metadata
├── *.php                     # WordPress template files
└── composer.json             # PHP dependencies
```
 
## Configuration
 
### Theme Options
 
Access all theme settings via **WordPress Admin → Appearance → Customize**:
 
#### General Settings
- **Logo** - Upload your site logo
- **Favicon** - Set browser icon
- **Colors** - Primary color, link color, background, sections
- **Typography** - Choose Google Fonts for body and headings
- **Layout** - Content width (6-12 columns)
 
#### Features
- **Bookmarks** - Enable/disable bookmark functionality
- **Upvotes** - Enable/disable voting system
- **Submissions** - Enable user-submitted resources
- **Views** - Track and display view counts
- **Comments** - Enable/disable comments on resources
- **Ratings** - Enable 5-star rating system (addon)
 
#### Social Settings
- **Social Profiles** - Link to your social media accounts
- **Share Buttons** - Configure social sharing options
 
#### Advanced
- **reCAPTCHA** - Add site key and secret for spam protection
- **Custom CSS** - Add your own CSS without editing files
- **Scripts** - Add custom JavaScript (header/footer)
 
### Addons
 
Optional addons can be enabled in the Customizer:
 
- **Members** - User registration, login, and member profiles
- **Ratings** - 5-star rating system for resources
 
### Custom Post Type: Resources
 
The theme registers a custom post type called "Resources" with:
 
- **Taxonomies:**
  - `resource-collection` (hierarchical, like categories)
    - `resource-tag` (flat, like tags)
   
- **Features:**
  - Featured images
    - Excerpts
    - Comments
    - Editor (Gutenberg)
    - REST API support
   
- **Custom Fields** (via ACF):
  - External URLs
    - Custom metadata
    - Additional resource information
   
### Shortcodes
 
Available shortcodes:
 
- `[chipmunk-counter]` - Display resource counter
- `[chipmunk-submit]` - Display submission form
 
## Customization
 
### Adding Custom Styles
 
**Option 1: Customizer (recommended)**
- Go to Appearance → Customize → Additional CSS
- Add your custom CSS
 
**Option 2: Child Theme**
1. Create a child theme following [WordPress guidelines](https://developer.wordpress.org/themes/advanced-topics/child-themes/)
2. Add your custom styles to the child theme's `style.css`
 
**Option 3: Modify Source (for developers)**
1. Edit SCSS files in `static/src/styles/`
2. Run `gulp watch` to compile
3. Built CSS appears in `static/dist/css/`
 
### Adding Custom JavaScript
 
**Customizer method:**
- Appearance → Customize → Custom Scripts
- Add scripts to header or footer sections
 
**Developer method:**
1. Add modules to `static/src/scripts/modules/`
2. Import in `static/src/scripts/theme.js`
3. Run `gulp watch` to compile
 
### Creating Custom Templates
 
1. Copy a template file (e.g., `page.php`)
2. Add template name comment at the top:
   ```php
      <?php
   /**
    *     * Template Name: My Custom Template
    */
    ```
   3. Modify the template as needed
4. Select the template in the page editor
 
## Updating
 
### From Git
 
```bash
cd wp-content/themes/chipmunk
git pull origin main
composer install --no-dev
```
 
### Manual Update
 
1. Backup your current theme
2. Download the latest release
3. Replace theme files (keep `static/dist/` if you haven't modified it)
4. Run `composer install --no-dev`
 
> **Note:** Always backup your database and files before updating.
 
## Troubleshooting
 
### Styles not loading?
 
1. Check that `static/dist/` folder exists with CSS files
2. Run `gulp` to rebuild assets
3. Clear WordPress cache
4. Check file permissions
 
### Features not working?
 
1. Ensure all Composer dependencies are installed
2. Check that ACF Pro is properly authenticated
3. Verify PHP version meets requirements
4. Enable WordPress debug mode to see errors
 
### Build errors?
 
1. Delete `node_modules` and run `npm install` again
2. Check Node.js version (>= 12.0)
3. Try `npm cache clean --force`
 
### reCAPTCHA not working?
 
1. Verify you're using reCAPTCHA v2
2. Check Site Key and Secret Key in Customizer
3. Ensure keys match your domain
4. Check browser console for JavaScript errors
 
## Contributing
 
We welcome contributions from the community! Here's how you can help:
 
- **Report bugs** - Open an issue with details and steps to reproduce
- **Suggest features** - Share your ideas for improvements
- **Submit pull requests** - Fix bugs or add features
- **Improve documentation** - Help make these docs better
- **Share feedback** - Let us know how you're using Chipmunk
 
Please read [CONTRIBUTING.md](CONTRIBUTING.md) for details on our code of conduct and the process for submitting pull requests.
 
## Support
 
- **Documentation** - You're reading it!
- **Issues** - [GitHub Issues](https://github.com/chipmunktheme/chipmunk/issues)
- **Discussions** - [GitHub Discussions](https://github.com/chipmunktheme/chipmunk/discussions)
 
## Credits
 
### Creator
**Piotr Kulpinski**
- Website: [kulpinski.dev](https://kulpinski.dev)
- Email: piotr@kulpinski.pl
 
### Built With
- [WordPress](https://wordpress.org/) - Content management system
- [Advanced Custom Fields Pro](https://www.advancedcustomfields.com/) - Custom field management
- [Gulp](https://gulpjs.com/) - Build system and task runner
- [SCSS](https://sass-lang.com/) - CSS preprocessing
- Many other [open-source libraries](composer.json)
 
## License
 
Chipmunk Theme is open-source software licensed under the [GNU General Public License v3.0](LICENSE).
 
You are free to use, modify, and distribute this theme under the terms of the GPL-3.0 license.
 
## Changelog
 
See [CHANGELOG.md](CHANGELOG.md) for a detailed version history.
 
---
 
<p align="center">
    <a href="https://github.com/chipmunktheme/chipmunk">GitHub</a> •
    <a href="https://github.com/chipmunktheme/chipmunk/issues">Issues</a> •
    <a href="https://github.com/chipmunktheme/chipmunk/discussions">Discussions</a>
  </p>
