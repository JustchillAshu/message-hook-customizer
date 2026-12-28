=== Message Hook Customizer ===
Contributors: justchill
Tags: custom message, hook, css, customizer
Requires at least: 6.1
Tested up to: 7.2
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows custom messages on any WordPress hook, with your own CSS. No code needed.

== Description ==

Show announcements, offers and notices anywhere on your site, without editing your theme.

* Create as many messages as you need, and switch, duplicate or delete them from one list.
* Visual editor and a live preview.
* Choose a place without knowing hook names, or type any hook.
* Ready-made looks, or your own colors.
* Show a message to everyone, logged-out visitors or logged-in users, on the whole site or only some pages.
* Start and end dates.
* Visitors can close a message; it stays closed until you edit it.

== Installation ==

1.  Upload the `message-hook-customizer` folder to the `/wp-content/plugins/` directory.
2.  Activate the plugin through the 'Plugins' menu in WordPress.
3.  Go to Settings > Message Hook Customizer to configure the plugin.

== Frequently Asked Questions ==

= How do I find the hook name? =

You can find a list of common WordPress hooks in the WordPress Developer documentation.

= Can I use HTML in the message? =

Yes, any HTML allowed in posts. Scripts are removed.

== Screenshots ==

1.  The settings page.

== Changelog ==

= 2.0.0 =
* Create as many messages as you need, and switch, duplicate or delete them from one list.
* Visual editor and a live preview.
* Choose a place without knowing hook names, or type any hook.
* Ready-made looks, or your own colors.
* Show a message to everyone, logged-out visitors or logged-in users, on the whole site or only some pages.
* Start and end dates.
* Visitors can close a message; it stays closed until you edit it.
* Your message from version 1.0 is kept.
* Fixed: using `the_content` replaced the content of every post.
* Fixed: hooks that run before the page, such as `wp_loaded`, broke pages and the REST API.
* Fixed: CSS containing `>` or `<` could be damaged when saved.
* Settings are removed when the plugin is deleted.

= 1.0 =
* Initial release.

