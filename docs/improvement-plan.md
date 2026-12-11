# Improvement plan

Review of version 1.2.1 (July 2026), done on 11 December 2026.

**In short:** the plugin's own code is clean and safe, but three things need a
release soon. The included Freemius SDK has a known security problem, the
widgets have not saved excluded terms since 1.2.0, and the settings page loses
the first change. All three are fixed in version 1.3.0.

The WordPress.org forum and reviews page are empty, so no user has reported
these problems. I found them by reading the code and then checked each one on a
real WordPress site.

Size: S = hours, M = a day or two, L = a week or more.

## 1. Fixed in 1.3.0

| # | Problem | Why it matters | Size | Risk for existing sites |
| --- | --- | --- | --- | --- |
| 1 | **Freemius SDK 2.11.0 is old.** Version 2.13.5 fixes three security issues. [Freemius rates one as High](https://github.com/Freemius/wordpress-sdk/releases/tag/2.13.5): on a site that opted in, a visitor who is not logged in could plant a harmful admin notice. | Security. Version 1.3.0 removes the SDK completely, see decision D. | M | Low. See "How Freemius was removed". |
| 2 | **Widgets do not save excluded terms (since 1.2.0).** New choices were ignored. Saving an old Tag Cloud widget even deleted its excluded tags. On the block-based Widgets screen the list was missing. | It is the main feature of the widgets. 1.1.3 still worked. | M | Low. Stored data is not moved. Old widgets keep their list and look the same. See "How the widget fix works". |
| 3 | **The first save in Settings was lost.** Switching a feature off the first time switched everything on again. | The settings page looked broken. | S | Low. Saved settings do not change. |
| 4 | **The search in the widget list did nothing.** It said "No matching terms found" but still showed every term. In the Elementor editor the search was not loaded at all. | Hard to use on sites with many terms. | S | None |
| 5 | **Category names showed `&amp;`** in the block settings, and sub-categories were not below their parent. | Confusing lists. | S | None |
| 6 | **Default titles "Categories" and "Tags" were always English.** | Other languages. | S | Low. On a site with a translation, an unchanged default title now shows in that language. |
| 7 | **Old block API version 2.** WordPress warns about it since 6.9, and Plugin Check reports it as an error. | Needed for the future editor. | S | Low. Tested on WordPress 5.8 and 7.2. |
| 8 | **Accessibility of the list:** no group name, "no matches" was not announced, and Enter in the search could submit the form. | Screen readers and keyboard. | S | None |
| 9 | **The block search sent a request for every key.** It now waits until typing stops. | Speed. | S | None |
| 10 | **Readme:** "Tested up to" was 7.0. It also said little about Freemius. That part is gone now. | Trust and guidelines. | S | None |
| 11 | **Live Preview** showed a guide for version 1.1. It now opens a page with sample content and both blocks. | First impression. | S | None. It is only used on WordPress.org. |

### How the widget fix works

WordPress gives every widget an ID. The enhanced widgets were meant to have
their own IDs, but in all versions they used the WordPress ones (`categories`
and `tag_cloud`). Version 1.2.0 started to keep the WordPress widgets too. Then
two widgets had the same ID, and WordPress saved with its own.

In 1.3.0:

- The enhanced widgets have their own IDs, so both kinds are listed.
- Widgets that were saved before stay where they are. If they have excluded
  terms, they still hide them and still show the list.
- Nothing in the database is moved, so going back to 1.2.1 is possible. The old
  widgets then work as they did before. Enhanced widgets that were added with
  1.3.0 would disappear and may have to be added again after the next update.

What users may notice:

- "Enhanced Categories" and "Enhanced Tag Cloud" appear as new widgets.
- A normal Categories or Tag Cloud widget that never had excluded terms no
  longer shows the list. (It did not save in 1.2.x anyway.) They can add the
  enhanced widget instead.
- Terms that a user excluded in 1.2.x were never saved, so they must choose them
  once more. The readme says so.

### How Freemius was removed

The plugin has 18 files now instead of 212, and the zip is about 27 KB instead
of 1 MB. New users see the settings at once, without the opt-in screen. Three
things were needed so that existing sites are safe:

- **Deleting the plugin.** When a user deactivated an older version, Freemius
  asked WordPress to call it when the plugin is deleted. Without Freemius that
  stops with a "critical error", and the plugin cannot be deleted. The small file
  `uninstall.php` prevents this. It must stay in the plugin.
- **Old scheduled tasks** of this plugin are removed.
- **Other plugins with Freemius** on the same site keep working. Freemius shares
  its newest copy between plugins, and that could be the one in this plugin. I
  tested it with an older FooGallery: it changes to its own copy.

Freemius also saved some data in the site's database (options that start with
`fs_`, with the name and email address of people who agreed). Other plugins may
use the same options, so the plugin does not delete them.

In your Freemius account, the product and the people who agreed are still there.
No new data comes from 1.3.0. Sites on older versions still send data until they
update. Export or delete that data there when you are ready.

## 2. Your decisions (11 December 2026)

| # | Question | Decision | Status |
| --- | --- | --- | --- |
| A | Should the plugin delete its settings when it is deleted? | **No**, keep them. | Nothing to change. The settings stay. |
| B | Should the dropdown also hide the sub-categories of an excluded category, like the list does? | **Yes** | In 1.3.0. Only when the hierarchy is on, the same as the list. |
| C | Keep the spacing fix for WordPress's own Categories and Tag Cloud blocks? | **Keep it** | Nothing to change. |
| D | Do you still need Freemius? | **Remove it** | In 1.3.0. |

## 3. Later releases

Version 1.4, in this order:

1. **New screenshots** (S, no risk). The pictures on WordPress.org show an old
   version. Show the two blocks, the settings page and the new list.
2. **Other post types and taxonomies** (L, medium risk). The readme promised it
   for "a future release". Let the user choose which post types get categories
   and tags. New options must be off by default.
3. **Sites with thousands of terms** (M, low risk). The widget list loads every
   term at once. Load the first 100 and search on the server, like the block.
4. **HTML anchor on old WordPress** (S, no risk). Before WordPress 7.0 the
   "HTML anchor" of the blocks is lost, because WordPress did not support it for
   this kind of block.
5. **Colors for the Enhanced Tag Cloud block** (S, low risk). The Categories
   block has color settings, the Tag Cloud block does not.

Small things to fix when you are there:

- When pages have categories but are not in the archives, the numbers next to a
  category still count the pages.
- If the terms cannot be loaded, the block list shows a spinner forever. It
  should show a message.

## 4. What I checked

- **Security of the plugin's own code:** output is escaped, input is cleaned, the
  settings page checks the user's rights and uses the WordPress form protection.
  There are no database queries, uploads or AJAX actions of its own. I found no
  problem. Since 1.3.0 there is no third-party code in the plugin.
- **PHPCS** with the WordPress rules and PHP 7.0 and newer: no errors.
- **Plugin Check 2.2.0:** 5 errors in 1.2.1, none in 1.3.0. Four notices about
  the `exclude` argument stay. Excluding terms is what this plugin does.
- **Speed:** one small setting is read per page. Nothing to fix now.
