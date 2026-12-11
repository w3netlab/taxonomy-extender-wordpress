=== Taxonomy Extender For Categories and Tags ===
Contributors: w3netlab
Tags: taxonomy, categories, tags, pages, widgets
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 1.3.0
Requires PHP: 7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add categories and tags to pages and display enhanced category and tag widgets or blocks with searchable exclusion controls.

== Description ==

**Taxonomy Extender** adds category and tag functionality to pages and provides modern blocks and classic widgets for displaying selected taxonomy terms.

**Page taxonomy features**

- Add Categories to pages.
- Add Tags to pages.
- Include pages in category archives.
- Include pages in tag archives.
- Enable or disable each behavior independently.
- Preserve other post types added to taxonomy archives by themes or plugins.

**Enhanced Categories**

- Available as a dynamic block and a classic widget.
- Display categories as a list or dropdown.
- Exclude selected categories.
- Search the exclusion selector.
- Show category counts and hierarchy.
- Choose ordering and direction in the block.
- Style the block with typography, colors, gradients, link colors, spacing, alignment, and borders.

**Enhanced Tag Cloud**

- Available as a dynamic block and a classic widget.
- Exclude selected tags or taxonomy terms.
- Search the exclusion selector.
- Show term counts.
- Control number, format, font-size range, ordering, and direction in the block.
- Style the block with advanced typography, spacing, alignment, borders, and the native-style Outline variation.

**Compatibility**

- The original WordPress Categories and Tag Cloud widgets remain available.
- Dynamic blocks always display current taxonomy information.
- Existing installations retain the pre-1.2.0 behavior by default.

== Installation ==

1. Install and activate the plugin.
2. Open **Settings > Taxonomy Extender**.
3. Enable the taxonomy, archive, widget, and block features you want.
4. Edit a page to assign categories or tags.
5. Add an **Enhanced Categories** or **Enhanced Tag Cloud** block in the Block Editor, Site Editor, or block-based Widgets screen.
6. On the classic Widgets screen, in the Customizer, or in a page builder that supports WordPress widgets, use the **Enhanced Categories** or **Enhanced Tag Cloud** widget.

== Frequently Asked Questions ==

= Does the plugin remove the original WordPress widgets? =

No. The enhanced widgets are listed next to the original WordPress Categories and Tag Cloud widgets.

= I excluded terms in a widget with an older version. Do I have to do it again? =

No. Widgets saved with an older version keep their excluded terms, and you can still change them in the same widget. Versions 1.2.0 and 1.2.1 did not save new choices, so please check your widgets once after updating to 1.3.0.

= I excluded a category. What happens to its sub-categories? =

When the list shows the hierarchy, WordPress also hides the sub-categories of an excluded category. In the dropdown, and in a list without hierarchy, sub-categories stay visible until you exclude them too.

= Can I disable categories or tags for pages? =

Yes. Open **Settings > Taxonomy Extender** and disable either feature independently.

= Can I include pages in category archives but not tag archives? =

Yes. Category and tag archive behavior have separate settings.

= Why do the blocks use dynamic rendering? =

Category and tag information can change after a post or template is saved. Dynamic rendering ensures the front end always uses current taxonomy data.

= How many terms appear in the block editor selector? =

The selector loads up to 100 terms at once. Use its search field to find additional terms on larger sites. Saved exclusions are retained.

= Is this plugin compatible with custom taxonomies and custom post types? =

The plugin focuses on the default Categories and Tags taxonomies and the Page post type. The Enhanced Tag Cloud widget can also show other public taxonomies.

= How can I report security bugs? =

Report security bugs through the Patchstack Vulnerability Disclosure Program. The Patchstack team helps validate, triage, and handle reported vulnerabilities.

[Report a security vulnerability.](https://patchstack.com/database/vdp/1e163ed0-c17d-4678-9341-a6dff8134763)

== Screenshots ==

1. Enhanced Tag Cloud exclusion controls.
2. Enhanced Categories exclusion controls.
3. Categories and Tags on the Page editing screen.

== Changelog ==

= 1.3.0 =
* **Security:**
  * Updated the Freemius SDK from 2.11.0 to 2.13.5, which fixes three security issues in the SDK. Please update.
* **Bug Fix:**
  * Excluded terms in the Enhanced Categories and Enhanced Tag Cloud widgets are saved again. Versions 1.2.0 and 1.2.1 ignored new choices, and saving a Tag Cloud widget removed the old ones.
  * The enhanced widgets are now really separate from the WordPress widgets. Widgets saved with older versions keep working and keep their excluded terms.
  * The first save of Settings > Taxonomy Extender no longer switches every feature on again.
  * The search in the widget exclusion list now hides terms that do not match, also in the Elementor editor.
  * Category names with "&" are shown correctly in the block settings.
* **Improved:**
  * Sub-categories are listed below their parent category in the exclusion lists.
  * The default block titles "Categories" and "Tags" can be translated.
  * The exclusion list works better with screen readers and the keyboard.
  * The block search sends fewer requests while you type.
  * The blocks use block API version 3.
* **Compatibility:**
  * Tested with WordPress 7.2.

= 1.2.1 - 2026-07-22 =
* **Bug Fix:**
  * Fixed an undefined `taxonomy` array key warning in the Enhanced Tag Cloud classic widget.
  * Prevented the PHP deprecation warning caused by passing a null taxonomy value to `stripslashes()`.
  * Added safe handling for new, existing, and block-based widget instances with a fallback to the default `post_tag` taxonomy.

= 1.2.0 - 2026-07-19 =
* **New:**
  * Added Enhanced Categories and Enhanced Tag Cloud dynamic blocks.
  * Added Settings > Taxonomy Extender with individual feature controls.
  * Added searchable, scrollable term exclusion selectors with Select Visible and Clear All actions.
  * Added category ordering, display, hierarchy, and count controls to the block.
  * Added tag-cloud number, format, font-size, ordering, and count controls to the block.
* **Improved:**
  * Added Gutenberg-style typography, spacing, alignment, color, link color, gradient, and border controls to Enhanced Categories.
  * Added Gutenberg-style typography, spacing, alignment, border controls, and Default/Outline styles to Enhanced Tag Cloud.
  * Added a compatibility safeguard that restores missing px units on numeric margin and padding values for the enhanced and related native blocks.
  * Enhanced classic widgets now coexist with the original WordPress widgets.
  * Category exclusion now works in both list and dropdown widget modes.
  * Archive queries preserve post types supplied by other themes and plugins.
  * Added developer filters for archive inclusion and post types.
  * Improved term sanitization, error handling, hierarchy display, and filter cleanup.
  * Corrected the namespaced Freemius helper check.

= 1.1.3 - 2026-07-18 =
* **Compatibility Update:**
  * Tested and confirmed compatibility with WordPress 7.0.

= 1.1.2 - 2025-05-30 =
* **Enhancements:**
  * Integrated Patchstack Vulnerability Disclosure Program for easier security reporting.

= 1.1.1 - 2025-04-15 =
* **Compatibility Update for WordPress 6.8:**
  * Plugin tested and confirmed compatible with the latest WordPress release.

= 1.1.0 - 2025-04-13 =
* **Freemius Insights Added:**
  * Added Freemius integration for opt-in analytics and future premium add-ons.

= 1.0.1 - 2024-12-04 =
* **Documentation Updates:**
  * Improved usage guidance and screenshots.
  * Added the Live Preview link to the plugin page.

= 1.0.0 - 2024-12-03 =
* **Initial Release:**
  * Added category and tag support to pages.
  * Added enhanced Tag Cloud and Categories widgets.

== External services ==

This plugin includes the Freemius SDK, which can connect to Freemius (freemius.com), a service that helps us understand how the plugin is used and send you updates by email.

**Nothing is sent unless you agree.** After activation, an administrator is asked for permission. If you choose "Skip", nothing is sent and the plugin works the same.

If you choose "Allow & Continue", this is sent to Freemius when you agree, and again when it changes:

* your name and email address
* your site address, site title, and site language
* the versions of WordPress, PHP, the plugin, and the SDK
* whether the plugin is active, deactivated, or deleted
* a list of your plugins and themes, unless you switch this off on the same screen

You can stop this at any time with the "Opt Out" link on the Plugins screen.

When you deactivate the plugin, a short form asks for the reason. You can skip it. If you answer it and later delete the plugin, your answer is sent to Freemius. Your name, email address, and site details are sent with it, unless you tick "Anonymous feedback".

Freemius: [terms of service](https://freemius.com/terms/), [privacy policy](https://freemius.com/privacy/).

== Upgrade Notice ==

= 1.3.0 =
Security update of the included Freemius SDK. Also repairs saving excluded terms in the widgets and saving the plugin settings. Please check your widgets once after updating.

== License ==

This plugin is licensed under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).

== Credits ==

Developed by **W3netLab Innovations**.
