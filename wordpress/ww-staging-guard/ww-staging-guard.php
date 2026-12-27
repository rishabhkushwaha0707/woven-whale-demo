<?php
/**
 * Plugin Name: Woven Whale staging guard
 * Description: Keeps the newdesign staging copy from messaging customers, charging cards or sending ad data. Does nothing on wovenwhale.com.
 * Version: 1.2.0
 */
defined( 'ABSPATH' ) || exit;
register_activation_hook( __FILE__, function () {
	if ( 'newdesign.wovenwhale.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) wp_die( 'This plugin is only for newdesign.wovenwhale.com.' );
	wp_mkdir_p( WPMU_PLUGIN_DIR );
	if ( ! copy( __DIR__ . '/guard.php', WPMU_PLUGIN_DIR . '/ww-staging-guard.php' ) ) wp_die( 'Could not write the guard file.' );
} );
/* After an update, refresh the copy that runs. */
$ww_g = WPMU_PLUGIN_DIR . '/ww-staging-guard.php';
if ( defined( 'WW_STAGING' ) && is_file( $ww_g ) && md5_file( $ww_g ) !== md5_file( __DIR__ . '/guard.php' ) ) copy( __DIR__ . '/guard.php', $ww_g );
register_deactivation_hook( __FILE__, function () { @unlink( WPMU_PLUGIN_DIR . '/ww-staging-guard.php' ); } );
