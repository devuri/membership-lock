<?php

declare(strict_types=1);

namespace MembershipLock\Admin;

use MembershipLock\LockItdown;

/** Owns the plugin's settings screen and its single submission contract. */
final class SettingsPage
{
    private const PAGE_SLUG = 'mls-membeship-lockdown';
    private const CAPABILITY = 'manage_options';
    private const SAVE_ACTION = 'swmld_save_settings';
    private const NONCE_FIELD = 'swmld_settings_nonce';
    private const HEADER_URLS = [
        'about' => 'https://github.com/devuri/wp-membership-lock',
        'changelog' => '#',
        'support' => '#',
    ];

    private string $page_hook = '';

    /**
     * Register the native WordPress screen and authenticated POST handler.
     */
    public static function init(): void
    {
        $page = new self();
        add_action('admin_menu', [$page, 'register_page']);
        add_action('admin_enqueue_scripts', [$page, 'enqueue_assets']);
        add_action('admin_post_' . self::SAVE_ACTION, [$page, 'save']);
    }

    /**
     * Preserve the existing menu entry and store WordPress's actual hook.
     */
    public function register_page(): void
    {
        $hook = add_menu_page(
            __('Membership Lockdown', 'membership-lock'),
            __('Lockdown', 'membership-lock'),
            self::CAPABILITY,
            self::PAGE_SLUG,
            [$this, 'render_page'],
            'dashicons-lock'
        );
        if (\is_string($hook)) {
            $this->page_hook = $hook;
            add_action('load-' . $hook, [$this, 'prepare_page']);
        }
    }

    /**
     * Register header and notices only during this screen's load phase.
     */
    public function prepare_page(): void
    {
        if ( ! current_user_can(self::CAPABILITY)) {
            return;
        }
        add_filter('admin_body_class', [$this, 'body_class']);
        add_action('in_admin_header', [$this, 'render_header']);
        add_action('admin_notices', [$this, 'render_notice'], 20);
    }

    /**
     * Append a stable plugin-owned scope independently of menu placement.
     */
    public function body_class(string $classes): string
    {
        return $classes . ' swmld-admin-screen swmld-admin-screen--membership-lock';
    }

    /**
     * Load only the stylesheet needed by the current authorized screen.
     */
    public function enqueue_assets(string $hook_suffix): void
    {
        if ('' === $this->page_hook || $hook_suffix !== $this->page_hook || ! current_user_can(self::CAPABILITY)) {
            return;
        }
        wp_enqueue_style('swmld-admin', SWMLD_URL . 'assets/css/admin.css', ['dashicons'], SWMLD_VERSION);
    }

    /**
     * Render the product header before the normal WordPress notice lifecycle.
     */
    public function render_header(): void
    {
        if ( ! current_user_can(self::CAPABILITY)) {
            return;
        }
        $links = [
            ['label' => __('About', 'membership-lock'), 'url' => self::HEADER_URLS['about']],
            ['label' => __('Changelog', 'membership-lock'), 'url' => self::HEADER_URLS['changelog']],
            ['label' => __('Support', 'membership-lock'), 'url' => self::HEADER_URLS['support']],
        ];
        require __DIR__ . '/views/header.admin.php';
    }

    /**
     * Render saved settings; no writes are performed in the view.
     */
    public function render_page(): void
    {
        if ( ! current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You do not have permission to view these settings.', 'membership-lock'));
        }
        $sections = $this->sections();
        require __DIR__ . '/views/settings.admin.php';
    }

    /**
     * Render a fixed outcome message through the native notice lifecycle.
     */
    public function render_notice(): void
    {
        if ( ! current_user_can(self::CAPABILITY)) {
            return;
        }
        $raw = $_GET['swmld_result'] ?? null;
        $result = \is_string($raw) ? wp_unslash($raw) : '';
        if (sanitize_key($result) !== $result) {
            return;
        }
        $messages = [
            'saved' => ['success', __('Settings saved.', 'membership-lock')],
            'credentials' => ['error', __('Set a username and password for Basic Authentication, then save your changes again. Your changes were not saved.', 'membership-lock')],
            'write_failed' => ['error', __('Not all settings could be saved. Check the settings below and try again.', 'membership-lock')],
        ];
        if ( ! isset($messages[$result])) {
            return;
        }
        [$type, $message] = $messages[$result];
        ?>
        <div class="notice notice-<?php echo esc_attr($type); ?>"><p><?php echo esc_html($message); ?></p></div>
        <?php
    }

    /**
     * Validate the entire POST before any write, then return to the known page.
     */
    public function save(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $nonce = $_POST[self::NONCE_FIELD] ?? null;
        if ( ! current_user_can(self::CAPABILITY) || ! \is_string($method)
            || 'POST' !== sanitize_text_field(wp_unslash($method)) || 'POST' !== $method
            || ! \is_string($nonce)) {
            wp_die(esc_html__('This form could not be verified. Return to the settings page and try again.', 'membership-lock'));
        }
        $nonce = wp_unslash($nonce);
        if (sanitize_text_field($nonce) !== $nonce || ! wp_verify_nonce($nonce, self::SAVE_ACTION)) {
            wp_die(esc_html__('This form could not be verified. Return to the settings page and try again.', 'membership-lock'));
        }
        $updates = [];
        foreach ([LockItdown::OPTION_LOCKDOWN, LockItdown::OPTION_REST_API, LockItdown::OPTION_BASIC_AUTH] as $key) {
            $value = $_POST[$key] ?? null;
            if ( ! \is_string($value)) {
                wp_die(esc_html__('Some settings are invalid. Return to the settings page and try again.', 'membership-lock'));
            }
            $value = wp_unslash($value);
            if ( ! \in_array($value, ['0', '1'], true) || sanitize_text_field($value) !== $value) {
                wp_die(esc_html__('Some settings are invalid. Return to the settings page and try again.', 'membership-lock'));
            }
            // Preserve legacy values when their effective on/off state is unchanged.
            if ((bool) get_option($key, false) !== (bool) $value) {
                $updates[$key] = (int) $value;
            }
        }
        // Retain the old form's both-constants-absent restriction until D7 is resolved.
        if (isset($updates[LockItdown::OPTION_BASIC_AUTH]) && ! \defined('BASIC_AUTH_USER') && ! \defined('BASIC_AUTH_PASSWORD')) {
            $this->redirect('credentials');
        }
        $failed = false;
        foreach ($updates as $key => $value) {
            update_option($key, $value);
            if ((bool) get_option($key, false) !== (bool) $value) {
                $failed = true;
            }
        }
        $this->redirect($failed ? 'write_failed' : 'saved');
    }

    /**
     * @return list<array{id:string,title:string,description:string,icon:string,fields:list<array{key:string,label:string,choice:string,help:string}>,save:bool}>
     */
    private function sections(): array
    {
        return [
            [
                'id' => 'membership', 'title' => __('Membership lockdown', 'membership-lock'),
                'description' => __('Make your website private to signed-in members.', 'membership-lock'),
                'icon' => 'dashicons-shield', 'save' => false,
                'fields' => [
                    ['key' => LockItdown::OPTION_LOCKDOWN, 'label' => __('Site access', 'membership-lock'), 'choice' => __('Enable membership lockdown', 'membership-lock'), 'help' => __('Require visitors to sign in to view posts and pages.', 'membership-lock')],
                    ['key' => LockItdown::OPTION_REST_API, 'label' => __('REST API access', 'membership-lock'), 'choice' => __('Allow REST API requests', 'membership-lock'), 'help' => __('Allow apps and integrations to use the WordPress REST API while membership lockdown is on.', 'membership-lock')],
                ],
            ],
            [
                'id' => 'basic-auth', 'title' => __('Basic Authentication', 'membership-lock'),
                'description' => __('Add a separate username and password prompt for visitors.', 'membership-lock'),
                'icon' => 'dashicons-admin-network', 'save' => true,
                'fields' => [
                    ['key' => LockItdown::OPTION_BASIC_AUTH, 'label' => __('Password protection', 'membership-lock'), 'choice' => __('Enable Basic Authentication', 'membership-lock'), 'help' => __('Ask visitors for a separate username and password.', 'membership-lock')],
                ],
            ],
        ];
    }

    /**
     * @return string Configuration presence only, not a live authentication test.
     */
    private function credential_status(): string
    {
        $user = \defined('BASIC_AUTH_USER') ? BASIC_AUTH_USER : null;
        $password = \defined('BASIC_AUTH_PASSWORD') ? BASIC_AUTH_PASSWORD : null;
        if (\is_string($user) && \is_string($password) && $user && $password) {
            return __('Username and password set.', 'membership-lock');
        }
        if ( ! $user || ! $password) {
            return __('Setup required to activate Basic Authentication.', 'membership-lock');
        }

        return __('Update the username and password to use Basic Authentication.', 'membership-lock');
    }

    /**
     * Redirect to a fixed plugin-owned destination, never a submitted URL.
     */
    private function redirect(string $result): void
    {
        wp_safe_redirect(add_query_arg(['page' => self::PAGE_SLUG, 'swmld_result' => $result], admin_url('admin.php')));
        exit;
    }
}
