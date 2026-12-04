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

namespace MembershipLock\WPAdminPage;

use MembershipLock\WPAdminPage\FormHelper as Form;

if ( ! \defined('ABSPATH')) {
    exit;
}

abstract class AdminPage
{
    /**
     * class version.
     */
    public const ADMINVERSION = '2.1.0';

    /**
     * get the current plugin dir path
     * set this in the $main_menu array.
     *
     * @var string
     */
    private $plugin_path;


    /**
     * $page_title.
     *
     * (Required) The text to be displayed in the title tags of the page when the menu is selected.
     *
     * @var string
     */
    private $page_title;

    /**
     * $menu_title.
     *
     * (string) (Required) The text to be used for the menu.
     *
     * @var string
     *
     * @see https://developer.wordpress.org/reference/functions/add_menu_page/
     */
    private $menu_title;

    /**
     * $capability.
     *
     * (string) (Required) The capability required for this menu to be displayed to the user.
     *
     * @var string
     *
     * @see https://developer.wordpress.org/reference/functions/add_menu_page/
     */
    private $capability;

    /**
     * $menu_slug.
     *
     * (string) (Required) The slug name to refer to this menu by.
     * Should be unique for this menu page and only include lowercase alphanumeric,
     * dashes, and underscores characters to be compatible with sanitize_key().
     *
     * @var string
     *
     * @see https://developer.wordpress.org/reference/functions/add_menu_page/
     */
    private $menu_slug;

    /**
     * $function.
     *
     * (callable) (Optional) The function to be called
     * to output the content for this page.Default value: ''
     *
     * @var callable
     *
     * @see https://developer.wordpress.org/reference/functions/add_menu_page/
     */
    private $function;

    /**
     * $icon_url.
     *
     * (string) (Optional) The URL to the icon to be used for this menu.
     * Pass a base64-encoded SVG using a data URI,
     * which will be colored to match the color scheme.
     * This should begin with 'data:image/svg+xml;base64,'.
     * Pass the name of a Dashicons helper class to use a font icon, e.g. 'dashicons-chart-pie'.
     * Pass 'none' to leave div.wp-menu-image empty so an icon can be added via CSS.
     * Default value: ''
     *
     * @var string
     *
     * @see https://developer.wordpress.org/reference/functions/add_menu_page/
     */
    private $icon_url;

    /**
     * $position.
     *
     * (int) (Optional) The position in the menu order this item should appear.
     * Default value: null
     *
     * @var null|float|int
     *
     * @see https://developer.wordpress.org/reference/functions/add_menu_page/
     */
    private $position;

    /**
     * $prefix.
     *
     * main menu prefix used to add prefix for page=$prefix-menu-slug
     *
     * @var string
     */
    private $prefix;

    /**
     * $submenu_args.
     *
     * @var array<int|string, mixed>
     *
     * @see https://developer.wordpress.org/reference/functions/add_submenu_page/
     */
    private $submenu_args;

    /**
     * menu color.
     *
     * @var string
     */
    private $mcolor = '#0071A1';

    /**
     * Initialization.
     *
     * @param array<string, mixed>     $main_menu     Main menu
     * @param array<int|string, mixed> $submenu_items submenu items
     *
     * @since 1.0
     */
    public function __construct(
        array $main_menu,
        array $submenu_items = []
    ) {
        /**
         * user defined.
         *
         * @var array
         */
        $args = $main_menu;

        /**
         * default params.
         *
         * @see https://developer.wordpress.org/reference/functions/wp_parse_args/
         */
        $default = [];
        $default['id'] = 'no-ID-provided';
        $default['pro'] = false;
        $default['mcolor'] = $this->mcolor;
        $default['page_title'] = 'Page Title';
        $default['menu_title'] = 'Title';
        $default['capability'] = 'manage_options';
        $default['menu_slug'] = null;
        $default['function'] = [$this, 'menu_callback'];
        $default['icon_url'] = null;
        $default['position'] = null;
        $default['prefix'] = null;
        $default['plugin_path'] = plugin_dir_path(__FILE__);
        $args = wp_parse_args($args, $default);

        /*
         * define menu vars
         * @var string
         */
        $this->mcolor       = $args['mcolor'];
        $this->page_title   = $args['page_title'];
        $this->menu_title   = $args['menu_title'];
        $this->capability   = $args['capability'];
        $this->menu_slug    = $args['menu_slug'];
        $this->function     = [$this, 'menu_callback'];
        $this->icon_url     = $args['icon_url'];
        $this->position     = $args['position'];
        $this->prefix       = $args['prefix'];
        $this->plugin_path  = $args['plugin_path'];

        // submenu
        $this->submenu_args = $submenu_items;
    }

    /**
     * Register the legacy admin hooks after construction.
     *
     * @return void
     */
    public function wp_actions(): void
    {
        // ok lets create the menu
        add_action('admin_menu', [$this, 'build_menu']);

        // styles_admin
        add_action('admin_enqueue_scripts', [$this, 'admin_page_styles']);

        // footer_separator
        add_action('swa_footer', [$this, 'footer_separator']);
    }

    /**
     * menu_args.
     *
     * @return array<int, mixed> Menu argument values.
     */
    public function args()
    {
        return [
            $this->page_title,
            $this->menu_title,
            $this->capability,
            $this->menu_slug,
            $this->function,
            $this->icon_url,
            $this->position,
            $this->prefix,
        ];
    }

    /**
     * Load the FormHelper class.
     *
     * @return Form
     */
    public function form()
    {
        return new Form();
    }

    /**
     * get the instance.
     *
     * @return self
     */
    public function instance()
    {
        return new self($this->args(), $this->submenu_args, $this->settings_args);
    }

    /**
     * whats the version.
     *
     * @return string
     */
    public function admin_gui_version()
    {
        return self::ADMINVERSION;
    }

    /**
     * admin  path.
     *
     * @return string
     */
    public function admin_path()
    {
        return $this->plugin_path . 'pages/';
    }

    /**
     * Styles on header action.
     *
     * Simple CSS Styles
     */
    public function admin_page_styles(): void
    {
        wp_enqueue_style('wll-admin-style', plugin_dir_url(__FILE__) . 'assets/wll-admin.css', [], self::ADMINVERSION, 'all');
    }

    /**
     * Footer action.
     *
     * add <hr/>  to the footer section
     */
    public function footer_separator(): void
    {
        echo '<hr/>';
    }

    /**
     * Get the Page.
     *
     * @return string
     *
     * @since 1.0
     */
    public function page_title()
    {
        /**
         * wp page vars.
         *
         * @see https://developer.wordpress.org/reference/functions/get_current_screen/
         */
        $screen = get_current_screen();

        // get specific page name
        $id_page_name = explode('_', $screen->id);
        $current_page = $id_page_name[2];

        return sanitize_text_field($current_page);
    }

    /**
     * The Callback.
     *
     * @since 1.0
     */
    public function menu_callback(): void
    {
        $this->admin_page();
    }

    /**
     * get the page name.
     *
     * @return string
     */
    public function page_name()
    {
        return str_replace($this->prefix . '-', '', $this->page_title());
    }

    /**
     * Load the admin page header.
     *
     * @param mixed $access
     *
     * @return void
     */
    public function header($access = 'manage_options'): void
    {
        $header = plugin_dir_path(__FILE__) . 'pages/header.admin.php';
        $this->require_page($header);
    }

    /**
     * Load the admin page header.
     *
     * @return void
     */
    public function footer(): void
    {
        $header = plugin_dir_path(__FILE__) . 'pages/footer.admin.php';
        $this->require_page($header);
    }

    /**
     * Load the admin page.
     *
     * @since 1.0
     *
     * @return string
     */
    public function load_admin_page()
    {
        return $this->admin_path() . $this->menu_slug() . '/' . $this->page_name() . '.admin.php';
    }

    /**
     * Admin Page.
     *
     * @since 1.0
     *
     * @return void
     */
    public function admin_page(): void
    {
        // setup the pages
        $this->header();
        $this->require_page($this->load_admin_page());
        $this->footer();
    }

    /**
     * Load the existing template or render a file-location error.
     *
     * @param string $adminfile Template path.
     *
     * @return void
     */
    public function require_page($adminfile): void
    {
        if (file_exists($adminfile)) {
            require_once $adminfile;
        } else {
            $file_location_error = '<h1>' . esc_html__('Menu file location error : Experiencing Technical Issues, Please Contact Admin', 'membership-lock') . '</h1>';
            // only show full file path to admin user
            if (current_user_can('manage_options')) {
                $file_location_error  = '<h2>' . esc_html__('Please check file location, Page Does not Exist', 'membership-lock') . ' </h2>';
                $file_location_error .= '<span class="alert-danger">' . esc_html($adminfile) . '</span> ' . esc_html__('location of file was not found', 'membership-lock') . ' </p>';
            }
            // user feedback
            echo $file_location_error;
        }
    }

    /**
     * Admin Submenu.
     *
     * @since 2.0
     */
    public function submenu_page(): void
    {
        // this is a submenu
        $this->admin_submenu = true;
        // setup the pages
        $this->header();
        $this->require_page($this->load_admin_page());
        $this->footer();
    }

    /**
     * Admin Only Callback.
     *
     * @since 2.0
     */
    public function adminonly_callback(): void
    {
        $this->submenu_page($this->page_title());
    }

    /**
     * Output for the dynamic tabs.
     *
     * @since 1.0
     * @see https://developer.wordpress.org/reference/functions/__/
     */
    public function tab_menu(): void
    {
        echo '<h2 style="border: unset; " class="wll-admin nav-tab-wrapper wp-clearfix">';
        foreach ($this->submenu_args as $key => $submenu_item) {
            // first item is always admin only
            if (0 == $key) {
                $submenu_access = 'manage_options';
            } else {
                $submenu_access = $this->submenu_val($submenu_item, 'capability');
            }

            // check if user has access for the menu
            if (current_user_can($submenu_access)) {
                // slugs
                if (0 == $key) {
                    $submenu_slug = $this->menu_slug;
                } else {
                    $submenu_slug = sanitize_title($this->prefix . '-' . $this->submenu_val($submenu_item, 'name'));
                }

                // build out the sub menu items
                if ($submenu_slug == $this->page_title()) {
                    echo '<a href="' . admin_url('/admin.php?page=' . strtolower($submenu_slug) . '') . '" style="color:' . $this->mcolor . '" class="wll-admin-tab nav-tab-active">' . ucwords(__($this->submenu_val($submenu_item, 'name'))) . '</a>';
                } else {
                    echo '<a href="' . admin_url('/admin.php?page=' . strtolower($submenu_slug) . '') . '" style="color:' . $this->mcolor . '" class="wll-admin-tab">' . ucwords(__($this->submenu_val($submenu_item, 'name'))) . '</a>';
                }
            }
        }
        echo '</h2>';
    }

    /**
     * menu_slug.
     *
     * get the menu slug without the $prefix
     *
     * @return string
     */
    public function menu_slug()
    {
        return str_replace($this->prefix . '-', '', (string) $this->menu_slug);
    }

    /**
     * Add Header Action.
     *
     * @since 1.0
     *
     * @return void
     */
    public static function admin_header(): void
    {
        /*
         * Fires at the legacy admin header boundary.
         *
         * @since 2.5.1 Present by this version; introduction version is unknown.
         */
        do_action('swa_head');
    }

    /**
     * Add Footer Action.
     *
     * @since 1.0
     *
     * @return void
     */
    public static function admin_footer(): void
    {
        /*
         * Fires at the legacy admin footer boundary.
         *
         * @since 2.5.1 Present by this version; introduction version is unknown.
         */
        do_action('swa_footer');
    }

    /**
     * Admin Page Title.
     *
     * @return string
     *
     * @since 1.0
     */
    public function menu_title()
    {
        $menu_title = '<h2 class="wll-admin-dashicons-before ';
        $menu_title .= esc_attr($this->icon_url);
        $menu_title .= '">';
        $menu_title .= '<span class="wll-admin-title">';
        $menu_title .= esc_html(__($this->page_title));
        $menu_title .= '</span>';
        $menu_title .= '</h2>';

        return $menu_title;
    }

    /**
     * Main Menu.
     *
     * @return void
     *
     * @see https://developer.wordpress.org/reference/functions/add_menu_page/
     * @since 1.0
     */
    public function build_menu(): void
    {
        // prefix the slug to avoid any conflicts
        $this->menu_slug = $this->prefix . '-' . $this->menu_slug;

        // Main Menu
        add_menu_page(
            $this->page_title,
            $this->menu_title,
            $this->capability,
            $this->menu_slug,
            [$this, 'menu_callback'],
            $this->icon_url,
            $this->position
        );

        /*
         * The admin submenu section
         *
         * here we build out the admin menus submenu items
         * for item 0 we will set the same slug as the main item
         * @link https://developer.wordpress.org/reference/functions/add_submenu_page/
         * @link https://developer.wordpress.org/reference/functions/__/
         */
        foreach ($this->submenu_args as $key => $submenu_item) {
            // access
            if (0 == $key) {
                $submenu_access = 'manage_options';
            } else {
                $submenu_access = $this->submenu_val($submenu_item, 'capability');
            }

            // slugs
            if (0 == $key) {
                // change the slug for first item to match parent slug
                $submenu_slug = $this->menu_slug;
            } else {
                // keep current slug
                $submenu_slug = sanitize_title($this->prefix . '-' . $this->submenu_val($submenu_item, 'name'));
            }

            // build out the sub menu items
            add_submenu_page(
                $this->menu_slug,
                ucfirst(__($this->submenu_val($submenu_item, 'name'))),
                ucwords(__($this->submenu_val($submenu_item, 'name'))),
                $submenu_access,
                $submenu_slug,
                [$this, 'menu_callback']
            );
        }
    }

    /**
     * Return the correct submenu value.
     *
     * @param mixed  $val  value
     * @param string $item value
     *
     * @return string
     */
    public function submenu_val($val, $item = 'name')
    {
        if (\is_array($val)) {
            return $val[$item];
        }
        $subm = [
            'name'        => $val,
            'capability'  => $this->capability,
        ];

        return $subm[$item];
    }
}
