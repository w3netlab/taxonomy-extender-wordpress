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
| `taxonomy-extender.php` | Main file: version, constants, loads the modules |
| `modules/settings.php` | Settings > Taxonomy Extender |
| `modules/category-tag-support.php` | Categories and tags on pages, pages in archives |
| `modules/enhanced-*-widget.php` | The two classic widgets |
| `modules/term-selector.php` | The searchable "exclude" list in the widgets |
| `modules/widget-exclusions.php` | Hides the excluded terms, and supports widgets saved up to version 1.2.1 |
| `modules/blocks.php`, `blocks/`, `assets/` | The two blocks and their scripts and styles |
| `modules/freemius-cleanup.php`, `uninstall.php` | Clean up after the Freemius SDK, which was part of the plugin up to 1.2.1 |
| `.wordpress-org/` | Banner, icon, screenshots and Live Preview (SVN `assets/`) |

## History

The first commit is version 1.2.1 exactly as published, tagged `1.2.1`.
WordPress.org is still the place where releases are published. Pushing to GitHub
does not publish anything.

## Work on it

You need Docker Desktop, Node, PHP and Composer. Install the tools once:

```powershell
composer install && npm install
```

Start a local WordPress at <http://localhost:8898> (user `admin`, password
`password`):

```powershell
npm run env:start
```

Check the coding standards and run the static analysis:

```powershell
php dev-vendor/bin/phpcs -q --standard=phpcs.xml.dist
```

```powershell
php dev-vendor/bin/phpstan analyse --memory-limit=1G
```

Run the tests. They use a second WordPress at port 8899, start it first:

```powershell
npm run test:start
```

```powershell
npm run test:php
```

Stop both:

```powershell
npm run env:stop && npm run test:stop
```

Build the release zip and run WordPress.org's Plugin Check on it (the local
WordPress at port 8898 must be running):

```powershell
npm run plugin-check
```

GitHub runs the same checks for every pull request, and PHPUnit on every PHP
version from 7.4 to 8.4, each with a WordPress release of its time: from PHP 7.4
with WordPress 5.9 (the oldest pair the test tools still run) to PHP 8.4 with
the latest WordPress.

## Security

Report a security problem privately, see [SECURITY.md](SECURITY.md).

## More

- [Improvement plan](docs/improvement-plan.md)
- [How to publish a release](docs/release.md)
