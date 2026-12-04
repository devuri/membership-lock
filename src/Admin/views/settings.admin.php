<?php
/**
 * @var list<array{
 *     id: string, title: string, description: string, icon: string,
 *     fields: list<array{key: string, label: string, choice: string, help: string, checked: bool}>,
 *     status: array{state: string, label: string},
 *     credential_status: string|null, save: bool
 * }> $sections
 * @var string $form_url
 * @var string $save_action
 * @var string $nonce_field
 */
if ( ! \defined('ABSPATH')) {
    exit;
}
?>
<main class="wrap swmld-admin-content">
    <h1 class="screen-reader-text"><?php echo esc_html__('Membership Lock settings', 'membership-lock'); ?></h1>
    <form method="post" action="<?php echo esc_url($form_url); ?>">
        <input type="hidden" name="action" value="<?php echo esc_attr($save_action); ?>">
        <?php wp_nonce_field($save_action, $nonce_field); ?>
        <?php foreach ($sections as $section) { ?>
            <section class="swmld-admin-card swmld-admin-card--<?php echo esc_attr($section['id']); ?>"
                aria-labelledby="swmld-<?php echo esc_attr($section['id']); ?>-title"
            >
                <header class="swmld-admin-card__header">
                    <span
                        class="swmld-admin-card__icon dashicons <?php echo esc_attr($section['icon']); ?>"
                        aria-hidden="true"
                    ></span>
                    <div class="swmld-admin-card__heading">
                        <h2 id="swmld-<?php echo esc_attr($section['id']); ?>-title"><?php echo esc_html($section['title']); ?></h2>
                        <p><?php echo esc_html($section['description']); ?></p>
                    </div>
                    <span class="swmld-admin-card__status swmld-admin-card__status--<?php echo esc_attr($section['status']['state']); ?>">
                        <?php echo esc_html($section['status']['label']); ?>
                    </span>
                </header>
                <div class="swmld-admin-card__body">
                    <table class="form-table swmld-admin-form-table" role="presentation">
                        <tbody>
                        <?php foreach ($section['fields'] as $field) { ?>
                            <tr>
                                <th scope="row">
                                    <label for="swmld-<?php echo esc_attr($field['key']); ?>">
                                        <?php echo esc_html($field['label']); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="hidden" name="<?php echo esc_attr($field['key']); ?>" value="0">
                                    <label>
                                        <input
                                            id="swmld-<?php echo esc_attr($field['key']); ?>"
                                            type="checkbox"
                                            name="<?php echo esc_attr($field['key']); ?>"
                                            value="1"
                                            aria-describedby="swmld-<?php echo esc_attr($field['key']); ?>-help"
                                            <?php checked($field['checked']); ?>
                                        >
                                        <?php echo esc_html($field['choice']); ?>
                                    </label>
                                    <p class="description" id="swmld-<?php echo esc_attr($field['key']); ?>-help"><?php echo esc_html($field['help']); ?></p>
                                </td>
                            </tr>
                        <?php } ?>
                        <?php if (null !== $section['credential_status']) { ?>
                            <tr>
                                <th scope="row"><?php echo esc_html__('Username and password', 'membership-lock'); ?></th>
                                <td>
                                    <?php echo esc_html($section['credential_status']); ?>
                                    <p class="description">
                                        <?php echo esc_html__('Set or update the username and password in wp-config.php.', 'membership-lock'); ?>
                                    </p>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($section['save']) { ?>
                    <footer class="swmld-admin-card__footer">
                        <button type="submit" class="button button-primary"><?php echo esc_html__('Save Changes', 'membership-lock'); ?></button>
                    </footer>
                <?php } ?>
            </section>
        <?php } ?>
    </form>
</main>
