<?php
/**
 * Spam protection: honeypot, rate limiting, time-based validation.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides three layers of spam protection without external services.
 *
 * @since 1.1.0
 */
class The_Simpler_Contact_Form_Spam {

	/**
	 * Singleton instance.
	 *
	 * @since 1.1.0
	 * @var   The_Simpler_Contact_Form_Spam|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @since  1.1.0
	 * @return The_Simpler_Contact_Form_Spam
	 */
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 */
	private function __construct() {}

	/**
	 * Get spam protection defaults.
	 *
	 * @since  1.1.0
	 * @return array{honeypot: bool, rate_limit: int, min_time: int}
	 */
	public static function get_defaults() {
		return array(
			'honeypot'   => true,
			'rate_limit' => 60,
			'min_time'   => 3,
		);
	}

	/**
	 * Get current spam settings merged with defaults.
	 *
	 * @since  1.1.0
	 * @return array{honeypot: bool, rate_limit: int, min_time: int}
	 */
	public static function get_settings() {
		$all      = get_option( 'the_simpler_contact_form_settings', array() );
		$spam     = isset( $all['spam'] ) && is_array( $all['spam'] ) ? $all['spam'] : array();
		$defaults = self::get_defaults();

		return array(
			'honeypot'   => isset( $spam['honeypot'] ) ? (bool) $spam['honeypot'] : $defaults['honeypot'],
			'rate_limit' => isset( $spam['rate_limit'] ) ? absint( $spam['rate_limit'] ) : $defaults['rate_limit'],
			'min_time'   => isset( $spam['min_time'] ) ? absint( $spam['min_time'] ) : $defaults['min_time'],
		);
	}

	/**
	 * Render hidden honeypot field and timestamp inside the form.
	 *
	 * @since  1.1.0
	 * @return void
	 */
	public static function render_fields() {
		$spam = self::get_settings();

		if ( $spam['honeypot'] ) {
			echo '<div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden;">';
			echo '<label for="the_simpler_cf_website">' . esc_html__( 'Website', 'the-simpler-contact-form' ) . '</label>';
			echo '<input type="text" name="the_simpler_cf_website" id="the_simpler_cf_website" value="" tabindex="-1" autocomplete="off" />';
			echo '</div>';
		}

		if ( $spam['min_time'] > 0 ) {
			echo '<input type="hidden" name="the_simpler_cf_ts" value="' . esc_attr( (string) time() ) . '" />';
		}
	}

	/**
	 * Validate spam checks before form processing.
	 *
	 * Returns an error message string if spam is detected, or empty string if clean.
	 *
	 * @since  1.1.0
	 * @return string Error message or empty string.
	 */
	public static function validate() {
		$spam = self::get_settings();

		// Nonce already verified in The_Simpler_Contact_Form_Form::handle_submit() before calling this method.
		if ( $spam['honeypot'] ) {
			$honeypot_value = isset( $_POST['the_simpler_cf_website'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_website'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in caller.
			if ( '' !== $honeypot_value ) {
				return __( 'Spam detected.', 'the-simpler-contact-form' );
			}
		}

		if ( $spam['min_time'] > 0 ) {
			$ts = isset( $_POST['the_simpler_cf_ts'] ) ? absint( $_POST['the_simpler_cf_ts'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in caller.
			if ( $ts > 0 && ( time() - $ts ) < $spam['min_time'] ) {
				return __( 'Please wait a moment before submitting.', 'the-simpler-contact-form' );
			}
		}

		if ( $spam['rate_limit'] > 0 ) {
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
				$forwarded = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
				$ip        = trim( $forwarded[0] );
			}

			if ( $ip ) {
				$transient_key = 'the_simpler_cf_rl_' . md5( $ip );
				if ( false !== get_transient( $transient_key ) ) {
					return __( 'You have already submitted recently. Please wait before trying again.', 'the-simpler-contact-form' );
				}
			}
		}

		return '';
	}

	/**
	 * Record a successful submission for rate limiting.
	 *
	 * Call this after a form is successfully processed.
	 *
	 * @since  1.1.0
	 * @return void
	 */
	public static function record_submission() {
		$spam = self::get_settings();

		if ( $spam['rate_limit'] <= 0 ) {
			return;
		}

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$forwarded = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			$ip        = trim( $forwarded[0] );
		}

		if ( $ip ) {
			$transient_key = 'the_simpler_cf_rl_' . md5( $ip );
			set_transient( $transient_key, 1, $spam['rate_limit'] );
		}
	}
}
