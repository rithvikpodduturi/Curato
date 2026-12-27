# Contributing to Curato

Thanks for helping improve **Curato**!

## Reporting Issues

Open an issue on [GitHub Issues](https://github.com/rithvikpodduturi/Curato/issues) with:
- A clear summary and steps to reproduce
- WordPress version, PHP version, and active plugins
- Any relevant browser console or PHP error log output

## Local Setup

1. Fork and clone the repository into `wp-content/themes/curato`.
2. Install frontend build dependencies:
   ```bash
   npm install
   ```
3. Make changes under `includes/`, `templates/`, or `static/src/`.
4. Rebuild compiled assets before committing changes to `static/src/`:
   ```bash
   npm run build
   ```

## Coding Conventions

- **PHP:** Follow WordPress escaping (`esc_html`, `esc_attr`, `esc_url`, `wp_kses`) and sanitization (`sanitize_key`, `sanitize_text_field`, `esc_url_raw`). Use the `Curato\` PSR-4 namespace under `includes/` and the `curato` text domain for translatable strings.
- **Configurable Slugs:** Never hardcode `'resource'`, `'resource-collection'`, or `'resource-tag'` in queries or templates—use `Curato\Helpers::get_resource_post_type()`, `Curato\Helpers::get_collection_taxonomy()`, and `Curato\Helpers::get_tag_taxonomy()`.
- **CSS / JS:** Keep styles modular in `static/src/styles/` using `--curato--*` CSS custom properties and BEM component classes (`.c-*`, `.l-*`, `.u-*`). Keep JS modules dependency-light under `static/src/scripts/`.
- **Security:** Gate mutating AJAX endpoints with login checks, nonces, and capability checks where applicable.

## Verification Checklist

Before opening a pull request:
- Run `npm run build` and verify zero errors/warnings.
- Run `php -l` on modified PHP files.
- Test with both default slugs (`resource`) and custom slugs (`tools` / `tool-category`) when touching queries or templates.

## Pull Requests

1. Create a feature or fix branch from `main`.
2. Keep commits focused and well-scoped.
3. Describe the change and how you tested it in your PR description.
