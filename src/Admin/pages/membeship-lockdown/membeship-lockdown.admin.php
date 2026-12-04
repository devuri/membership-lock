<?php

use MembershipLock\LockItdown;
use MembershipLock\Settings;

if ( ! \defined('ABSPATH')) {
    exit;
}


$notice = $this->process_submission();
if ('' !== $notice) {
    ?>
    <div class="notice notice-error is-dismissible"><p><?php echo esc_html($notice); ?></p></div>
    <?php
}
?><div class"lockdown">
		<div class"lockdown-status">
			<?php
                echo LockItdown::setup()->get_lock_status(__('Lockdown', 'membership-lock'), LockItdown::OPTION_LOCKDOWN);
?>
			<br/>
			<?php
    echo LockItdown::setup()->get_lock_status(__('Basic Authentication', 'membership-lock'), LockItdown::OPTION_BASIC_AUTH);
?>
		</div>
		<hr/>
		<strong><?php echo esc_html__('Warning:', 'membership-lock'); ?></strong> <?php echo esc_html__('When Membership Lockdown is turned on, all access to your entire site will be affected.', 'membership-lock') . "\n"; ?>
		<br/>
		<?php echo esc_html__('* All content will be locked everywhere.', 'membership-lock') . "\n"; ?>
		<br/>
		<?php echo esc_html__('* All data will be locked behind authentication', 'membership-lock') . "\n"; ?>
		<br/>
		<?php echo esc_html__('* You can choose to Enable the REST API.', 'membership-lock') . "\n"; ?>

		<hr/>
		<strong><?php echo esc_html__('Warning:', 'membership-lock'); ?></strong> <?php echo esc_html__('If you use basic authentication:', 'membership-lock') . "\n"; ?>
		<?php echo esc_html__('By checking this box, you ensure that users will need to provide authentication credentials to access the environment. By default, this feature is activated for both development (dev) and debug environments. You need to set BASIC_AUTH_USER and BASIC_AUTH_PASSWORD constant', 'membership-lock') . "\n"; ?>
</div>
<hr/>
<div id="frmwrap" >
	<form action="" method="POST"	enctype="multipart/form-data">
		<?php

if (Settings::enabled(Settings::LOCKDOWN)) {
    echo LockItdown::setup()->rest_api_button();
}

            // LOCKDOWN submit button.
echo LockItdown::setup()->lock_button();
echo LockItdown::setup()->basic_auth_button();

// nonce_field.
$this->form()->nonce('_swa_page_wpnonce', \MembershipLock\Admin\MembershipAdmin::NONCE_ACTION);
?>
	</form>
</div><!--frmwrap-->
