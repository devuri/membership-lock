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

if ( ! \defined('ABSPATH')) {
    exit;
}

final class FormHelper
{
    /**
     * class version.
     */
    public const ADMINVERSION = '1.3.2';

    /**
     * processing.
     *
     * @var bool
     */
    public $processing = false;

    /**
     * user_feedback.
     *
     * give the user some feedback
     *
     * @param string $class   the css class (success | info | warning | error)
     * @param string $message output message
     *
     * @return string
     *
     * @see https://developer.wordpress.org/reference/hooks/admin_notices/
     * @see https://developer.wordpress.org/reference/functions/__/
     */
    public function user_feedback($message = 'Options updated', $class = 'success')
    {
        $user_message  = '<div style="font-size: small; text-transform: capitalize;" id="user-feedback" class="notice notice-' . esc_attr($class) . ' is-dismissible">';
        $user_message .= '<p>';
        $user_message .= esc_html(__($message));
        $user_message .= '</p>';
        $user_message .= '</div>';

        return $user_message;
    }

    /**
     * Build a link to an existing ThickBox inline dialog.
     *
     * @param mixed $linktext
     * @param mixed $id
     *
     * @return string
     */
    public function thickboxlink($linktext = 'click here', $id = '')
    {
        $link = '<a href="#TB_inline?width=auto&inlineId=' . $id . '" class="thickbox">';
        $link .= $linktext;
        $link .= '</a>';

        return $link;
    }

    /**
     * is_required.
     *
     * set field as required, defaults to false
     *
     * @param bool $required
     *
     * @return string
     */
    public function is_required($required = false)
    {
        if ($required) {
            $require = ' <span class="description">(required)</span>';
        } else {
            $require = '';
        }

        return $require;
    }

    /**
     * Input Field.
     *
     * @param string $fieldname the name of the field
     * @param bool   $required  set if this field is a required field
     * @param string $type      the field type
     * @param mixed  $val
     *
     * @return string
     */
    public function input($fieldname = 'name', $val = '...', $required = false, $type = 'text')
    {
        $fieldname = strtolower((string) $fieldname);
        // set reuired
        $require = $this->is_required($required);

        // lets build out the input
        $input  = '<!-- input field ' . $fieldname . '_input -->';
        $input .= '<tr class="input-' . str_replace(" ", "-", (string) $fieldname) . '">';
        $input .= '<th>';
        $input .= '<label for="' . str_replace(" ", "_", (string) $fieldname) . '">';
        $input .= ucwords(str_replace("_", " ", (string) $fieldname));
        $input .= $require;
        $input .= '</label>';
        $input .= '</th>';
        $input .= '<td>';
        $input .= '<input type="' . $type . '" name="' . str_replace(" ", "_", (string) $fieldname) . '" id="' . str_replace(" ", "_", (string) $fieldname) . '" aria-describedby="' . str_replace(" ", "-", (string) $fieldname) . '-description" value="' . $val . '" class="uk-input">';
        $input .= '<p class="description" id="' . str_replace(" ", "-", (string) $fieldname) . '-description">';
        $input .= strtolower(str_replace("_", " ", (string) $fieldname));
        $input .= '<strong>.</strong>';
        $input .= '</p>';
        $input .= '</td>';
        $input .= '</tr>';
        $input .= '<!-- input field ' . $fieldname . '_input -->';

        return $input;
    }

    /**
     * hidden Input Field.
     *
     * @param string $fieldname the name of the field
     * @param mixed  $val
     *
     * @return string
     */
    public function input_hidden($fieldname = 'name', $val = '...')
    {
        $fieldname = strtolower((string) $fieldname);

        // lets build out the input
        $input_hidden  = '<!-- input field ' . $fieldname . '_input -->';
        $input_hidden .= '<tr class="input">';
        $input_hidden .= '<th>';
        $input_hidden .= '</th>';
        $input_hidden .= '<td>';
        $input_hidden .= '<input type="hidden" name="' . str_replace(" ", "_", (string) $fieldname) . '" id="' . str_replace(" ", "_", (string) $fieldname) . '" aria-describedby="' . str_replace(" ", "-", (string) $fieldname) . '-description" value="' . $val . '" class="uk-input">';
        $input_hidden .= '</td>';
        $input_hidden .= '</tr>';
        $input_hidden .= '<!-- input field ' . $fieldname . '_input -->';

        return $input_hidden;
    }

    /**
     * Build the existing media-upload button markup.
     *
     * @param string $fieldname Field label and identifier.
     * @param mixed  $val       Button value.
     * @param bool   $required  Legacy parameter retained for compatibility.
     * @param string $type      Input type.
     *
     * @return string
     */
    public function upload($fieldname = 'upload_image_button', $val = 'Upload Image', $required = false, $type = 'button')
    {
        $fieldname = strtolower((string) $fieldname);
        $upload_button  = '<tr class="input">';
        $upload_button .= '<th>';
        $upload_button .= '<label for="' . str_replace(" ", "_", (string) $fieldname) . '">';
        $upload_button .= ucwords(str_replace("_", " ", (string) $fieldname));
        $upload_button .= '</label>';
        $upload_button .= '</th>';
        $upload_button .= '<td>';
        $upload_button .= '<!-- upload field ' . $fieldname . '_input -->';
        $upload_button .= '<input id="' . str_replace(" ", "_", (string) $fieldname) . '"';
        $upload_button .= 'type="' . $type . '" class="button"';
        $upload_button .= 'value="' . $val . '" />';
        $upload_button .= '<p class="description" id="' . str_replace(" ", "-", (string) $fieldname) . '-description">';
        $upload_button .= strtolower(str_replace("_", " ", (string) $fieldname));
        $upload_button .= '<strong>.</strong>';
        $upload_button .= '</p>';
        $upload_button .= '</td>';
        $upload_button .= '</tr>';
        $upload_button .= '<!-- input field ' . $fieldname . '_input -->';

        return $upload_button;
    }

    /**
     * page_list building our own $pages array.
     *
     * @param array<string, mixed> $arg Legacy argument, retained for compatibility.
     *
     * @see https://developer.wordpress.org/reference/functions/get_pages/
     *
     * @return array<int, string> Page IDs and titles.
     */
    public function page_list($arg = [])
    {
        $arg = [
            'sort_column' => 'post_date',
            'sort_order' => 'desc',
        ];
        // get the pages
        $pages = get_pages($arg);
        $page_list = [];
        foreach ($pages as $pkey => $page) {
            $page_list[$page->ID] = $page->post_title;
        }

        return $page_list;
    }

    /**
     * select field.
     *
     * @param array<int|string, string> $options   Option values and labels.
     * @param mixed                     $fieldname
     * @param mixed                     $js
     * @param mixed                     $required
     *
     * @return string
     */
    public function select($options = [], $fieldname = 'name', $js = 'do_some_js_action', $required = false)
    {
        // set reuired
        $require = $this->is_required($required);
        $js_function = $js;

        // lets build out the select field
        $select  = '';
        $select .= '<tr class="input">';
        $select .= '<th>';
        $select .= '<label for="' . str_replace(" ", "_", (string) $fieldname) . '">';
        $select .= ucwords(str_replace("_", " ", (string) $fieldname));
        $select .= $require;
        $select .= '</label>';
        $select .= '</th>';
        $select .= '<td>';
        $select .= '<select onchange="' . $js_function . '()" name="' . strtolower(str_replace(" ", "_", (string) $fieldname)) . '" id="' . strtolower(str_replace(" ", "_", (string) $fieldname)) . '" class="uk-select">';
        /**
         * Options list Output.
         *
         * @var array $options
         */
        if (\is_array($options)) {
            foreach ($options as $optkey => $optvalue) {
                $select .= '<option value="' . $optkey . '">' . ucfirst((string) $optvalue) . '</option>';
            }
        }
        $select .= '</select>';
        $select .= '<p class="description" id="' . str_replace(" ", "-", (string) $fieldname) . '-description">';
        $select .= strtolower(str_replace("_", " ", (string) $fieldname));
        $select .= '<strong>.</strong>';
        $select .= '</p>';
        $select .= '</td>';
        $select .= '</tr>';
        $select .= '<!-- select field ' . $fieldname . '_input -->';

        return $select;
    }

    /**
     * Textarea.
     *
     * @param string $fieldname field name
     * @param bool   $required  set the filed to required
     *
     * @return string
     */
    public function textarea($fieldname = 'name', $required = false)
    {
        $fieldname = strtolower((string) $fieldname);
        // set reuired
        $require = $this->is_required($required);

        // lets build out the textarea
        $textarea  = '<!-- ' . $fieldname . '_textarea -->';
        $textarea .= '<tr class="textarea">';
        $textarea .= '<th>';
        $textarea .= '<label for="' . str_replace(" ", "_", (string) $fieldname) . '">';
        $textarea .= ucwords(str_replace("_", " ", (string) $fieldname));
        $textarea .= $require;
        $textarea .= '</label>';
        $textarea .= '</th>';
        $textarea .= '<td>';
        $textarea .= '<textarea class="uk-textarea" name="' . str_replace(" ", "_", (string) $fieldname) . '_textarea" rows="8" cols="50">';
        $textarea .= '</textarea>';
        $textarea .= '<p class="description" id="' . str_replace(" ", "-", (string) $fieldname) . '-description">';
        $textarea .= strtolower(str_replace("_", " ", (string) $fieldname));
        $textarea .= '<strong>.</strong>';
        $textarea .= '</p>';
        $textarea .= '</td>';
        $textarea .= '</tr>';
        $textarea .= '<!-- ' . $fieldname . '_textarea -->';

        return $textarea;
    }

    /**
     * Custom version of the WP Dropdown Category list.
     *
     * @param string $fieldname field name
     * @param array  $args      define custom arguments
     *
     * @return string
     *
     * @see https://developer.wordpress.org/reference/functions/wp_dropdown_categories/
     */
    public function categorylist($fieldname = null, $args = [])
    {
        $catlist_args = [
            'show_option_all'    => '',
            'show_option_none'   => '',
            'option_none_value'  => '-1',
            'orderby'            => 'ID',
            'order'              => 'ASC',
            'show_count'         => 0,
            'hide_empty'         => 1,
            'child_of'           => 0,
            'exclude'            => '',
            'echo'               => 0,
            'selected'           => 0,
            'hierarchical'       => 0,
            'name'               => strtolower(str_replace(" ", "_", (string) $fieldname)) . 'set_category',
            'id'                 => '',
            'class'              => 'uk-select',
            'depth'              => 0,
            'tab_index'          => 0,
            'taxonomy'           => 'category',
            'hide_if_empty'      => false,
            'value_field'	     => 'term_id',
        ];
        // ref https://developer.wordpress.org/reference/functions/wp_dropdown_categories/
        $categories = '<tr class="input-select">';
        $categories .= '<th><label for="select_dropdown">Select a Category</label></th>';
        $categories .= '<td>';
        $categories .= wp_dropdown_categories($catlist_args);
        $categories .= '</td>';
        $categories .= '</tr>';

        return $categories;
    }

    /**
     * Make Table.
     *
     * Use this to create a table for the form
     *
     * @param string $tag     decide to open or close table
     * @param string $tbclass ad css class
     *
     * @return null|string
     */
    public function table($tag = 'close', $tbclass = '')
    {
        $table = null;
        if ('open' === $tag) {
            // lets open tags for the table
            $table  = '<table class="form-table ' . $tbclass . '" role="presentation">';
            $table .= '<tbody>';
        } elseif ('close' === $tag) {
            // lets close the tags for the table
            $table  = '</tbody>';
            $table .= '</table>';
        }

        return $table;
    }

    /**
     * Build a WordPress submit button.
     *
     * @param string $text The text of the button. Default 'Save Changes'.
     * @param string $type The type and CSS class(es) of the button. Core values include 'primary', 'small', and 'large'.
     * @param string $name name of the submit button
     * @param bool   $wrap True if the output button should be wrapped in a paragraph tag, false otherwise.
     *
     * @return string
     *
     * @see https://developer.wordpress.org/reference/functions/get_submit_button/
     */
    public function submit_button($text = 'Save Changes', $type = 'primary large', $name = 'submit', $wrap = '')
    {
        return get_submit_button($text, $type, $name, $wrap);
    }

    /**
     * input_val.
     *
     * Get the input field $_POST data
     *
     * @param null|string $input_field Input name.
     *
     * @return null|string Sanitized text or null when missing.
     */
    public function input_val($input_field = null)
    {
        if ( ! isset($_POST[$input_field]) || ! \is_string($_POST[$input_field])) {
            return null;
        }

        return sanitize_text_field(wp_unslash($_POST[$input_field]));
    }

    /**
     * nonce field.
     *
     * @param string     $wpnonce Nonce field name.
     * @param int|string $action  Nonce action.
     *
     * @return string
     *
     * @see https://developer.wordpress.org/reference/functions/wp_nonce_field/
     */
    public function nonce($wpnonce = '_swa_page_wpnonce', $action = -1)
    {
        return wp_nonce_field($action, $wpnonce, true, true);
    }

    /**
     * nonce_check.
     *
     * @param string     $noncefield Nonce field name.
     * @param int|string $action     Nonce action.
     *
     * @return bool
     *
     * @see https://developer.wordpress.org/reference/functions/wp_verify_nonce/
     */
    public function verify_nonce($noncefield = '_swa_page_wpnonce', $action = -1)
    {
        if ( ! isset($_POST[$noncefield]) || ! \is_string($_POST[$noncefield])) {
            return false;
        }
        $nonce = wp_unslash($_POST[$noncefield]);
        $clean_nonce = sanitize_text_field($nonce);

        return $clean_nonce === $nonce && (bool) wp_verify_nonce($clean_nonce, $action);
    }
}
