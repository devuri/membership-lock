<?php
/**
 * @var list<array{label: string, url: string}> $links
 * @var string                                  $version
 */
if ( ! \defined('ABSPATH')) {
    exit;
}
?>
<header class="swmld-admin-header">
    <div class="swmld-admin-header__inner">
        <div class="swmld-admin-brand">
            <span class="swmld-admin-brand__icon dashicons dashicons-lock" aria-hidden="true"></span>
            <strong class="swmld-admin-brand__name"><?php echo esc_html__('Membership Lock', 'membership-lock'); ?></strong>
            <span class="swmld-admin-brand__version"><?php echo esc_html($version); ?></span>
        </div>
        <nav class="swmld-admin-nav" aria-label="<?php echo esc_attr__('Plugin links', 'membership-lock'); ?>">
            <?php foreach ($links as $link) { ?>
                <a href="<?php echo esc_url($link['url']); ?>"<?php if ('#' !== $link['url']) { ?> target="_blank" rel="noopener noreferrer"<?php } ?>><?php echo esc_html($link['label']); ?></a>
            <?php } ?>
        </nav>
    </div>
</header>
