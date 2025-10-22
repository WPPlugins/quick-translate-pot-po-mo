<?php
/**
 * Plugin Name: Quick Translate POT/PO/MO
 * Description: With this plugin, you can easily generate and edit a plugin’s translation files, quickly apply the results, and even automatically translate them using Google Translate or DeepL.
 * Version: 2.1.0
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
$plugin_basename = plugin_basename( __FILE__ );
add_filter( "plugin_action_links_{$plugin_basename}", 'quick_translate_add_action_links' );

/**
 * Adds a new page to the admin menu under "Tools".
 *
 * @since 1.0.0
 */
add_action( 'admin_menu', 'quick_translate_add_admin_menu' );

/**
 * Enqueues scripts and styles for the admin page.
 *
 * @since 1.0.0
 *
 * @param string $hook The current admin page hook.
 */
add_action( 'admin_enqueue_scripts', 'quick_translate_enqueue_assets' );

/**
 * Handles all AJAX actions for the plugin.
 */
add_action( 'wp_ajax_mmpt_check_i18n', 'mmpt_check_i18n_callback' );
add_action( 'wp_ajax_mmpt_check_pot_file', 'mmpt_check_pot_file_callback' );
add_action( 'wp_ajax_mmpt_check_po_file', 'mmpt_check_po_file_callback' );
add_action( 'wp_ajax_mmpt_check_mo_file', 'mmpt_check_mo_file_callback' );
add_action( 'wp_ajax_mmpt_generate_pot', 'mmpt_generate_pot_callback' );
add_action( 'wp_ajax_mmpt_generate_po', 'mmpt_generate_po_callback' );
add_action( 'wp_ajax_mmpt_load_po', 'mmpt_load_po_callback' );
add_action( 'wp_ajax_mmpt_save_po', 'mmpt_save_po_callback' );
add_action( 'wp_ajax_mmpt_delete_mo_file', 'mmpt_delete_mo_file_callback' );
add_action( 'wp_ajax_mmpt_download_pot', 'mmpt_download_pot_callback' );
add_action( 'wp_ajax_mmpt_download_po', 'mmpt_download_po_callback' );
add_action( 'wp_ajax_mmpt_download_mo', 'mmpt_download_mo_callback' );

/**
 * Adds a new page to the admin menu.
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

	wp_enqueue_style(
		'quick-translate-admin',
		plugin_dir_url( __FILE__ ) . 'assets/qtppm-admin.css',
		array(),
		'1.0.1'
	);

	wp_enqueue_script(
		'quick-translate-admin',
		plugin_dir_url( __FILE__ ) . 'assets/qtppm-admin.js',
		array( 'jquery' ),
		'1.0.1',
		true
	);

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
				'confirm_delete_row'    => __( 'Are you sure you want to delete this translation entry? This will be permanently removed when you save.', 'quick-translate-pot-po-mo' ),
				'download_pot_error'    => __( 'POT file not found.', 'quick-translate-pot-po-mo' ),
				'download_po_error'     => __( 'PO file not found.', 'quick-translate-pot-po-mo' ),
				'download_mo_error'     => __( 'MO file not found.', 'quick-translate-pot-po-mo' ),
				'confirm_auto_fill'     => __( 'You are about to move to "PO Auto Fill". Continue?', 'quick-translate-pot-po-mo' ),
			),
			'admin_url_auto_translator' => admin_url( 'tools.php?page=auto-translator' ),
		)
	);
}

/**
 * Get plugin information by slug.
 *
 * @since 1.0.0
 *
 * @param string $plugin_slug The slug of the plugin.
 * @return array|WP_Error
 */
function my_get_plugin_info( $plugin_slug ) {

	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = get_plugins();

	foreach ( $plugins as $plugin_file => $data ) {
		$folder = explode( '/', $plugin_file )[0];

		if ( $folder === $plugin_slug ) {
			return array(
				'path'        => WP_PLUGIN_DIR . '/' . $folder,
				'text_domain' => isset( $data['TextDomain'] ) ? $data['TextDomain'] : $folder,
			);
		}
	}

	return new WP_Error( 'plugin_not_found', esc_html__( 'Plugin not found.', 'quick-translate-pot-po-mo' ) );
}

/**
 * Creates the options for the plugin select dropdown.
 *
 * @since 1.0.0
 *
 * @return void
 */
function quick_translate_plugin_select_options() {

	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = get_plugins();
	$seen    = array();

	foreach ( $plugins as $file => $data ) {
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
				$message = __( '* For the <strong><code>%s</code></strong> locale, the POT, PO, and MO files will be used. The following operations will be performed on the <em>languages</em> folder inside the currently selected plugin.', 'quick-translate-pot-po-mo' );
				printf( wp_kses_post( $message ), esc_html( $locale ) );
			?>
		</p>

		<h2><?php esc_html_e( '1. Generate POT file', 'quick-translate-pot-po-mo' ); ?></h2>
		<p><?php esc_html_e( 'Generates the latest POT file based on the selected plugin’s source code.', 'quick-translate-pot-po-mo' ); ?></p>
		<form id="generate-pot-form">
			<p>
				<?php esc_html_e( 'Target Plugin:', 'quick-translate-pot-po-mo' ); ?>
				<select name="plugin_select" id="mmpt-generate-pot-select" class="regular-text">
					<option value="">-- <?php esc_html_e( 'Select a Plugin', 'quick-translate-pot-po-mo' ); ?> --</option>
					<?php quick_translate_plugin_select_options(); ?>
				</select>
			</p>
			<p>
				<button type="button" class="button button-primary" id="mmpt-generate-pot-btn">
					<?php esc_html_e( 'Generate POT', 'quick-translate-pot-po-mo' ); ?>
				</button>
				<button type="button" class="button button-secondary" id="mmpt-download-pot-btn">
					<?php esc_html_e( 'Download POT', 'quick-translate-pot-po-mo' ); ?>
				</button>
			</p>
		</form>

		<hr>

		<h2><?php esc_html_e( '2. Generate / Update PO file from POT', 'quick-translate-pot-po-mo' ); ?></h2>
		<p><?php esc_html_e( 'When updating a PO file, the existing translations (msgstr) corresponding to the strings (msgid) in the POT file are preserved in the updated PO file.', 'quick-translate-pot-po-mo' ); ?></p>
		<form id="generate-po-form">
			<p>
				<?php esc_html_e( 'Target Plugin:', 'quick-translate-pot-po-mo' ); ?>
				<select name="plugin_select" id="mmpt-generate-po-select" class="regular-text">
					<option value="">-- <?php esc_html_e( 'Select a Plugin', 'quick-translate-pot-po-mo' ); ?> --</option>
					<?php quick_translate_plugin_select_options(); ?>
				</select>
			</p>
			<p>
				<button type="button" class="button button-primary" id="mmpt-generate-po-btn">
					<?php esc_html_e( 'Generate / Update PO', 'quick-translate-pot-po-mo' ); ?>
				</button>
				<button type="button" class="button button-secondary" id="mmpt-download-po-btn">
					<?php esc_html_e( 'Download PO', 'quick-translate-pot-po-mo' ); ?>
				</button>
				<button type="button" class="button button-primary button-small" id="mmpt-link-btn">
					<?php esc_html_e( 'Go to "PO Auto Fill" (Auto Translation Tool)', 'quick-translate-pot-po-mo' ); ?>
				</button>
			</p>
		</form>

		<hr>

		<h2><?php esc_html_e( '3. Edit PO file & Generate MO file', 'quick-translate-pot-po-mo' ); ?></h2>
		<?php
		$text = __( 'Changes in the editor are saved to the PO file and the MO file is generated simultaneously only when you click the "Save Changes and Generate MO" button. The MO file is a binary file that WordPress uses to actually display translations.', 'quick-translate-pot-po-mo' );
		echo '<p>' . esc_html( $text ) . '</p>';
		?>
		<p>
			<select name="plugin_select" id="mmpt-select-plugin" class="regular-text">
				<option value="">-- <?php esc_html_e( 'Select a Plugin', 'quick-translate-pot-po-mo' ); ?> --</option>
				<?php quick_translate_plugin_select_options(); ?>
			</select>
			<button id="mmpt-load-po" class="button button-primary"><?php esc_html_e( 'Load PO', 'quick-translate-pot-po-mo' ); ?></button>
			<button type="button" id="mmpt-delete-mo-btn" class="button button-secondary" style="margin-left: 10px;">
				<?php esc_html_e( 'Delete MO', 'quick-translate-pot-po-mo' ); ?>
			</button>
			<button type="button" class="button button-secondary" id="mmpt-download-mo-btn">
				<?php esc_html_e( 'Download MO', 'quick-translate-pot-po-mo' ); ?>
			</button>
		</p>
		<div id="mmpt-po-editor" style="display:none; margin-top:20px;">
			<form id="mmpt-save-po-form">
				<?php wp_nonce_field( 'quick_translate_action' ); ?>
				<input type="hidden" name="plugin_slug" id="mmpt-plugin-slug" value="">
				<div id="mmpt-po-table-wrap"></div>
				<p style="display: flex; gap: 10px;">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Save Changes and Generate MO', 'quick-translate-pot-po-mo' ); ?>
					</button>
				</p>
			</form>
		</div>
		<div id="mmpt-modal" class="mmpt-modal" style="display:none;">
			<div class="mmpt-modal-content">
				<span class="mmpt-close-button">&times;</span>
				<p id="mmpt-modal-message"></p>
				<div id="mmpt-modal-actions" style="display:none; text-align:right; margin-top:10px;">
					<button id="mmpt-modal-confirm" class="button button-primary">
						<?php esc_html_e( 'Yes', 'quick-translate-pot-po-mo' ); ?>
					</button>
					<button id="mmpt-modal-cancel" class="button">
						<?php esc_html_e( 'No', 'quick-translate-pot-po-mo' ); ?>
					</button>
				</div>
				<div id="mmpt-modal-close-actions" style="display:none; text-align:right; margin-top:10px;">
					<button id="mmpt-modal-close-btn" class="button">
						<?php esc_html_e( 'Close', 'quick-translate-pot-po-mo' ); ?>
					</button>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Checks if a plugin has internationalization functions.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_check_i18n_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$has_i18n = false;
	$rii      = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $info['path'] ) );
	foreach ( $rii as $file ) {

		if ( ! $file->isFile() ) {
			continue;
		}

		$ext = pathinfo( $file->getFilename(), PATHINFO_EXTENSION );
		if ( ! in_array( $ext, array( 'php', 'js', 'html', 'twig' ), true ) ) {
			continue;
		}

		$content = my_read_file_contents( $file->getPathname() );
		if ( false === $content || is_wp_error( $content ) ) {
			continue;
		}

		if ( preg_match( '/\b(?:__|_e|_x|_n|_nx|_ex|_n_noop|_nx_noop|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x)\s*\(\s*(\'|")((?:[^\1\\\\]|\\\\.)*?)\1/', $content ) ) {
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
 *
 * @return void
 */
function mmpt_check_pot_file_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$pot_file = $info['path'] . '/languages/' . $info['text_domain'] . '.pot';

	wp_send_json_success( my_file_exists( $pot_file ) );
}

/**
 * Checks if a PO file exists for a given plugin.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_check_po_file_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$locale  = get_locale();
	$po_file = $info['path'] . '/languages/' . $info['text_domain'] . '-' . $locale . '.po';
	wp_send_json_success( my_file_exists( $po_file ) );
}

/**
 * Checks if a MO file exists for a given plugin.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_check_mo_file_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$locale  = get_locale();
	$mo_file = $info['path'] . '/languages/' . $info['text_domain'] . '-' . $locale . '.mo';
	wp_send_json_success( my_file_exists( $mo_file ) );
}

/**
 * Generates a POT file for a plugin.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_generate_pot_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$result = my_generate_pot_file( $plugin_slug, $info['text_domain'] );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( esc_html( $result->get_error_message() ) );

	} else {
		wp_send_json_success( array( 'message' => esc_html__( 'POT file has been generated.', 'quick-translate-pot-po-mo' ) ) );
	}
}

/**
 * Generates a PO file for a plugin.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_generate_po_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$pot_file = $info['path'] . '/languages/' . $info['text_domain'] . '.pot';
	if ( ! my_file_exists( $pot_file ) ) {
		wp_send_json_error( esc_html__( 'POT file not found. Please generate the POT file first.', 'quick-translate-pot-po-mo' ) );
	}

	$result = my_generate_po_file( $plugin_slug, $info['text_domain'] );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( esc_html( $result->get_error_message() ) );

	} elseif ( 2 === $result ) {
		wp_send_json_success( array( 'message' => esc_html__( 'PO file has been updated.', 'quick-translate-pot-po-mo' ) ) );

	} else {
		wp_send_json_success( array( 'message' => esc_html__( 'PO file has been generated.', 'quick-translate-pot-po-mo' ) ) );
	}
}

/**
 * Loads the PO file and renders the editor table.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_load_po_callback() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( esc_html__( 'You do not have permission. Please log in as an administrator.', 'quick-translate-pot-po-mo' ) );
	}

	if ( ! check_ajax_referer( 'quick_translate_nonce', '_ajax_nonce', false ) ) {
		wp_send_json_error( esc_html__( 'Nonce verification failed. Please reload the page and try again.', 'quick-translate-pot-po-mo' ) );
	}

	$plugin_slug = isset( $_POST['plugin_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin_slug'] ) ) : '';
	if ( ! $plugin_slug ) {
		wp_send_json_error( esc_html__( 'No plugin specified.', 'quick-translate-pot-po-mo' ) );
	}

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$plugin_path = $info['path'];
	$text_domain = $info['text_domain'];
	$locale      = get_locale();
	$lang_code   = substr( $locale, 0, 2 );

	$po_file = $plugin_path . '/languages/' . $text_domain . '-' . $locale . '.po';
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

	$plural_forms_string = my_get_plural_forms( $lang_code );
	$num_plurals         = 2;
	if ( preg_match( '/nplurals=(\d+);/', $plural_forms_string, $matches ) ) {
		$num_plurals = (int) $matches[1];
	}

	ob_start();
	?>
	<table class="widefat fixed" style="table-layout:fixed;">
		<thead>
			<tr class="mmpt-table-title">
					<th><?php esc_html_e( 'msgid (Source String)', 'quick-translate-pot-po-mo' ); ?></th>
					<th><?php esc_html_e( 'msgstr (Translation)', 'quick-translate-pot-po-mo' ); ?></th>
			</tr>
			<tr><td colspan="2" style="height: 1px; background: transparent; border:none;"></td></tr>
		</thead>
		<tbody class="mmpt-table-body-block">
			<?php
			foreach ( $entries as $i => $e ) :
				if ( ! isset( $e['msgid'] ) || '' === $e['msgid'] ) {
					continue;
				}
				$is_plural = isset( $e['msgid_plural'] ) && ! empty( $e['msgid_plural'] );
				?>
				<tr data-index="<?php echo esc_attr( $i ); ?>">
					<td>
						<textarea rows="1" class="mmpt-textarea" readonly><?php echo esc_textarea( $e['msgid'] ); ?></textarea>
						<input type="hidden" name="msgid[<?php echo esc_attr( $i ); ?>]" value="<?php echo esc_attr( $e['msgid'] ); ?>">

						<?php if ( $is_plural ) : ?>
							<textarea rows="1" class="mmpt-textarea" readonly><?php echo esc_textarea( $e['msgid_plural'] ); ?></textarea>
							<input type="hidden" name="msgid_plural[<?php echo esc_attr( $i ); ?>]" value="<?php echo esc_attr( $e['msgid_plural'] ); ?>">
						<?php endif; ?>
					</td>
					<td>
						<?php
						if ( $is_plural ) :
							$msgstrs = is_array( $e['msgstr'] ) ? $e['msgstr'] : array( '' );
							foreach ( $msgstrs as $j => $msgstr_plural ) :
								$is_unused = $j >= $num_plurals;
								$class     = $is_unused ? ' mmpt-disabled-plural-field' : '';
								$title     = $is_unused
									? sprintf(
										// translators: %d: Number of plural forms used in the current language.
										esc_attr__(
											'This plural form is not used by your current language settings (nplurals: %d).',
											'quick-translate-pot-po-mo'
										),
										$num_plurals
									) : '';
								?>
								<textarea name="msgstr_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $j ); ?>"
								rows="1"
								class="widefat mmpt-textarea<?php echo $class ? ' ' . esc_attr( $class ) : ''; ?>"
								title="<?php echo esc_attr( $title ); ?>"><?php echo esc_textarea( $msgstr_plural ); ?></textarea>
								<?php
							endforeach;
						else :
							$msgstr_single = isset( $e['msgstr'] ) && is_string( $e['msgstr'] ) ? $e['msgstr'] : '';
							?>
							<textarea name="msgstr_<?php echo esc_attr( $i ); ?>" rows="1" class="mmpt-textarea"><?php echo esc_textarea( $msgstr_single ); ?></textarea>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
		<tr><td colspan="2" style="height: 1px; background: transparent; border:none;"></td></tr>
	</table>
	<?php
	$html = ob_get_clean();

	wp_send_json_success( array( 'html' => $html ) );
}

/**
 * Saves the edited PO file and generates an MO file.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_save_po_callback() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( esc_html__( 'You do not have permission. Please log in as an administrator.', 'quick-translate-pot-po-mo' ) );
	}

	if ( ! check_ajax_referer( 'quick_translate_nonce', '_ajax_nonce', false ) ) {
		wp_send_json_error( esc_html__( 'Nonce verification failed. Please reload the page and try again.', 'quick-translate-pot-po-mo' ) );
	}

	$plugin_slug = isset( $_POST['plugin_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin_slug'] ) ) : '';
	if ( ! $plugin_slug ) {
		wp_send_json_error( esc_html__( 'No plugin specified.', 'quick-translate-pot-po-mo' ) );
	}

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$plugin_path = $info['path'];
	$text_domain = $info['text_domain'];
	$locale      = get_locale();
	$pot_file    = $plugin_path . '/languages/' . $text_domain . '.pot';
	$po_file     = $plugin_path . '/languages/' . $text_domain . '-' . $locale . '.po';
	$mo_file     = $plugin_path . '/languages/' . $text_domain . '-' . $locale . '.mo';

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

	$existing_entries_by_key = array();
	foreach ( $entries as $entry ) {
		if ( isset( $entry['msgid'] ) ) {
			$msgid_plural = isset( $entry['msgid_plural'] ) ? $entry['msgid_plural'] : null;

			$key                             = $msgid_plural ? $entry['msgid'] . '::PLURAL::' . $msgid_plural : $entry['msgid'];
			$existing_entries_by_key[ $key ] = $entry;
		}
	}

	$new_entries = array();

	$msgids_raw        = filter_input( INPUT_POST, 'msgid', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
	$msgid_plurals_raw = filter_input( INPUT_POST, 'msgid_plural', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );

	if ( ! is_array( $msgids_raw ) ) {
		$msgids_raw = array();
	}

	if ( ! is_array( $msgid_plurals_raw ) ) {
		$msgid_plurals_raw = array();
	}

	foreach ( $msgids_raw as $i => $msgid_val ) {
		$msgid        = wp_unslash( $msgid_val );
		$msgid_plural = isset( $msgid_plurals_raw[ $i ] ) ? wp_unslash( $msgid_plurals_raw[ $i ] ) : '';
		$is_plural    = ! empty( $msgid_plural );

		if ( ! empty( $msgid ) ) {
			$key = $is_plural ? $msgid . '::PLURAL::' . $msgid_plural : $msgid;

			if ( isset( $existing_entries_by_key[ $key ] ) ) {
				$entry = $existing_entries_by_key[ $key ];

				if ( $is_plural ) {
					$new_msgstr_array = array();

					$j = 0;
					while ( isset( $_POST[ "msgstr_{$i}_{$j}" ] ) ) {
						$raw_translation        = wp_unslash( $_POST[ "msgstr_{$i}_{$j}" ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized later
						$new_msgstr_array[ $j ] = wp_kses_post( $raw_translation );
						++$j;
					}
					$entry['msgstr']       = $new_msgstr_array;
					$entry['msgid_plural'] = $msgid_plural;

				} else {
					$raw_translation       = isset( $_POST[ "msgstr_{$i}" ] ) ? wp_unslash( $_POST[ "msgstr_{$i}" ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized later
					$entry['msgstr']       = wp_kses_post( $raw_translation );
					$entry['msgid_plural'] = null;
				}

				$new_entries[] = $entry;

			} else {
				$new_entry = array(
					'msgid'   => $msgid,
					'msgctxt' => null,
				);

				if ( $is_plural ) {
					$new_msgstr_array = array();

					$j = 0;
					while ( isset( $_POST[ "msgstr_{$i}_{$j}" ] ) ) {
						$raw_translation        = wp_unslash( $_POST[ "msgstr_{$i}_{$j}" ] );  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized later
						$new_msgstr_array[ $j ] = wp_kses_post( $raw_translation );
						++$j;
					}
					$new_entry['msgid_plural'] = $msgid_plural;
					$new_entry['msgstr']       = $new_msgstr_array;

				} else {
					$raw_translation     = isset( $_POST[ "msgstr_{$i}" ] ) ? wp_unslash( $_POST[ "msgstr_{$i}" ] ) : '';  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized later
					$new_entry['msgstr'] = wp_kses_post( $raw_translation );
				}

				$new_entries[] = $new_entry;
			}
		}
	}

	$res = my_save_po_file( $po_file, $new_entries, $pot_file, $plugin_slug );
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
 *
 * @return void
 */
function mmpt_delete_mo_file_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_send_json_error( esc_html( $info->get_error_message() ) );
	}

	$plugin_path   = $info['path'];
	$text_domain   = $info['text_domain'];
	$locale        = get_locale();
	$mo_file       = $plugin_path . '/languages/' . $text_domain . '-' . $locale . '.mo';
	$delete_result = my_delete_file( $mo_file );
	if ( is_wp_error( $delete_result ) ) {
		wp_send_json_error( esc_html( $delete_result->get_error_message() ) );

	} elseif ( $delete_result ) {
		wp_send_json_success( array( 'message' => esc_html__( 'MO file has been successfully deleted.', 'quick-translate-pot-po-mo' ) ) );

	} else {
		wp_send_json_error( esc_html__( 'MO file not found. Nothing to delete.', 'quick-translate-pot-po-mo' ) );
	}
}

/**
 * Initiates the download of a POT file.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_download_pot_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_die( esc_html( $info->get_error_message() ) );
	}

	$pot_file      = $info['path'] . '/languages/' . $info['text_domain'] . '.pot';
	$file_contents = my_read_file_contents( $pot_file );
	if ( is_wp_error( $file_contents ) ) {
		wp_die( esc_html( $file_contents->get_error_message() ) );
	}

	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename="' . basename( $pot_file ) . '"' );
	header( 'Content-Length: ' . strlen( $file_contents ) );
	echo $file_contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}

/**
 * Initiates the download of a PO file.
 *
 * @since 1.0.0
 *
 * @return void
 */
function mmpt_download_po_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_die( esc_html( $info->get_error_message() ) );
	}

	$locale        = get_locale();
	$po_file       = $info['path'] . '/languages/' . $info['text_domain'] . '-' . $locale . '.po';
	$file_contents = my_read_file_contents( $po_file );
	if ( is_wp_error( $file_contents ) ) {
		wp_die( esc_html( $file_contents->get_error_message() ) );
	}

	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename="' . basename( $po_file ) . '"' );
	header( 'Content-Length: ' . strlen( $file_contents ) );
	echo $file_contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}

/**
 * Initiates the download of a MO file.
 *
 * @since 1.1.0
 *
 * @return void
 */
function mmpt_download_mo_callback() {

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

	$info = my_get_plugin_info( $plugin_slug );
	if ( is_wp_error( $info ) ) {
		wp_die( esc_html( $info->get_error_message() ) );
	}

	$locale        = get_locale();
	$mo_file       = $info['path'] . '/languages/' . $info['text_domain'] . '-' . $locale . '.mo';
	$file_contents = my_read_file_contents( $mo_file );
	if ( is_wp_error( $file_contents ) ) {
		wp_die( esc_html( $file_contents->get_error_message() ) );
	}

	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename="' . basename( $mo_file ) . '"' );
	header( 'Content-Length: ' . strlen( $file_contents ) );
	echo $file_contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}

/**
 * Initializes the WordPress Filesystem API.
 *
 * @since 1.0.0
 *
 * @return bool|WP_Error
 */
function my_init_filesystem() {

	global $wp_filesystem;
	if ( empty( $wp_filesystem ) ) {
		if ( ! defined( 'FS_METHOD' ) ) {
			define( 'FS_METHOD', 'direct' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$creds = request_filesystem_credentials( site_url() . '/wp-admin/', '', false, false, null );
		if ( ! WP_Filesystem( $creds ) ) {
			return new WP_Error( 'fs_failed', esc_html__( 'WP_Filesystem could not be initialized. Please check your file permissions or credentials.', 'quick-translate-pot-po-mo' ) );
		}
	}

	return true;
}

/**
 * Checks if a file exists using WP_Filesystem.
 *
 * @since 1.0.0
 *
 * @param string $file_path The path to the file.
 * @return bool
 */
function my_file_exists( $file_path ) {

	$result = my_init_filesystem();
	if ( is_wp_error( $result ) ) {
		return false;
	}

	global $wp_filesystem;
	return $wp_filesystem->exists( $file_path );
}

/**
 * Reads the contents of a file using WP_Filesystem.
 *
 * @since 1.0.0
 *
 * @param string $file_path The path to the file.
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
 *
 * @param string $file_path The path to the file.
 * @param string $content The content to write.
 * @return bool|WP_Error
 */
function my_write_file_contents( $file_path, $content ) {

	$result = my_init_filesystem();
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	global $wp_filesystem;
	$success = $wp_filesystem->put_contents( $file_path, $content, FS_CHMOD_FILE );
	if ( ! $success ) {
		return new WP_Error( 'write_error', esc_html__( 'Failed to write file. Please check file permissions.', 'quick-translate-pot-po-mo' ) );
	}

	return true;
}

/**
 * Creates a directory using WP_Filesystem.
 *
 * @since 1.0.0
 *
 * @param string $dir_path The path to the directory.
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

	$success = $wp_filesystem->mkdir( $dir_path );
	if ( ! $success ) {
		return new WP_Error( 'dir_creation_failed', esc_html__( 'Failed to create the directory. Please check file permissions.', 'quick-translate-pot-po-mo' ) );
	}

	return true;
}

/**
 * Deletes a file using WP_Filesystem.
 *
 * @since 1.0.0
 *
 * @param string $file The path to the file to delete.
 * @return bool|WP_Error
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

	$success = $wp_filesystem->delete( $file );
	if ( ! $success ) {
		return new WP_Error( 'delete_error', esc_html__( 'Failed to delete file. Please check file permissions.', 'quick-translate-pot-po-mo' ) );
	}

	return true;
}

/**
 * Generates a POT file for a plugin.
 *
 * @since 1.0.0
 *
 * @param string $plugin_slug The slug of the plugin.
 * @param string $text_domain The text domain of the plugin.
 * @return bool|WP_Error
 */
function my_generate_pot_file( $plugin_slug, $text_domain ) {

	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugin_path   = WP_PLUGIN_DIR . '/' . $plugin_slug;
	$languages_dir = $plugin_path . '/languages';
	$pot_file      = $languages_dir . '/' . $text_domain . '.pot';

	if ( ! my_file_exists( $plugin_path ) ) {
		return new WP_Error( 'plugin_not_found', esc_html__( 'Plugin not found.', 'quick-translate-pot-po-mo' ) );
	}

	$dir_creation = my_create_dir( $languages_dir );
	if ( is_wp_error( $dir_creation ) ) {
		return $dir_creation;
	}

	$strings = array();

	$plugin_file = '';
	$plugins     = get_plugins();
	foreach ( $plugins as $file => $data ) {
		if ( explode( '/', $file )[0] === $plugin_slug ) {
			$plugin_file = $file;
			break;
		}
	}

	if ( $plugin_file && isset( $plugins[ $plugin_file ] ) ) {
		$plugin_data = $plugins[ $plugin_file ];

		$header_fields = array( 'Name', 'Description', 'Author' );
		foreach ( $header_fields as $field ) {
			if ( ! empty( $plugin_data[ $field ] ) ) {
				$msgid             = html_entity_decode( $plugin_data[ $field ], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$strings[ $msgid ] = array(
					'msgid'        => $msgid,
					'msgid_plural' => null,
				);
			}
		}
	}

	$rii = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $plugin_path ) );
	foreach ( $rii as $file ) {

		if ( ! $file->isFile() ) {
			continue;
		}

		$ext = pathinfo( $file->getFilename(), PATHINFO_EXTENSION );
		if ( ! in_array( $ext, array( 'php', 'js', 'html', 'twig' ), true ) ) {
			continue;
		}

		$content = my_read_file_contents( $file->getPathname() );
		if ( is_wp_error( $content ) ) {
			continue;
		}

		preg_match_all(
			'/\b(?:wp\.i18n\.)?_n(x|_noop|_nx_noop)?\s*\(\s*(\'|")((?:[^\2\\\\]|\\\\.)*?)\2\s*,\s*(\'|")((?:[^\4\\\\]|\\\\.)*?)\4/s',
			$content,
			$matches_plural,
			PREG_SET_ORDER
		);

		foreach ( $matches_plural as $m ) {
			$msgid        = stripcslashes( $m[3] );
			$msgid_plural = stripcslashes( $m[5] );

			$msgid        = html_entity_decode( $msgid, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$msgid_plural = html_entity_decode( $msgid_plural, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			$key             = $msgid . '::PLURAL::' . $msgid_plural;
			$strings[ $key ] = array(
				'msgid'        => $msgid,
				'msgid_plural' => $msgid_plural,
			);
		}

		preg_match_all(
			'/\b(?:wp\.i18n\.)?(?:__|_e|_x|_ex|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x)\s*\(\s*(\'|")((?:[^\1\\\\]|\\\\.)*?)\1/s',
			$content,
			$matches_single,
			PREG_SET_ORDER
		);

		foreach ( $matches_single as $m ) {
			$msgid = stripcslashes( $m[2] );
			$msgid = html_entity_decode( $msgid, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			if ( ! isset( $strings[ $msgid ] ) ) {
				$strings[ $msgid ] = array(
					'msgid'        => $msgid,
					'msgid_plural' => null,
				);
			}
		}
	}

	if ( empty( $strings ) ) {
		return new WP_Error( 'no_i18n_found', esc_html__( 'No internationalization functions (like __(), _e(), etc.) were found in the plugin. POT/PO files cannot be created.', 'quick-translate-pot-po-mo' ) );
	}

	$header_string  = 'msgid ""' . "\n" . 'msgstr ""' . "\n";
	$header_string .= '"Project-Id-Version: ' . addcslashes( $plugin_data['Name'], '"' ) . ' ' . addcslashes( $plugin_data['Version'], '"' ) . '\\n"' . "\n";
	$header_string .= '"Report-Msgid-Bugs-To: \\n"' . "\n";
	$header_string .= '"POT-Creation-Date: ' . gmdate( 'Y-m-d H:i:s+0000' ) . '\\n"' . "\n";
	$header_string .= '"PO-Revision-Date: \\n"' . "\n";
	$header_string .= '"Last-Translator: \\n"' . "\n";
	$header_string .= '"Language-Team: \\n"' . "\n";
	$header_string .= '"Language: \\n"' . "\n";
	$header_string .= '"MIME-Version: 1.0\\n"' . "\n";
	$header_string .= '"Content-Type: text/plain; charset=UTF-8\\n"' . "\n";
	$header_string .= '"Content-Transfer-Encoding: 8bit\\n"' . "\n";
	$header_string .= '"Plural-Forms: ' . my_get_plural_forms( 'en' ) . '\\n"' . "\n";
	$header_string .= '"X-Generator: Quick Translate POT/PO/MO\\n"' . "\n\n";

	$pot_content = $header_string;

	foreach ( $strings as $data ) {
		$msgid        = $data['msgid'];
		$msgid_plural = $data['msgid_plural'];

		$pot_content .= 'msgid "' . addcslashes( $msgid, '"' ) . "\"\n";

		if ( $msgid_plural ) {
			$pot_content .= 'msgid_plural "' . addcslashes( $msgid_plural, '"' ) . "\"\n";
			$pot_content .= "msgstr[0] \"\"\n";
			$pot_content .= "msgstr[1] \"\"\n\n";

		} else {
			$pot_content .= "msgstr \"\"\n\n";
		}
	}

	my_delete_file( $pot_file );

	$write_result = my_write_file_contents( $pot_file, $pot_content );
	if ( is_wp_error( $write_result ) ) {
		return $write_result;
	}

	return true;
}

/**
 * Generates or updates a PO file from a POT file.
 *
 * @since 1.0.0
 *
 * @param string $plugin_slug The slug of the plugin.
 * @param string $text_domain The text domain of the plugin.
 * @return bool|WP_Error
 */
function my_generate_po_file( $plugin_slug, $text_domain ) {

	$plugin_path   = WP_PLUGIN_DIR . '/' . $plugin_slug;
	$languages_dir = $plugin_path . '/languages';
	$pot_file      = $languages_dir . '/' . $text_domain . '.pot';
	$locale        = get_locale();
	$po_file       = $languages_dir . '/' . $text_domain . '-' . $locale . '.po';

	if ( ! my_file_exists( $pot_file ) ) {
		return new WP_Error( 'pot_not_found', esc_html__( 'POT file not found. Please generate it first.', 'quick-translate-pot-po-mo' ) );
	}

	$pot_entries = my_parse_po_file( $pot_file );
	if ( is_wp_error( $pot_entries ) ) {
		return $pot_entries;
	}
	/**
	$pot_content = file_get_contents( $pot_file );
	 */
	$pot_content = my_read_file_contents( $pot_file );
	if ( is_wp_error( $pot_content ) ) {
		wp_die( esc_html( $pot_content->get_error_message() ) );
	}

	$nplurals = 2;
	if ( preg_match( '/nplurals\s*=\s*(\d+);/', $pot_content, $m ) ) {
		$nplurals = (int) $m[1];
	}

	$po_entries = array();

	if ( my_file_exists( $po_file ) ) {
		$existing_po_entries = my_parse_po_file( $po_file );

		if ( is_wp_error( $existing_po_entries ) ) {
			return $existing_po_entries;
		}

		$existing_translations = array();
		foreach ( $existing_po_entries as $entry ) {
			if ( isset( $entry['msgid'] ) ) {
				$key = isset( $entry['msgid_plural'] )
					? $entry['msgid'] . '::PLURAL::' . $entry['msgid_plural']
					: $entry['msgid'];

				$existing_translations[ $key ] = $entry;
			}
		}

		foreach ( $pot_entries as $pot_entry ) {
			if ( isset( $pot_entry['msgid'] ) ) {
				$msgid        = $pot_entry['msgid'];
				$msgid_plural = isset( $pot_entry['msgid_plural'] ) ? $pot_entry['msgid_plural'] : null;
				$key          = $msgid_plural ? $msgid . '::PLURAL::' . $msgid_plural : $msgid;

				if ( isset( $existing_translations[ $key ] ) ) {
					$existing_entry = $existing_translations[ $key ];

					$pot_entry['msgid_plural'] = $msgid_plural;

					if ( isset( $existing_entry['msgstr'] ) ) {
						$pot_entry['msgstr'] = $existing_entry['msgstr'];
					}

					$po_entries[] = $pot_entry;

				} else {
					if ( $msgid_plural ) {
						$pot_entry['msgstr'] = array_fill( 0, $nplurals, '' );

					} else {
						$pot_entry['msgstr'] = '';
					}
					$po_entries[] = $pot_entry;
				}
			}
		}

		$is_update = true;

	} else {
		foreach ( $pot_entries as $entry ) {
			if ( isset( $entry['msgid_plural'] ) ) {
				$entry['msgstr'] = array_fill( 0, $nplurals, '' );

			} else {
				$entry['msgstr'] = '';
			}
			$po_entries[] = $entry;
		}

		$is_update = false;
	}

	$save_result = my_save_po_file( $po_file, $po_entries, $pot_file, $plugin_slug );
	if ( is_wp_error( $save_result ) ) {
		return $save_result;
	}

	return $is_update ? 2 : true;
}

/**
 * Parses a PO file into an array of entries.
 *
 * @since 1.0.0
 * @since 1.1.1 Add HTML entity decoding for msgid/msgstr.
 *
 * @param string $po_file The path to the PO file.
 * @return array|WP_Error|false
 */
function my_parse_po_file( $po_file ) {

	if ( ! my_file_exists( $po_file ) ) {
		return false;
	}

	$content = my_read_file_contents( $po_file );
	if ( is_wp_error( $content ) ) {
		return $content;
	}

	$lines = preg_split( "/\r\n|\n|\r/", $content );

	$entries     = array();
	$entry       = array();
	$state       = null;
	$current_key = null;

	foreach ( $lines as $line ) {

		$line = trim( $line );
		if ( '' === $line ) {

			if ( ! empty( $entry ) && isset( $entry['msgid'] ) ) {

				if ( isset( $entry['msgid'] ) ) {
					$entry['msgid'] = html_entity_decode( $entry['msgid'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				}

				if ( isset( $entry['msgid_plural'] ) ) {
					$entry['msgid_plural'] = html_entity_decode( $entry['msgid_plural'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				}

				if ( isset( $entry['msgstr'] ) && is_array( $entry['msgstr'] ) ) {
					foreach ( $entry['msgstr'] as $i => $str ) {
						$entry['msgstr'][ $i ] = html_entity_decode( $str, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					}
				} elseif ( isset( $entry['msgstr'] ) ) {
					$entry['msgstr'] = html_entity_decode( $entry['msgstr'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				}

				$entries[] = $entry;
			}

			$entry       = array();
			$state       = null;
			$current_key = null;
			continue;
		}

		if ( '#' === $line[0] ) {
			continue;
		}

		if ( preg_match( '/^msgid\s+"(.*)"$/', $line, $matches ) ) {
			$entry['msgid'] = stripcslashes( $matches[1] );
			$current_key    = 'msgid';
			$state          = 'msgid';
			continue;

		} elseif ( preg_match( '/^msgid_plural\s+"(.*)"$/', $line, $matches ) ) {
			$entry['msgid_plural'] = stripcslashes( $matches[1] );
			$current_key           = 'msgid_plural';
			$state                 = 'msgid_plural';
			continue;

		} elseif ( preg_match( '/^msgstr\[(\d+)\]\s+"(.*)"$/', $line, $matches ) ) {
			$index = (int) $matches[1];

			if ( ! isset( $entry['msgstr'] ) || ! is_array( $entry['msgstr'] ) ) {
				$entry['msgstr'] = array();
			}
			$entry['msgstr'][ $index ] = stripcslashes( $matches[2] );
			$current_key               = "msgstr_{$index}";
			$state                     = 'msgstr';
			continue;

		} elseif ( preg_match( '/^msgstr\s+"(.*)"$/', $line, $matches ) ) {
			$entry['msgstr'] = stripcslashes( $matches[1] );
			$current_key     = 'msgstr';
			$state           = 'msgstr';
			continue;

		} elseif ( preg_match( '/^msgctxt\s+"(.*)"$/', $line, $matches ) ) {
			$entry['msgctxt'] = stripcslashes( $matches[1] );
			$current_key      = 'msgctxt';
			continue;
		}

		if ( $current_key && preg_match( '/^"(.*)"$/', $line, $m ) ) {
			$content_to_add = stripcslashes( $m[1] );

			if ( 'msgstr' === $state && is_array( $entry['msgstr'] ) ) {
				$index = (int) substr( $current_key, strrpos( $current_key, '_' ) + 1 );

				$entry['msgstr'][ $index ] .= $content_to_add;

			} elseif ( 'msgid_plural' === $state ) {
				$entry['msgid_plural'] .= $content_to_add;

			} else {
				$entry[ $current_key ] .= $content_to_add;
			}
			continue;
		}
	}

	if ( ! empty( $entry ) && isset( $entry['msgid'] ) ) {

		if ( isset( $entry['msgid'] ) ) {
			$entry['msgid'] = html_entity_decode( $entry['msgid'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		if ( isset( $entry['msgid_plural'] ) ) {
			$entry['msgid_plural'] = html_entity_decode( $entry['msgid_plural'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		if ( isset( $entry['msgstr'] ) && is_array( $entry['msgstr'] ) ) {
			foreach ( $entry['msgstr'] as $i => $str ) {
				$entry['msgstr'][ $i ] = html_entity_decode( $str, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
		} elseif ( isset( $entry['msgstr'] ) ) {
			$entry['msgstr'] = html_entity_decode( $entry['msgstr'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		$entries[] = $entry;
	}

	return $entries;
}

/**
 * Saves an array of entries to a PO file.
 *
 * @since 1.0.0
 *
 * @param string $po_file The path to the PO file.
 * @param array  $entries The array of translation entries.
 * @param string $pot_file The path to the POT file.
 * @param string $plugin_slug The slug of the plugin.
 * @return bool|WP_Error
 */
function my_save_po_file( $po_file, $entries, $pot_file, $plugin_slug ) {

	$locale       = get_locale();
	$plural_forms = my_get_plural_forms( substr( $locale, 0, 2 ) );

	$plugins     = get_plugins();
	$plugin_file = '';
	$plugin_data = array(
		'Name'    => 'Unknown',
		'Version' => '',
	);

	if ( $plugin_slug ) {
		foreach ( $plugins as $file => $data ) {

			if ( strpos( $file, $plugin_slug . '/' ) === 0 ) {
				$plugin_file = $file;
				break;
			}
		}

		if ( $plugin_file && isset( $plugins[ $plugin_file ] ) ) {
			$plugin_data = $plugins[ $plugin_file ];
		}
	}

	$header_string = 'msgid ""' . "\n" . 'msgstr ""' . "\n";

	$plugin_name_decoded    = html_entity_decode( $plugin_data['Name'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$plugin_version_decoded = html_entity_decode( $plugin_data['Version'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	$header_string .= '"Project-Id-Version: ' . addcslashes( $plugin_name_decoded, '"' ) . ' ' . addcslashes( $plugin_version_decoded, '"' ) . '\\n"' . "\n";
	$header_string .= '"Report-Msgid-Bugs-To: \\n"' . "\n";

	if ( file_exists( $pot_file ) ) {
		$header_string .= '"POT-Creation-Date: ' . gmdate( 'Y-m-d H:i:s+0000', filemtime( $pot_file ) ) . '\\n"' . "\n";

	} else {
		$header_string .= '"POT-Creation-Date: NOT FOUND\\n"' . "\n";
	}

	$header_string .= '"PO-Revision-Date: ' . gmdate( 'Y-m-d H:i:s+0000' ) . '\\n"' . "\n";

	$current_user    = wp_get_current_user();
	$translator_name = addcslashes( $current_user->display_name, '"' );

	$header_string .= '"Last-Translator: ' . $translator_name . ' <' . $current_user->user_email . '>\n"' . "\n";
	$header_string .= '"Language-Team: \\n"' . "\n";
	$header_string .= '"Language: ' . str_replace( '_', '-', $locale ) . '\\n"' . "\n";
	$header_string .= '"MIME-Version: 1.0\\n"' . "\n";
	$header_string .= '"Content-Type: text/plain; charset=UTF-8\\n"' . "\n";
	$header_string .= '"Content-Transfer-Encoding: 8bit\\n"' . "\n";
	$header_string .= '"Plural-Forms: ' . $plural_forms . '\\n"' . "\n";
	$header_string .= '"X-Generator: Quick Translate POT/PO/MO\\n"' . "\n\n";

	$content = $header_string;

	foreach ( $entries as $entry ) {
		if ( ! isset( $entry['msgid'] ) || '' === $entry['msgid'] ) {
			continue;
		}

		$content .= 'msgid "' . addcslashes( $entry['msgid'], '"' ) . "\"\n";

		if ( isset( $entry['msgid_plural'] ) && is_string( $entry['msgid_plural'] ) ) {
			$content .= 'msgid_plural "' . addcslashes( $entry['msgid_plural'], '"' ) . "\"\n";

			if ( isset( $entry['msgstr'] ) && is_array( $entry['msgstr'] ) ) {
				foreach ( $entry['msgstr'] as $index => $msgstr_plural ) {
					$content .= 'msgstr[' . $index . '] "' . addcslashes( $msgstr_plural, '"' ) . "\"\n";
				}
			} else {
				$content .= "msgstr[0] \"\"\n";
				$content .= "msgstr[1] \"\"\n";
			}
		} elseif ( isset( $entry['msgstr'] ) && is_string( $entry['msgstr'] ) ) {
			$content .= 'msgstr "' . addcslashes( $entry['msgstr'], '"' ) . "\"\n";

		} else {
			$content .= "msgstr \"\"\n";
		}
		$content .= "\n";
	}

	my_delete_file( $po_file );

	$write_result = my_write_file_contents( $po_file, $content );
	if ( is_wp_error( $write_result ) ) {
		return $write_result;
	}

	return true;
}

/**
 * Generates an MO file from a PO file.
 *
 * @since 1.0.0
 *
 * @param string $po_file The path to the PO file.
 * @param string $mo_file The path for the MO file.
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

	$mo   = '';
	$ids  = array();
	$strs = array();

	foreach ( $entries as $entry ) {
		if ( ! isset( $entry['msgid'] ) ) {
			continue;
		}

		$msgid = $entry['msgid'];

		if ( isset( $entry['msgid_plural'] ) && is_string( $entry['msgid_plural'] ) && '' !== $entry['msgid_plural'] ) {
			$ids[] = $msgid . "\0" . $entry['msgid_plural'];

		} else {
			$ids[] = $msgid;
		}

		if ( '' === $msgid ) {
			$strs[] = isset( $entry['msgstr'] ) && is_string( $entry['msgstr'] ) ? $entry['msgstr'] : '';
			continue;
		}

		if ( isset( $entry['msgid_plural'] ) && is_string( $entry['msgid_plural'] ) && '' !== $entry['msgid_plural'] ) {

			if ( isset( $entry['msgstr'] ) && is_array( $entry['msgstr'] ) ) {
				$strs[] = implode( "\0", $entry['msgstr'] );

			} else {
				$strs[] = '';
			}
		} else {
			$strs[] = isset( $entry['msgstr'] ) && is_string( $entry['msgstr'] ) ? $entry['msgstr'] : $msgid;
		}
	}

	$id_count = count( $ids );
	$offsets  = 7 * 4 + $id_count * 8 * 2;

	$id_table  = '';
	$str_table = '';

	$id_offsets  = array();
	$str_offsets = array();

	foreach ( $ids as $id ) {
		$id_offsets[] = strlen( $id_table );
		$id_table    .= $id . "\0";
	}

	foreach ( $strs as $str ) {
		$str_offsets[] = strlen( $str_table );
		$str_table    .= $str . "\0";
	}

	$mo  = pack( 'I', 0x950412de );
	$mo .= pack( 'I', 0 );
	$mo .= pack( 'I', $id_count );
	$mo .= pack( 'I', 7 * 4 );
	$mo .= pack( 'I', 7 * 4 + $id_count * 8 );
	$mo .= pack( 'I', 0 );
	$mo .= pack( 'I', 0 );

	foreach ( $id_offsets as $index => $offset ) {
		$mo .= pack( 'I', strlen( $ids[ $index ] ) );
		$mo .= pack( 'I', $offset + $offsets );
	}

	foreach ( $str_offsets as $index => $offset ) {
		$mo .= pack( 'I', strlen( $strs[ $index ] ) );
		$mo .= pack( 'I', $offset + $offsets + strlen( $id_table ) );
	}

	$mo .= $id_table;
	$mo .= $str_table;

	my_delete_file( $mo_file );

	$write_result = my_write_file_contents( $mo_file, $mo );
	if ( is_wp_error( $write_result ) ) {
		return $write_result;
	}

	return true;
}

/**
 * Determines the plural form rule.
 *
 * @param string $lang_code The language code (e.g., 'ja', 'en').
 * @return string The Plural-Forms string for the PO file header.
 */
function my_get_plural_forms( $lang_code ) {

	$plural_forms_map = array(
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

	return isset( $plural_forms_map[ $lang_code ] ) ? $plural_forms_map[ $lang_code ] : 'nplurals=2; plural=(n != 1);';
}

require_once plugin_dir_path( __FILE__ ) . 'po-auto-fill-helper.php';

register_uninstall_hook( __FILE__, 'po_auto_full_helper_uninstall' );
/**
 * Uninstall handler for the Auto Translator plugin.
 *
 * Deletes plugin-related options from the database.
 *
 * @return void
 */
function po_auto_full_helper_uninstall() {

	delete_option( 'auto_translator_api_service' );
	delete_option( 'auto_translator_google_key' );
	delete_option( 'auto_translator_deepl_key' );
}