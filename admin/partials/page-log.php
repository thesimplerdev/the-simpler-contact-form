<?php
/**
 * Admin log page — list of submissions with status, comment, edit, delete.
 *
 * @package    The_Simpler
 * @subpackage Contact_Form
 * @since      1.0.0
 */

defined( 'ABSPATH' ) || exit;

$the_simpler_cf_entries = The_Simpler_Contact_Form_Log::get_entries( The_Simpler_Contact_Form_Log::PER_PAGE, 0 );
$the_simpler_cf_total   = The_Simpler_Contact_Form_Log::get_count();

$the_simpler_cf_status_labels = array(
	'new'      => __( 'New', 'the-simpler-contact-form' ),
	'progress' => __( 'In progress', 'the-simpler-contact-form' ),
	'done'     => __( 'Done', 'the-simpler-contact-form' ),
);

$the_simpler_cf_updated = isset( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$the_simpler_cf_deleted = isset( $_GET['deleted'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['deleted'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<div class="wrap the-simpler-cf-admin-wrap the-simpler-cf-admin-wrap--log">
	<h1><?php esc_html_e( 'Submission log', 'the-simpler-contact-form' ); ?></h1>
	<p class="the-simpler-cf-log-description"><?php esc_html_e( 'Recent contact form submissions. Set status (red / yellow / green), add comments, edit or delete.', 'the-simpler-contact-form' ); ?></p>

	<?php if ( $the_simpler_cf_updated ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Entry updated.', 'the-simpler-contact-form' ); ?></p></div>
	<?php endif; ?>
	<?php if ( $the_simpler_cf_deleted ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Entry deleted.', 'the-simpler-contact-form' ); ?></p></div>
	<?php endif; ?>

	<?php if ( empty( $the_simpler_cf_entries ) ) : ?>
		<p><?php esc_html_e( 'No submissions yet.', 'the-simpler-contact-form' ); ?></p>
	<?php else : ?>
		<p class="the-simpler-cf-log-count">
			<?php
			printf(
				/* translators: %d: number of entries */
				esc_html( _n( '%d submission in log.', '%d submissions in log.', $the_simpler_cf_total, 'the-simpler-contact-form' ) ),
				(int) $the_simpler_cf_total
			);
			?>
		</p>
		<table class="wp-list-table widefat fixed striped the-simpler-cf-log-table">
			<thead>
				<tr>
					<th scope="col" class="column-date"><?php esc_html_e( 'Date', 'the-simpler-contact-form' ); ?></th>
					<th scope="col" class="column-status"><?php esc_html_e( 'Status', 'the-simpler-contact-form' ); ?></th>
					<th scope="col" class="column-name"><?php esc_html_e( 'Name', 'the-simpler-contact-form' ); ?></th>
					<th scope="col" class="column-email"><?php esc_html_e( 'Email', 'the-simpler-contact-form' ); ?></th>
					<th scope="col" class="column-subject"><?php esc_html_e( 'Subject', 'the-simpler-contact-form' ); ?></th>
					<th scope="col" class="column-message"><?php esc_html_e( 'Message', 'the-simpler-contact-form' ); ?></th>
					<th scope="col" class="column-comment"><?php esc_html_e( 'Comment', 'the-simpler-contact-form' ); ?></th>
					<th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'the-simpler-contact-form' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $the_simpler_cf_entries as $the_simpler_cf_entry ) : ?>
					<?php
					$the_simpler_cf_status       = isset( $the_simpler_cf_entry->status ) ? $the_simpler_cf_entry->status : 'new';
					$the_simpler_cf_status_class  = 'the-simpler-cf-status--' . $the_simpler_cf_status;
					$the_simpler_cf_comment       = isset( $the_simpler_cf_entry->admin_comment ) ? $the_simpler_cf_entry->admin_comment : '';
					?>
					<tr>
						<td class="column-date"><?php echo esc_html( get_date_from_gmt( $the_simpler_cf_entry->created, 'Y-m-d H:i' ) ); ?></td>
						<td class="column-status">
							<span class="the-simpler-cf-status-dot <?php echo esc_attr( $the_simpler_cf_status_class ); ?>" title="<?php echo esc_attr( $the_simpler_cf_status_labels[ $the_simpler_cf_status ] ); ?>"></span>
						</td>
						<td class="column-name"><?php echo esc_html( $the_simpler_cf_entry->sender_name ); ?></td>
						<td class="column-email"><a href="<?php echo esc_url( 'mailto:' . $the_simpler_cf_entry->sender_email ); ?>"><?php echo esc_html( $the_simpler_cf_entry->sender_email ); ?></a></td>
						<td class="column-subject"><?php echo esc_html( $the_simpler_cf_entry->subject ); ?></td>
						<td class="column-message"><?php echo esc_html( wp_trim_words( $the_simpler_cf_entry->message, 12 ) ); ?></td>
						<td class="column-comment">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="the-simpler-cf-log-row-form">
								<input type="hidden" name="action" value="the_simpler_cf_log_update" />
								<input type="hidden" name="the_simpler_cf_log_id" value="<?php echo esc_attr( $the_simpler_cf_entry->id ); ?>" />
								<?php wp_nonce_field( 'the_simpler_cf_log_update' ); ?>
								<div class="the-simpler-cf-log-form-row the-simpler-cf-log-form-row--actions">
									<select name="the_simpler_cf_log_status" class="the-simpler-cf-log-status-select">
										<?php foreach ( $the_simpler_cf_status_labels as $the_simpler_cf_sval => $the_simpler_cf_slabel ) : ?>
											<option value="<?php echo esc_attr( $the_simpler_cf_sval ); ?>" <?php selected( $the_simpler_cf_status, $the_simpler_cf_sval ); ?>><?php echo esc_html( $the_simpler_cf_slabel ); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" class="button button-small"><?php esc_html_e( 'Update', 'the-simpler-contact-form' ); ?></button>
								</div>
								<textarea name="the_simpler_cf_log_comment" class="the-simpler-cf-log-comment-input" rows="2" placeholder="<?php esc_attr_e( 'Add a comment…', 'the-simpler-contact-form' ); ?>"><?php echo esc_textarea( $the_simpler_cf_comment ); ?></textarea>
							</form>
						</td>
						<td class="column-actions">
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=the_simpler_cf_log_delete&id=' . (int) $the_simpler_cf_entry->id ), 'the_simpler_cf_log_delete' ) ); ?>" class="button button-small button-link-delete the-simpler-cf-log-delete-btn" onclick="return confirm('<?php echo esc_js( __( 'Delete this entry?', 'the-simpler-contact-form' ) ); ?>');"><?php esc_html_e( 'Delete', 'the-simpler-contact-form' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
