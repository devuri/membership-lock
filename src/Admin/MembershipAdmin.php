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

namespace MembershipLock\Admin;

use MembershipLock\WPAdminPage\AdminPage;

final class MembershipAdmin extends AdminPage
{
    /**
     * [whitelabeladmin description].
     *
     * @return [type] [description]
     */
    public static function init()
    {
        return new self(self::admin_menu());
    }

    /**
     * Admin Menu
     * Main tp level admin menus.
     *
     * @return array $menu
     */
    private static function admin_menu()
    {
        $menu = [];
        $menu['page_title']   = 'Membership Lockdown';
        $menu['menu_title']   = 'Lockdown';
        $menu['capability']   = 'manage_options';
        $menu['menu_slug']    = 'membeship-lockdown';
        $menu['function']     = 'memlockdown_callback';
        $menu['icon_url']     = 'dashicons-lock';
        $menu['position']     = null;
        $menu['prefix']       = 'mls';
        $menu['plugin_path']  = plugin_dir_path(__FILE__);

        return $menu;
    }
}
