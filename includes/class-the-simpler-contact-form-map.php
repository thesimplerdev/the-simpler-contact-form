<?php
/**
 * Map embed: OpenStreetMap (default) or Google Maps via iframe.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders an embedded map shortcode.
 *
 * @since 1.1.0
 */
class The_Simpler_Contact_Form_Map {

	/**
	 * Singleton instance.
	 *
	 * @since 1.1.0
	 * @var   The_Simpler_Contact_Form_Map|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @since  1.1.0
	 * @return The_Simpler_Contact_Form_Map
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

		add_shortcode( 'simpler_contact_map', array( $this, 'render' ) );
	}

	/**
	 * Get map defaults.
	 *
	 * @since  1.1.0
	 * @return array{provider: string, google_api_key: string, latitude: string, longitude: string, zoom: int, height: int}
	 */
	public static function get_defaults() {
		return array(
			'provider'       => 'osm',
			'google_api_key' => '',
			'latitude'       => '',
			'longitude'      => '',
			'zoom'           => 15,
			'height'         => 400,
		);
	}

	/**
	 * Get current map settings merged with defaults.
	 *
	 * @since  1.1.0
	 * @return array{provider: string, google_api_key: string, latitude: string, longitude: string, zoom: int, height: int}
	 */
	public static function get_settings() {
		$all      = get_option( 'the_simpler_contact_form_settings', array() );
		$map      = isset( $all['map'] ) && is_array( $all['map'] ) ? $all['map'] : array();
		$defaults = self::get_defaults();

		return array(
			'provider'       => isset( $map['provider'] ) && in_array( $map['provider'], array( 'osm', 'google' ), true ) ? $map['provider'] : $defaults['provider'],
			'google_api_key' => isset( $map['google_api_key'] ) ? sanitize_text_field( $map['google_api_key'] ) : $defaults['google_api_key'],
			'latitude'       => isset( $map['latitude'] ) ? sanitize_text_field( $map['latitude'] ) : $defaults['latitude'],
			'longitude'      => isset( $map['longitude'] ) ? sanitize_text_field( $map['longitude'] ) : $defaults['longitude'],
			'zoom'           => isset( $map['zoom'] ) ? absint( $map['zoom'] ) : $defaults['zoom'],
			'height'         => isset( $map['height'] ) ? absint( $map['height'] ) : $defaults['height'],
		);
	}

	/**
	 * Build the OSM iframe URL.
	 *
	 * @since  1.1.0
	 * @param  string $lat    Latitude.
	 * @param  string $lon    Longitude.
	 * @param  int    $zoom   Zoom level.
	 * @return string URL.
	 */
	private static function osm_url( $lat, $lon, $zoom ) {
		$delta = 0.01 / ( $zoom / 10 );
		$bbox  = ( (float) $lon - $delta ) . ',' . ( (float) $lat - $delta ) . ',' . ( (float) $lon + $delta ) . ',' . ( (float) $lat + $delta );

		return 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode( $bbox ) . '&layer=mapnik&marker=' . rawurlencode( $lat . ',' . $lon );
	}

	/**
	 * Build the Google Maps iframe URL.
	 *
	 * @since  1.1.0
	 * @param  string $lat    Latitude.
	 * @param  string $lon    Longitude.
	 * @param  int    $zoom   Zoom level.
	 * @param  string $key    API key.
	 * @return string URL.
	 */
	private static function google_url( $lat, $lon, $zoom, $key ) {
		return 'https://www.google.com/maps/embed/v1/view?key=' . rawurlencode( $key ) . '&center=' . rawurlencode( $lat . ',' . $lon ) . '&zoom=' . $zoom;
	}

	/**
	 * Render the map embed.
	 *
	 * @since  1.1.0
	 * @param  array<string, string> $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render( $atts ) {
		$map = self::get_settings();

		if ( '' === $map['latitude'] || '' === $map['longitude'] ) {
			return '';
		}

		$height = max( 200, $map['height'] );
		$zoom   = max( 1, min( 18, $map['zoom'] ) );

		if ( 'google' === $map['provider'] && '' !== $map['google_api_key'] ) {
			$src = self::google_url( $map['latitude'], $map['longitude'], $zoom, $map['google_api_key'] );
		} else {
			$src = self::osm_url( $map['latitude'], $map['longitude'], $zoom );
		}

		return '<div class="the-simpler-cf-map" style="height:' . esc_attr( $height . 'px' ) . '"><iframe src="' . esc_url( $src ) . '" width="100%" height="100%" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr__( 'Location map', 'the-simpler-contact-form' ) . '"></iframe></div>';
	}
}
