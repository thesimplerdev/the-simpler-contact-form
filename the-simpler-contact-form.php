<?php
/**
 * The Simpler Contact Form
 *
 * A complete contact page solution: form builder, embedded map,
 * contact info block, social media links, and built-in spam
 * protection — all in one lightweight plugin.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 *
 * @wordpress-plugin
 * Plugin Name:       The Simpler Contact Form
 * Plugin URI:        https://thesimpler.dev/contact-form
 * Description:       A complete contact page solution — form builder, embedded map, contact info, social links, and spam protection in one lightweight plugin.
 * Version:           1.1.0
 * Author:            The Simpler
 * Author URI:        https://thesimpler.dev
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       the-simpler-contact-form
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 *
 * Uses the Singleton pattern to ensure only one instance exists at runtime.
 * Bootstraps constants, includes, and hook registration.
 *
 * @since 1.0.0
 */
final class The_Simpler_Contact_Form {

	/**
	 * Plugin version.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const VERSION = '1.1.0';

	/**
	 * Minimum required WordPress version.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const MIN_WP_VERSION = '6.0';

	/**
	 * Minimum required PHP version.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const MIN_PHP_VERSION = '7.4';

	/**
	 * Singleton instance.
	 *
	 * @since 1.0.0
	 * @var   The_Simpler_Contact_Form|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @since  1.0.0
	 * @return The_Simpler_Contact_Form Plugin instance.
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
	 * Private to enforce the Singleton pattern.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {

		$this->define_constants();
		$this->load_includes();
		$this->init_modules();
		$this->register_hooks();
	}

	/**
	 * Prevents cloning of the instance.
	 *
	 * @since 1.0.0
	 */
	private function __clone() {}

	/**
	 * Prevents unserialization of the instance.
	 *
	 * @since  1.0.0
	 * @throws \Exception Always throws to block unserialization.
	 */
	public function __wakeup() {

		throw new \Exception(
			esc_html__( 'Cannot unserialize a singleton.', 'the-simpler-contact-form' )
		);
	}

	/**
	 * Defines plugin-wide constants.
	 *
	 * @since 1.0.0
	 */
	private function define_constants() {

		if ( ! defined( 'THE_SIMPLER_CONTACT_FORM_VERSION' ) ) {
			define( 'THE_SIMPLER_CONTACT_FORM_VERSION', self::VERSION );
		}

		if ( ! defined( 'THE_SIMPLER_CONTACT_FORM_DIR' ) ) {
			define( 'THE_SIMPLER_CONTACT_FORM_DIR', plugin_dir_path( __FILE__ ) );
		}

		if ( ! defined( 'THE_SIMPLER_CONTACT_FORM_URL' ) ) {
			define( 'THE_SIMPLER_CONTACT_FORM_URL', plugin_dir_url( __FILE__ ) );
		}

		if ( ! defined( 'THE_SIMPLER_CONTACT_FORM_BASENAME' ) ) {
			define( 'THE_SIMPLER_CONTACT_FORM_BASENAME', plugin_basename( __FILE__ ) );
		}
	}

	/**
	 * Loads class files from the includes directory.
	 *
	 * @since 1.0.0
	 */
	private function load_includes() {

		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-activator.php';
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-log.php';
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-spam.php';
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-form.php';
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-contact-info.php';
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-map.php';
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-social.php';
		require_once THE_SIMPLER_CONTACT_FORM_DIR . 'includes/class-the-simpler-contact-form-settings.php';
	}

	/**
	 * Instantiates feature modules.
	 *
	 * @since 1.0.0
	 */
	private function init_modules() {

		The_Simpler_Contact_Form_Spam::get_instance();
		The_Simpler_Contact_Form_Form::get_instance();
		The_Simpler_Contact_Form_Contact_Info::get_instance();
		The_Simpler_Contact_Form_Map::get_instance();
		The_Simpler_Contact_Form_Social::get_instance();
		The_Simpler_Contact_Form_Settings::get_instance();
	}

	/**
	 * Registers lifecycle hooks.
	 *
	 * @since 1.0.0
	 */
	private function register_hooks() {

		register_activation_hook( __FILE__, array( $this, 'on_activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'on_deactivate' ) );

		add_action( 'init', array( 'The_Simpler_Contact_Form_Activator', 'maybe_upgrade' ), 0 );
	}

	/**
	 * Runs on plugin activation.
	 *
	 * Creates the submissions table and sets default options.
	 *
	 * @since 1.0.0
	 */
	public function on_activate() {

		The_Simpler_Contact_Form_Activator::activate();

		/**
		 * Fires when The Simpler Contact Form is activated.
		 *
		 * @since 1.0.0
		 */
		do_action( 'the_simpler_contact_form_activate' );
	}

	/**
	 * Runs on plugin deactivation.
	 *
	 * @since 1.0.0
	 */
	public function on_deactivate() {

		/**
		 * Fires when The Simpler Contact Form is deactivated.
		 *
		 * @since 1.0.0
		 */
		do_action( 'the_simpler_contact_form_deactivate' );
	}
}

/**
 * Returns the main plugin instance.
 *
 * @since  1.0.0
 * @return The_Simpler_Contact_Form Plugin instance.
 */
function the_simpler_contact_form() {

	return The_Simpler_Contact_Form::get_instance();
}

the_simpler_contact_form();
