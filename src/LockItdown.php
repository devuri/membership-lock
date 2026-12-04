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

namespace MembershipLock;

use WP_Rewrite;

/**
 * Coordinates membership lockdown and its existing admin presentation helpers.
 *
 * @since 1.0
 */
final class LockItdown
{
    public const OPTION_LOCKDOWN = Settings::LOCKDOWN;
    public const OPTION_BASIC_AUTH = Settings::BASIC_AUTH;
    public const OPTION_REST_API = Settings::REST_API;

    private static ?self $instance = null;

    /**
     * Prevent construction outside the existing singleton entry point.
     */
    private function __construct()
    {
    }

    /**
     * Retrieve the existing singleton without registering hooks.
     *
     * @return self
     */
    public static function setup()
    {
        if ( ! isset(self::$instance)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Apply the existing activation defaults independently of runtime startup.
     *
     * @return void
     */
    public static function activate(): void
    {
        // Preserve the existing activation behavior until D4 is explicitly resolved.
        Settings::write(Settings::LOCKDOWN, 0);
        Settings::write(Settings::BASIC_AUTH, 0);
    }

    /**
     * Register membership protection only when the stored setting enables it.
     *
     * @return void
     */
    public function lock(): void
    {
        if ($this->lockdown()) {
            add_action('init', [$this, 'membershiplock'], 10);
        }
    }

    /**
     * Checks if the current request is a WP REST API request.
     *
     * @return bool
     *
     * @see https://gist.github.com/devuri/f9654cc59a2a4251005ac1be0ff1a9af
     */
    public function is_rest()
    {
        if (\defined('REST_REQUEST') && REST_REQUEST) {
            return true;
        }

        $prefix = rest_get_url_prefix();
        if (isset($_GET['rest_route'])) {
            if ( ! \is_string($_GET['rest_route'])) {
                return false;
            }
            $route = wp_unslash($_GET['rest_route']);
            // Reject malformed input rather than turning it into an exemption.
            $clean_route = sanitize_text_field($route);
            if ($clean_route !== $route) {
                return false;
            }
            if (0 === strpos(trim($clean_route, '\\/'), $prefix)
                && 0 === strpos(trim($_GET['rest_route'], '\\/'), $prefix)) {
                return true;
            }
        }

        global $wp_rewrite;
        if (null === $wp_rewrite) {
            $wp_rewrite = new WP_Rewrite();
        }
        if (isset($_SERVER['REQUEST_URI']) && ! \is_string($_SERVER['REQUEST_URI'])) {
            return false;
        }
        $rest_url = wp_parse_url(trailingslashit(rest_url()));
        $current_url = wp_parse_url(add_query_arg([]));
        $rest_path = $rest_url['path'] ?? null;
        $current_path = $current_url['path'] ?? null;

        return \is_string($rest_path) && '' !== $rest_path
            && \is_string($current_path) && 0 === strpos($current_path, $rest_path);
    }

    /**
     * Return whether recognized REST requests may bypass membership lockdown.
     *
     * The historical method name is retained for compatibility.
     *
     * @return bool
     */
    public function disable_rest_api()
    {
        if (Settings::enabled(Settings::REST_API)) {
            return true;
        }

        return false;
    }

    /**
     * Redirect unauthenticated WordPress requests when membership lockdown applies.
     *
     * This does not intercept static files served directly by the web server.
     *
     * @see https://developer.wordpress.org/reference/functions/auth_redirect/
     */
    public function membershiplock(): void
    {
        global $pagenow;

        // Match the background-request exemptions in BasicAuth.
        // AJAX handlers remain responsible for their own authorization.
        if (
            (\defined('DOING_CRON') && DOING_CRON) ||
            (\defined('WP_CLI') && WP_CLI) ||
            (\defined('DOING_AJAX') && DOING_AJAX)
        ) {
            return;
        }

        if ($this->disable_rest_api() && $this->is_rest()) {
            return;
        }

        if ( ! is_user_logged_in()) {
            if ('wp-login.php' !== $pagenow) {
                auth_redirect();
            }
        }
    }

    /**
     * Read the stored membership setting without coercing its legacy value.
     *
     * @return mixed Raw WordPress option value; truthiness controls protection.
     */
    public function lockdown()
    {
        return Settings::read(Settings::LOCKDOWN);
    }

    /**
     * Read the stored Basic Authentication setting without coercion.
     *
     * @return mixed Raw WordPress option value; truthiness controls protection.
     */
    public static function basic_auth_lock()
    {
        return Settings::read(Settings::BASIC_AUTH);
    }

    /**
     * Build the existing status label for an option.
     *
     * @param string $lock   Display name.
     * @param string $status Option key.
     *
     * @return string HTML with escaped label text.
     */
    public function get_lock_status($lock, $status)
    {
        return esc_html__('Status: ', 'membership-lock') . self::status($lock, Settings::read($status, false));
    }

    /**
     * The REST API button.
     *
     * @return string button
     */
    public function rest_api_button()
    {
        if (Settings::enabled(Settings::REST_API)) {
            $button = '<input type="hidden" id="' . Settings::REST_API . '" name="' . Settings::REST_API . '" value="0">';
            $button .= get_submit_button(__('Disable REST API', 'membership-lock'), 'primary', 'submit_rest_api');

            return $button;
        }
        $button = '<input type="hidden" id="' . Settings::REST_API . '" name="' . Settings::REST_API . '" value="1">';
        $button .= get_submit_button(__('Enable REST API', 'membership-lock'), '', 'submit_rest_api');

        return $button;
    }

    /**
     * The lock button.
     *
     * @return string button
     */
    public function lock_button()
    {
        if ($this->lockdown()) {
            $button = '<input type="hidden" id="membership_lockdown" name="membership_lockdown" value="0">';
            $button .= get_submit_button(__('Deactivate', 'membership-lock'), 'browser button-hero');

            return $button;
        }
        $button = '<input type="hidden" id="membership_lockdown" name="membership_lockdown" value="1">';
        $button .= get_submit_button(__('Activate', 'membership-lock'), 'button-primary button-hero');

        return $button;
    }

    /**
     * The lock button.
     *
     * @return string button
     */
    public function basic_auth_button()
    {
        if (self::basic_auth_lock()) {
            $button = '<input type="hidden" id="basic_auth_lockdown" name="basic_auth_lockdown" value="0">';
            $button .= get_submit_button(__('Deactivate Basic Authentication', 'membership-lock'), '', 'submit_basic_auth');

            return $button;
        }
        $button = '<input type="hidden" id="basic_auth_lockdown" name="basic_auth_lockdown" value="1">';
        $button .= get_submit_button(__('Activate Basic Authentication', 'membership-lock'), 'button-primary button-hero', 'submit_basic_auth');

        return $button;
    }

    /**
     * Get the Lockdown status ON/OFF.
     *
     * @param mixed $lock
     * @param mixed $status
     *
     * @return string
     */
    protected static function status($lock, $status)
    {
        if ($status) {
            return '<span style="
	        text-align: center;
	        border: solid 2px #02af07;
	        color: #02af07;
	        width: 100px;
	        font-weight: 600;
	        text-transform: capitalize;
	        padding-left: 8px;
	        padding-right: 8px;" class="lockdown status-on">' . esc_html(strtoupper((string) $lock)) . ' ' . esc_html__('enabled', 'membership-lock') . '</span>';
        }

        return '<span style="
	        text-align: center;
	        border: solid 2px #af0202;
	        color: #af0202;
	        width: 100px;
	        font-weight: 600;
	        text-transform: capitalize;
	        padding-left: 8px;
	        padding-right: 8px;" class="lockdown status-on">' . esc_html(strtoupper((string) $lock)) . ' ' . esc_html__('disabled', 'membership-lock') . '</span>';
    }
}
