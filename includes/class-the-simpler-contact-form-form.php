<?php
/**
 * Public form: shortcode rendering, form submission handling, email and logging.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles shortcode output and form processing.
 *
 * @since 1.0.0
 */
class The_Simpler_Contact_Form_Form {

	/**
	 * Nonce action for the form.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const NONCE_ACTION = 'the_simpler_contact_form_submit';

	/**
	 * Supported field types.
	 *
	 * @since 1.0.0
	 * @var   array<string>
	 */
	const FIELD_TYPES = array( 'text', 'email', 'tel', 'number', 'date', 'textarea', 'select', 'file' );

	/**
	 * Singleton instance.
	 *
	 * @since 1.0.0
	 * @var   The_Simpler_Contact_Form_Form|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @since  1.0.0
	 * @return The_Simpler_Contact_Form_Form
	 */
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor. Registers shortcodes and hooks.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {

		add_shortcode( 'simpler_contact_form', array( $this, 'render_form' ) );
		add_shortcode( 'the_simpler_contact_form', array( $this, 'render_form' ) );
		add_shortcode( 'simpler_contact_page', array( $this, 'render_contact_page' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
		add_action( 'init', array( $this, 'handle_submit' ), 5 );
	}

	/**
	 * Get default form fields when none are saved.
	 *
	 * @since  1.0.0
	 * @return array<int, array{id: string, type: string, label: string, name: string, required: bool, options: string}>
	 */
	public static function get_default_form_fields() {
		return array(
			array(
				'id'       => 'tscf-name',
				'type'     => 'text',
				'label'    => __( 'Your name', 'the-simpler-contact-form' ),
				'name'     => 'your-name',
				'required' => true,
				'options'  => '',
			),
			array(
				'id'       => 'tscf-email',
				'type'     => 'email',
				'label'    => __( 'Your email', 'the-simpler-contact-form' ),
				'name'     => 'your-email',
				'required' => true,
				'options'  => '',
			),
			array(
				'id'       => 'tscf-subject',
				'type'     => 'text',
				'label'    => __( 'Subject', 'the-simpler-contact-form' ),
				'name'     => 'your-subject',
				'required' => false,
				'options'  => '',
			),
			array(
				'id'       => 'tscf-message',
				'type'     => 'textarea',
				'label'    => __( 'Your message', 'the-simpler-contact-form' ),
				'name'     => 'your-message',
				'required' => true,
				'options'  => '',
			),
		);
	}

	/**
	 * Get form fields from settings with migration from old fixed fields.
	 *
	 * @since  1.0.0
	 * @param  array<string, mixed> $settings Plugin settings.
	 * @return array<int, array{id: string, type: string, label: string, name: string, required: bool, options: string}>
	 */
	public static function get_form_fields( $settings ) {
		if ( ! empty( $settings['form_fields'] ) && is_array( $settings['form_fields'] ) ) {
			$fields = array_values( $settings['form_fields'] );
			foreach ( $fields as $i => $f ) {
				if ( empty( $f['type'] ) || ! in_array( $f['type'], self::FIELD_TYPES, true ) ) {
					unset( $fields[ $i ] );
					continue;
				}
				$fields[ $i ] = array(
					'id'       => isset( $f['id'] ) ? sanitize_key( $f['id'] ) : 'tscf-' . $i . '-' . wp_rand( 100, 999 ),
					'type'     => $f['type'],
					'label'    => isset( $f['label'] ) ? sanitize_text_field( $f['label'] ) : '',
					'name'     => self::sanitize_field_name( isset( $f['name'] ) ? $f['name'] : ( isset( $f['label'] ) ? $f['label'] : 'field-' . $i ) ),
					'required' => ! empty( $f['required'] ),
					'options'  => isset( $f['options'] ) ? sanitize_textarea_field( $f['options'] ) : '',
				);
			}
			return array_values( $fields );
		}

		$old = array();
		if ( ! empty( $settings['fields'] ) && is_array( $settings['fields'] ) ) {
			$map = array(
				'name'    => array( 'type' => 'text', 'label' => __( 'Name', 'the-simpler-contact-form' ), 'name' => 'your-name' ),
				'email'   => array( 'type' => 'email', 'label' => __( 'Email', 'the-simpler-contact-form' ), 'name' => 'your-email' ),
				'subject' => array( 'type' => 'text', 'label' => __( 'Subject', 'the-simpler-contact-form' ), 'name' => 'your-subject' ),
				'phone'   => array( 'type' => 'tel', 'label' => __( 'Phone', 'the-simpler-contact-form' ), 'name' => 'your-phone' ),
				'message' => array( 'type' => 'textarea', 'label' => __( 'Message', 'the-simpler-contact-form' ), 'name' => 'your-message' ),
			);
			foreach ( $map as $key => $def ) {
				if ( ! empty( $settings['fields'][ $key ]['show'] ) ) {
					$old[] = array(
						'id'       => 'tscf-' . $key,
						'type'     => $def['type'],
						'label'    => $def['label'],
						'name'     => $def['name'],
						'required' => ! empty( $settings['fields'][ $key ]['required'] ),
						'options'  => '',
					);
				}
			}
		}
		if ( ! empty( $old ) ) {
			return $old;
		}

		return self::get_default_form_fields();
	}

	/**
	 * Sanitize field name for use as input name (slug-style).
	 *
	 * @since  1.0.0
	 * @param  string $name Raw name or label.
	 * @return string
	 */
	public static function sanitize_field_name( $name ) {
		$name = sanitize_title( $name );
		$name = str_replace( array( '-', ' ' ), '-', $name );
		return $name ? $name : 'field';
	}

	/**
	 * Enqueue frontend CSS on pages that contain the shortcode.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function enqueue_public_assets() {
		global $post;

		if ( ! $post ) {
			return;
		}

		$shortcodes = array( 'simpler_contact_form', 'the_simpler_contact_form', 'simpler_contact_page', 'simpler_contact_info', 'simpler_contact_map', 'simpler_contact_social' );
		$has_any    = false;

		foreach ( $shortcodes as $sc ) {
			if ( has_shortcode( $post->post_content, $sc ) ) {
				$has_any = true;
				break;
			}
		}

		if ( ! $has_any ) {
			return;
		}

		wp_enqueue_style(
			'the-simpler-contact-form-public',
			THE_SIMPLER_CONTACT_FORM_URL . 'assets/css/public.css',
			array(),
			THE_SIMPLER_CONTACT_FORM_VERSION
		);
	}

	/**
	 * Handle POST submission: validate dynamic fields, send mail, log.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function handle_submit() {
		if ( empty( $_POST['the_simpler_cf_submit'] ) || ! isset( $_POST['the_simpler_cf_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['the_simpler_cf_nonce'] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		$spam_error = The_Simpler_Contact_Form_Spam::validate();
		if ( '' !== $spam_error ) {
			set_transient( 'the_simpler_cf_form_errors', array( $spam_error ), 60 );
			return;
		}

		$settings    = get_option( 'the_simpler_contact_form_settings', array() );
		$form_fields = self::get_form_fields( $settings );
		$recipient   = ! empty( $settings['recipient'] ) ? $settings['recipient'] : get_option( 'admin_email' );
		$recipient   = sanitize_email( $recipient );

		if ( ! is_email( $recipient ) ) {
			$recipient = get_option( 'admin_email' );
		}

		$default_subject = ! empty( $settings['subject'] ) ? $settings['subject'] : __( 'Contact form submission', 'the-simpler-contact-form' );

		$values = array();
		$errors = array();

		foreach ( $form_fields as $field ) {
			$name  = $field['name'];
			$key   = 'the_simpler_cf_field_' . $name;
			$value = '';

			if ( 'file' === $field['type'] ) {
				$file_key = 'the_simpler_cf_file_' . $name;
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- tmp_name validated via is_uploaded_file().
				$tmp = isset( $_FILES[ $file_key ]['tmp_name'] ) ? $_FILES[ $file_key ]['tmp_name'] : '';
				if ( ! empty( $tmp ) && is_uploaded_file( $tmp ) ) {
					$value = isset( $_FILES[ $file_key ]['name'] ) ? sanitize_file_name( wp_unslash( $_FILES[ $file_key ]['name'] ) ) : '';
				}
			} else {
				$value = isset( $_POST[ $key ] ) ? ( 'textarea' === $field['type'] ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
			}

			$values[ $name ] = $value;

			if ( ! empty( $field['required'] ) && '' === trim( (string) $value ) ) {
				$errors[] = sprintf(
					/* translators: %s: field label */
					__( 'Please fill in: %s', 'the-simpler-contact-form' ),
					$field['label'] ? $field['label'] : $name
				);
			}

			if ( 'email' === $field['type'] && '' !== trim( (string) $value ) && ! is_email( $value ) ) {
				$errors[] = __( 'Please enter a valid email address.', 'the-simpler-contact-form' );
			}
		}

		if ( ! empty( $errors ) ) {
			set_transient( 'the_simpler_cf_form_errors', $errors, 60 );
			set_transient( 'the_simpler_cf_form_old', $values, 60 );
			return;
		}

		$body_parts = array();
		foreach ( $form_fields as $field ) {
			$val = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : '';
			if ( 'file' === $field['type'] && $val ) {
				$body_parts[] = $field['label'] . ': ' . $val . ' (attached)';
			} elseif ( '' !== (string) $val ) {
				$body_parts[] = $field['label'] . ': ' . ( 'textarea' === $field['type'] ? "\n" . $val : $val );
			}
		}
		$body = implode( "\n\n", $body_parts );

		$subject = $default_subject;
		foreach ( $form_fields as $field ) {
			if ( 'text' === $field['type'] && ( false !== strpos( $field['name'], 'subject' ) || false !== strpos( $field['label'], 'Subject' ) ) ) {
				$v = isset( $values[ $field['name'] ] ) ? trim( (string) $values[ $field['name'] ] ) : '';
				if ( '' !== $v ) {
					$subject = $v;
				}
				break;
			}
		}

		$reply_email = get_option( 'admin_email' );
		$reply_name  = '';

		foreach ( $form_fields as $field ) {
			if ( 'email' === $field['type'] && isset( $values[ $field['name'] ] ) && is_email( $values[ $field['name'] ] ) ) {
				$reply_email = $values[ $field['name'] ];
				break;
			}
		}

		foreach ( $form_fields as $field ) {
			if ( 'text' === $field['type'] && ( false !== strpos( $field['name'], 'name' ) || false !== strpos( $field['label'], 'name' ) ) ) {
				$reply_name = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : '';
				break;
			}
		}

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'Reply-To: ' . ( $reply_name ? $reply_name . ' <' . $reply_email . '>' : $reply_email ),
		);

		$attachments = array();
		foreach ( $form_fields as $field ) {
			if ( 'file' !== $field['type'] ) {
				continue;
			}
			$file_key = 'the_simpler_cf_file_' . $field['name'];
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- tmp_name validated via is_uploaded_file().
			$tmp = isset( $_FILES[ $file_key ]['tmp_name'] ) ? $_FILES[ $file_key ]['tmp_name'] : '';
			if ( ! empty( $tmp ) && is_uploaded_file( $tmp ) ) {
				$attachments[] = $tmp;
			}
		}

		wp_mail( $recipient, $subject, $body, $headers, $attachments );

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$forwarded = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			$ip        = trim( $forwarded[0] );
		}
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 512 ) : null;

		$sender_name  = $reply_name;
		$sender_email = $reply_email;
		$message_text = '';

		foreach ( $form_fields as $field ) {
			if ( 'textarea' === $field['type'] && isset( $values[ $field['name'] ] ) ) {
				$message_text = $values[ $field['name'] ];
				break;
			}
		}

		The_Simpler_Contact_Form_Log::insert( array(
			'sender_name'  => $sender_name,
			'sender_email' => $sender_email,
			'subject'      => $subject,
			'message'      => $message_text,
			'phone'        => null,
			'ip'           => $ip,
			'user_agent'   => $user_agent,
			'meta'         => wp_json_encode( $values ),
		) );

		$success_message = ! empty( $settings['success_message'] ) ? $settings['success_message'] : __( 'Thank you. Your message has been sent.', 'the-simpler-contact-form' );
		set_transient( 'the_simpler_cf_form_success', $success_message, 60 );

		The_Simpler_Contact_Form_Spam::record_submission();

		$request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$redirect_url = home_url( $request_uri );

		wp_safe_redirect( $redirect_url . '#the-simpler-cf-form' );
		exit;
	}

	/**
	 * Render the contact form (shortcode callback).
	 *
	 * @since  1.0.0
	 * @param  array<string, string> $atts Shortcode attributes.
	 * @return string HTML form.
	 */
	/**
	 * Render the full contact page: map + form + info + social.
	 *
	 * @since  1.1.0
	 * @param  array<string, string> $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_contact_page( $atts ) {
		$map_html    = The_Simpler_Contact_Form_Map::get_instance()->render( array() );
		$form_html   = $this->render_form( array() );
		$info_html   = The_Simpler_Contact_Form_Contact_Info::get_instance()->render( array() );
		$social_html = The_Simpler_Contact_Form_Social::get_instance()->render( array() );

		$sidebar = $info_html . $social_html;

		ob_start();
		?>
		<div class="the-simpler-cf-contact-page">
			<?php if ( '' !== $map_html ) : ?>
				<div class="the-simpler-cf-contact-page-map"><?php echo $map_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in each module. ?></div>
			<?php endif; ?>
			<div class="the-simpler-cf-contact-page-body<?php echo ( '' === $sidebar ? ' the-simpler-cf-contact-page-body--full' : '' ); ?>">
				<div class="the-simpler-cf-contact-page-form"><?php echo $form_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php if ( '' !== $sidebar ) : ?>
					<div class="the-simpler-cf-contact-page-sidebar">
						<?php echo $sidebar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render the contact form (shortcode callback).
	 *
	 * @since  1.0.0
	 * @param  array<string, string> $atts Shortcode attributes.
	 * @return string HTML form.
	 */
	public function render_form( $atts ) {
		$settings        = get_option( 'the_simpler_contact_form_settings', array() );
		$form_fields     = self::get_form_fields( $settings );
		$default_subject = ! empty( $settings['subject'] ) ? $settings['subject'] : '';

		$errors  = get_transient( 'the_simpler_cf_form_errors' );
		$old     = get_transient( 'the_simpler_cf_form_old' );
		$success = get_transient( 'the_simpler_cf_form_success' );

		if ( false !== $errors ) {
			delete_transient( 'the_simpler_cf_form_errors' );
		}
		if ( false !== $old ) {
			delete_transient( 'the_simpler_cf_form_old' );
		}
		if ( false !== $success ) {
			delete_transient( 'the_simpler_cf_form_success' );
		}

		$old = is_array( $old ) ? $old : array();

		$input_bg    = isset( $settings['input_bg'] ) && '' !== $settings['input_bg'] ? sanitize_hex_color( $settings['input_bg'] ) : '#ffffff';
		$label_color = isset( $settings['label_color'] ) && '' !== $settings['label_color'] ? sanitize_hex_color( $settings['label_color'] ) : '#1e1e1e';

		if ( ! $input_bg ) {
			$input_bg = '#ffffff';
		}
		if ( ! $label_color ) {
			$label_color = '#1e1e1e';
		}

		$wrap_style = '--the-simpler-cf-input-bg:' . esc_attr( $input_bg ) . ';--the-simpler-cf-label-color:' . esc_attr( $label_color ) . ';';

		ob_start();

		if ( false !== $success ) {
			echo '<div class="the-simpler-cf-message the-simpler-cf-message--success" role="status">' . esc_html( $success ) . '</div>';
		}

		if ( is_array( $errors ) && count( $errors ) > 0 ) {
			echo '<div class="the-simpler-cf-message the-simpler-cf-message--error" role="alert" aria-describedby="the-simpler-cf-error-list">';
			echo '<ul id="the-simpler-cf-error-list" class="the-simpler-cf-error-list">';
			foreach ( $errors as $err ) {
				echo '<li>' . esc_html( $err ) . '</li>';
			}
			echo '</ul></div>';
		}
		?>
		<div class="the-simpler-cf-form-wrap" style="<?php echo esc_attr( $wrap_style ); ?>">
		<form id="the-simpler-cf-form" class="the-simpler-cf-form" method="post" action="" enctype="multipart/form-data" novalidate>
			<?php wp_nonce_field( self::NONCE_ACTION, 'the_simpler_cf_nonce' ); ?>
			<?php The_Simpler_Contact_Form_Spam::render_fields(); ?>
			<?php
			foreach ( $form_fields as $field ) {
				$name    = $field['name'];
				$id_attr = 'the-simpler-cf-' . esc_attr( $field['id'] );
				$req     = ! empty( $field['required'] );
				$val     = isset( $old[ $name ] ) ? $old[ $name ] : ( 'subject' === $name || false !== strpos( $name, 'subject' ) ? $default_subject : '' );

				echo '<p class="the-simpler-cf-field">';
				echo '<label for="' . esc_attr( $id_attr ) . '">' . esc_html( $field['label'] );
				if ( $req ) {
					echo ' <span class="the-simpler-cf-required" aria-hidden="true">*</span>';
				}
				echo '</label>';

				switch ( $field['type'] ) {
					case 'textarea':
						echo '<textarea id="' . esc_attr( $id_attr ) . '" name="the_simpler_cf_field_' . esc_attr( $name ) . '" rows="5"' . ( $req ? ' required' : '' ) . '>' . esc_textarea( $val ) . '</textarea>';
						break;
					case 'select':
						$opts = array_filter( array_map( 'trim', explode( "\n", $field['options'] ) ) );
						echo '<select id="' . esc_attr( $id_attr ) . '" name="the_simpler_cf_field_' . esc_attr( $name ) . '"' . ( $req ? ' required' : '' ) . '>';
						echo '<option value="">—</option>';
						foreach ( $opts as $opt ) {
							echo '<option value="' . esc_attr( $opt ) . '" ' . selected( $val, $opt, false ) . '>' . esc_html( $opt ) . '</option>';
						}
						echo '</select>';
						break;
					case 'file':
						echo '<input type="file" id="' . esc_attr( $id_attr ) . '" name="the_simpler_cf_file_' . esc_attr( $name ) . '"' . ( $req ? ' required' : '' ) . ' />';
						break;
					default:
						echo '<input type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $id_attr ) . '" name="the_simpler_cf_field_' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '"' . ( $req ? ' required' : '' ) . ' />';
				}

				echo '</p>';
			}
			?>
			<p class="the-simpler-cf-submit">
				<button type="submit" name="the_simpler_cf_submit" value="1" class="the-simpler-cf-button"><?php esc_html_e( 'Send', 'the-simpler-contact-form' ); ?></button>
			</p>
		</form>
		</div>
		<?php
		return ob_get_clean();
	}
}
