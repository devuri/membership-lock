=== Membership Lock ===
Contributors: icelayer
Donate link: https://wpbrisko.com/wordpress-plugins/
Tags: privacy, members-only, membership, memberships,lock,Restrict access
Requires at least: 6.0
Tested up to: 7.0
Stable tag: 3.0.6
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make your WordPress website private. Restrict access to posts, pages and custom post types to signed-in members.

== Description ==

Membership Lock makes it easy to create a private, members-only WordPress website.

When membership lockdown is enabled, visitors are required to sign in before accessing protected website content. Visitors who are not signed in are automatically redirected to the WordPress login page.

Administrators can enable or disable membership lockdown at any time from a simple settings screen.

Whether you are running a membership community, an educational platform, a private company website or a website under development, Membership Lock provides a straightforward way to manage website access.

= Features =

* Membership lockdown – Restrict website access to signed-in WordPress users.
* Basic Authentication – Add a separate username and password layer to your website.
* REST API access – Choose whether to allow REST API requests during membership lockdown.
* Custom post types – Restrict access to posts, pages and custom post types.
* Easy configuration – Manage your protection settings from a single administration screen.
* Clear status indicators – Quickly see which protection features are enabled.
* Lightweight – Simple website protection without a complicated membership management system.

= Ideal for =

* Private websites.
* Members-only communities.
* Online learning platforms.
* Company intranets.
* Private blogs.
* Client preview websites.
* Websites under development.

== Installation ==

1. Install Membership Lock from the WordPress plugin directory or upload it to the /wp-content/plugins/ directory.
2. Activate the plugin through the Plugins menu in WordPress.
3. Navigate to Lockdown in the WordPress admin menu.
4. Configure your preferred protection settings.
5. Click Save Changes.

== Frequently Asked Questions ==

= Will this work with custom post types? =

Yes. Membership Lock supports posts, pages and custom post types.

= Where can I find the admin settings? =

After activating the plugin, select Lockdown from the WordPress admin menu.

= Can I temporarily disable membership lockdown? =

Yes. You can enable or disable membership lockdown at any time from the Lockdown settings screen.

= Do I need a separate membership plugin? =

No. Membership Lock works with the existing WordPress user registration and login system.

= Does Membership Lock support Basic Authentication? =

Yes. You can enable Basic Authentication to add a separate username and password requirement to your website. Credentials are configured in your wp-config.php file.

= Can I allow REST API access? =

Yes. Membership Lock includes a setting to allow REST API requests during membership lockdown.

== Changelog ==

= 3.0.6 =
* Improved REST API access handling for both plain and pretty permalinks.
* Preserved saved protection settings when reactivating the plugin.
* Improved Basic Authentication credential and settings handling.
* Limited uninstall cleanup to Membership Lock settings.

= 3.0.5 =
* Improved plugin performance and maintainability by removing unused code and simplifying plugin loading.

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
