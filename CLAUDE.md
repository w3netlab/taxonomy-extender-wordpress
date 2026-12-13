# Taxonomy Extender – notes for Claude

WordPress.org plugin with real users. An update must not break existing sites.

- The owner merges pull requests and publishes releases. Never commit to the
  WordPress.org SVN, never merge, never enable auto-merge.
- Write to the owner in plain, short English. Commands are for PowerShell 7.
- Plugin files are at the repository root (SVN `trunk/`). Directory images are in
  `.wordpress-org/` (SVN `assets/`). `.distignore` lists what does not ship.
- The plugin has no outside services and no third-party code. The owner removed
  the Freemius SDK in 1.3.0. `uninstall.php` and `modules/freemius-cleanup.php`
  must stay, sites that had the SDK need them.
- The plugin keeps its settings when it is deleted. This is the owner's decision.
- After a change run PHPCS, PHPStan and PHPUnit (and `npm run plugin-check`
  before a release), and try it in a real browser: the block
  editor, both Widgets screens, the Customizer and Elementor use this code in
  different ways. `README.md` has the commands, `docs/release.md` the release.
- No build step: the JavaScript and CSS in `assets/` are the files that ship.

Do not rename these, sites have them stored in the database:

- option `taxext_settings` and its keys
- widget IDs `taxext_custom_categories`, `taxext_custom_tag_cloud` (since 1.3.0)
  and the fields `excluded_categories`, `excluded_tags`. Up to 1.2.1 the same
  fields were stored in the WordPress widgets `categories` and `tag_cloud`;
  `modules/widget-exclusions.php` keeps those working
- the widget class names, some page builders store them
- blocks `taxonomy-extender/enhanced-categories`,
  `taxonomy-extender/enhanced-tag-cloud` and their attributes
- filters `taxext_feature_enabled`, `taxext_include_pages_in_archive`,
  `taxext_archive_post_types`
