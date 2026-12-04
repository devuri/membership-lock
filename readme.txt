=== Membership Lock ===
Contributors: icelayer
Donate link: https://wpbrisko.com/wordpress-plugins/
Tags: privacy, members-only, membership, memberships,lock,Restrict access
Requires at least: 6.0
Tested up to: 5.7
Stable tag: 3.0.4
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Membership Lock down lets you easily lock all post content including attached images, video, docs, and everything else.


== Description ==

Membership Lock down will lock all post content including attached images, video, docs, and everything else, everywhere.

All who try to visit the site will be redirected to the login page.

The administrator can enable and disable the lock down as needed.
Only registered website users will be able to access,

If a user is not logged in we will redirect them to the login page.

== Installation ==

This section describes how to install the plugin and get it working.

1. Upload Membership Lock to the /wp-content/plugins/ directory.
2. Activate the plugin through the \'Plugins\' menu in WordPress.
3. That’s it!.

== Frequently Asked Questions ==

= Will this work with custom Post Types =

Yes, Membership Lock down will lock all post types, posts and pages, only website members will be able to view.

= Where can I find the Admin Settings =

After you install and activate the plugin, you will see a new menu item in the admin section "Lockdown" this will allow you to turn on and off Membership Lock down.


== Screenshots ==

1. This screen shot description corresponds to screenshot-1.(png|jpg|jpeg|gif).
2. This is the second screen shot

== Changelog ==

= 3.0.4 =
* Removed the superseded admin framework and an unused bundled library.
* Simplified plugin loading and removed the unused runtime autoloader.

= 3.0.3 =
* Restored color-coded status indicators for membership lockdown and Basic Authentication.

= 2.5.2 =
* Updated the Lockdown settings screen with a clearer layout and a single Save Changes action.
* Improved settings handling, compatibility and code maintainability.
* Hardened authentication input handling and settings validation.

= 2.5.1 =
* Allow WordPress cron, WP-CLI and AJAX requests through membership lockdown, consistent with the existing Basic Authentication background exemptions.
* Anonymous AJAX handlers must enforce their own access controls. Public-facing login redirects and REST API settings are unchanged.


== Upgrade Notice ==
