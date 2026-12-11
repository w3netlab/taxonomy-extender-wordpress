# Taxonomy Extender For Categories and Tags

WordPress plugin. It adds categories and tags to pages, and gives two widgets and
two blocks (Enhanced Categories, Enhanced Tag Cloud) that can hide chosen terms.

- WordPress.org page: <https://wordpress.org/plugins/taxonomy-extender/>
- Published code (SVN): <https://plugins.svn.wordpress.org/taxonomy-extender/>

`readme.txt` is the text people see on WordPress.org. This file is only for
working on the code.

## Where things are

| Path | What it is |
| --- | --- |
| `taxonomy-extender.php` | Main file: version, constants, Freemius start, loads the modules |
| `modules/settings.php` | Settings > Taxonomy Extender |
| `modules/category-tag-support.php` | Categories and tags on pages, pages in archives |
| `modules/enhanced-*-widget.php` | The two classic widgets |
| `modules/term-selector.php` | The searchable "exclude" list in the widgets |
| `modules/blocks.php`, `blocks/`, `assets/` | The two blocks and their scripts and styles |
| `vendor/freemius/` | Freemius SDK. Other people's code: do not edit, only replace with a new release |
| `.wordpress-org/` | Banner, icon, screenshots and Live Preview (SVN `assets/`) |

## History

The first commit is version 1.2.1 exactly as published, tagged `1.2.1`.
WordPress.org is still the place where releases are published. Pushing to GitHub
does not publish anything.
