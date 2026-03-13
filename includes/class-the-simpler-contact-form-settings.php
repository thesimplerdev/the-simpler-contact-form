<?php
/**
 * Admin: menu pages, settings handler, log handler, asset enqueue.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers admin menus and handles settings/log operations.
 *
 * @since 1.0.0
 */
class The_Simpler_Contact_Form_Settings {

	/**
	 * Menu slug for the main page.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const MENU_SLUG = 'the-simpler-contact-form';

	/**
	 * Singleton instance.
	 *
	 * @since 1.0.0
	 * @var   The_Simpler_Contact_Form_Settings|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @since  1.0.0
	 * @return The_Simpler_Contact_Form_Settings
	 */
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor. Registers admin hooks.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {

		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_the_simpler_cf_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_the_simpler_cf_log_update', array( $this, 'handle_log_update' ) );
		add_action( 'admin_post_the_simpler_cf_log_delete', array( $this, 'handle_log_delete' ) );
		add_filter( 'plugin_action_links_' . THE_SIMPLER_CONTACT_FORM_BASENAME, array( $this, 'add_settings_link' ) );
	}

	/**
	 * Add admin menu and subpages.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'The Simpler Contact Form', 'the-simpler-contact-form' ),
			__( 'Contact Form', 'the-simpler-contact-form' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-email-alt',
			80
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'the-simpler-contact-form' ),
			__( 'Settings', 'the-simpler-contact-form' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_settings_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Log', 'the-simpler-contact-form' ),
			__( 'Log', 'the-simpler-contact-form' ),
			'manage_options',
			self::MENU_SLUG . '-log',
			array( $this, 'render_log_page' )
		);
	}

	/**
	 * Enqueue admin assets on plugin pages only.
	 *
	 * @since  1.0.0
	 * @param  string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'the-simpler-contact-form-admin',
			THE_SIMPLER_CONTACT_FORM_URL . 'assets/css/admin.css',
			array(),
			THE_SIMPLER_CONTACT_FORM_VERSION
		);

		if ( 'toplevel_page_' . self::MENU_SLUG === $hook_suffix || false !== strpos( $hook_suffix, self::MENU_SLUG . '-log' ) ) {
			wp_enqueue_script(
				'the-simpler-contact-form-admin',
				THE_SIMPLER_CONTACT_FORM_URL . 'assets/js/admin.js',
				array(),
				THE_SIMPLER_CONTACT_FORM_VERSION,
				true
			);
		}
	}

	/**
	 * Add Settings link on the Plugins list page.
	 *
	 * @since  1.0.0
	 * @param  array<string, string> $links Existing action links.
	 * @return array<string, string>
	 */
	public function add_settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">' . esc_html__( 'Settings', 'the-simpler-contact-form' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Render the settings page.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'admin/partials/page-settings.php';
	}

	/**
	 * Render the log page.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function render_log_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'admin/partials/page-log.php';
	}

	/**
	 * Handle settings form submission.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'the-simpler-contact-form' ) );
		}

		check_admin_referer( 'the_simpler_cf_save_settings' );

		$recipient = isset( $_POST['the_simpler_cf_recipient'] ) ? sanitize_email( wp_unslash( $_POST['the_simpler_cf_recipient'] ) ) : '';
		if ( ! is_email( $recipient ) ) {
			$recipient = get_option( 'admin_email' );
		}

		$subject         = isset( $_POST['the_simpler_cf_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_subject'] ) ) : '';
		$success_message = isset( $_POST['the_simpler_cf_success_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['the_simpler_cf_success_message'] ) ) : '';

		$input_bg    = isset( $_POST['the_simpler_cf_input_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['the_simpler_cf_input_bg'] ) ) : '#ffffff';
		$label_color = isset( $_POST['the_simpler_cf_label_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['the_simpler_cf_label_color'] ) ) : '#1e1e1e';

		if ( ! $input_bg ) {
			$input_bg = '#ffffff';
		}
		if ( ! $label_color ) {
			$label_color = '#1e1e1e';
		}

		$form_fields = array();
		if ( ! empty( $_POST['the_simpler_cf_form_fields'] ) && is_array( $_POST['the_simpler_cf_form_fields'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each element sanitized in loop.
			$raw = array_values( wp_unslash( $_POST['the_simpler_cf_form_fields'] ) );
			foreach ( $raw as $i => $row ) {
				$type = isset( $row['type'] ) ? sanitize_text_field( $row['type'] ) : 'text';
				if ( ! in_array( $type, The_Simpler_Contact_Form_Form::FIELD_TYPES, true ) ) {
					$type = 'text';
				}
				$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
				$name  = isset( $row['name'] ) ? The_Simpler_Contact_Form_Form::sanitize_field_name( $row['name'] ) : The_Simpler_Contact_Form_Form::sanitize_field_name( $label ? $label : 'field-' . $i );
				if ( ! $name ) {
					$name = 'field-' . $i;
				}
				$form_fields[] = array(
					'id'       => isset( $row['id'] ) ? sanitize_key( $row['id'] ) : 'tscf-' . $i . '-' . wp_rand( 100, 999 ),
					'type'     => $type,
					'label'    => $label,
					'name'     => $name,
					'required' => isset( $row['required'] ) && '1' === $row['required'],
					'options'  => isset( $row['options'] ) ? sanitize_textarea_field( $row['options'] ) : '',
				);
			}
		}

		if ( empty( $form_fields ) ) {
			$form_fields = The_Simpler_Contact_Form_Form::get_default_form_fields();
			foreach ( $form_fields as $j => $d ) {
				$form_fields[ $j ]['id'] = 'tscf-' . $j . '-' . wp_rand( 100, 999 );
			}
		}

		$ci_address = isset( $_POST['the_simpler_cf_ci_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['the_simpler_cf_ci_address'] ) ) : '';
		$ci_phone   = isset( $_POST['the_simpler_cf_ci_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_ci_phone'] ) ) : '';
		$ci_email   = isset( $_POST['the_simpler_cf_ci_email'] ) ? sanitize_email( wp_unslash( $_POST['the_simpler_cf_ci_email'] ) ) : '';
		$ci_hours   = isset( $_POST['the_simpler_cf_ci_hours'] ) ? sanitize_textarea_field( wp_unslash( $_POST['the_simpler_cf_ci_hours'] ) ) : '';

		$map_provider   = isset( $_POST['the_simpler_cf_map_provider'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_map_provider'] ) ) : 'osm';
		$map_api_key    = isset( $_POST['the_simpler_cf_map_google_key'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_map_google_key'] ) ) : '';
		$map_latitude   = isset( $_POST['the_simpler_cf_map_lat'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_map_lat'] ) ) : '';
		$map_longitude  = isset( $_POST['the_simpler_cf_map_lng'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_map_lng'] ) ) : '';
		$map_zoom       = isset( $_POST['the_simpler_cf_map_zoom'] ) ? absint( $_POST['the_simpler_cf_map_zoom'] ) : 15;
		$map_height     = isset( $_POST['the_simpler_cf_map_height'] ) ? absint( $_POST['the_simpler_cf_map_height'] ) : 400;

		$social = array();
		foreach ( The_Simpler_Contact_Form_Social::PLATFORMS as $p ) {
			$social[ $p ] = isset( $_POST[ 'the_simpler_cf_social_' . $p ] ) ? esc_url_raw( wp_unslash( $_POST[ 'the_simpler_cf_social_' . $p ] ) ) : '';
		}

		$spam_honeypot   = isset( $_POST['the_simpler_cf_spam_honeypot'] ) && '1' === $_POST['the_simpler_cf_spam_honeypot'];
		$spam_rate_limit = isset( $_POST['the_simpler_cf_spam_rate_limit'] ) ? absint( $_POST['the_simpler_cf_spam_rate_limit'] ) : 60;
		$spam_min_time   = isset( $_POST['the_simpler_cf_spam_min_time'] ) ? absint( $_POST['the_simpler_cf_spam_min_time'] ) : 3;

		$settings = array(
			'recipient'       => $recipient,
			'subject'         => $subject,
			'success_message' => $success_message,
			'input_bg'        => $input_bg,
			'label_color'     => $label_color,
			'form_fields'     => $form_fields,
			'contact_info'    => array(
				'address' => $ci_address,
				'phone'   => $ci_phone,
				'email'   => $ci_email,
				'hours'   => $ci_hours,
			),
			'map'             => array(
				'provider'       => in_array( $map_provider, array( 'osm', 'google' ), true ) ? $map_provider : 'osm',
				'google_api_key' => $map_api_key,
				'latitude'       => $map_latitude,
				'longitude'      => $map_longitude,
				'zoom'           => $map_zoom,
				'height'         => $map_height,
			),
			'social'          => $social,
			'spam'            => array(
				'honeypot'   => $spam_honeypot,
				'rate_limit' => $spam_rate_limit,
				'min_time'   => $spam_min_time,
			),
		);

		update_option( 'the_simpler_contact_form_settings', $settings );

		wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) );
		exit;
	}

	/**
	 * Handle log entry update (status + comment).
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function handle_log_update() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'the-simpler-contact-form' ) );
		}

		check_admin_referer( 'the_simpler_cf_log_update' );

		$id = isset( $_POST['the_simpler_cf_log_id'] ) ? absint( $_POST['the_simpler_cf_log_id'] ) : 0;
		if ( ! $id ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '-log' ) );
			exit;
		}

		$status  = isset( $_POST['the_simpler_cf_log_status'] ) ? sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_log_status'] ) ) : '';
		$comment = isset( $_POST['the_simpler_cf_log_comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['the_simpler_cf_log_comment'] ) ) : '';
		$allowed = array( 'new', 'progress', 'done' );

		if ( in_array( $status, $allowed, true ) ) {
			The_Simpler_Contact_Form_Log::update( $id, array( 'status' => $status, 'admin_comment' => $comment ) );
		} else {
			The_Simpler_Contact_Form_Log::update( $id, array( 'admin_comment' => $comment ) );
		}

		wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=' . self::MENU_SLUG . '-log' ) ) );
		exit;
	}

	/**
	 * Handle log entry delete.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function handle_log_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'the-simpler-contact-form' ) );
		}

		check_admin_referer( 'the_simpler_cf_log_delete' );

		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( $id ) {
			The_Simpler_Contact_Form_Log::delete( $id );
		}

		wp_safe_redirect( add_query_arg( 'deleted', '1', admin_url( 'admin.php?page=' . self::MENU_SLUG . '-log' ) ) );
		exit;
	}
}
