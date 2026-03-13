<?php
/**
 * Admin settings page — tabbed layout: Form, Contact Info, Map, Social, Spam.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.1.0
 */

defined( 'ABSPATH' ) || exit;

$the_simpler_cf_settings        = get_option( 'the_simpler_contact_form_settings', array() );
$the_simpler_cf_form_fields     = The_Simpler_Contact_Form_Form::get_form_fields( $the_simpler_cf_settings );
$the_simpler_cf_recipient       = isset( $the_simpler_cf_settings['recipient'] ) ? $the_simpler_cf_settings['recipient'] : get_option( 'admin_email' );
$the_simpler_cf_subject         = isset( $the_simpler_cf_settings['subject'] ) ? $the_simpler_cf_settings['subject'] : __( 'Contact form submission', 'the-simpler-contact-form' );
$the_simpler_cf_success_message = isset( $the_simpler_cf_settings['success_message'] ) ? $the_simpler_cf_settings['success_message'] : __( 'Thank you. Your message has been sent.', 'the-simpler-contact-form' );
$the_simpler_cf_input_bg        = isset( $the_simpler_cf_settings['input_bg'] ) && '' !== $the_simpler_cf_settings['input_bg'] ? $the_simpler_cf_settings['input_bg'] : '#ffffff';
$the_simpler_cf_label_color     = isset( $the_simpler_cf_settings['label_color'] ) && '' !== $the_simpler_cf_settings['label_color'] ? $the_simpler_cf_settings['label_color'] : '#1e1e1e';

$the_simpler_cf_ci   = isset( $the_simpler_cf_settings['contact_info'] ) && is_array( $the_simpler_cf_settings['contact_info'] ) ? $the_simpler_cf_settings['contact_info'] : array();
$the_simpler_cf_map  = The_Simpler_Contact_Form_Map::get_settings();
$the_simpler_cf_soc  = isset( $the_simpler_cf_settings['social'] ) && is_array( $the_simpler_cf_settings['social'] ) ? $the_simpler_cf_settings['social'] : array();
$the_simpler_cf_spam = The_Simpler_Contact_Form_Spam::get_settings();

$the_simpler_cf_field_type_labels = array(
	'text'     => __( 'Text', 'the-simpler-contact-form' ),
	'email'    => __( 'Email', 'the-simpler-contact-form' ),
	'tel'      => __( 'Phone', 'the-simpler-contact-form' ),
	'number'   => __( 'Number', 'the-simpler-contact-form' ),
	'date'     => __( 'Date', 'the-simpler-contact-form' ),
	'textarea' => __( 'Text area', 'the-simpler-contact-form' ),
	'select'   => __( 'Drop-down', 'the-simpler-contact-form' ),
	'file'     => __( 'File', 'the-simpler-contact-form' ),
);

$the_simpler_cf_saved = isset( $_GET['saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['saved'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$the_simpler_cf_tabs = array(
	'form'         => __( 'Form', 'the-simpler-contact-form' ),
	'contact-info' => __( 'Contact Info', 'the-simpler-contact-form' ),
	'map'          => __( 'Map', 'the-simpler-contact-form' ),
	'social'       => __( 'Social', 'the-simpler-contact-form' ),
	'spam'         => __( 'Spam Protection', 'the-simpler-contact-form' ),
);
?>
<div class="wrap the-simpler-cf-admin-wrap">
	<h1><?php esc_html_e( 'The Simpler Contact Form — Settings', 'the-simpler-contact-form' ); ?></h1>

	<?php if ( $the_simpler_cf_saved ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'the-simpler-contact-form' ); ?></p></div>
	<?php endif; ?>

	<nav class="nav-tab-wrapper the-simpler-cf-tabs" id="the-simpler-cf-tabs">
		<?php foreach ( $the_simpler_cf_tabs as $the_simpler_cf_tab_key => $the_simpler_cf_tab_label ) : ?>
			<a href="#the-simpler-cf-tab-<?php echo esc_attr( $the_simpler_cf_tab_key ); ?>" class="nav-tab<?php echo ( 'form' === $the_simpler_cf_tab_key ? ' nav-tab-active' : '' ); ?>" data-tab="<?php echo esc_attr( $the_simpler_cf_tab_key ); ?>"><?php echo esc_html( $the_simpler_cf_tab_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="the-simpler-cf-settings-form" id="the-simpler-cf-settings-form">
		<input type="hidden" name="action" value="the_simpler_cf_save_settings" />
		<?php wp_nonce_field( 'the_simpler_cf_save_settings' ); ?>

		<!-- Tab: Form -->
		<div class="the-simpler-cf-tab-panel" id="the-simpler-cf-tab-form">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="the-simpler-cf-recipient"><?php esc_html_e( 'Recipient email', 'the-simpler-contact-form' ); ?></label></th>
					<td>
						<input type="email" id="the-simpler-cf-recipient" name="the_simpler_cf_recipient" value="<?php echo esc_attr( $the_simpler_cf_recipient ); ?>" class="regular-text" required />
						<p class="description"><?php esc_html_e( 'Emails from the contact form will be sent to this address.', 'the-simpler-contact-form' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-subject"><?php esc_html_e( 'Default subject', 'the-simpler-contact-form' ); ?></label></th>
					<td>
						<input type="text" id="the-simpler-cf-subject" name="the_simpler_cf_subject" value="<?php echo esc_attr( $the_simpler_cf_subject ); ?>" class="large-text" />
						<p class="description"><?php esc_html_e( 'Used when no subject field is filled in.', 'the-simpler-contact-form' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-success-message"><?php esc_html_e( 'Success message', 'the-simpler-contact-form' ); ?></label></th>
					<td>
						<textarea id="the-simpler-cf-success-message" name="the_simpler_cf_success_message" rows="2" class="large-text"><?php echo esc_textarea( $the_simpler_cf_success_message ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Form colors', 'the-simpler-contact-form' ); ?></th>
					<td>
						<fieldset class="the-simpler-cf-color-fields">
							<div class="the-simpler-cf-color-row">
								<label for="the-simpler-cf-input-bg"><?php esc_html_e( 'Input background', 'the-simpler-contact-form' ); ?></label>
								<input type="text" id="the-simpler-cf-input-bg" name="the_simpler_cf_input_bg" value="<?php echo esc_attr( $the_simpler_cf_input_bg ); ?>" class="the-simpler-cf-color-input" placeholder="#ffffff" maxlength="7" />
								<input type="color" id="the-simpler-cf-input-bg-picker" value="<?php echo esc_attr( $the_simpler_cf_input_bg ); ?>" class="the-simpler-cf-color-picker" aria-label="<?php esc_attr_e( 'Pick color', 'the-simpler-contact-form' ); ?>" />
							</div>
							<div class="the-simpler-cf-color-row">
								<label for="the-simpler-cf-label-color"><?php esc_html_e( 'Label color', 'the-simpler-contact-form' ); ?></label>
								<input type="text" id="the-simpler-cf-label-color" name="the_simpler_cf_label_color" value="<?php echo esc_attr( $the_simpler_cf_label_color ); ?>" class="the-simpler-cf-color-input" placeholder="#1e1e1e" maxlength="7" />
								<input type="color" id="the-simpler-cf-label-color-picker" value="<?php echo esc_attr( $the_simpler_cf_label_color ); ?>" class="the-simpler-cf-color-picker" aria-label="<?php esc_attr_e( 'Pick color', 'the-simpler-contact-form' ); ?>" />
							</div>
						</fieldset>
					</td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Form template', 'the-simpler-contact-form' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Add fields and give each a label. Order and options are saved as you see them below.', 'the-simpler-contact-form' ); ?></p>

			<div class="the-simpler-cf-form-builder">
				<div class="the-simpler-cf-form-builder-list" id="the-simpler-cf-form-fields-list">
					<?php foreach ( $the_simpler_cf_form_fields as $the_simpler_cf_i => $the_simpler_cf_field ) : ?>
						<div class="the-simpler-cf-form-builder-row" data-index="<?php echo esc_attr( $the_simpler_cf_i ); ?>">
							<input type="hidden" name="the_simpler_cf_form_fields[<?php echo esc_attr( $the_simpler_cf_i ); ?>][id]" value="<?php echo esc_attr( $the_simpler_cf_field['id'] ); ?>" />
							<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-type">
								<select name="the_simpler_cf_form_fields[<?php echo esc_attr( $the_simpler_cf_i ); ?>][type]" class="the-simpler-cf-fb-input-type">
									<?php foreach ( The_Simpler_Contact_Form_Form::FIELD_TYPES as $the_simpler_cf_ft ) : ?>
										<option value="<?php echo esc_attr( $the_simpler_cf_ft ); ?>" <?php selected( $the_simpler_cf_field['type'], $the_simpler_cf_ft ); ?>><?php echo esc_html( $the_simpler_cf_field_type_labels[ $the_simpler_cf_ft ] ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-label">
								<input type="text" name="the_simpler_cf_form_fields[<?php echo esc_attr( $the_simpler_cf_i ); ?>][label]" value="<?php echo esc_attr( $the_simpler_cf_field['label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Your name', 'the-simpler-contact-form' ); ?>" class="the-simpler-cf-fb-input-label" />
							</div>
							<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-name">
								<input type="text" name="the_simpler_cf_form_fields[<?php echo esc_attr( $the_simpler_cf_i ); ?>][name]" value="<?php echo esc_attr( $the_simpler_cf_field['name'] ); ?>" placeholder="<?php esc_attr_e( 'your-name', 'the-simpler-contact-form' ); ?>" class="the-simpler-cf-fb-input-name" />
							</div>
							<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-required">
								<label><input type="checkbox" name="the_simpler_cf_form_fields[<?php echo esc_attr( $the_simpler_cf_i ); ?>][required]" value="1" <?php checked( ! empty( $the_simpler_cf_field['required'] ) ); ?> /> <?php esc_html_e( 'Required', 'the-simpler-contact-form' ); ?></label>
							</div>
							<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-options <?php echo ( 'select' !== $the_simpler_cf_field['type'] ? 'the-simpler-cf-fb-options-hidden' : '' ); ?>" data-for-type="select">
								<label><?php esc_html_e( 'Options (one per line)', 'the-simpler-contact-form' ); ?></label>
								<textarea name="the_simpler_cf_form_fields[<?php echo esc_attr( $the_simpler_cf_i ); ?>][options]" rows="2"><?php echo esc_textarea( $the_simpler_cf_field['options'] ); ?></textarea>
							</div>
							<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-actions">
								<button type="button" class="button the-simpler-cf-fb-move-up" title="<?php esc_attr_e( 'Move up', 'the-simpler-contact-form' ); ?>">&uarr;</button>
								<button type="button" class="button the-simpler-cf-fb-move-down" title="<?php esc_attr_e( 'Move down', 'the-simpler-contact-form' ); ?>">&darr;</button>
								<button type="button" class="button button-link-delete the-simpler-cf-fb-remove" title="<?php esc_attr_e( 'Remove field', 'the-simpler-contact-form' ); ?>"><?php esc_html_e( 'Remove', 'the-simpler-contact-form' ); ?></button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<p><button type="button" class="button" id="the-simpler-cf-add-field"><?php esc_html_e( 'Add field', 'the-simpler-contact-form' ); ?></button></p>
			</div>
		</div>

		<!-- Tab: Contact Info -->
		<div class="the-simpler-cf-tab-panel" id="the-simpler-cf-tab-contact-info" style="display:none;">
			<p class="description"><?php esc_html_e( 'Fill in the fields you want to display. Empty fields are hidden automatically.', 'the-simpler-contact-form' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="the-simpler-cf-ci-address"><?php esc_html_e( 'Address', 'the-simpler-contact-form' ); ?></label></th>
					<td><textarea id="the-simpler-cf-ci-address" name="the_simpler_cf_ci_address" rows="3" class="large-text"><?php echo esc_textarea( isset( $the_simpler_cf_ci['address'] ) ? $the_simpler_cf_ci['address'] : '' ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-ci-phone"><?php esc_html_e( 'Phone', 'the-simpler-contact-form' ); ?></label></th>
					<td><input type="text" id="the-simpler-cf-ci-phone" name="the_simpler_cf_ci_phone" value="<?php echo esc_attr( isset( $the_simpler_cf_ci['phone'] ) ? $the_simpler_cf_ci['phone'] : '' ); ?>" class="regular-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-ci-email"><?php esc_html_e( 'Email', 'the-simpler-contact-form' ); ?></label></th>
					<td><input type="email" id="the-simpler-cf-ci-email" name="the_simpler_cf_ci_email" value="<?php echo esc_attr( isset( $the_simpler_cf_ci['email'] ) ? $the_simpler_cf_ci['email'] : '' ); ?>" class="regular-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-ci-hours"><?php esc_html_e( 'Working hours', 'the-simpler-contact-form' ); ?></label></th>
					<td>
						<textarea id="the-simpler-cf-ci-hours" name="the_simpler_cf_ci_hours" rows="3" class="large-text"><?php echo esc_textarea( isset( $the_simpler_cf_ci['hours'] ) ? $the_simpler_cf_ci['hours'] : '' ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Example: Mon-Fri 09:00-18:00', 'the-simpler-contact-form' ); ?></p>
					</td>
				</tr>
			</table>
			<p class="description"><?php esc_html_e( 'Shortcode:', 'the-simpler-contact-form' ); ?> <code>[simpler_contact_info]</code></p>
		</div>

		<!-- Tab: Map -->
		<div class="the-simpler-cf-tab-panel" id="the-simpler-cf-tab-map" style="display:none;">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Map provider', 'the-simpler-contact-form' ); ?></th>
					<td>
						<label><input type="radio" name="the_simpler_cf_map_provider" value="osm" <?php checked( $the_simpler_cf_map['provider'], 'osm' ); ?> /> <?php esc_html_e( 'OpenStreetMap (free, no API key)', 'the-simpler-contact-form' ); ?></label><br />
						<label><input type="radio" name="the_simpler_cf_map_provider" value="google" <?php checked( $the_simpler_cf_map['provider'], 'google' ); ?> /> <?php esc_html_e( 'Google Maps (requires API key)', 'the-simpler-contact-form' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-map-google-key"><?php esc_html_e( 'Google Maps API key', 'the-simpler-contact-form' ); ?></label></th>
					<td><input type="text" id="the-simpler-cf-map-google-key" name="the_simpler_cf_map_google_key" value="<?php echo esc_attr( $the_simpler_cf_map['google_api_key'] ); ?>" class="regular-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-map-lat"><?php esc_html_e( 'Latitude', 'the-simpler-contact-form' ); ?></label></th>
					<td>
						<input type="text" id="the-simpler-cf-map-lat" name="the_simpler_cf_map_lat" value="<?php echo esc_attr( $the_simpler_cf_map['latitude'] ); ?>" class="regular-text" placeholder="41.0082" />
						<p class="description"><a href="https://www.openstreetmap.org/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Find coordinates on OpenStreetMap', 'the-simpler-contact-form' ); ?></a></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-map-lng"><?php esc_html_e( 'Longitude', 'the-simpler-contact-form' ); ?></label></th>
					<td><input type="text" id="the-simpler-cf-map-lng" name="the_simpler_cf_map_lng" value="<?php echo esc_attr( $the_simpler_cf_map['longitude'] ); ?>" class="regular-text" placeholder="28.9784" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-map-zoom"><?php esc_html_e( 'Zoom level', 'the-simpler-contact-form' ); ?></label></th>
					<td><input type="number" id="the-simpler-cf-map-zoom" name="the_simpler_cf_map_zoom" value="<?php echo esc_attr( $the_simpler_cf_map['zoom'] ); ?>" min="1" max="18" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-map-height"><?php esc_html_e( 'Map height (px)', 'the-simpler-contact-form' ); ?></label></th>
					<td><input type="number" id="the-simpler-cf-map-height" name="the_simpler_cf_map_height" value="<?php echo esc_attr( $the_simpler_cf_map['height'] ); ?>" min="200" max="800" class="small-text" /></td>
				</tr>
			</table>
			<p class="description"><?php esc_html_e( 'Shortcode:', 'the-simpler-contact-form' ); ?> <code>[simpler_contact_map]</code></p>
		</div>

		<!-- Tab: Social -->
		<div class="the-simpler-cf-tab-panel" id="the-simpler-cf-tab-social" style="display:none;">
			<p class="description"><?php esc_html_e( 'Enter your social media profile URLs. Empty fields are hidden automatically.', 'the-simpler-contact-form' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				$the_simpler_cf_social_labels = The_Simpler_Contact_Form_Social::get_platform_labels();
				foreach ( The_Simpler_Contact_Form_Social::PLATFORMS as $the_simpler_cf_platform ) :
					$the_simpler_cf_soc_val = isset( $the_simpler_cf_soc[ $the_simpler_cf_platform ] ) ? $the_simpler_cf_soc[ $the_simpler_cf_platform ] : '';
				?>
				<tr>
					<th scope="row"><label for="the-simpler-cf-social-<?php echo esc_attr( $the_simpler_cf_platform ); ?>"><?php echo esc_html( $the_simpler_cf_social_labels[ $the_simpler_cf_platform ] ); ?></label></th>
					<td><input type="url" id="the-simpler-cf-social-<?php echo esc_attr( $the_simpler_cf_platform ); ?>" name="the_simpler_cf_social_<?php echo esc_attr( $the_simpler_cf_platform ); ?>" value="<?php echo esc_url( $the_simpler_cf_soc_val ); ?>" class="regular-text" placeholder="https://" /></td>
				</tr>
				<?php endforeach; ?>
			</table>
			<p class="description"><?php esc_html_e( 'Shortcode:', 'the-simpler-contact-form' ); ?> <code>[simpler_contact_social]</code></p>
		</div>

		<!-- Tab: Spam Protection -->
		<div class="the-simpler-cf-tab-panel" id="the-simpler-cf-tab-spam" style="display:none;">
			<p class="description"><?php esc_html_e( 'Three layers of spam protection without external services.', 'the-simpler-contact-form' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Honeypot field', 'the-simpler-contact-form' ); ?></th>
					<td>
						<label><input type="checkbox" name="the_simpler_cf_spam_honeypot" value="1" <?php checked( $the_simpler_cf_spam['honeypot'] ); ?> /> <?php esc_html_e( 'Enable honeypot (hidden field that traps bots)', 'the-simpler-contact-form' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-spam-rate-limit"><?php esc_html_e( 'Rate limit (seconds)', 'the-simpler-contact-form' ); ?></label></th>
					<td>
						<input type="number" id="the-simpler-cf-spam-rate-limit" name="the_simpler_cf_spam_rate_limit" value="<?php echo esc_attr( $the_simpler_cf_spam['rate_limit'] ); ?>" min="0" max="3600" class="small-text" />
						<p class="description"><?php esc_html_e( 'Minimum seconds between submissions from the same IP. Set to 0 to disable.', 'the-simpler-contact-form' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="the-simpler-cf-spam-min-time"><?php esc_html_e( 'Minimum fill time (seconds)', 'the-simpler-contact-form' ); ?></label></th>
					<td>
						<input type="number" id="the-simpler-cf-spam-min-time" name="the_simpler_cf_spam_min_time" value="<?php echo esc_attr( $the_simpler_cf_spam['min_time'] ); ?>" min="0" max="60" class="small-text" />
						<p class="description"><?php esc_html_e( 'Reject submissions sent faster than this. Bots submit instantly, humans take a few seconds.', 'the-simpler-contact-form' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'the-simpler-contact-form' ); ?></button>
		</p>
	</form>

	<hr />
	<h2><?php esc_html_e( 'Shortcodes', 'the-simpler-contact-form' ); ?></h2>
	<table class="widefat fixed" style="max-width:600px;">
		<tbody>
			<tr><td><code>[simpler_contact_page]</code></td><td><?php esc_html_e( 'Full contact page (map + form + info + social)', 'the-simpler-contact-form' ); ?></td></tr>
			<tr><td><code>[simpler_contact_form]</code></td><td><?php esc_html_e( 'Contact form only', 'the-simpler-contact-form' ); ?></td></tr>
			<tr><td><code>[simpler_contact_info]</code></td><td><?php esc_html_e( 'Contact information block', 'the-simpler-contact-form' ); ?></td></tr>
			<tr><td><code>[simpler_contact_map]</code></td><td><?php esc_html_e( 'Map embed', 'the-simpler-contact-form' ); ?></td></tr>
			<tr><td><code>[simpler_contact_social]</code></td><td><?php esc_html_e( 'Social media links', 'the-simpler-contact-form' ); ?></td></tr>
		</tbody>
	</table>
</div>

<script type="text/template" id="the-simpler-cf-field-row-tpl">
	<div class="the-simpler-cf-form-builder-row" data-index="{{index}}">
		<input type="hidden" name="the_simpler_cf_form_fields[{{index}}][id]" value="{{id}}" />
		<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-type">
			<select name="the_simpler_cf_form_fields[{{index}}][type]" class="the-simpler-cf-fb-input-type">
				<?php foreach ( The_Simpler_Contact_Form_Form::FIELD_TYPES as $the_simpler_cf_ft ) : ?>
					<option value="<?php echo esc_attr( $the_simpler_cf_ft ); ?>"><?php echo esc_html( $the_simpler_cf_field_type_labels[ $the_simpler_cf_ft ] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-label">
			<input type="text" name="the_simpler_cf_form_fields[{{index}}][label]" placeholder="<?php esc_attr_e( 'e.g. Your name', 'the-simpler-contact-form' ); ?>" class="the-simpler-cf-fb-input-label" />
		</div>
		<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-name">
			<input type="text" name="the_simpler_cf_form_fields[{{index}}][name]" placeholder="<?php esc_attr_e( 'your-name', 'the-simpler-contact-form' ); ?>" class="the-simpler-cf-fb-input-name" />
		</div>
		<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-required">
			<label><input type="checkbox" name="the_simpler_cf_form_fields[{{index}}][required]" value="1" /> <?php esc_html_e( 'Required', 'the-simpler-contact-form' ); ?></label>
		</div>
		<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-options the-simpler-cf-fb-options-hidden" data-for-type="select">
			<label><?php esc_html_e( 'Options (one per line)', 'the-simpler-contact-form' ); ?></label>
			<textarea name="the_simpler_cf_form_fields[{{index}}][options]" rows="2"></textarea>
		</div>
		<div class="the-simpler-cf-fb-cell the-simpler-cf-fb-actions">
			<button type="button" class="button the-simpler-cf-fb-move-up" title="<?php esc_attr_e( 'Move up', 'the-simpler-contact-form' ); ?>">&uarr;</button>
			<button type="button" class="button the-simpler-cf-fb-move-down" title="<?php esc_attr_e( 'Move down', 'the-simpler-contact-form' ); ?>">&darr;</button>
			<button type="button" class="button button-link-delete the-simpler-cf-fb-remove" title="<?php esc_attr_e( 'Remove field', 'the-simpler-contact-form' ); ?>"><?php esc_html_e( 'Remove', 'the-simpler-contact-form' ); ?></button>
		</div>
	</div>
</script>
