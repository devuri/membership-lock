<?php

declare(strict_types=1);

namespace MembershipLock\Settings;

/**
 * Custom settings class for WordPress.
 */
class Register
{
    /**
     * @var string
     */
    private $setting_name;

    /**
     * Settings constructor.
     *
     * @param string $setting_name The name of the setting.
     */
    public function __construct($setting_name)
    {
        $this->setting_name = $setting_name;
    }

    /**
     * Register the settings callback explicitly after construction.
     */
    public function register(): void
    {
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Register the custom setting in WordPress.
     */
    public function register_settings(): void
    {
        register_setting(
            'general',
            $this->setting_name,
            [
                'sanitize_callback' => 'absint',
                'show_in_rest'      => true,
                'default'           => 0,
                'type'              => 'integer',
            ]
        );

        add_settings_field(
            $this->setting_name,
            __('Basic Authentication Setting', 'membership-lock'),
            [$this, 'render_settings'],
            'general',
            'default',
            [
                'type'        => 'checkbox',
                'name'        => $this->setting_name,
                'label_for'   => $this->setting_name,
                'description' => __('Enable Basic Authentication', 'membership-lock'),
            ]
        );
    }

    /**
     * Callback function for the checkbox setting field.
     *
     * @param array<string, mixed> $val Settings field arguments.
     */
    public function render_settings($val): void
    {
        ?>
		<input type="checkbox" id="<?php echo esc_attr($this->setting_name); ?>" name="<?php echo esc_attr($this->setting_name); ?>" value="1" <?php checked(get_option($this->setting_name), 1); ?> />
		<span class="description"><?php echo esc_html($val['description']); ?></span>
		<p class="description"><?php echo esc_html__('Ask visitors for a separate username and password. Set the BASIC_AUTH_USER and BASIC_AUTH_PASSWORD constant in wp-config.php.', 'membership-lock'); ?></p>
		<?php
    }
}
