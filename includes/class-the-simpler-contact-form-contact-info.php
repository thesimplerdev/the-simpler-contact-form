<?php
/**
 * Contact info block: address, phone, email, working hours with inline SVG icons.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the contact information shortcode.
 *
 * @since 1.1.0
 */
class The_Simpler_Contact_Form_Contact_Info {

	/**
	 * Singleton instance.
	 *
	 * @since 1.1.0
	 * @var   The_Simpler_Contact_Form_Contact_Info|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @since  1.1.0
	 * @return The_Simpler_Contact_Form_Contact_Info
	 */
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor. Registers the shortcode.
	 *
	 * @since 1.1.0
	 */
	private function __construct() {

		add_shortcode( 'simpler_contact_info', array( $this, 'render' ) );
	}

	/**
	 * SVG icon markup for a given type.
	 *
	 * @since  1.1.0
	 * @param  string $type Icon type: address, phone, email, hours.
	 * @return string SVG markup.
	 */
	private static function icon( $type ) {
		$icons = array(
			'address' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
			'phone'   => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
			'email'   => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
			'hours'   => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
		);

		return isset( $icons[ $type ] ) ? $icons[ $type ] : '';
	}

	/**
	 * Render the contact info block.
	 *
	 * @since  1.1.0
	 * @param  array<string, string> $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render( $atts ) {
		$settings = get_option( 'the_simpler_contact_form_settings', array() );
		$info     = isset( $settings['contact_info'] ) && is_array( $settings['contact_info'] ) ? $settings['contact_info'] : array();

		$address = isset( $info['address'] ) ? trim( $info['address'] ) : '';
		$phone   = isset( $info['phone'] ) ? trim( $info['phone'] ) : '';
		$email   = isset( $info['email'] ) ? trim( $info['email'] ) : '';
		$hours   = isset( $info['hours'] ) ? trim( $info['hours'] ) : '';

		if ( '' === $address && '' === $phone && '' === $email && '' === $hours ) {
			return '';
		}

		ob_start();
		?>
		<div class="the-simpler-cf-contact-info">
			<?php if ( '' !== $address ) : ?>
				<div class="the-simpler-cf-info-item the-simpler-cf-info-address">
					<span class="the-simpler-cf-info-icon"><?php echo self::icon( 'address' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<span class="the-simpler-cf-info-text"><?php echo nl2br( esc_html( $address ) ); ?></span>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $phone ) : ?>
				<div class="the-simpler-cf-info-item the-simpler-cf-info-phone">
					<span class="the-simpler-cf-info-icon"><?php echo self::icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>" class="the-simpler-cf-info-text"><?php echo esc_html( $phone ); ?></a>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $email ) : ?>
				<div class="the-simpler-cf-info-item the-simpler-cf-info-email">
					<span class="the-simpler-cf-info-icon"><?php echo self::icon( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<a href="<?php echo esc_url( 'mailto:' . $email ); ?>" class="the-simpler-cf-info-text"><?php echo esc_html( $email ); ?></a>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $hours ) : ?>
				<div class="the-simpler-cf-info-item the-simpler-cf-info-hours">
					<span class="the-simpler-cf-info-icon"><?php echo self::icon( 'hours' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
					<span class="the-simpler-cf-info-text"><?php echo nl2br( esc_html( $hours ) ); ?></span>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
