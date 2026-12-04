<?php

/**
 * Plugin Name:       Membership Lock
 * Plugin URI:        https://github.com/devuri/wp-membership-lock
 * Description:       Membership Lock down lets you easily lock all post content including attached images, video, docs, and everything else.
 * Version:           2.5.1
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            uriel
 * Author URI:        https://github.com/devuri
 * Text Domain:       membership-lock
 * License:           GPLv2
 * Domain Path:       /languages
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 */

if ( ! \defined( 'ABSPATH' ) ) {
    exit;
}

// deny direct access.
if ( ! \defined('ABSPATH')) {
    exit;
}

// plugin directory.
\define('SWMLD_VERSION', '2.5.1');

// plugin directory.
\define('SWMLD_DIR', \dirname(__FILE__));

// plugin url.
\define('SWMLD_URL', plugins_url('/', __FILE__));

/**
 * Load composer.
 */
require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';

// -----------------------------------------------------------------------------

// Activate.
register_activation_hook(
    __FILE__,
    function (): void {
        update_option('mlockdown_status', 0);
        update_option('mlock_basic_auth', 0);
    }
);

// ------------------------------------------------------------------------------

// setup the lock.
MembershipLock\LockItdown::setup()->lock();

// enable basic auth.
MembershipLock\BasicAuth::init();

// Load Admin Pages.
if (is_admin()) {
    MembershipLock\Admin\MembershipAdmin::init();
}
