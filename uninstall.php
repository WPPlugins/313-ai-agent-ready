<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function aar313_uninstall_site() {
	delete_option( 'aar313_settings' );
	delete_option( 'aar313_state' );
	delete_transient( 'aar313_activated' );
	delete_post_meta_by_key( '_aar313_exclude' );
	wp_clear_scheduled_hook( 'aar313_safety_check' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $aar313_blog_id ) {
		switch_to_blog( $aar313_blog_id );
		aar313_uninstall_site();
		restore_current_blog();
	}
} else {
	aar313_uninstall_site();
}
