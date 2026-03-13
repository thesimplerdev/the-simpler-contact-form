<?php
/**
 * Log CRUD: insert and list submission entries.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides static methods for submission log operations.
 *
 * @since 1.0.0
 */
class The_Simpler_Contact_Form_Log {

	/**
	 * Table name (without prefix).
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const TABLE = 'the_simpler_cf_entries';

	/**
	 * Default number of entries per page.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	const PER_PAGE = 50;

	/**
	 * Insert a submission into the log.
	 *
	 * @since  1.0.0
	 * @param  array $data Keys: sender_name, sender_email, subject, message, phone, ip, user_agent, meta.
	 * @return int|false Insert id or false on failure.
	 */
	public static function insert( $data ) {
		global $wpdb;

		$table = $wpdb->prefix . self::TABLE;

		$defaults = array(
			'created'      => current_time( 'mysql' ),
			'sender_name'  => '',
			'sender_email' => '',
			'subject'      => '',
			'message'      => '',
			'phone'        => null,
			'ip'           => null,
			'user_agent'   => null,
			'meta'         => null,
		);

		$row = wp_parse_args( $data, $defaults );

		if ( is_array( $row['meta'] ) || is_object( $row['meta'] ) ) {
			$row['meta'] = wp_json_encode( $row['meta'] );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom log table.
		$result = $wpdb->insert(
			$table,
			array(
				'created'      => $row['created'],
				'sender_name'  => $row['sender_name'],
				'sender_email' => $row['sender_email'],
				'subject'      => $row['subject'],
				'message'      => $row['message'],
				'phone'        => $row['phone'],
				'ip'           => $row['ip'],
				'user_agent'   => $row['user_agent'],
				'meta'         => $row['meta'],
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $result ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Get recent log entries.
	 *
	 * @since  1.0.0
	 * @param  int $limit  Maximum number of rows.
	 * @param  int $offset Offset for pagination.
	 * @return array<int, object> Array of row objects.
	 */
	public static function get_entries( $limit = self::PER_PAGE, $offset = 0 ) {
		global $wpdb;

		$table  = $wpdb->prefix . self::TABLE;
		$limit  = absint( $limit );
		$offset = absint( $offset );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name identifier.
				"SELECT id, created, sender_name, sender_email, subject, message, phone, status, admin_comment FROM `$table` ORDER BY created DESC LIMIT %d OFFSET %d",
				$limit,
				$offset
			),
			OBJECT_K
		);

		return is_array( $results ) ? array_values( $results ) : array();
	}

	/**
	 * Get a single log entry by id.
	 *
	 * @since  1.0.0
	 * @param  int $id Entry id.
	 * @return object|null Row object or null.
	 */
	public static function get_one( $id ) {
		global $wpdb;

		$table = $wpdb->prefix . self::TABLE;
		$id    = absint( $id );

		if ( ! $id ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table` WHERE id = %d", $id ) );
	}

	/**
	 * Update status and/or admin_comment for a log entry.
	 *
	 * @since  1.0.0
	 * @param  int   $id   Entry id.
	 * @param  array $data Keys: status, admin_comment.
	 * @return bool
	 */
	public static function update( $id, $data ) {
		global $wpdb;

		$table = $wpdb->prefix . self::TABLE;
		$id    = absint( $id );

		if ( ! $id ) {
			return false;
		}

		$allowed_status = array( 'new', 'progress', 'done' );
		$updates        = array();
		$formats        = array();

		if ( isset( $data['status'] ) && in_array( $data['status'], $allowed_status, true ) ) {
			$updates['status'] = $data['status'];
			$formats[]         = '%s';
		}

		if ( array_key_exists( 'admin_comment', $data ) ) {
			$updates['admin_comment'] = is_string( $data['admin_comment'] ) ? $data['admin_comment'] : '';
			$formats[]                = '%s';
		}

		if ( empty( $updates ) ) {
			return true;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return false !== $wpdb->update( $table, $updates, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	/**
	 * Delete a log entry.
	 *
	 * @since  1.0.0
	 * @param  int $id Entry id.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;

		$table = $wpdb->prefix . self::TABLE;
		$id    = absint( $id );

		if ( ! $id ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return false !== $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Get total count of log entries.
	 *
	 * @since  1.0.0
	 * @return int
	 */
	public static function get_count() {
		global $wpdb;

		$table = $wpdb->prefix . self::TABLE;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$table`" );
	}
}
