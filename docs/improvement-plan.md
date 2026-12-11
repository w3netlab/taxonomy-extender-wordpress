# Improvement plan

Review of version 1.2.1 (July 2026), done on 11 December 2026.

**In short:** the plugin's own code is clean and safe, but three things need a
release soon. The included Freemius SDK has a known security problem, the
widgets have not saved excluded terms since 1.2.0, and the settings page loses
the first change. All three are fixed in version 1.3.0, which is ready in the
pull request.

The WordPress.org forum and reviews page are empty, so no user has reported
these problems. I found them by reading the code and then checked each one on a
real WordPress site.

Size: S = hours, M = a day or two, L = a week or more.

## 1. Fixed in 1.3.0

| # | Problem | Why it matters | Size | Risk for existing sites |
| --- | --- | --- | --- | --- |
| 1 | **Freemius SDK 2.11.0 is old.** Version 2.13.5 fixes three security issues. [Freemius rates one as High](https://github.com/Freemius/wordpress-sdk/releases/tag/2.13.5): on a site that opted in, a visitor who is not logged in could plant a harmful admin notice. | Security. Freemius asks to update "as soon as possible". | S | Low. Official files, same settings. |
| 2 | **Widgets do not save excluded terms (since 1.2.0).** New choices were ignored. Saving an old Tag Cloud widget even deleted its excluded tags. On the block-based Widgets screen the list was missing. | It is the main feature of the widgets. 1.1.3 still worked. | M | Low. Stored data is not moved. Old widgets keep their list and look the same. See "How the widget fix works". |
| 3 | **The first save in Settings was lost.** Switching a feature off the first time switched everything on again. | The settings page looked broken. | S | Low. Saved settings do not change. |
| 4 | **The search in the widget list did nothing.** It said "No matching terms found" but still showed every term. In the Elementor editor the search was not loaded at all. | Hard to use on sites with many terms. | S | None |
| 5 | **Category names showed `&amp;`** in the block settings, and sub-categories were not below their parent. | Confusing lists. | S | None |
| 6 | **Default titles "Categories" and "Tags" were always English.** | Other languages. | S | Low. On a site with a translation, an unchanged default title now shows in that language. |
| 7 | **Old block API version 2.** WordPress warns about it since 6.9, and Plugin Check reports it as an error. | Needed for the future editor. | S | Low. Tested on WordPress 5.8 and 7.2. |
| 8 | **Accessibility of the list:** no group name, "no matches" was not announced, and Enter in the search could submit the form. | Screen readers and keyboard. | S | None |
| 9 | **The block search sent a request for every key.** It now waits until typing stops. | Speed. | S | None |
| 10 | **Readme:** "Tested up to" was 7.0. Freemius was described without links or details, which the plugin guidelines ask for. | Trust and guidelines. | S | None |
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

## 2. Needs your decision

| # | Question | My advice | Size | Risk |
| --- | --- | --- | --- | --- |
| A | **Should the plugin delete its settings when it is deleted?** Today they stay in the database. Good practice is to clean up, but it cannot be undone. | Yes, but only the settings. Keep widgets, and the categories and tags of pages. | S | Medium: cannot be undone |
| B | **Dropdown and sub-categories.** If you exclude a category, the list with hierarchy also hides its sub-categories, but the dropdown still shows them. | Make the dropdown do the same as the list, and say it in the changelog. | S | Medium: terms can disappear from a dropdown |
| C | **Spacing fix for WordPress's own blocks.** The plugin also adds missing "px" to the normal Categories and Tag Cloud blocks, not only to its own. Users do not expect that. | Keep it for now. Later, limit it to the plugin's own blocks. | S | Medium: spacing can change |
| D | **Do you still need Freemius?** It has no paid plan here. It is the biggest part of the plugin (about 200 of 212 files), it needs security updates, and new users see its opt-in screen before they can open the settings. | If you do not use its numbers or plan a paid version, remove it. | M | Low for sites. You lose the usage numbers. |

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
  problem.
- **PHPCS** with the WordPress rules and PHP 7.0 and newer: no errors.
- **Plugin Check 2.2.0:** 5 errors in 1.2.1, none in 1.3.0. Four notices about
  the `exclude` argument stay. Excluding terms is what this plugin does.
- **Speed:** one small setting is read per page. Nothing to fix now.
