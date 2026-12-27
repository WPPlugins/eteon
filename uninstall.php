<?php
// Deleting the plugin removes its one setting. Connect states expire on their own.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'eteon_bot_id' );
delete_option( 'eteon_preset_applied' );
