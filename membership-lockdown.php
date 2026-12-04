<?php

/**
 * Plugin Name:       Membership Lock
 * Plugin URI:        https://github.com/devuri/wp-membership-lock
 * Description:       Membership Lock down, lets you easily lock all post content including attached images, video, docs, and everything else.
 * Version:           3.0.4
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            uriel
 * Author URI:        https://github.com/devuri
 * Text Domain:       membership-lock
 * License:           GPLv2
 * Domain Path:       /languages
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 */

if (!defined('ABSPATH')) {
    exit;
}

use MembershipLock\Admin\SettingsPage;
use MembershipLock\BasicAuth;
use MembershipLock\LockItdown;

define('SWMLD_VERSION', '3.0.4');
define('SWMLD_DIR', dirname(__FILE__));
define('SWMLD_URL', plugins_url('/', __FILE__));

require_once SWMLD_DIR . '/src/Settings.php';
require_once SWMLD_DIR . '/src/LockItdown.php';
require_once SWMLD_DIR . '/src/Settings/Register.php';
require_once SWMLD_DIR . '/src/BasicAuth.php';
require_once SWMLD_DIR . '/src/Admin/SettingsPage.php';

register_activation_hook(__FILE__, [LockItdown::class, 'activate']);

LockItdown::setup()->lock();
BasicAuth::init();

if (is_admin()) {
    SettingsPage::init();
}
