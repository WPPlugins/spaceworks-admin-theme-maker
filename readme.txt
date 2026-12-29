=== SpaceWorks Admin Theme Maker ===
Contributors: spaceworksnet
Donate link: https://buymeacoffee.com/spaceworks
Tags: admin, color scheme, admin theme, dashboard, customization
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.3.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make your own admin color schemes that cover the whole admin, brand the login screen and toolbar, and export it all as code.

== Description ==
**SpaceWorks Admin Theme Maker** lets administrators create **multiple** admin color schemes. Each enabled scheme appears in every user's **Users → Profile → Admin Color Scheme** list. The settings live under **Settings → Admin Theme**.

**Color themes**

* Six colors per theme: base (menu and toolbar), submenu and hover, highlight, notification, text on base and text on submenu, plus an optional color for buttons and links (handy for light menus).
* The colors cover the whole admin, as the built-in schemes do: left menu and toolbar, buttons, links, checkboxes and radio buttons, focus rings, tabs, media, themes, widgets and the Customizer.
* The block editor, the WooCommerce admin screens (Home, Analytics and others) and the command palette follow the theme color too.
* Success, warning and error notices keep their meaning colors.
* Live preview drawn as a small admin screen, ready-made color sets, drag-and-drop reordering, duplicate and delete.

**Login screen and toolbar**

* Use a theme's colors and your own logo on the login screen, with a light or colored background.
* Replace or hide the WordPress logo at the top left of the toolbar.
* Optionally use each user's theme colors on the toolbar while viewing the site.

**Export to functions.php**

Copy the generated code into a child theme's functions.php or a code snippets plugin, then delete the plugin. The code does nothing while the plugin is still active, and users keep the scheme they picked.

== Installation ==
1. Upload the `spaceworks-admin-theme-maker` folder to `/wp-content/plugins/`, or install the plugin from **Plugins → Add New**.
2. Activate the plugin.
3. Go to **Settings → Admin Theme**, create a theme, and save.
4. Each user picks the theme under **Users → Profile → Admin Color Scheme**.
5. Optional: set the logo, the login screen and the toolbar on the **Login & toolbar** tab.

== Frequently Asked Questions ==
= Does this change the front end of my site? =
Only if you turn it on. By default the color schemes apply only to the WordPress admin screens and the login screen is left as it is. On the **Login & toolbar** tab you can choose to color the toolbar that logged-in users see while viewing the site, and to customize the login screen. The pages your visitors see are never changed.

= Who can edit the themes? =
Only users who can manage options (administrators). Every user can choose one of the enabled themes in their own profile.

= Can I remove the plugin and keep the colors? =
Yes. Open **Settings → Admin Theme → Export to functions.php**, copy the code into a child theme's functions.php or a code snippets plugin, and then deactivate and delete the plugin.

= Does the plugin send any data to an external server? =
No. The "Report a bug" and "Support / Feedback" links open space-works.net only when you click them. The plugin version, WordPress and PHP versions and your site URL are placed after "#" in that link, so they are not sent to the server or recorded in access logs.

== Screenshots ==
1. Editing a theme on Settings → Admin Theme, with the live preview drawn as a small admin screen and the ready-made color sets.
2. The WordPress admin with a custom theme applied: left menu, toolbar, buttons and the WooCommerce screens follow the theme colors.
3. The Login & toolbar tab: logo, login screen colors and background, toolbar logo and the toolbar colors while viewing the site.
4. The login screen with your own logo and a theme's colors.

== Changelog ==
= 1.3.1 =
* Renamed to SpaceWorks Admin Theme Maker (slug and text domain: spaceworks-admin-theme-maker). If you use the earlier "SW Admin Theme Maker", install and activate this version first, then deactivate and delete the old one. This version keeps a copy of your themes and settings and puts them back after the old plugin's uninstall removes them. (If you delete the old plugin before installing this version, its settings are removed with it.)
* The CSS is now added with wp_add_inline_style() on the standard enqueue hooks. The colors now also apply to the Customizer controls.
* FAQ: explains the optional front-end toolbar colors.

= 1.3.0 =
* The colors now cover the whole admin: block editor, WooCommerce admin screens, command palette, secondary buttons, checkboxes and radio buttons, focus rings, tabs, current and hovered submenu items, toolbar dropdowns, the collapse button, media, themes, widgets, the Customizer and small screens.
* New optional color for buttons and links. Text on it is chosen automatically for contrast.
* The "Text on submenu" color is now used for submenus and toolbar dropdowns.
* Fix: success, warning and error notices kept only one color; they now keep their meaning colors.
* Fix: links inside dark boxes (such as the welcome panel) no longer get the theme color forced on them.
* New "Login & toolbar" tab: logo and colors on the login screen, logo or no logo at the top left of the toolbar, theme colors on the toolbar while viewing the site.
* New "Export to functions.php" tab: code that keeps everything working after the plugin is removed.
* Live preview is now a small admin screen. Ready-made color sets when adding a theme.
* The stylesheet is printed in the page head instead of being loaded through admin-ajax.php (faster, one request less).
* New SpaceWorks footer card on the settings screen.
* Theme names are limited to 60 characters.
* Deleting the plugin now removes its settings. Each user's color scheme choice is kept, so exported code keeps working.

= 1.2.13 =
* Removed the "Custom CSS" field to follow the WordPress.org plugin guidelines. CSS saved by earlier versions is no longer output and is deleted.
* Translation files are no longer bundled; translations are delivered through translate.wordpress.org.

= 1.2.12 =
* Plugins screen: added "Report a bug", "Support / Feedback" and "Donate via PayPal" links under the description.
* Admin footer: added a "Support / Feedback" link.
* The bug-report link now carries only the plugin, version, WordPress, PHP, site URL and error code, even when the values are changed by a filter.
* Code quality: clarified why the stylesheet request and the custom CSS output are safe (WordPress Plugin Check).
* Tested with WordPress 7.1.

= 1.2.11 =
* The SpaceWorks footer (developer, report a bug, donation links) now appears only on this plugin's own admin screen, in the same format as other SpaceWorks plugins.
* Security: the admin color CSS is no longer served to logged-out visitors (removed the public admin-ajax endpoint) and is sent with X-Content-Type-Options: nosniff.
* Fix: custom CSS is cleaned with tag stripping instead of HTML escaping, so selectors such as ">" work again.
* Fix: a duplicated theme now gets its own ID (previously the copy shared the original's ID).

= 1.2.10 =
* "Report a bug" link now uses the unified space-works.net format (plugin, version, WP, PHP, site URL in the URL fragment). No personal data or error text is sent.

= 1.2.9 =
* Bug-report payload: `name` now includes version (e.g., "SpaceWorks Admin Theme Maker / v1.2.9"). Added separate `version` key alongside `name/siteurl/wp`.
