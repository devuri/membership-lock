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
     * Initialize missing activation defaults without replacing saved settings.
     *
     * @return void
     */
    public static function activate(): void
    {
        add_option(Settings::LOCKDOWN, 0);
        add_option(Settings::BASIC_AUTH, 0);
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
     * Recognize a REST request or an early candidate before WordPress routes it.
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

        // Only the front controller dispatches public REST requests.
        global $pagenow, $wp_rewrite;
        if ('index.php' !== $pagenow || is_admin()) {
            return false;
        }

        $uri = $_SERVER['REQUEST_URI'] ?? null;
        $path = \is_string($uri) ? wp_parse_url(wp_unslash($uri), PHP_URL_PATH) : null;
        if ( ! \is_string($path) || '' === $path) {
            return false;
        }

        // WordPress supports the query-string route in either permalink mode.
        if (isset($_GET['rest_route'])) {
            $raw = $_GET['rest_route'];
            if ( ! \is_string($raw) || ! str_starts_with($raw, '/')) {
                return false;
            }
            $route = wp_unslash($raw);

            return sanitize_text_field($route) === $route;
        }

        if (null === $wp_rewrite) {
            $wp_rewrite = new WP_Rewrite();
        }
        $rest_url = wp_parse_url(rest_url());
        // In plain permalink mode the URL path is the site's home, not a REST prefix.
        parse_str($rest_url['query'] ?? '', $query);
        if (isset($query['rest_route'])) {
            return false;
        }

        $rest_path = rtrim($rest_url['path'] ?? '', '/');

        return '' !== $rest_path
            && ($path === $rest_path || str_starts_with($path, $rest_path . '/'));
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

        if ( ! doing_action('wp') && $this->disable_rest_api() && $this->is_rest()) {
            // Genuine REST dispatch ends before wp. Recheck any candidate that
            // instead proceeds to normal WordPress content rendering.
            add_action('wp', [$this, 'membershiplock'], 0, 0);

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
