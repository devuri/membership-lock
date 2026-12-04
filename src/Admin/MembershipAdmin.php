<?php

declare(strict_types=1);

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

use MembershipLock\BasicAuth;
use MembershipLock\Settings;
use MembershipLock\WPAdminPage\AdminPage;

final class MembershipAdmin extends AdminPage
{
    public const NONCE_ACTION = SettingsPage::SAVE_ACTION;

    /**
     * Construct and register the existing admin page.
     *
     * @return self
     */
    public static function init()
    {
        $admin = new self(self::admin_menu());
        $admin->wp_actions();

        return $admin;
    }

    /**
     * Process the existing legacy form without changing its fields or option keys.
     *
     * @return string Notice text, or an empty string on success/no submission.
     */
    public function process_submission(): string
    {
        $fields = [
            'submit' => ['membership_lockdown', Settings::LOCKDOWN],
            'submit_rest_api' => [Settings::REST_API, Settings::REST_API],
            'submit_basic_auth' => ['basic_auth_lockdown', Settings::BASIC_AUTH],
        ];
        $updates = [];
        $notice = '';

        foreach ($fields as $submit => [$field, $option]) {
            if ( ! isset($_POST[$submit])) {
                continue;
            }
            if ( ! current_user_can(SettingsPage::CAPABILITY) || ! $this->form()->verify_nonce('_swa_page_wpnonce', self::NONCE_ACTION)) {
                wp_die(esc_html__('Verification failed.', 'membership-lock'));
            }
            if ( ! \is_string($_POST[$submit]) || ! isset($_POST[$field]) || ! \is_string($_POST[$field])) {
                wp_die(esc_html__('Invalid setting value.', 'membership-lock'));
            }
            $value = Settings::parse_submitted_value($_POST[$field]);
            if (null === $value) {
                wp_die(esc_html__('Invalid setting value.', 'membership-lock'));
            }
            // Preserve the existing missing-credentials policy pending decision D7.
            if ('submit_basic_auth' === $submit && ! BasicAuth::has_any_credential_constant()) {
                $notice = __('You need to set BASIC_AUTH_USER and BASIC_AUTH_PASSWORD constant', 'membership-lock');

                continue;
            }
            $updates[$option] = $value;
        }

        // Validate the entire submission before changing any protection flags.
        foreach ($updates as $option => $value) {
            Settings::write($option, $value);
        }

        return $notice;
    }

    /**
     * Define the existing top-level menu without changing its legacy slug.
     *
     * @return array<string, mixed> Menu arguments.
     */
    private static function admin_menu(): array
    {
        $menu = [];
        $menu['page_title']   = 'Membership Lockdown';
        $menu['menu_title']   = 'Lockdown';
        $menu['capability']   = SettingsPage::CAPABILITY;
        $menu['menu_slug']    = SettingsPage::MENU_NAME;
        $menu['function']     = 'memlockdown_callback';
        $menu['icon_url']     = 'dashicons-lock';
        $menu['position']     = null;
        $menu['prefix']       = SettingsPage::MENU_PREFIX;
        $menu['plugin_path']  = plugin_dir_path(__FILE__);

        return $menu;
    }
}
