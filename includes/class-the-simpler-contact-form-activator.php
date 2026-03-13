<?php
/**
 * Plugin activation: create submissions table and set defaults.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles activation and database upgrades.
 *
 * @since 1.0.0
 */
class The_Simpler_Contact_Form_Activator {

	/**
	 * Create the submissions table and set default options.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function activate() {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'the_simpler_cf_entries';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE `$table_name` (
			`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			`created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			`sender_name` varchar(191) NOT NULL DEFAULT '',
			`sender_email` varchar(191) NOT NULL DEFAULT '',
			`subject` varchar(255) NOT NULL DEFAULT '',
			`message` text NOT NULL,
			`phone` varchar(64) DEFAULT NULL,
			`ip` varchar(45) DEFAULT NULL,
			`user_agent` varchar(512) DEFAULT NULL,
			`meta` longtext DEFAULT NULL,
			`status` varchar(20) NOT NULL DEFAULT 'new',
			`admin_comment` text DEFAULT NULL,
			PRIMARY KEY (`id`),
			KEY `created` (`created`),
			KEY `sender_email` (`sender_email`),
			KEY `status` (`status`)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'the_simpler_contact_form_db_version', '1.1' );

		if ( false === get_option( 'the_simpler_contact_form_settings', false ) ) {
			$defaults = array(
				'recipient'       => get_option( 'admin_email' ),
				'subject'         => __( 'Contact form submission', 'the-simpler-contact-form' ),
				'success_message' => __( 'Thank you. Your message has been sent.', 'the-simpler-contact-form' ),
				'form_fields'     => The_Simpler_Contact_Form_Form::get_default_form_fields(),
			);
			add_option( 'the_simpler_contact_form_settings', $defaults );
		}
	}

	/**
	 * Upgrade from 1.0 to 1.1: add status and admin_comment columns.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( '1.0' !== get_option( 'the_simpler_contact_form_db_version' ) ) {
			return;
		}

		global $wpdb;

		$table         = $wpdb->prefix . 'the_simpler_cf_entries';
		$table_escaped = esc_sql( $table );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->query( "ALTER TABLE `$table_escaped` ADD COLUMN `status` varchar(20) NOT NULL DEFAULT 'new' AFTER `meta`" );
		$wpdb->query( "ALTER TABLE `$table_escaped` ADD COLUMN `admin_comment` text DEFAULT NULL AFTER `status`" );
		$wpdb->query( "ALTER TABLE `$table_escaped` ADD KEY `status` (`status`)" );
		// phpcs:enable

		update_option( 'the_simpler_contact_form_db_version', '1.1' );
	}
}
