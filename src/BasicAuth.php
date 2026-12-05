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

use MembershipLock\Settings\Register;

/**
 * Class BasicAuth.
 *
 * Handles the WordPress hooks and callbacks for basic authentication.
 *
 * @see https://www.php.net/manual/en/features.http-auth.php
 */
class BasicAuth
{
    public const CREDENTIALS_CONFIGURED = 'configured';
    public const CREDENTIALS_MISSING = 'missing';
    public const CREDENTIALS_INVALID = 'invalid';
    private const USERNAME_CONSTANT = 'BASIC_AUTH_USER';
    private const PASSWORD_CONSTANT = 'BASIC_AUTH_PASSWORD';

    /**
     * @var mixed Configured credential, or null when absent.
     */
    protected $username;
    /**
     * @var mixed Configured credential, or null when absent.
     */
    protected $user_password;
    /**
     * @var null|bool Cached enablement flag.
     */
    protected $auth_option;
    /**
     * @var mixed Raw site-name option.
     */
    protected $web_app;
    /**
     * @var string Legacy option key; retained for subclasses.
     */
    protected $option_name = LockItdown::OPTION_BASIC_AUTH;

    private bool $configuration_loaded = false;

    /**
     * Construct without reading WordPress options or registering hooks.
     */
    public function __construct()
    {
    }

    /**
     * Initialize Basic Authentication during plugin startup.
     */
    public static function init(): void
    {
        $app_auth = new self();
        $app_auth->register_hooks();
    }

    /**
     * Read configuration and register the existing settings and request hooks.
     */
    public function register_hooks(): void
    {
        $this->load_configuration();

        $settings = new Register($this->option_name);
        $settings->register();
        add_action('init', [$this, 'require_auth']);
    }

    /**
     * Requires Basic auth.
     */
    public function require_auth(): void
    {
        // Also support direct invocation without hook registration.
        $this->load_configuration();

        if ( ! $this->auth_option || true === $this->is_background_work()) {
            return;
        }

        $request_uri = $this->get_request_uri();

        /**
         * Filters which pages are allowed through basic auth.
         *
         * @since 2.5.1 Present by this version; introduction version is unknown.
         *
         * @param string[] $allowed Exact request URIs allowed without a challenge.
         *
         * @return string[] Filtered request URI allowlist.
         */
        $allowed = apply_filters('wpc_basic_auth_allowed_pages', ['/robots.txt']);

        if ($request_uri && \is_array($allowed) && \in_array($request_uri, $allowed, true)) {
            return;
        }

        $credential_state = self::credential_state($this->username, $this->user_password);
        if (self::CREDENTIALS_MISSING !== $credential_state) {
            header('Cache-Control: no-cache, must-revalidate, max-age=0');

            // Undo WordPress request slashing only; text sanitization changes credentials.
            $user = $_SERVER['PHP_AUTH_USER'] ?? null;
            $password = $_SERVER['PHP_AUTH_PW'] ?? null;
            $authenticated = self::CREDENTIALS_CONFIGURED === $credential_state
                && \is_string($user) && \is_string($password)
                && hash_equals((string) $this->username, wp_unslash($user))
                && hash_equals((string) $this->user_password, wp_unslash($password));

            if ( ! $authenticated) {
                // HTTP quoted-string syntax is different from HTML escaping.
                $site = (string) $this->web_app;
                $realm = addcslashes(preg_replace('/[\x00-\x1F\x7F]/', ' ', $site) ?? '', '\"\\');
                header('HTTP/1.1 401 Authorization Required');
                header('WWW-Authenticate: Basic realm="' . $realm . ' development site login"');
                // translators: %s: Site name.
                exit('<h2>' . sprintf(esc_html__('Wrong Credentials: %s Requires login ', 'membership-lock'), esc_html($site)) . '</h2>');
            }
        }
    }

    /**
     * Report configuration state without exposing credentials or testing access.
     */
    public static function configuration_status(): string
    {
        return self::credential_state(self::get_auth('username'), self::get_auth('password'));
    }

    /**
     * Whether either configuration constant exists; preserves the legacy save restriction.
     */
    public static function has_any_credential_constant(): bool
    {
        return \defined(self::USERNAME_CONSTANT) || \defined(self::PASSWORD_CONSTANT);
    }

    /**
     * Retrieve the configured credential without changing its value.
     *
     * @param string $auth Credential selector.
     *
     * @return mixed Configured constant or null.
     */
    protected static function get_auth($auth)
    {
        if ('username' === $auth && \defined(self::USERNAME_CONSTANT)) {
            return \constant(self::USERNAME_CONSTANT);
        }
        if ('password' === $auth && \defined(self::PASSWORD_CONSTANT)) {
            return \constant(self::PASSWORD_CONSTANT);
        }

        return null;
    }

    /**
     * Checks if the application is running in a background work environment.
     *
     * @return bool True if running in a background work environment, false otherwise.
     */
    protected function is_background_work()
    {
        if (\defined('WP_INSTALLING') && WP_INSTALLING) {
            return true;
        }

        if (\defined('DOING_CRON') && DOING_CRON) {
            return true;
        }

        if (\defined('WP_CLI') && WP_CLI) {
            return true;
        }

        if (\defined('DOING_AJAX') && DOING_AJAX) {
            return true;
        }

        if (current_user_can('manage_options')) {
            return true;
        }

        return false;
    }

    /**
     * Retrieves the sanitized REQUEST_URI.
     *
     * @return null|string Sanitized REQUEST_URI or null if not set.
     */
    protected function get_request_uri()
    {
        if (isset($_SERVER['REQUEST_URI']) && \is_string($_SERVER['REQUEST_URI'])) {
            $uri = wp_unslash($_SERVER['REQUEST_URI']);
            $clean_uri = sanitize_text_field($uri);

            // Never turn a different request URI into an allowed page.
            return $clean_uri === $uri ? $clean_uri : null;
        }

        return null;
    }

    /**
     * Snapshot configuration once, at normal registration time rather than init.
     */
    private function load_configuration(): void
    {
        if ($this->configuration_loaded) {
            return;
        }

        $this->username      = static::get_auth('username');
        $this->user_password = static::get_auth('password');
        $this->auth_option   = (bool) Settings::read($this->option_name);
        $this->web_app       = get_option('blogname');
        $this->configuration_loaded = true;
    }

    /**
     * Distinguish falsey configuration from truthy values of unsupported types.
     */
    private static function credential_state(mixed $user, mixed $password): string
    {
        // Preserve the missing-credential bypass, but "0" is a valid string.
        if (( ! $user && '0' !== $user) || ( ! $password && '0' !== $password)) {
            return self::CREDENTIALS_MISSING;
        }

        return \is_string($user) && \is_string($password)
            ? self::CREDENTIALS_CONFIGURED
            : self::CREDENTIALS_INVALID;
    }
}
