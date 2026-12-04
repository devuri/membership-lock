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
// Deny direct access.
if ( ! \defined('WP_UNINSTALL_PLUGIN')) {
    die;
}

// Delete the plugin options
delete_option('mlockdown_status');
delete_option('mlock_basic_auth');
delete_option('mlockdown_rest_api');

// clear the cache.
wp_cache_flush();
