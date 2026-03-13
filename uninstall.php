<?php
/**
 * Uninstall handler for The Simpler Contact Form.
 *
 * Removes all plugin data from the database when the plugin is deleted
 * through the WordPress admin interface.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

/*
 * Drop the submissions table.
 */
$the_simpler_cf_table = $wpdb->prefix . 'the_simpler_cf_entries';
$the_simpler_cf_table_escaped = esc_sql( $the_simpler_cf_table );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
$wpdb->query( "DROP TABLE IF EXISTS `$the_simpler_cf_table_escaped`" );

/*
 * Remove plugin options.
 */
$the_simpler_cf_options = array(
	'the_simpler_contact_form_settings',
	'the_simpler_contact_form_db_version',
);

foreach ( $the_simpler_cf_options as $the_simpler_cf_option ) {
	delete_option( $the_simpler_cf_option );
	delete_site_option( $the_simpler_cf_option );
}

/*
 * Remove plugin transients.
 */
$the_simpler_cf_transients = array(
	'the_simpler_cf_form_errors',
	'the_simpler_cf_form_old',
	'the_simpler_cf_form_success',
);

foreach ( $the_simpler_cf_transients as $the_simpler_cf_transient ) {
	delete_transient( $the_simpler_cf_transient );
	delete_site_transient( $the_simpler_cf_transient );
}

/*
 * Remove rate-limit transients (pattern: the_simpler_cf_rl_*).
 */
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_the_simpler_cf_rl_%' OR option_name LIKE '_transient_timeout_the_simpler_cf_rl_%'" );
