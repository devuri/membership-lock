</p><!---innner paragraph -->
</div><!---wll-padding -->
</div><!---wll-grid-item -->
</div><!---wll-padding -->
</div><!--wll-container-->
<div style="padding-left: 20px; padding-right: 40px;color: #b9b9b9;font-weight: 300;" class="">
	<?php
    echo esc_html(ucwords(str_replace('-', ' ', $this->page_name())));
	echo '<hr/>';
	echo esc_html(get_bloginfo('name')) . ' <small> Admin GUI | Version ' . esc_html($this->admin_gui_version()) . '</small>';
	?>
</div>
