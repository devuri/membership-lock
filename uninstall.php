<?php

/*
 * This file is part of the Membership Lock plugin.
 *
 * Minimum supported PHP version: 7.4 (also tested on 8.x).
 *
 * Design business logic to be testable without WordPress or WooCommerce.
 * WordPress-specific integration (hooks, options, meta) is tested separately.
 * Limit WordPress usage to thin integration layers tested separately.
 *
 * See the Coding Standards and Testing Guidelines
 * documentation in this repository for full details.
 */

if ( ! \defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load only the option owner; uninstall must not boot the plugin.
require_once __DIR__ . '/src/Settings.php';
\MembershipLock\Settings::delete_all();

// clear the cache.
wp_cache_flush();
