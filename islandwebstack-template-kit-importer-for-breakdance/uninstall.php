<?php
/**
 * Removes the plugin's settings and cached data when it is deleted.
 *
 * Imported pages, templates, menus and Media Library images are site content
 * and are left in place.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$iwstki_options = array(
	'iwstki_connected',
	'iwstki_license_key',
	'iwstki_load_fonts',
	'iwstki_brand',
	'iwstki_kits',
	'iwstki_active_kit',
	'iwstki_job',
	'iwstki_inline_css',
	'iwstki_collection',
	'iwstki_carried_over',
	'iwstki_carry_failed',
);
foreach ( $iwstki_options as $iwstki_option ) {
	delete_option( $iwstki_option );
}

$iwstki_transients = array( 'iwstki_catalog', 'iwstki_license', 'iwstki_builds', 'iwstki_carry_retry' );
foreach ( $iwstki_transients as $iwstki_transient ) {
	delete_transient( $iwstki_transient );
}

delete_metadata( 'user', 0, 'iwstki_hide_breakdance_notice', '', true );
delete_metadata( 'user', 0, 'iwstki_notice', '', true );
delete_metadata( 'term', 0, '_iwstki_kit', '', true );

foreach ( array( '_iwstki_kit', '_iwstki_part', '_iwstki_version', '_iwstki_src' ) as $iwstki_meta_key ) {
	delete_post_meta_by_key( $iwstki_meta_key );
}

// The kit stylesheets that versions up to 1.0.6 wrote to the uploads folder.
$iwstki_uploads = wp_upload_dir( null, false );
$iwstki_css_dir = trailingslashit( $iwstki_uploads['basedir'] ) . 'islandwebstack-template-kit-importer-for-breakdance';
if ( is_dir( $iwstki_css_dir ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( WP_Filesystem() ) {
		global $wp_filesystem;
		$wp_filesystem->rmdir( $iwstki_css_dir, true );
	}
}
