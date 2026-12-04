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
 * Coordinates membership lockdown.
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
}
