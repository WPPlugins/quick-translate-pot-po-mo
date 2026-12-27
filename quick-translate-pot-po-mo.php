<?php
/**
 * Plugin Name: Quick Translate POT/PO/MO
 * Description: Easily generate, edit, and apply a plugin's translation files.
 * Version: 2.8.2
 * Author: Kasuga
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: quick-translate-pot-po-mo
 * Domain Path: /languages
 *
 * @package QuickTranslate
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Hooks
// ---------------------------------------------------------------------------

$plugin_basename = plugin_basename( __FILE__ );
add_filter( "plugin_action_links_{$plugin_basename}", 'quick_translate_add_action_links' );

add_action( 'admin_menu',            'quick_translate_add_admin_menu' );
add_action( 'admin_enqueue_scripts', 'quick_translate_enqueue_assets' );

add_action( 'wp_ajax_mmpt_check_i18n',     'mmpt_check_i18n_callback' );
add_action( 'wp_ajax_mmpt_check_pot_file', 'mmpt_check_pot_file_callback' );
add_action( 'wp_ajax_mmpt_check_po_file',  'mmpt_check_po_file_callback' );
add_action( 'wp_ajax_mmpt_check_mo_file',  'mmpt_check_mo_file_callback' );
add_action( 'wp_ajax_mmpt_generate_pot',   'mmpt_generate_pot_callback' );
add_action( 'wp_ajax_mmpt_generate_po',    'mmpt_generate_po_callback' );
add_action( 'wp_ajax_mmpt_load_po',        'mmpt_load_po_callback' );
add_action( 'wp_ajax_mmpt_save_po',        'mmpt_save_po_callback' );
add_action( 'wp_ajax_mmpt_delete_mo_file', 'mmpt_delete_mo_file_callback' );
add_action( 'wp_ajax_mmpt_download_pot',   'mmpt_download_pot_callback' );
add_action( 'wp_ajax_mmpt_download_po',    'mmpt_download_po_callback' );
add_action( 'wp_ajax_mmpt_download_mo',    'mmpt_download_mo_callback' );

register_uninstall_hook( __FILE__, 'quick_translate_uninstall' );

// ---------------------------------------------------------------------------
// Uninstall
// ---------------------------------------------------------------------------

/**
 * Deletes plugin-related options from the database on uninstall.
 *
 * @since 1.0.0
 * @return void
 */
function quick_translate_uninstall() {
	delete_option( 'auto_translator_api_service' );
	delete_option( 'auto_translator_google_key' );
	delete_option( 'auto_translator_deepl_key' );
}

// ---------------------------------------------------------------------------
// Admin menu / assets
// ---------------------------------------------------------------------------

/**
 * Adds 'Tools' link to the plugin action links.
 *
 * @since 1.1.0
 *
 * @param array $links Array of action links.
 * @return array
 */
function quick_translate_add_action_links( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'tools.php?page=quick-translate-tools' ) ) . '">' . esc_html__( 'Tools', 'quick-translate-pot-po-mo' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}

/**
 * Adds a new page to the admin menu under "Tools".
 *
 * @since 1.0.0
 *
 * @return void
 */
function quick_translate_add_admin_menu() {
	add_management_page(
		esc_html__( "Quick Translate POT/PO/MO (plugin's POT/PO/MO Generator & Editor)", 'quick-translate-pot-po-mo' ),
		esc_html__( 'Quick Translate POT/PO/MO', 'quick-translate-pot-po-mo' ),
		'manage_options',
		'quick-translate-tools',
		'quick_translate_page'
	);
}

/**
 * Enqueues scripts and styles for the admin page.
 *
 * @since 1.1.0
 *
 * @param string $hook The current admin page hook.
 * @return void
 */
function quick_translate_enqueue_assets( $hook ) {
	if ( 'tools_page_quick-translate-tools' !== $hook ) {
		return;
	}

	wp_enqueue_style( 'quick-translate-admin', plugin_dir_url( __FILE__ ) . 'assets/qtppm-admin.css', array(), '1.0.1' );
	wp_enqueue_script( 'quick-translate-admin', plugin_dir_url( __FILE__ ) . 'assets/qtppm-admin.js', array( 'jquery' ), '1.0.1', true );

	wp_localize_script(
		'quick-translate-admin',
		'QuickTranslate',
		array(
			'ajax_url'                  => admin_url( 'admin-ajax.php' ),
			'nonce'                     => wp_create_nonce( 'quick_translate_nonce' ),
			'i18n'                      => array(
				'select_plugin'         => __( 'No plugin selected.', 'quick-translate-pot-po-mo' ),
				'loading'               => __( 'Loading...', 'quick-translate-pot-po-mo' ),
				'confirm_save'          => __( 'Saving will overwrite the .po file and regenerate the .mo file. Are you sure?', 'quick-translate-pot-po-mo' ),
				'save_complete'         => __( 'Saving and MO generation are complete.', 'quick-translate-pot-po-mo' ),
				'error_prefix'          => __( 'Error: ', 'quick-translate-pot-po-mo' ),
				'pot_overwrite_confirm' => __( 'A POT file already exists. Do you want to overwrite it?', 'quick-translate-pot-po-mo' ),
				'po_overwrite_confirm'  => __( 'A PO file already exists. Do you want to update it? Existing translations will be preserved.', 'quick-translate-pot-po-mo' ),
				'permission_error'      => __( 'You do not have permission.', 'quick-translate-pot-po-mo' ),
				'nonce_error'           => __( 'Nonce verification failed. Please reload the page and try again.', 'quick-translate-pot-po-mo' ),
				'no_plugin_selected'    => __( 'No plugin specified.', 'quick-translate-pot-po-mo' ),
				'write_error'           => __( 'Failed to write file. Please check file permissions.', 'quick-translate-pot-po-mo' ),
				'pot_generated'         => __( 'POT file has been generated.', 'quick-translate-pot-po-mo' ),
				'po_generated'          => __( 'PO file has been generated.', 'quick-translate-pot-po-mo' ),
				'po_updated'            => __( 'PO file has been updated.', 'quick-translate-pot-po-mo' ),
				'generation_started'    => __( 'Generating files...', 'quick-translate-pot-po-mo' ),
				'no_i18n_found'         => __( 'No internationalization functions (like __(), _e(), etc.) were found in the plugin. POT/PO files cannot be created.', 'quick-translate-pot-po-mo' ),
				'confirm_delete_mo'     => __( 'Are you sure you want to delete the MO file? This action cannot be undone.', 'quick-translate-pot-po-mo' ),
				'delete_mo_complete'    => __( 'MO file has been successfully deleted.', 'quick-translate-pot-po-mo' ),
				'delete_mo_not_found'   => __( 'MO file not found. Nothing to delete.', 'quick-translate-pot-po-mo' ),
				'pot_file_not_found'    => __( 'POT file not found. Please generate the POT file first.', 'quick-translate-pot-po-mo' ),
				'po_file_not_found'     => __( 'PO file not found. Please generate the PO file first.', 'quick-translate-pot-po-mo' ),
				'download_pot_error'    => __( 'POT file not found.', 'quick-translate-pot-po-mo' ),
				'download_po_error'     => __( 'PO file not found.', 'quick-translate-pot-po-mo' ),
				'download_mo_error'     => __( 'MO file not found.', 'quick-translate-pot-po-mo' ),
				'confirm_auto_fill'     => __( 'You are about to move to "PO Auto Fill". Continue?', 'quick-translate-pot-po-mo' ),
			),
			'admin_url_auto_translator' => admin_url( 'tools.php?page=auto-translator' ),
		)
	);
}

// ---------------------------------------------------------------------------
// Page rendering
// ---------------------------------------------------------------------------

/**
 * Creates the options for the plugin select dropdown.
 *
 * @since 1.0.0
 *
 * @return void
 */
function quick_translate_plugin_select_options() {
	$seen = array();

	foreach ( quick_translate_get_plugins() as $file => $data ) {
		$folder = explode( '/', $file )[0];
		if ( isset( $seen[ $folder ] ) ) {
			continue;
		}
		$seen[ $folder ] = true;
		?>
		<option value="<?php echo esc_attr( $folder ); ?>"><?php echo esc_html( $data['Name'] ); ?> (<?php echo esc_html( $folder ); ?>)</option>
		<?php
	}
}

/**
 * Renders the main admin page content.
 *
 * @since 1.0.0
 *
 * @return void
 */
function quick_translate_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission.', 'quick-translate-pot-po-mo' ) );
	}

	$locale = get_locale();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<p>
			<?php
			// translators: %s: The locale code (e.g. ja_JP).
			printf(
				wp_kses_post( __( '* For the <strong><code>%s</code></strong> locale, the POT, PO, and MO files will be used. The following operations will be performed on the <em>languages</em> folder inside the currently selected plugin.', 'quick-translate-pot-po-mo' ) ),
				esc_html( $locale )
			);
			?>
		</p>

		<h2><?php esc_html_e( '1. Generate POT file', 'quick-translate-pot-po-mo' ); ?></h2>
		<p><?php esc_html_e( 'Generates the latest POT file based on the selected plugin\'s source code.', 'quick-translate-pot-po-mo' ); ?></p>
		<form id="generate-pot-form">
			<p>
				<?php esc_html_e( 'Target Plugin:', 'quick-translate-pot-po-mo' ); ?>
				<select name="plugin_select" id="mmpt-generate-pot-select" class="regular-text">
					<option value="">-- <?php esc_html_e( 'Select a Plugin', 'quick-translate-pot-po-mo' ); ?> --</option>
					<?php quick_translate_plugin_select_options(); ?>
				</select>
			</p>
			<p>
				<button type="button" class="button button-primary" id="mmpt-generate-pot-btn"><?php esc_html_e( 'Generate POT', 'quick-translate-pot-po-mo' ); ?></button>
				<button type="button" class="button button-secondary" id="mmpt-download-pot-btn"><?php esc_html_e( 'Download POT', 'quick-translate-pot-po-mo' ); ?></button>
			</p>
		</form>

		<hr>

		<h2><?php esc_html_e( '2. Generate / Update PO file from POT', 'quick-translate-pot-po-mo' ); ?></h2>
		<p><?php esc_html_e( 'Existing translations matching the POT file strings are preserved.', 'quick-translate-pot-po-mo' ); ?></p>
		<form id="generate-po-form">
			<p>
				<?php esc_html_e( 'Target Plugin:', 'quick-translate-pot-po-mo' ); ?>
				<select name="plugin_select" id="mmpt-generate-po-select" class="regular-text">
					<option value="">-- <?php esc_html_e( 'Select a Plugin', 'quick-translate-pot-po-mo' ); ?> --</option>
					<?php quick_translate_plugin_select_options(); ?>
				</select>
			</p>
			<p>
				<button type="button" class="button button-primary" id="mmpt-generate-po-btn"><?php esc_html_e( 'Generate / Update PO', 'quick-translate-pot-po-mo' ); ?></button>
				<button type="button" class="button button-secondary" id="mmpt-download-po-btn"><?php esc_html_e( 'Download PO', 'quick-translate-pot-po-mo' ); ?></button>
				<button type="button" class="button button-primary button-small" id="mmpt-link-btn"><?php esc_html_e( 'Go to "PO Auto Fill" (Auto Translation Tool)', 'quick-translate-pot-po-mo' ); ?></button>
			</p>
		</form>

		<hr>

		<h2><?php esc_html_e( '3. Edit PO file & Generate MO file', 'quick-translate-pot-po-mo' ); ?></h2>
		<p><?php esc_html_e( 'Changes in the editor are saved to the PO file and the MO file is generated simultaneously only when you click the "Save Changes and Generate MO" button.', 'quick-translate-pot-po-mo' ); ?></p>
		<p>
			<select name="plugin_select" id="mmpt-select-plugin" class="regular-text">
				<option value="">-- <?php esc_html_e( 'Select a Plugin', 'quick-translate-pot-po-mo' ); ?> --</option>
				<?php quick_translate_plugin_select_options(); ?>
			</select>
			<button id="mmpt-load-po" class="button button-primary"><?php esc_html_e( 'Load PO', 'quick-translate-pot-po-mo' ); ?></button>
			<button type="button" id="mmpt-delete-mo-btn" class="button button-secondary" style="margin-left: 10px;"><?php esc_html_e( 'Delete MO', 'quick-translate-pot-po-mo' ); ?></button>
			<button type="button" class="button button-secondary" id="mmpt-download-mo-btn"><?php esc_html_e( 'Download MO', 'quick-translate-pot-po-mo' ); ?></button>
		</p>
		<div id="mmpt-po-editor" style="display:none; margin-top:20px;">
			<form id="mmpt-save-po-form">
				<?php wp_nonce_field( 'quick_translate_action' ); ?>
				<input type="hidden" name="plugin_slug" id="mmpt-plugin-slug" value="">
				<div id="mmpt-po-table-wrap"></div>
			</form>
		</div>
		<div id="mmpt-modal" class="mmpt-modal" style="display:none;">
			<div class="mmpt-modal-content">
				<span class="mmpt-close-button">&times;</span>
				<p id="mmpt-modal-message"></p>
				<div id="mmpt-modal-actions" style="display:none; text-align:right; margin-top:10px;">
					<button id="mmpt-modal-confirm" class="button button-primary"><?php esc_html_e( 'Yes', 'quick-translate-pot-po-mo' ); ?></button>
					<button id="mmpt-modal-cancel" class="button"><?php esc_html_e( 'No', 'quick-translate-pot-po-mo' ); ?></button>
				</div>
				<div id="mmpt-modal-close-actions" style="display:none; text-align:right; margin-top:10px;">
					<button id="mmpt-modal-close-btn" class="button"><?php esc_html_e( 'Close', 'quick-translate-pot-po-mo' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
}

// ---------------------------------------------------------------------------
// AJAX helpers
// ---------------------------------------------------------------------------

/**
 * Shared AJAX guard: verifies capability + nonce, then returns the plugin slug.
 *
 * @since 1.0.0
 * @return string Sanitized plugin slug from $_POST.
 */
function mmpt_verify_ajax_request() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( esc_html__( 'You do not have permission.', 'quick-translate-pot-po-mo' ) );
	}

	if ( ! check_ajax_referer( 'quick_translate_nonce', '_ajax_nonce', false ) ) {
		wp_send_json_error( esc_html__( 'Nonce verification failed. Please reload the page and try again.', 'quick-translate-pot-po-mo' ) );
	}

	$plugin_slug = isset( $_POST['plugin_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin_slug'] ) ) : '';
	if ( ! $plugin_slug ) {
		wp_send_json_error( esc_html__( 'No plugin specified.', 'quick-translate-pot-po-mo' ) );
	}

	return $plugin_slug;
}

/**
 * Shared download guard: verifies capability + nonce, then returns the plugin slug.
 *
 * @since 1.1.0
 * @return string Sanitized plugin slug from $_GET.
 */
function mmpt_verify_download_request() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission.', 'quick-translate-pot-po-mo' ) );
	}

	if ( ! check_ajax_referer( 'quick_translate_nonce', '_ajax_nonce', false ) ) {
		wp_die( esc_html__( 'Nonce verification failed. Please reload the page and try again.', 'quick-translate-pot-po-mo' ) );
	}

	$plugin_slug = isset( $_GET['plugin_slug'] ) ? sanitize_text_field( wp_unslash( $_GET['plugin_slug'] ) ) : '';
	if ( ! $plugin_slug ) {
		wp_die( esc_html__( 'No plugin specified.', 'quick-translate-pot-po-mo' ) );
	}

	return $plugin_slug;
}

/**
 * Sends a file as a binary download.
 *
 * @since 1.1.0
 * @param  string $file_path Absolute path to the file to send.
 * @return void
 */
function mmpt_send_file_download( $file_path ) {
	$contents = my_read_file_contents( $file_path );
	if ( is_wp_error( $contents ) ) {
		wp_die( esc_html( $contents->get_error_message() ) );
	}

	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename="' . basename( $file_path ) . '"' );
	header( 'Content-Length: ' . strlen( $contents ) );
	echo $contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file content; escaping would corrupt the download.
	exit;
}

// ---------------------------------------------------------------------------
// AJAX callbacks
// ---------------------------------------------------------------------------

/**
 * Checks if a plugin has internationalization functions.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_check_i18n_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$i18n_pattern = '/\b(?:__|_e|_x|_n|_nx|_ex|_n_noop|_nx_noop|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x)\s*\(\s*(\'|")((?:[^\1\\\\]|\\\\.)*?)\1/';
	$has_i18n     = false;
	$rii          = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $info['path'] ) );

	foreach ( $rii as $file ) {
		if ( ! $file->isFile() || ! in_array( pathinfo( $file->getFilename(), PATHINFO_EXTENSION ), array( 'php', 'js', 'html', 'twig' ), true ) ) {
			continue;
		}
		$content = my_read_file_contents( $file->getPathname() );
		if ( is_wp_error( $content ) || false === $content ) {
			continue;
		}
		if ( preg_match( $i18n_pattern, $content ) ) {
			$has_i18n = true;
			break;
		}
	}

	wp_send_json_success( $has_i18n );
}

/**
 * Checks if a POT file exists for a given plugin.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_check_pot_file_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	wp_send_json_success( my_file_exists( $info['path'] . '/languages/' . $info['text_domain'] . '.pot' ) );
}

/**
 * Checks if a PO file exists for a given plugin.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_check_po_file_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	wp_send_json_success( my_file_exists( $info['path'] . '/languages/' . $info['text_domain'] . '-' . get_locale() . '.po' ) );
}

/**
 * Checks if a MO file exists for a given plugin.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_check_mo_file_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	wp_send_json_success( my_file_exists( $info['path'] . '/languages/' . $info['text_domain'] . '-' . get_locale() . '.mo' ) );
}

/**
 * Generates a POT file for a plugin.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_generate_pot_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$result = my_generate_pot_file( $info );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( esc_html( $result->get_error_message() ) );
	}

	wp_send_json_success( array( 'message' => esc_html__( 'POT file has been generated.', 'quick-translate-pot-po-mo' ) ) );
}

/**
 * Generates a PO file for a plugin.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_generate_po_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	if ( ! my_file_exists( $info['path'] . '/languages/' . $info['text_domain'] . '.pot' ) ) {
		wp_send_json_error( esc_html__( 'POT file not found. Please generate the POT file first.', 'quick-translate-pot-po-mo' ) );
	}

	$result = my_generate_po_file( $info );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( esc_html( $result->get_error_message() ) );
	}

	$message = ( 2 === $result )
		? esc_html__( 'PO file has been updated.', 'quick-translate-pot-po-mo' )
		: esc_html__( 'PO file has been generated.', 'quick-translate-pot-po-mo' );

	wp_send_json_success( array( 'message' => $message ) );
}

/**
 * Loads the PO file and renders the editor table.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_load_po_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$locale  = get_locale();
	$po_file = $info['path'] . '/languages/' . $info['text_domain'] . '-' . $locale . '.po';

	if ( ! my_file_exists( $po_file ) ) {
		wp_send_json_error( esc_html__( 'PO file not found. Please generate the PO file first.', 'quick-translate-pot-po-mo' ) );
	}

	$entries = my_parse_po_file( $po_file );
	if ( is_wp_error( $entries ) ) {
		wp_send_json_error( esc_html( $entries->get_error_message() ) );
	}
	if ( false === $entries ) {
		wp_send_json_error( esc_html__( 'Failed to parse PO file.', 'quick-translate-pot-po-mo' ) );
	}

	$plural_forms = my_get_plural_forms( substr( $locale, 0, 2 ) );
	$num_plurals  = 2;
	if ( preg_match( '/nplurals=(\d+);/', $plural_forms, $m ) ) {
		$num_plurals = (int) $m[1];
	}

	ob_start();
	?>
	<p style="margin-bottom: 8px;">
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes and Generate MO', 'quick-translate-pot-po-mo' ); ?></button>
	</p>
	<table class="widefat fixed" style="table-layout:fixed;">
		<thead>
			<tr class="mmpt-table-title">
				<th><?php esc_html_e( 'msgid (Source String)', 'quick-translate-pot-po-mo' ); ?></th>
				<th><?php esc_html_e( 'msgstr (Translation)', 'quick-translate-pot-po-mo' ); ?></th>
			</tr>
			<tr><td colspan="2" style="height: 1px; background: transparent; border:none;"></td></tr>
		</thead>
		<tbody class="mmpt-table-body-block">
			<?php foreach ( $entries as $i => $e ) : ?>
				<?php if ( ! isset( $e['msgid'] ) || '' === $e['msgid'] ) continue; ?>
				<?php $is_plural = ! empty( $e['msgid_plural'] ); ?>
				<?php $has_ctx   = ! empty( $e['msgctxt'] ); ?>
				<tr data-index="<?php echo esc_attr( $i ); ?>">
					<td>
						<?php if ( $has_ctx ) : ?>
							<div class="mmpt-msgctxt-label"><?php esc_html_e( 'Context:', 'quick-translate-pot-po-mo' ); ?> <code><?php echo esc_html( $e['msgctxt'] ); ?></code></div>
							<input type="hidden" name="msgctxt[<?php echo esc_attr( $i ); ?>]" value="<?php echo esc_attr( mmpt_escape_po( $e['msgctxt'] ) ); ?>">
						<?php endif; ?>
						<?php
						$msgid_display = $e['msgid'];
						if ( 0 === strpos( $msgid_display, "\n" ) || 0 === strpos( $msgid_display, "\r" ) ) {
							$msgid_display = "\n" . $msgid_display;
						}
						?>
						<textarea rows="1" class="mmpt-textarea" readonly><?php echo esc_textarea( $msgid_display ); ?></textarea>
						<input type="hidden" name="msgid[<?php echo esc_attr( $i ); ?>]" value="<?php echo esc_attr( mmpt_escape_po( $e['msgid'] ) ); ?>">
						<?php if ( $is_plural ) : ?>
							<?php
							$msgid_plural_display = $e['msgid_plural'];
							if ( 0 === strpos( $msgid_plural_display, "\n" ) || 0 === strpos( $msgid_plural_display, "\r" ) ) {
								$msgid_plural_display = "\n" . $msgid_plural_display;
							}
							?>
							<textarea rows="1" class="mmpt-textarea" readonly><?php echo esc_textarea( $msgid_plural_display ); ?></textarea>
							<input type="hidden" name="msgid_plural[<?php echo esc_attr( $i ); ?>]" value="<?php echo esc_attr( mmpt_escape_po( $e['msgid_plural'] ) ); ?>">
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $has_ctx ) : ?>
							<div class="mmpt-msgctxt-label mmpt-msgctxt-label--hidden" aria-hidden="true"><?php esc_html_e( 'Context:', 'quick-translate-pot-po-mo' ); ?> <code><?php echo esc_html( $e['msgctxt'] ); ?></code></div>
						<?php endif; ?>
						<?php if ( $is_plural ) : ?>
							<?php
							$msgstrs       = is_array( $e['msgstr'] ) ? $e['msgstr'] : array( '' );
							$pot_nplurals  = 2;
							$display_count = max( $pot_nplurals, $num_plurals );
							while ( count( $msgstrs ) < $display_count ) {
								$msgstrs[] = '';
							}
							?>
							<?php foreach ( $msgstrs as $j => $msgstr_plural ) : ?>
								<?php
								$is_unused = $j >= $num_plurals;
								$is_info   = ( $j >= $pot_nplurals ) && ( $j < $num_plurals );
								$class     = $is_unused ? ' mmpt-disabled-plural-field' : '';
								if ( $is_unused ) {
									$title = sprintf(
										// translators: 1: plural form index (0-based), 2: nplurals of current locale.
										esc_attr__( 'msgstr[%1$d] is not used by your language (nplurals=%2$d).', 'quick-translate-pot-po-mo' ),
										$j,
										$num_plurals
									);
								} elseif ( $is_info ) {
									$title = sprintf(
										// translators: 1: plural form index (0-based), 2: nplurals of current locale.
										esc_attr__( 'msgstr[%1$d] is required by your language (nplurals=%2$d) but not defined in the POT file (nplurals=2). Please enter the translation here.', 'quick-translate-pot-po-mo' ),
										$j,
										$num_plurals
									);
								} else {
									$title = '';
								}

								$msgstr_plural_display = $msgstr_plural;
								if ( 0 === strpos( $msgstr_plural_display, "\n" ) || 0 === strpos( $msgstr_plural_display, "\r" ) ) {
									$msgstr_plural_display = "\n" . $msgstr_plural_display;
								}
								?>
									<textarea name="msgstr_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $j ); ?>"
									rows="1"
									class="widefat mmpt-textarea<?php echo $class ? ' ' . esc_attr( $class ) : ''; ?>"
									title="<?php echo esc_attr( $title ); ?>"
									<?php if ( $is_unused ) : ?>readonly style="background-color: #f6f7f7; color: #a7aaad; cursor: not-allowed;"<?php endif; ?>><?php echo esc_textarea( $msgstr_plural_display ); ?></textarea>
							<?php endforeach; ?>
						<?php else : ?>
							<?php
							$msgstr_display = is_string( $e['msgstr'] ?? null ) ? $e['msgstr'] : '';
							if ( 0 === strpos( $msgstr_display, "\n" ) || 0 === strpos( $msgstr_display, "\r" ) ) {
								$msgstr_display = "\n" . $msgstr_display;
							}
							?>
							<textarea name="msgstr_<?php echo esc_attr( $i ); ?>" rows="1" class="mmpt-textarea"><?php echo esc_textarea( $msgstr_display ); ?></textarea>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
		<tr><td colspan="2" style="height: 1px; background: transparent; border:none;"></td></tr>
	</table>
	<?php
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}

/**
 * Saves the edited PO file and generates an MO file.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_save_po_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$locale   = get_locale();
	$lang_dir = $info['path'] . '/languages/';
	$po_file  = $lang_dir . $info['text_domain'] . '-' . $locale . '.po';
	$mo_file  = $lang_dir . $info['text_domain'] . '-' . $locale . '.mo';
	$pot_file = $lang_dir . $info['text_domain'] . '.pot';

	if ( ! my_file_exists( $po_file ) ) {
		wp_send_json_error( esc_html__( 'PO file not found.', 'quick-translate-pot-po-mo' ) );
	}

	$entries = my_parse_po_file( $po_file );
	if ( is_wp_error( $entries ) ) {
		wp_send_json_error( esc_html( $entries->get_error_message() ) );
	}
	if ( false === $entries ) {
		wp_send_json_error( esc_html__( 'Failed to parse PO file.', 'quick-translate-pot-po-mo' ) );
	}

	$existing_by_key = array();
	foreach ( $entries as $entry ) {
		if ( ! isset( $entry['msgid'] ) ) {
			continue;
		}
		$ctx = $entry['msgctxt'] ?? '';
		$key = isset( $entry['msgid_plural'] )
			? $ctx . '::CTX::' . $entry['msgid'] . '::PLURAL::' . $entry['msgid_plural']
			: $ctx . '::CTX::' . $entry['msgid'];
		$existing_by_key[ $key ] = $entry;
	}

	// Retrieve POST arrays with wp_unslash; sanitize_text_field() is skipped
	// because the values are PO-escaped strings that are validated downstream
	// via mmpt_unescape_po() rather than direct output.
	$msgids_raw        = isset( $_POST['msgid'] ) && is_array( $_POST['msgid'] ) ? wp_unslash( $_POST['msgid'] ) : array();
	$msgid_plurals_raw = isset( $_POST['msgid_plural'] ) && is_array( $_POST['msgid_plural'] ) ? wp_unslash( $_POST['msgid_plural'] ) : array();
	$msgctxts_raw      = isset( $_POST['msgctxt'] ) && is_array( $_POST['msgctxt'] ) ? wp_unslash( $_POST['msgctxt'] ) : array();
	$new_entries       = array();

	foreach ( $msgids_raw as $i => $msgid_escaped ) {
		if ( empty( $msgid_escaped ) ) {
			continue;
		}

		$msgid              = mmpt_unescape_po( $msgid_escaped );
		$msgid_plural_raw   = $msgid_plurals_raw[ $i ] ?? '';
		$msgid_plural       = $msgid_plural_raw !== '' ? mmpt_unescape_po( $msgid_plural_raw ) : '';
		$is_plural          = '' !== $msgid_plural;
		$msgctxt_raw        = $msgctxts_raw[ $i ] ?? '';
		$msgctxt            = $msgctxt_raw !== '' ? mmpt_unescape_po( $msgctxt_raw ) : '';

		if ( $is_plural ) {
			$msgstr = array();
			for ( $j = 0; isset( $_POST[ "msgstr_{$i}_{$j}" ] ); $j++ ) {
				$msgstr[ $j ] = wp_unslash( $_POST[ "msgstr_{$i}_{$j}" ] );
			}
		} else {
			$msgstr = wp_unslash( $_POST[ "msgstr_{$i}" ] ?? '' );
		}

		$key   = $is_plural
			? $msgctxt . '::CTX::' . $msgid . '::PLURAL::' . $msgid_plural
			: $msgctxt . '::CTX::' . $msgid;
		$entry = $existing_by_key[ $key ] ?? array( 'msgid' => $msgid, 'msgctxt' => $msgctxt ?: null, 'msgid_plural' => null );

		$entry['msgstr']       = $msgstr;
		$entry['msgid_plural'] = $is_plural ? $msgid_plural : null;
		$new_entries[]         = $entry;
	}

	$res = my_save_po_file( $po_file, $new_entries, $pot_file, $info, true );
	if ( is_wp_error( $res ) ) {
		wp_send_json_error( esc_html( $res->get_error_message() ) );
	}

	$res2 = my_generate_mo_from_po( $po_file, $mo_file );
	if ( is_wp_error( $res2 ) ) {
		wp_send_json_error( esc_html( $res2->get_error_message() ) );
	}

	wp_send_json_success( esc_html__( 'Saving and MO generation are complete.', 'quick-translate-pot-po-mo' ) );
}

/**
 * Deletes the MO file for a plugin.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_delete_mo_file_callback() {
	$plugin_slug = mmpt_verify_ajax_request();

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$mo_file = $info['path'] . '/languages/' . $info['text_domain'] . '-' . get_locale() . '.mo';
	$result  = my_delete_file( $mo_file );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( esc_html( $result->get_error_message() ) );
	} elseif ( $result ) {
		wp_send_json_success( array( 'message' => esc_html__( 'MO file has been successfully deleted.', 'quick-translate-pot-po-mo' ) ) );
	} else {
		wp_send_json_error( esc_html__( 'MO file not found. Nothing to delete.', 'quick-translate-pot-po-mo' ) );
	}
}

/**
 * Initiates the download of a POT file.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_download_pot_callback() {
	$plugin_slug = mmpt_verify_download_request();
	$info        = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_die( esc_html( $info->get_error_message() ) );
	}
	mmpt_send_file_download( $info['path'] . '/languages/' . $info['text_domain'] . '.pot' );
}

/**
 * Initiates the download of a PO file.
 *
 * @since 1.0.0
 * @return void
 */
function mmpt_download_po_callback() {
	$plugin_slug = mmpt_verify_download_request();
	$info        = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_die( esc_html( $info->get_error_message() ) );
	}
	mmpt_send_file_download( $info['path'] . '/languages/' . $info['text_domain'] . '-' . get_locale() . '.po' );
}

/**
 * Initiates the download of a MO file.
 *
 * @since 1.1.0
 * @return void
 */
function mmpt_download_mo_callback() {
	$plugin_slug = mmpt_verify_download_request();
	$info        = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_die( esc_html( $info->get_error_message() ) );
	}
	mmpt_send_file_download( $info['path'] . '/languages/' . $info['text_domain'] . '-' . get_locale() . '.mo' );
}

// ---------------------------------------------------------------------------
// Filesystem helpers
// ---------------------------------------------------------------------------

/**
 * Initializes the WordPress Filesystem API (once).
 *
 * @since 1.0.0
 * @return bool|WP_Error
 */
function my_init_filesystem() {
	global $wp_filesystem;

	if ( ! empty( $wp_filesystem ) ) {
		return true;
	}

	if ( ! defined( 'FS_METHOD' ) ) {
		define( 'FS_METHOD', 'direct' );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';

	$creds = request_filesystem_credentials( site_url() . '/wp-admin/', '', false, false, null );
	if ( ! WP_Filesystem( $creds ) ) {
		return new WP_Error( 'fs_failed', esc_html__( 'WP_Filesystem could not be initialized. Please check your file permissions or credentials.', 'quick-translate-pot-po-mo' ) );
	}

	return true;
}

/**
 * Checks if a file exists using WP_Filesystem.
 *
 * @since 1.0.0
 * @param string $file_path Absolute file path.
 * @return bool
 */
function my_file_exists( $file_path ) {
	if ( is_wp_error( my_init_filesystem() ) ) {
		return false;
	}
	global $wp_filesystem;
	return $wp_filesystem->exists( $file_path );
}

/**
 * Reads file contents using WP_Filesystem.
 *
 * @since 1.0.0
 * @param string $file_path Absolute file path.
 * @return string|WP_Error
 */
function my_read_file_contents( $file_path ) {
	$result = my_init_filesystem();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	global $wp_filesystem;
	$content = $wp_filesystem->get_contents( $file_path );
	if ( false === $content ) {
		return new WP_Error( 'read_error', esc_html__( 'Failed to read file. Please check file permissions.', 'quick-translate-pot-po-mo' ) );
	}
	return $content;
}

/**
 * Writes content to a file using WP_Filesystem.
 *
 * @since 1.0.0
 * @param string $file_path Absolute file path.
 * @param string $content   Content to write.
 * @return bool|WP_Error
 */
function my_write_file_contents( $file_path, $content ) {
	$result = my_init_filesystem();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	global $wp_filesystem;
	if ( ! $wp_filesystem->put_contents( $file_path, $content, FS_CHMOD_FILE ) ) {
		return new WP_Error( 'write_error', esc_html__( 'Failed to write file. Please check file permissions.', 'quick-translate-pot-po-mo' ) );
	}
	return true;
}

/**
 * Creates a directory using WP_Filesystem (no-op if it already exists).
 *
 * @since 1.0.0
 * @param string $dir_path Absolute directory path.
 * @return bool|WP_Error
 */
function my_create_dir( $dir_path ) {
	$result = my_init_filesystem();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	global $wp_filesystem;
	if ( $wp_filesystem->is_dir( $dir_path ) ) {
		return true;
	}
	if ( ! $wp_filesystem->mkdir( $dir_path ) ) {
		return new WP_Error( 'dir_creation_failed', esc_html__( 'Failed to create the directory. Please check file permissions.', 'quick-translate-pot-po-mo' ) );
	}
	return true;
}

/**
 * Deletes a file using WP_Filesystem.
 *
 * @since 1.0.0
 * @param string $file Absolute file path.
 * @return bool|WP_Error  true on success, false when file does not exist, WP_Error on failure.
 */
function my_delete_file( $file ) {
	$result = my_init_filesystem();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	global $wp_filesystem;
	if ( ! $wp_filesystem->exists( $file ) ) {
		return false;
	}
	if ( ! $wp_filesystem->delete( $file ) ) {
		return new WP_Error( 'delete_error', esc_html__( 'Failed to delete file. Please check file permissions.', 'quick-translate-pot-po-mo' ) );
	}
	return true;
}

// ---------------------------------------------------------------------------
// Plugin info
// ---------------------------------------------------------------------------

/**
 * Returns installed plugins, loading the admin helper if needed.
 *
 * @since 1.0.0
 * @return array
 */
function quick_translate_get_plugins() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return get_plugins();
}

/**
 * Returns plugin metadata by folder slug.
 *
 * @since 1.0.0
 * @param string $plugin_slug Folder name (e.g. "my-plugin").
 * @return array{path:string, text_domain:string, name:string, version:string}|WP_Error
 */
function my_get_plugin_info( $plugin_slug ) {
	foreach ( quick_translate_get_plugins() as $plugin_file => $data ) {
		if ( explode( '/', $plugin_file )[0] !== $plugin_slug ) {
			continue;
		}
		return array(
			'path'        => WP_PLUGIN_DIR . '/' . $plugin_slug,
			'text_domain' => ! empty( $data['TextDomain'] ) ? $data['TextDomain'] : $plugin_slug,
			'name'        => $data['Name'],
			'version'     => $data['Version'],
			'description' => $data['Description'] ?? '',
			'author'      => $data['Author'] ?? '',
		);
	}
	return new WP_Error( 'plugin_not_found', esc_html__( 'Plugin not found.', 'quick-translate-pot-po-mo' ) );
}

// ---------------------------------------------------------------------------
// POT / PO / MO generation
// ---------------------------------------------------------------------------

/**
 * Builds a PO/POT file header block.
 *
 * @since 1.0.0
 * @param  string $plugin_name    Plugin name.
 * @param  string $plugin_version Plugin version.
 * @param  string $plural_forms   Value for the Plural-Forms header.
 * @param  string $pot_ctime      POT creation timestamp string, or empty to use now.
 * @param  string $locale         Locale code (empty string for POT files).
 * @return string
 */
function my_build_file_header( $plugin_name, $plugin_version, $plural_forms, $pot_ctime = '', $locale = '' ) {
	$esc_name    = addcslashes( html_entity_decode( $plugin_name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), '"' );
	$esc_version = addcslashes( html_entity_decode( $plugin_version, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), '"' );
	$pot_date    = '' !== $pot_ctime ? $pot_ctime : gmdate( 'Y-m-d H:i:s+0000' );

	$h  = 'msgid ""' . "\n" . 'msgstr ""' . "\n";
	$h .= '"Project-Id-Version: ' . $esc_name . ' ' . $esc_version . '\\n"' . "\n";
	$h .= '"Report-Msgid-Bugs-To: \\n"' . "\n";
	$h .= '"POT-Creation-Date: ' . $pot_date . '\\n"' . "\n";
	$h .= '"PO-Revision-Date: ' . gmdate( 'Y-m-d H:i:s+0000' ) . '\\n"' . "\n";

	if ( $locale ) {
		$user        = wp_get_current_user();
		$translator  = mmpt_escape_po( $user->display_name );
		$email       = mmpt_escape_po( $user->user_email );
		$h          .= '"Last-Translator: ' . $translator . ' <' . $email . '>\\n"' . "\n";
		$h          .= '"Language-Team: \\n"' . "\n";
		$h          .= '"Language: ' . strtr( $locale, array( '_' => '-' ) ) . '\\n"' . "\n";
	} else {
		$h .= '"Last-Translator: \\n"' . "\n";
		$h .= '"Language-Team: \\n"' . "\n";
		$h .= '"Language: \\n"' . "\n";
	}

	$h .= '"MIME-Version: 1.0\\n"' . "\n";
	$h .= '"Content-Type: text/plain; charset=UTF-8\\n"' . "\n";
	$h .= '"Content-Transfer-Encoding: 8bit\\n"' . "\n";
	$h .= '"Plural-Forms: ' . $plural_forms . '\\n"' . "\n";
	$h .= '"X-Generator: Quick Translate POT/PO/MO\\n"' . "\n\n";

	return $h;
}

/**
 * Generates a POT file for a plugin.
 *
 * @since 1.0.0
 * @param array $info Plugin info from my_get_plugin_info().
 * @return bool|WP_Error
 */
function my_generate_pot_file( $info ) {
	$plugin_path   = $info['path'];
	$languages_dir = $plugin_path . '/languages';
	$pot_file      = $languages_dir . '/' . $info['text_domain'] . '.pot';

	if ( ! my_file_exists( $plugin_path ) ) {
		return new WP_Error( 'plugin_not_found', esc_html__( 'Plugin not found.', 'quick-translate-pot-po-mo' ) );
	}

	$dir_result = my_create_dir( $languages_dir );
	if ( is_wp_error( $dir_result ) ) {
		return $dir_result;
	}

	$strings = array();

	foreach ( array( $info['name'], $info['description'], $info['author'] ) as $raw ) {
		if ( '' === $raw ) {
			continue;
		}
		$msgid = html_entity_decode( $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( ! isset( $strings[ $msgid ] ) ) {
			$strings[ $msgid ] = array( 'msgid' => $msgid, 'msgid_plural' => null, 'msgctxt' => null );
		}
	}

	$rii = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $plugin_path ) );
	foreach ( $rii as $file ) {
		if ( ! $file->isFile() || ! in_array( pathinfo( $file->getFilename(), PATHINFO_EXTENSION ), array( 'php', 'js', 'html', 'twig' ), true ) ) {
			continue;
		}
		$content = my_read_file_contents( $file->getPathname() );
		if ( is_wp_error( $content ) ) {
			continue;
		}

		$lines        = explode( "\n", $content );
		$clean        = array();
		$string_table = array();
		$in_block     = false;

		foreach ( $lines as $line ) {
			if ( $in_block ) {
				$end = strpos( $line, '*/' );
				if ( $end === false ) {
					$clean[] = '';
					continue;
				}
				$line     = substr( $line, $end + 2 );
				$in_block = false;
			}

			$out         = '';
			$len         = strlen( $line );
			$i           = 0;
			$in_str      = false;
			$quote       = '';
			$str_content = '';

			while ( $i < $len ) {
				$ch = $line[ $i ];

				if ( $ch === '<' && isset( $line[ $i + 1 ] ) && $line[ $i + 1 ] === '?' && $in_str ) {
					$in_str      = false;
					$str_content = '';
					$out        .= $ch;
					$i++;
					continue;
				}

				if ( $in_str ) {
					if ( $ch === '\\' ) {
						$next         = $line[ $i + 1 ] ?? '';
						$str_content .= $ch . $next;
						$i           += 2;
						continue;
					}
					if ( $ch === $quote ) {
						$idx            = count( $string_table );
						$string_table[] = $str_content;
						$out           .= $quote . '__STR_' . $idx . '__' . $quote;
						$in_str         = false;
						$i++;
						continue;
					}
					$str_content .= $ch;
					$i++;
					continue;
				}

				if ( $ch === '\'' || $ch === '"' ) {
					$in_str      = true;
					$quote       = $ch;
					$str_content = '';
					$i++;
					continue;
				}

				if ( $ch === '/' && isset( $line[ $i + 1 ] ) && $line[ $i + 1 ] === '*' ) {
					$end = strpos( $line, '*/', $i + 2 );
					if ( $end !== false ) {
						$i = $end + 2;
					} else {
						$in_block = true;
						break;
					}
					continue;
				}

				if ( $ch === '/' && isset( $line[ $i + 1 ] ) && $line[ $i + 1 ] === '/' ) {
					break;
				}

				if ( $ch === '#' ) {
					break;
				}

				$out .= $ch;
				$i++;
			}

			$clean[] = $out;
		}

		$content_stripped = implode( "\n", $clean );

		$qs = "(?:'((?:[^'\\\\]|\\\\.)*)'|\"((?:[^\"\\\\]|\\\\.)*)\")";

		$arg_val = function ( $m, $base ) use ( &$string_table ) {
			$raw = $m[ $base ] !== '' ? $m[ $base ] : $m[ $base + 1 ];
			if ( preg_match( '/^__STR_(\d+)__$/', $raw, $pm ) ) {
				$raw = $string_table[ (int) $pm[1] ] ?? $raw;
			}
			return $raw;
		};

		$arg_is_double = function ( $m, $base ) {
			return $m[ $base ] === '';
		};

		$interpret_php_string = function ( $str, $is_double ) {
			if ( ! $is_double ) {
				return strtr( $str, array( '\\\\' => '\\', "\\'" => "'" ) );
			}
			return preg_replace_callback(
				'/\\\\(n|t|r|v|e|f|\\\\|\\$|"|[0-7]{1,3}|x[0-9A-Fa-f]{1,2}|u\{[0-9A-Fa-f]+\})/',
				static function ( $em ) {
					switch ( $em[1] ) {
						case 'n':  return "\n";
						case 't':  return "\t";
						case 'r':  return "\r";
						case 'v':  return "\v";
						case 'e':  return "\e";
						case 'f':  return "\f";
						case '\\': return '\\';
						case '$':  return '$';
						case '"':  return '"';
					}
					if ( preg_match( '/^[0-7]+$/', $em[1] ) ) {
						return chr( octdec( $em[1] ) );
					}
					if ( 'x' === $em[1][0] ) {
						return chr( hexdec( substr( $em[1], 1 ) ) );
					}
					if ( 'u' === $em[1][0] ) {
						$cp = hexdec( substr( $em[1], 2, -1 ) );
						return mb_convert_encoding( pack( 'N', $cp ), 'UTF-8', 'UTF-32BE' );
					}
					return $em[0];
				},
				$str
			);
		};

		preg_match_all(
			"/\\b(?:wp\\.i18n\\.)?_nx\\s*\\(\\s*{$qs}\\s*,\\s*{$qs}\\s*,\\s*[^'\"`,]+,\\s*{$qs}/s",
			$content_stripped, $m_nx, PREG_SET_ORDER
		);
		foreach ( $m_nx as $m ) {
			$msgid        = html_entity_decode( $interpret_php_string( $arg_val( $m, 1 ), $arg_is_double( $m, 1 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$msgid_plural = html_entity_decode( $interpret_php_string( $arg_val( $m, 3 ), $arg_is_double( $m, 3 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$msgctxt      = html_entity_decode( $interpret_php_string( $arg_val( $m, 5 ), $arg_is_double( $m, 5 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$key          = $msgctxt . '::CTX::' . $msgid . '::PLURAL::' . $msgid_plural;
			$strings[ $key ] = array( 'msgid' => $msgid, 'msgid_plural' => $msgid_plural, 'msgctxt' => $msgctxt );
		}

		preg_match_all(
			"/\\b(?:wp\\.i18n\\.)?_n(?!x)(?:_noop|_nx_noop)?\\s*\\(\\s*{$qs}\\s*,\\s*{$qs}/s",
			$content_stripped, $m_n, PREG_SET_ORDER
		);
		foreach ( $m_n as $m ) {
			$msgid        = html_entity_decode( $interpret_php_string( $arg_val( $m, 1 ), $arg_is_double( $m, 1 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$msgid_plural = html_entity_decode( $interpret_php_string( $arg_val( $m, 3 ), $arg_is_double( $m, 3 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$key          = $msgid . '::PLURAL::' . $msgid_plural;
			if ( ! isset( $strings[ $key ] ) ) {
				$strings[ $key ] = array( 'msgid' => $msgid, 'msgid_plural' => $msgid_plural, 'msgctxt' => null );
			}
		}

		preg_match_all(
			"/\\b(?:wp\\.i18n\\.)?(?:_x|_ex|esc_html_x|esc_attr_x)\\s*\\(\\s*{$qs}\\s*,\\s*{$qs}/s",
			$content_stripped, $m_ctx, PREG_SET_ORDER
		);
		foreach ( $m_ctx as $m ) {
			$msgid   = html_entity_decode( $interpret_php_string( $arg_val( $m, 1 ), $arg_is_double( $m, 1 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$msgctxt = html_entity_decode( $interpret_php_string( $arg_val( $m, 3 ), $arg_is_double( $m, 3 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$key     = $msgctxt . '::CTX::' . $msgid;
			if ( ! isset( $strings[ $key ] ) ) {
				$strings[ $key ] = array( 'msgid' => $msgid, 'msgid_plural' => null, 'msgctxt' => $msgctxt );
			}
		}

		preg_match_all(
			"/\\b(?:wp\\.i18n\\.)?(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\\s*\\(\\s*{$qs}/s",
			$content_stripped, $m_single, PREG_SET_ORDER
		);
		foreach ( $m_single as $m ) {
			$msgid = html_entity_decode( $interpret_php_string( $arg_val( $m, 1 ), $arg_is_double( $m, 1 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( ! isset( $strings[ $msgid ] ) ) {
				$strings[ $msgid ] = array( 'msgid' => $msgid, 'msgid_plural' => null, 'msgctxt' => null );
			}
		}
	}

	if ( empty( $strings ) ) {
		return new WP_Error( 'no_i18n_found', esc_html__( 'No internationalization functions (like __(), _e(), etc.) were found in the plugin. POT/PO files cannot be created.', 'quick-translate-pot-po-mo' ) );
	}

	$pot_nplurals = 2;
	$content      = my_build_file_header( $info['name'], $info['version'], my_get_plural_forms( 'en' ) );

	foreach ( $strings as $data ) {
		if ( ! empty( $data['msgctxt'] ) ) {
			$content .= 'msgctxt "' . mmpt_escape_po( $data['msgctxt'] ) . "\"\n";
		}
		$content .= 'msgid "' . mmpt_escape_po( $data['msgid'] ) . "\"\n";
		if ( ! empty( $data['msgid_plural'] ) ) {
			$content .= 'msgid_plural "' . mmpt_escape_po( $data['msgid_plural'] ) . "\"\n";
			for ( $pi = 0; $pi < $pot_nplurals; $pi++ ) {
				$content .= 'msgstr[' . $pi . "] \"\"\n";
			}
			$content .= "\n";
		} else {
			$content .= "msgstr \"\"\n\n";
		}
	}

	my_delete_file( $pot_file );
	return my_write_file_contents( $pot_file, $content );
}

/**
 * Generates or updates a PO file from a POT file.
 *
 * @since 1.0.0
 * @param array $info Plugin info from my_get_plugin_info().
 * @return int|true|WP_Error
 */
function my_generate_po_file( $info ) {
	$languages_dir = $info['path'] . '/languages';
	$pot_file      = $languages_dir . '/' . $info['text_domain'] . '.pot';
	$locale        = get_locale();
	$po_file       = $languages_dir . '/' . $info['text_domain'] . '-' . $locale . '.po';

	if ( ! my_file_exists( $pot_file ) ) {
		return new WP_Error( 'pot_not_found', esc_html__( 'POT file not found. Please generate it first.', 'quick-translate-pot-po-mo' ) );
	}

	$pot_content = my_read_file_contents( $pot_file );
	if ( is_wp_error( $pot_content ) ) {
		return $pot_content;
	}
	$pot_parsed = mmpt_robust_parse_po_file( $pot_content );
	$pot_lines  = $pot_parsed['lines'];

	$plural_forms_str = my_get_plural_forms( $locale );
	$nplurals         = 2;
	if ( preg_match( '/nplurals\s*=\s*(\d+);/', $plural_forms_str, $m ) ) {
		$nplurals = (int) $m[1];
	}

	$existing_by_key = array();
	$is_update       = false;
	if ( my_file_exists( $po_file ) ) {
		$existing_content = my_read_file_contents( $po_file );
		if ( is_wp_error( $existing_content ) ) {
			return $existing_content;
		}
		$existing_parsed = mmpt_robust_parse_po_file( $existing_content );
		foreach ( $existing_parsed['entries'] as $ex_entry ) {
			if ( '' === $ex_entry['msgid'] ) {
				continue;
			}
			$ctx = $ex_entry['msgctxt'] ?? '';
			$key = null !== $ex_entry['msgid_plural']
				? $ctx . '::CTX::' . $ex_entry['msgid'] . '::PLURAL::' . $ex_entry['msgid_plural']
				: $ctx . '::CTX::' . $ex_entry['msgid'];
			$existing_by_key[ $key ] = $ex_entry['msgstr'];
		}
		$is_update = true;
	}

	if ( my_file_exists( $pot_file ) ) {
		my_init_filesystem();
		global $wp_filesystem;
		$pot_mtime = $wp_filesystem->mtime( $pot_file );
		$pot_ctime = ( false !== $pot_mtime )
			? gmdate( 'Y-m-d H:i:s+0000', $pot_mtime )
			: gmdate( 'Y-m-d H:i:s+0000' );
	} else {
		$pot_ctime = 'NOT FOUND';
	}
	$content = my_build_file_header( $info['name'], $info['version'], $plural_forms_str, $pot_ctime, $locale );

	foreach ( $pot_parsed['entries'] as $entry ) {
		if ( '' === $entry['msgid'] ) {
			continue;
		}

		$ctx = $entry['msgctxt'] ?? '';
		$key = null !== $entry['msgid_plural']
			? $ctx . '::CTX::' . $entry['msgid'] . '::PLURAL::' . $entry['msgid_plural']
			: $ctx . '::CTX::' . $entry['msgid'];

		foreach ( $entry['msgctxt_lines'] as $li ) {
			$content .= $pot_lines[ $li ] . "\n";
		}
		foreach ( $entry['msgid_lines'] as $li ) {
			$content .= $pot_lines[ $li ] . "\n";
		}
		foreach ( $entry['msgid_plural_lines'] as $li ) {
			$content .= $pot_lines[ $li ] . "\n";
		}

		if ( null !== $entry['msgid_plural'] ) {
			$existing_msgstr = $existing_by_key[ $key ] ?? array();
			for ( $j = 0; $j < $nplurals; $j++ ) {
				$trans    = $existing_msgstr[ $j ] ?? '';
				$content .= 'msgstr[' . $j . '] "' . $trans . "\"\n";
			}
		} else {
			$existing_msgstr = $existing_by_key[ $key ] ?? array();
			$trans    = $existing_msgstr[0] ?? '';
			$content .= 'msgstr "' . $trans . "\"\n";
		}

		$content .= "\n";
	}

	my_delete_file( $po_file );
	$write_result = my_write_file_contents( $po_file, $content );
	if ( is_wp_error( $write_result ) ) {
		return $write_result;
	}

	return $is_update ? 2 : true;
}


// ---------------------------------------------------------------------------
// Map-based Robust PO parsing and saving
// ---------------------------------------------------------------------------

/**
 * Unescapes a PO-format escaped string to plain text.
 *
 * @since 2.0.0
 * @param  string $str PO-escaped string.
 * @return string Plain text string.
 */
function mmpt_unescape_po( $str ) {
	return preg_replace_callback(
		'/\\\\(.)/',
		static function ( $m ) {
			switch ( $m[1] ) {
				case 'n':
					return "\n";
				case 't':
					return "\t";
				default:
					return $m[1];
			}
		},
		$str
	);
}

/**
 * Escapes a plain text string for PO format.
 *
 * @since 2.0.0
 * @param  string $str Plain text string.
 * @return string PO-escaped string.
 */
function mmpt_escape_po( $str ) {
	$str = str_replace( array( "\r\n", "\r" ), "\n", $str );

	return preg_replace_callback(
		'/(\\\\)|(")|(\n)|(\t)/',
		static function ( $m ) {
			if ( '' !== $m[1] ) {
				return '\\\\';
			}
			if ( '' !== $m[2] ) {
				return '\\"';
			}
			if ( '' !== $m[3] ) {
				return '\\n';
			}
			return '\\t';
		},
		$str
	);
}

/**
 * Extracts the inner content of a double-quoted PO string on a given line.
 *
 * @since 2.0.0
 * @param  string $line   The raw PO file line.
 * @param  string $prefix Expected keyword prefix (e.g. 'msgid', 'msgctxt').
 * @return string|false Raw inner string, or false on parse failure.
 */
function mmpt_parse_po_string_line( $line, $prefix ) {
	$line = trim( $line );
	if ( 0 !== strpos( $line, $prefix ) ) {
		return false;
	}
	$str_part = substr( $line, strlen( $prefix ) );
	$str_part = trim( $str_part );
	if ( strlen( $str_part ) < 2 || '"' !== $str_part[0] || '"' !== $str_part[ strlen( $str_part ) - 1 ] ) {
		return false;
	}
	$inner = substr( $str_part, 1, -1 );
	$bs    = strlen( $inner ) - strlen( rtrim( $inner, '\\' ) );
	if ( $bs % 2 !== 0 ) {
		return false;
	}
	return $inner;
}

/**
 * Extracts the inner content of a PO continuation line (a bare double-quoted string).
 *
 * @since 2.0.0
 * @param  string $line The raw PO file line.
 * @return string|false Raw inner string, or false on parse failure.
 */
function mmpt_parse_po_continuation_line( $line ) {
	$line = trim( $line );
	if ( strlen( $line ) < 2 || '"' !== $line[0] || '"' !== $line[ strlen( $line ) - 1 ] ) {
		return false;
	}
	$inner = substr( $line, 1, -1 );
	$bs    = strlen( $inner ) - strlen( rtrim( $inner, '\\' ) );
	if ( $bs % 2 !== 0 ) {
		return false;
	}
	return $inner;
}

/**
 * Parses PO file content line-by-line and returns entries with line-index maps.
 *
 * @since 2.0.0
 * @param  string $po_content Raw PO file content.
 * @return array{lines: string[], entries: array<int, array>}
 */
function mmpt_robust_parse_po_file( $po_content ) {
	$lines                = explode( "\n", $po_content );
	$line_count           = count( $lines );
	$entries              = array();
	$current              = null;
	$current_key          = '';
	$current_msgstr_index = 0;

	for ( $i = 0; $i < $line_count; $i++ ) {
		$line    = rtrim( $lines[ $i ], "\r" );
		$trimmed = trim( $line );

		if ( '' === $trimmed || 0 === strpos( $trimmed, '#' ) ) {
			continue;
		}

		if ( 0 === strpos( $trimmed, 'msgctxt' ) ) {
			$val = mmpt_parse_po_string_line( $trimmed, 'msgctxt' );
			if ( false !== $val ) {
				if ( null !== $current ) {
					$entries[] = $current;
				}
				$current     = array(
					'msgctxt'            => $val,
					'msgid'              => '',
					'msgid_plural'       => null,
					'msgstr'             => array(),
					'msgctxt_lines'      => array( $i ),
					'msgid_lines'        => array(),
					'msgid_plural_lines' => array(),
					'msgstr_lines'       => array(),
				);
				$current_key = 'msgctxt';
			}
			continue;
		}

		if ( 0 === strpos( $trimmed, 'msgid' ) && 0 !== strpos( $trimmed, 'msgid_plural' ) ) {
			$val = mmpt_parse_po_string_line( $trimmed, 'msgid' );
			if ( false !== $val ) {
				if ( null === $current ) {
					$current = array(
						'msgctxt'            => null,
						'msgid'              => $val,
						'msgid_plural'       => null,
						'msgstr'             => array(),
						'msgctxt_lines'      => array(),
						'msgid_lines'        => array( $i ),
						'msgid_plural_lines' => array(),
						'msgstr_lines'       => array(),
					);
				} elseif ( null !== $current['msgctxt'] && empty( $current['msgid_lines'] ) ) {
					$current['msgid']         = $val;
					$current['msgid_lines'][] = $i;
				} else {
					$entries[] = $current;
					$current   = array(
						'msgctxt'            => null,
						'msgid'              => $val,
						'msgid_plural'       => null,
						'msgstr'             => array(),
						'msgctxt_lines'      => array(),
						'msgid_lines'        => array( $i ),
						'msgid_plural_lines' => array(),
						'msgstr_lines'       => array(),
					);
				}
				$current_key = 'msgid';
			}
			continue;
		}

		if ( 0 === strpos( $trimmed, 'msgid_plural' ) ) {
			$val = mmpt_parse_po_string_line( $trimmed, 'msgid_plural' );
			if ( false !== $val && null !== $current ) {
				$current['msgid_plural']            = $val;
				$current['msgid_plural_lines'][]    = $i;
				$current_key                        = 'msgid_plural';
			}
			continue;
		}

		if ( 0 === strpos( $trimmed, 'msgstr' ) ) {
			if ( preg_match( '/^msgstr\[(\d+)\]\s*"((?:[^"\\\\]|\\\\.)*)"$/', $trimmed, $matches ) ) {
				$idx = (int) $matches[1];
				$val = $matches[2];
				if ( null !== $current ) {
					$current['msgstr'][ $idx ]       = $val;
					$current['msgstr_lines'][ $idx ] = array( $i );
					$current_key                     = 'msgstr_plural';
					$current_msgstr_index            = $idx;
				}
			} else {
				$val = mmpt_parse_po_string_line( $trimmed, 'msgstr' );
				if ( false !== $val && null !== $current ) {
					$current['msgstr'][0]       = $val;
					$current['msgstr_lines'][0] = array( $i );
					$current_key                = 'msgstr';
					$current_msgstr_index       = 0;
				}
			}
			continue;
		}

		if ( 0 === strpos( $trimmed, '"' ) ) {
			$val = mmpt_parse_po_continuation_line( $trimmed );
			if ( false !== $val && null !== $current ) {
				if ( 'msgctxt' === $current_key ) {
					$current['msgctxt']          .= $val;
					$current['msgctxt_lines'][]   = $i;
				} elseif ( 'msgid' === $current_key ) {
					$current['msgid']         .= $val;
					$current['msgid_lines'][]  = $i;
				} elseif ( 'msgid_plural' === $current_key ) {
					$current['msgid_plural']            .= $val;
					$current['msgid_plural_lines'][]     = $i;
				} elseif ( 'msgstr' === $current_key ) {
					$current['msgstr'][0]        .= $val;
					$current['msgstr_lines'][0][] = $i;
				} elseif ( 'msgstr_plural' === $current_key ) {
					$current['msgstr'][ $current_msgstr_index ]        .= $val;
					$current['msgstr_lines'][ $current_msgstr_index ][] = $i;
				}
			}
			continue;
		}

		$current_key = '';
	}

	if ( null !== $current ) {
		$entries[] = $current;
	}

	return array(
		'lines'   => $lines,
		'entries' => $entries,
	);
}

/**
 * Parses a PO file into a structured array of unescaped translation entries.
 *
 * @since 1.0.0
 * @param  string $po_file Absolute path to the PO file.
 * @return array[]|false|WP_Error Array of entry arrays, false if file not found,
 *                                or WP_Error on read failure.
 */
function my_parse_po_file( $po_file ) {
	if ( ! my_file_exists( $po_file ) ) {
		return false;
	}

	$content = my_read_file_contents( $po_file );
	if ( is_wp_error( $content ) ) {
		return $content;
	}

	$parsed  = mmpt_robust_parse_po_file( $content );
	$entries = array();

	foreach ( $parsed['entries'] as $entry ) {
		$msgid        = mmpt_unescape_po( $entry['msgid'] );
		$msgid_plural = null !== $entry['msgid_plural'] ? mmpt_unescape_po( $entry['msgid_plural'] ) : null;
		$msgctxt      = null !== $entry['msgctxt'] ? mmpt_unescape_po( $entry['msgctxt'] ) : null;

		$msgstr_formatted = array();
		foreach ( $entry['msgstr'] as $idx => $str ) {
			$msgstr_formatted[ $idx ] = mmpt_unescape_po( $str );
		}

		$final_msgstr = null === $msgid_plural ? ( $msgstr_formatted[0] ?? '' ) : $msgstr_formatted;

		$entries[] = array(
			'msgid'        => $msgid,
			'msgid_plural' => $msgid_plural,
			'msgctxt'      => $msgctxt,
			'msgstr'       => $final_msgstr,
		);
	}

	return $entries;
}

/**
 * Serialises an array of PO entries to a PO file.
 *
 * @since 1.0.0
 * @param  string $po_file           Absolute path to the PO file.
 * @param  array  $entries           Array of entry arrays (msgid, msgstr, …).
 * @param  string $pot_file          Absolute path to the POT file (for header timestamp).
 * @param  array  $plugin_info       Plugin info array from my_get_plugin_info().
 * @param  bool   $preserve_structure Whether to update in place instead of rebuilding.
 * @return bool|WP_Error
 */
function my_save_po_file( $po_file, $entries, $pot_file, $plugin_info, $preserve_structure = false ) {

	if ( ! $preserve_structure || ! my_file_exists( $po_file ) ) {
		$locale       = get_locale();
		$plural_forms = my_get_plural_forms( substr( $locale, 0, 2 ) );

		if ( my_file_exists( $pot_file ) ) {
			my_init_filesystem();
			global $wp_filesystem;
			$pot_mtime = $wp_filesystem->mtime( $pot_file );
			$pot_ctime = ( false !== $pot_mtime )
				? gmdate( 'Y-m-d H:i:s+0000', $pot_mtime )
				: gmdate( 'Y-m-d H:i:s+0000' );
		} else {
			$pot_ctime = 'NOT FOUND';
		}

		$content = my_build_file_header( $plugin_info['name'], $plugin_info['version'], $plural_forms, $pot_ctime, $locale );

		foreach ( $entries as $entry ) {
			if ( ! isset( $entry['msgid'] ) || '' === $entry['msgid'] ) {
				continue;
			}

			if ( ! empty( $entry['msgctxt'] ) ) {
				$content .= 'msgctxt "' . mmpt_escape_po( $entry['msgctxt'] ) . "\"\n";
			}
			$content .= 'msgid "' . mmpt_escape_po( $entry['msgid'] ) . "\"\n";

			if ( isset( $entry['msgid_plural'] ) && is_string( $entry['msgid_plural'] ) ) {
				$content .= 'msgid_plural "' . mmpt_escape_po( $entry['msgid_plural'] ) . "\"\n";
				if ( isset( $entry['msgstr'] ) && is_array( $entry['msgstr'] ) ) {
					foreach ( $entry['msgstr'] as $idx => $plural_str ) {
						$content .= 'msgstr[' . $idx . '] "' . mmpt_escape_po( $plural_str ) . "\"\n";
					}
				} else {
					$content .= "msgstr[0] \"\"\n";
					$content .= "msgstr[1] \"\"\n";
				}
			} elseif ( isset( $entry['msgstr'] ) && is_string( $entry['msgstr'] ) ) {
				$content .= 'msgstr "' . mmpt_escape_po( $entry['msgstr'] ) . "\"\n";
			} else {
				$content .= "msgstr \"\"\n";
			}

			$content .= "\n";
		}

		my_delete_file( $po_file );
		return my_write_file_contents( $po_file, $content );
	}

	$content = my_read_file_contents( $po_file );
	if ( is_wp_error( $content ) ) {
		return $content;
	}

	$parsed       = mmpt_robust_parse_po_file( $content );
	$lines        = $parsed['lines'];
	$line_actions = array();

	$update_map = array();
	foreach ( $entries as $edited ) {
		$ctx    = $edited['msgctxt'] ?? '';
		$msgid  = $edited['msgid'];
		$plural = $edited['msgid_plural'] ?? null;
		$key    = null !== $plural
			? $ctx . '::CTX::' . $msgid . '::PLURAL::' . $plural
			: $ctx . '::CTX::' . $msgid;

		$update_map[ $key ] = $edited;
	}

	foreach ( $parsed['entries'] as $entry ) {
		if ( '' === $entry['msgid'] ) {
			continue;
		}

		$ctx   = null !== $entry['msgctxt'] ? mmpt_unescape_po( $entry['msgctxt'] ) : '';
		$msgid = mmpt_unescape_po( $entry['msgid'] );
		$key   = null !== $entry['msgid_plural']
			? $ctx . '::CTX::' . $msgid . '::PLURAL::' . mmpt_unescape_po( $entry['msgid_plural'] )
			: $ctx . '::CTX::' . $msgid;

		if ( isset( $update_map[ $key ] ) ) {
			$edited_entry = $update_map[ $key ];

			foreach ( $entry['msgstr_lines'] as $idx => $line_indices ) {
				if ( empty( $line_indices ) ) {
					continue;
				}

				if ( is_array( $edited_entry['msgstr'] ) ) {
					$new_trans = $edited_entry['msgstr'][ $idx ] ?? '';
				} else {
					$new_trans = ( 0 === $idx ) ? $edited_entry['msgstr'] : '';
				}

				$escaped_trans    = mmpt_escape_po( $new_trans );
				$first_line_index = $line_indices[0];
				$is_plural        = null !== $entry['msgid_plural'];

				if ( $is_plural ) {
					$line_actions[ $first_line_index ] = array(
						'action' => 'replace',
						'value'  => 'msgstr[' . $idx . '] "' . $escaped_trans . '"',
					);
				} else {
					$line_actions[ $first_line_index ] = array(
						'action' => 'replace',
						'value'  => 'msgstr "' . $escaped_trans . '"',
					);
				}

				$indices_count = count( $line_indices );
				for ( $k = 1; $k < $indices_count; $k++ ) {
					$line_actions[ $line_indices[ $k ] ] = array(
						'action' => 'delete',
					);
				}
			}
		}
	}

	$new_lines  = array();
	$line_count = count( $lines );
	for ( $i = 0; $i < $line_count; $i++ ) {
		if ( isset( $line_actions[ $i ] ) ) {
			if ( 'replace' === $line_actions[ $i ]['action'] ) {
				$new_lines[] = $line_actions[ $i ]['value'];
			}
		} else {
			$new_lines[] = $lines[ $i ];
		}
	}

	$new_po_content = implode( "\n", $new_lines );

	my_delete_file( $po_file );
	return my_write_file_contents( $po_file, $new_po_content );
}

/**
 * Generates an MO binary from a PO file.
 *
 * @since 1.0.0
 * @param string $po_file Absolute path to the source PO file.
 * @param string $mo_file Absolute path for the output MO file.
 * @return bool|WP_Error
 */
function my_generate_mo_from_po( $po_file, $mo_file ) {
	if ( ! my_file_exists( $po_file ) ) {
		return new WP_Error( 'po_not_found', esc_html__( 'PO file not found.', 'quick-translate-pot-po-mo' ) );
	}

	$entries = my_parse_po_file( $po_file );
	if ( is_wp_error( $entries ) ) {
		return $entries;
	}
	if ( false === $entries ) {
		return new WP_Error( 'parse_error', esc_html__( 'Failed to parse PO file.', 'quick-translate-pot-po-mo' ) );
	}

	$normalize = static function ( $s ) {
		if ( null === $s ) {
			return '';
		}
		return str_replace( array( "\r\n", "\r" ), "\n", $s );
	};

	$ids  = array();
	$strs = array();

	foreach ( $entries as $entry ) {
		if ( ! isset( $entry['msgid'] ) ) {
			continue;
		}

		$msgid      = $normalize( $entry['msgid'] );
		$has_plural = isset( $entry['msgid_plural'] ) && is_string( $entry['msgid_plural'] ) && '' !== $entry['msgid_plural'];

		$msgctxt    = ( isset( $entry['msgctxt'] ) && '' !== $entry['msgctxt'] ) ? $normalize( $entry['msgctxt'] ) : '';
		$id_key     = '' !== $msgctxt ? $msgctxt . "\x04" . $msgid : $msgid;

		$ids[] = $has_plural ? $id_key . "\0" . $normalize( $entry['msgid_plural'] ) : $id_key;

		if ( '' === $msgid ) {
			$strs[] = isset( $entry['msgstr'] ) && is_string( $entry['msgstr'] ) ? $normalize( $entry['msgstr'] ) : '';
			continue;
		}

		if ( $has_plural && isset( $entry['msgstr'] ) && is_array( $entry['msgstr'] ) ) {
			$plural_strs = array();
			foreach ( $entry['msgstr'] as $form ) {
				$n             = $normalize( $form );
				$plural_strs[] = ( is_string( $n ) && '' !== $n ) ? $n : $msgid;
			}
			$strs[] = implode( "\0", $plural_strs );
		} else {
			$raw    = isset( $entry['msgstr'] ) && is_string( $entry['msgstr'] ) ? $entry['msgstr'] : '';
			$raw    = $normalize( $raw );
			$strs[] = '' !== $raw ? $raw : $msgid;
		}
	}

	// MO requires original strings in byte order; $strs is reordered alongside $ids.
	array_multisort( $ids, SORT_ASC, SORT_STRING, $strs );

	// Build MO binary.
	$id_count = count( $ids );
	$offsets  = 7 * 4 + $id_count * 8 * 2;

	$id_table  = $str_table  = '';
	$id_offs   = $str_offs   = array();

	foreach ( $ids as $id ) {
		$id_offs[] = strlen( $id_table );
		$id_table .= $id . "\0";
	}
	foreach ( $strs as $str ) {
		$str_offs[] = strlen( $str_table );
		$str_table .= $str . "\0";
	}

	$mo  = pack( 'V', 0x950412de );
	$mo .= pack( 'V', 0 );
	$mo .= pack( 'V', $id_count );
	$mo .= pack( 'V', 7 * 4 );
	$mo .= pack( 'V', 7 * 4 + $id_count * 8 );
	$mo .= pack( 'VV', 0, 0 );

	foreach ( $id_offs as $i => $off ) {
		$mo .= pack( 'V', strlen( $ids[ $i ] ) );
		$mo .= pack( 'V', $off + $offsets );
	}
	foreach ( $str_offs as $i => $off ) {
		$mo .= pack( 'V', strlen( $strs[ $i ] ) );
		$mo .= pack( 'V', $off + $offsets + strlen( $id_table ) );
	}

	$mo .= $id_table . $str_table;

	my_delete_file( $mo_file );
	return my_write_file_contents( $mo_file, $mo );
}

// ---------------------------------------------------------------------------
// Plural-forms map
// ---------------------------------------------------------------------------

/**
 * Returns the Plural-Forms header value for a given two-letter language code.
 *
 * @since 1.0.0
 * @param  string $lang_code Two-letter language code (e.g. 'ja', 'en').
 * @return string Plural-Forms string; falls back to English form if unknown.
 */
function my_get_plural_forms( $lang_code ) {
	static $map = array(
		'af'  => 'nplurals=2; plural=(n != 1);',
		'ak'  => 'nplurals=2; plural=(n > 1);',
		'am'  => 'nplurals=2; plural=(n > 1);',
		'an'  => 'nplurals=2; plural=(n != 1);',
		'ar'  => 'nplurals=6; plural=(n==0 ? 0 : n==1 ? 1 : n==2 ? 2 : n%100>=3 && n%100<=10 ? 3 : n%100>=11 ? 4 : 5);',
		'as'  => 'nplurals=2; plural=(n != 1);',
		'ast' => 'nplurals=2; plural=(n != 1);',
		'az'  => 'nplurals=2; plural=(n != 1);',
		'be'  => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
		'bg'  => 'nplurals=2; plural=(n != 1);',
		'bh'  => 'nplurals=2; plural=(n > 1);',
		'bn'  => 'nplurals=2; plural=(n != 1);',
		'bo'  => 'nplurals=1; plural=0;',
		'br'  => 'nplurals=2; plural=(n > 1);',
		'bs'  => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
		'ca'  => 'nplurals=2; plural=(n != 1);',
		'ceb' => 'nplurals=2; plural=(n == 1) || (n == 2) || (n == 3) ? 0 : 1;',
		'cgg' => 'nplurals=1; plural=0;',
		'cs'  => 'nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;',
		'cy'  => 'nplurals=4; plural=(n==1) ? 0 : (n==2) ? 1 : (n != 8 && n != 11) ? 2 : 3;',
		'da'  => 'nplurals=2; plural=(n != 1);',
		'de'  => 'nplurals=2; plural=(n != 1);',
		'dz'  => 'nplurals=1; plural=0;',
		'el'  => 'nplurals=2; plural=(n != 1);',
		'en'  => 'nplurals=2; plural=(n != 1);',
		'es'  => 'nplurals=2; plural=(n != 1);',
		'et'  => 'nplurals=2; plural=(n != 1);',
		'eu'  => 'nplurals=2; plural=(n != 1);',
		'fa'  => 'nplurals=2; plural=(n > 1);',
		'fi'  => 'nplurals=2; plural=(n != 1);',
		'fil' => 'nplurals=2; plural=(n > 1);',
		'fo'  => 'nplurals=2; plural=(n != 1);',
		'fr'  => 'nplurals=2; plural=(n > 1);',
		'ga'  => 'nplurals=5; plural=(n==1) ? 0 : (n==2) ? 1 : (n>=3 && n<=6) ? 2 : (n>=7 && n<=10) ? 3 : 4;',
		'gd'  => 'nplurals=4; plural=(n==1 || n==11) ? 0 : (n==2 || n==12) ? 1 : (n>=3 && n<=10 || n>=13 && n<=19) ? 2 : 3;',
		'gl'  => 'nplurals=2; plural=(n != 1);',
		'gu'  => 'nplurals=2; plural=(n != 1);',
		'ha'  => 'nplurals=2; plural=(n != 1);',
		'he'  => 'nplurals=2; plural=(n != 1);',
		'hi'  => 'nplurals=2; plural=(n != 1);',
		'hr'  => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
		'hu'  => 'nplurals=1; plural=0;',
		'hy'  => 'nplurals=2; plural=(n != 1);',
		'id'  => 'nplurals=1; plural=0;',
		'is'  => 'nplurals=2; plural=(n%10==1 && n%100!=11 ? 0 : 1);',
		'it'  => 'nplurals=2; plural=(n != 1);',
		'ja'  => 'nplurals=1; plural=0;',
		'jv'  => 'nplurals=2; plural=(n != 0);',
		'ka'  => 'nplurals=1; plural=0;',
		'kk'  => 'nplurals=1; plural=0;',
		'km'  => 'nplurals=1; plural=0;',
		'kn'  => 'nplurals=2; plural=(n > 1);',
		'ko'  => 'nplurals=1; plural=0;',
		'lo'  => 'nplurals=1; plural=0;',
		'lt'  => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && (n%100<12 || n%100>19) ? 1 : 2);',
		'lv'  => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n != 0 ? 1 : 2);',
		'mk'  => 'nplurals=2; plural=(n==1 || n%10==1 ? 0 : 1);',
		'ml'  => 'nplurals=2; plural=(n != 1);',
		'mn'  => 'nplurals=2; plural=(n != 1);',
		'mr'  => 'nplurals=2; plural=(n != 1);',
		'ms'  => 'nplurals=1; plural=0;',
		'mt'  => 'nplurals=4; plural=(n==1 ? 0 : n==0 || n%100>=2 && n%100<=10 ? 1 : n%100>=11 && n%100<=19 ? 2 : 3);',
		'ne'  => 'nplurals=2; plural=(n != 1);',
		'nl'  => 'nplurals=2; plural=(n != 1);',
		'no'  => 'nplurals=2; plural=(n != 1);',
		'pa'  => 'nplurals=2; plural=(n != 1);',
		'pl'  => 'nplurals=3; plural=(n==1) ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2;',
		'pt'  => 'nplurals=2; plural=(n != 1);',
		'ro'  => 'nplurals=3; plural=(n==1) ? 0 : (n==0 || (n%100 > 0 && n%100 < 20)) ? 1 : 2;',
		'ru'  => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
		'sk'  => 'nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;',
		'sl'  => 'nplurals=4; plural=(n%100==1) ? 0 : (n%100==2) ? 1 : (n%100==3 || n%100==4) ? 2 : 3;',
		'sq'  => 'nplurals=2; plural=(n != 1);',
		'sv'  => 'nplurals=2; plural=(n != 1);',
		'sw'  => 'nplurals=2; plural=(n != 1);',
		'ta'  => 'nplurals=2; plural=(n != 1);',
		'te'  => 'nplurals=2; plural=(n != 1);',
		'th'  => 'nplurals=1; plural=0;',
		'tr'  => 'nplurals=2; plural=(n > 1);',
		'uk'  => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
		'vi'  => 'nplurals=1; plural=0;',
		'wa'  => 'nplurals=2; plural=(n > 1);',
		'zh'  => 'nplurals=1; plural=0;',
	);

	return $map[ $lang_code ] ?? 'nplurals=2; plural=(n != 1);';
}

require_once plugin_dir_path( __FILE__ ) . 'po-auto-fill-helper.php';
