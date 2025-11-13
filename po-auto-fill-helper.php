<?php
/**
 * PO Auto Fill (Auto Translation Tool)
 *
 * This file functions as the "PO_Auto_Fill_Helper" translation tool.
 * It is launched from the main plugin via a link button,
 * automatically translates untranslated strings in PO files
 * using the Google or DeepL API,
 * handles AJAX requests, and saves the translated results back into the PO file.
 *
 * @package PO_Auto_Fill_Helper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * (Hidden) Admin Page Registration
 */
function auto_translator_register_hidden_page() {

	add_submenu_page(
		null,
		__( 'Auto Translator Tool', 'quick-translate-pot-po-mo' ),
		__( 'Auto Translator', 'quick-translate-pot-po-mo' ),
		'manage_options',
		'auto-translator',
		'auto_translator_settings_page'
	);
}
add_action( 'admin_menu', 'auto_translator_register_hidden_page' );

/**
 * Initializes default settings if they don't exist.
 */
function auto_translator_settings_init() {

	if ( false === get_option( 'auto_translator_api_service' ) ) {
		add_option( 'auto_translator_api_service', 'google' );
	}
}
add_action( 'admin_init', 'auto_translator_settings_init' );

/**
 * Initialize WordPress Filesystem for file read/write operations.
 */
function auto_translator_init_filesystem() {
	global $wp_filesystem;
	if ( ! $wp_filesystem || ! is_a( $wp_filesystem, 'WP_Filesystem_Base' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
	}
}

/**
 * Displays the main settings page.
 */
function auto_translator_settings_page() {

	$current_api = get_option( 'auto_translator_api_service', 'google' );
	$google_key  = get_option( 'auto_translator_google_key', '' );
	$deepl_key   = get_option( 'auto_translator_deepl_key', '' );
	$locale      = get_locale();

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'PO Auto Fill (Auto Translation Tool)', 'quick-translate-pot-po-mo' ); ?></h1>
		<h3><?php esc_html_e( 'This tool automatically translates untranslated strings in PO files using the Google or DeepL API.', 'quick-translate-pot-po-mo' ); ?></h3>
		<p><?php esc_html_e( '* To use this feature, you need to register for the Google API or DeepL API and obtain an API key.', 'quick-translate-pot-po-mo' ); ?></p>

		<form id="auto-translator-form">
			<?php wp_nonce_field( 'auto_translator_nonce_action', 'auto_translator_nonce' ); ?>

			<table class="form-table">
				<tr>
					<th scope="row"><label for="plugin_select"><?php esc_html_e( 'Target Plugin:', 'quick-translate-pot-po-mo' ); ?></label></th>
					<td>
						<select name="plugin_select" id="plugin_select" class="regular-text">
							<option value="">-- <?php esc_html_e( 'Select a Plugin', 'quick-translate-pot-po-mo' ); ?> --</option>
							<?php
							if ( function_exists( 'get_plugins' ) ) {
								$installed_plugins = get_plugins();
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin_basename is safe, plugin name is escaped.
								foreach ( $installed_plugins as $path => $plugin ) {
									echo '<option value="' . esc_attr( $path ) . '">' . esc_html( $plugin['Name'] ) . '</option>';
								}
							}
							?>
						</select>
						<p class="description">
							<?php
							// translators: %s: The locale code (e.g. ja_JP).
							$message = __( 'The PO file corresponding to the <strong><code>%s</code></strong> locale will be used.', 'quick-translate-pot-po-mo' );
							printf( wp_kses_post( $message ), esc_html( $locale ) );
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Select Translation API:', 'quick-translate-pot-po-mo' ); ?></th>
					<td>
						<fieldset>
							<label>
								<input type="radio" name="api_service" value="google" <?php checked( $current_api, 'google' ); ?>>
								Google Translation API
							</label><br>
							<label>
								<input type="radio" name="api_service" value="deepl" <?php checked( $current_api, 'deepl' ); ?>>
								DeepL API
							</label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="google_key"><?php esc_html_e( 'Google API Key:', 'quick-translate-pot-po-mo' ); ?></label></th>
					<td>
						<input type="password" id="google_key" name="google_key" class="regular-text" value="<?php echo esc_attr( $google_key ); ?>">
						<input type="button" class="button button-secondary save-key-button" data-api="google" value="<?php esc_attr_e( 'Save Key', 'quick-translate-pot-po-mo' ); ?>" data-extra="<?php echo esc_attr( $google_key ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="deepl_key"><?php esc_html_e( 'DeepL API Key:', 'quick-translate-pot-po-mo' ); ?></label></th>
					<td>
						<input type="password" id="deepl_key" name="deepl_key" class="regular-text" value="<?php echo esc_attr( $deepl_key ); ?>">
						<input type="button" class="button button-secondary save-key-button" data-api="deepl" value="<?php esc_attr_e( 'Save Key', 'quick-translate-pot-po-mo' ); ?>" data-extra="<?php echo esc_attr( $deepl_key ); ?>">
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="button" id="preview-button" class="button button-primary"><?php esc_html_e( 'Translation Preview', 'quick-translate-pot-po-mo' ); ?></button>
				<button type="button" id="save-button" class="button button-large button-primary" disabled><?php esc_html_e( 'Save', 'quick-translate-pot-po-mo' ); ?></button>
				<button type="button" id="return-button" class="button button-primary button-small"
					onclick="location.href='<?php echo esc_url( admin_url( 'tools.php?page=quick-translate-tools' ) ); ?>'">
					<?php esc_html_e( 'Back to "Quick Translate POT/PO/MO"', 'quick-translate-pot-po-mo' ); ?>
				</button>
			</p>
		</form>

		<hr>

		<h2><?php esc_html_e( 'Translation Preview', 'quick-translate-pot-po-mo' ); ?></h2>
		<div id="translation-preview-area" style="margin-top: 20px;">
			<p><?php esc_html_e( 'Press the Preview button to translate untranslated strings and display the results.', 'quick-translate-pot-po-mo' ); ?></p>
		</div>
	</div>
	<?php
}

/**
 * AJAX handler for saving API keys.
 */
function auto_translator_ajax_save_key() {

	check_ajax_referer( 'auto_translator_nonce_action', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'quick-translate-pot-po-mo' ) ) );
	}

	$api = isset( $_POST['api'] ) ? sanitize_text_field( wp_unslash( $_POST['api'] ) ) : '';
	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';

	if ( empty( $api ) || ( 'google' !== $api && 'deepl' !== $api ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid API service specified.', 'quick-translate-pot-po-mo' ) ) );
	}

	if ( empty( $key ) ) {
		wp_send_json_error( array( 'message' => __( 'API key cannot be empty.', 'quick-translate-pot-po-mo' ) ) );
	}

	$option_key = ( 'google' === $api ) ? 'auto_translator_google_key' : 'auto_translator_deepl_key';

	update_option( $option_key, $key );
	update_option( 'auto_translator_api_service', $api );

	wp_send_json_success( array( 'message' => __( 'API key saved.', 'quick-translate-pot-po-mo' ) ) );
}
add_action( 'wp_ajax_auto_translator_save_key', 'auto_translator_ajax_save_key' );

/**
 * AJAX handler for translation preview.
 */
function auto_translator_ajax_preview() {

	check_ajax_referer( 'auto_translator_nonce_action', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'quick-translate-pot-po-mo' ) ) );
	}

	$plugin_path = isset( $_POST['plugin_path'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin_path'] ) ) : '';
	$api_service = isset( $_POST['api_service'] ) ? sanitize_text_field( wp_unslash( $_POST['api_service'] ) ) : '';
	$api_key     = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

	$locale      = get_locale();
	$target_lang = substr( $locale, 0, 2 );

	if ( empty( $plugin_path ) || empty( $api_key ) || ( 'google' !== $api_service && 'deepl' !== $api_service ) ) {
		if ( empty( $plugin_path ) ) {
			wp_send_json_error( array( 'message' => __( 'Plugin is not selected.', 'quick-translate-pot-po-mo' ) ) );
		}
		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'API key is not entered.', 'quick-translate-pot-po-mo' ) ) );
		}
		if ( 'google' !== $api_service && 'deepl' !== $api_service ) {
			wp_send_json_error( array( 'message' => __( 'Invalid API service specified.', 'quick-translate-pot-po-mo' ) ) );
		}
	}

	$plugin_file_full = WP_PLUGIN_DIR . '/' . $plugin_path;
	$text_domain      = basename( dirname( $plugin_path ) );

	if ( function_exists( 'get_plugin_data' ) ) {

		if ( file_exists( $plugin_file_full ) && is_readable( $plugin_file_full ) ) {
			$maybe = get_plugin_data( $plugin_file_full, false, false );

			if ( is_array( $maybe ) && ! empty( $maybe['TextDomain'] ) ) {
				$text_domain = $maybe['TextDomain'];
			}
		} else {
			$maybe = array();
		}
	}

	$po_file = WP_PLUGIN_DIR . '/' . dirname( $plugin_path ) . '/languages/' . $text_domain . '-' . $locale . '.po';
	if ( ! file_exists( $po_file ) ) {
		$message = sprintf(
			// translators: %s: List of expected PO file paths.
			__( 'PO file not found. Expected paths: %s', 'quick-translate-pot-po-mo' ),
			esc_html( $po_file )
		);
		wp_send_json_error( array( 'message' => $message ) );
	}

	auto_translator_init_filesystem();
	global $wp_filesystem;
	if ( $wp_filesystem->exists( $po_file ) && $wp_filesystem->is_readable( $po_file ) ) {
		$po_content = $wp_filesystem->get_contents( $po_file );

		if ( false === $po_content || '' === $po_content ) {
			wp_send_json_error(
				array(
					'message' => __( 'Failed to read PO file.', 'quick-translate-pot-po-mo' ),
				)
			);
		}
	}

	preg_match_all(
		'/
		^msgid\s+((?:"(?:[^"\\\\]|\\\\.)*"\s*)+)\s* # 1: msgid block (Capture Group 1)
		(?:
			\nmsgid_plural\s+((?:"(?:[^"\\\\]|\\\\.)*"\s*)+) # 2: msgid_plural block (Capture Group 2, optional)
		)?
		\nmsgstr(?:\s*\[\d+\])?\s+""                         # Check for un-translated msgstr ("" or msgstr[0] "")
		/msx',
		$po_content,
		$matches,
		PREG_SET_ORDER
	);

	$untranslated_strings = array();

	foreach ( $matches as $match ) {

		$msgid_raw_block        = $match[1] ?? '';
		$msgid_plural_raw_block = $match[2] ?? '';

		$cleaned_msgid = '';
		if ( ! empty( $msgid_raw_block ) ) {
			preg_match_all( '/"((?:[^"\\\\]|\\\\.)*)"/', $msgid_raw_block, $segments );

			if ( ! empty( $segments[1] ) ) {
				foreach ( $segments[1] as $segment ) {
					$cleaned_msgid .= $segment;
				}
			}
			$cleaned_msgid = stripcslashes( $cleaned_msgid );
		}

		$cleaned_msgid_plural = '';
		if ( ! empty( $msgid_plural_raw_block ) ) {
			preg_match_all( '/"((?:[^"\\\\]|\\\\.)*)"/', $msgid_plural_raw_block, $segments_plural );

			if ( ! empty( $segments_plural[1] ) ) {
				foreach ( $segments_plural[1] as $segment ) {
					$cleaned_msgid_plural .= $segment;
				}
			}
			$cleaned_msgid_plural = stripcslashes( $cleaned_msgid_plural );
		}

		if ( '' !== $cleaned_msgid ) {
			$untranslated_strings[ $cleaned_msgid ] = '';
		}

		if ( '' !== $cleaned_msgid_plural ) {
			$untranslated_strings[ $cleaned_msgid_plural ] = '';
		}
	}
	$strings_to_translate = array_keys( $untranslated_strings );

	if ( empty( $strings_to_translate ) ) {
		wp_send_json_success(
			array(
				'message'         => __( 'No untranslated strings found.', 'quick-translate-pot-po-mo' ),
				'preview_html'    => '',
				'translated_data' => new stdClass(),
				'po_file_path'    => $po_file,
			)
		);
	}

	$translated_pairs = auto_translator_call_api( $api_service, $api_key, $strings_to_translate, $target_lang );
	if ( is_wp_error( $translated_pairs ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_send_json_error( array( 'message' => __( 'API communication error: ', 'quick-translate-pot-po-mo' ) . $translated_pairs->get_error_message() ) );
	}

	$preview_html  = '<table class="wp-list-table widefat fixed striped">';
	$preview_html .= '<thead><tr>';
	$preview_html .= '<th>' . esc_html__( 'msgid (Source String)', 'quick-translate-pot-po-mo' ) . '</th>';
	$preview_html .= '<th>' . esc_html__( 'msgstr (Translation)', 'quick-translate-pot-po-mo' ) . '</th>';
	$preview_html .= '</tr></thead><tbody>';

	foreach ( $translated_pairs as $original => $translation ) {
		$preview_html .= '<tr>';
		$preview_html .= '<td class="original-string" style="white-space: pre-wrap;">' . esc_html( str_replace( "\n", '\n', $original ) ) . '</td>';
		$preview_html .= '<td class="translated-string" style="white-space: pre-wrap;" data-original="' . esc_attr( str_replace( "\n", '\n', $original ) ) . '">' . esc_html( str_replace( "\n", '\\n', $translation ) ) . '</td>';
		$preview_html .= '</tr>';
	}

	$preview_html .= '</tbody></table>';

	$translated_count = count( $translated_pairs );

	wp_send_json_success(
		array(
			'message'          => __( 'Translation preview completed.', 'quick-translate-pot-po-mo' ),
			'preview_html'     => $preview_html,
			'translated_data'  => $translated_pairs,
			'po_file_path'     => $po_file,
			'translated_count' => $translated_count,
		)
	);
}
add_action( 'wp_ajax_auto_translator_preview', 'auto_translator_ajax_preview' );

/**
 * AJAX handler for saving translations to the PO file.
 */
function auto_translator_ajax_save() {

	check_ajax_referer( 'auto_translator_nonce_action', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'quick-translate-pot-po-mo' ) ) );
	}

	$po_file_path = isset( $_POST['po_file_path'] ) ? sanitize_text_field( wp_unslash( $_POST['po_file_path'] ) ) : '';

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$translated_data = isset( $_POST['translated_data'] ) ? json_decode( wp_unslash( $_POST['translated_data'] ), true ) : array();

	if ( empty( $po_file_path ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid file path.', 'quick-translate-pot-po-mo' ) ) );
	}

	if ( false === strpos( $po_file_path, WP_CONTENT_DIR ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid file path: Must be within wp-content.', 'quick-translate-pot-po-mo' ) ) );
	}

	$resolved_path = realpath( $po_file_path );
	if ( false === $resolved_path || false === strpos( $resolved_path, realpath( WP_CONTENT_DIR ) ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid file path: Security check failed.', 'quick-translate-pot-po-mo' ) ) );
	}

	if ( ! file_exists( $resolved_path ) || ! is_readable( $resolved_path ) ) {
		wp_send_json_error( array( 'message' => __( 'PO file does not exist or is not readable.', 'quick-translate-pot-po-mo' ) ) );
	}

	auto_translator_init_filesystem();
	global $wp_filesystem;
	if ( ! $wp_filesystem->is_writable( $resolved_path ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'PO file is not writable. Check file permissions.', 'quick-translate-pot-po-mo' ),
			)
		);
	}

	auto_translator_init_filesystem();
	global $wp_filesystem;
	$po_content = $wp_filesystem->get_contents( $resolved_path );
	if ( false === $po_content || '' === $po_content ) {
		wp_send_json_error(
			array(
				'message' => __( 'Failed to read PO file.', 'quick-translate-pot-po-mo' ),
			)
		);
	}

	$new_po_content = $po_content;
	$count          = 0;

	$nplurals = 2;
	if ( preg_match( '/"Plural-Forms:\s*nplurals=(\d+);/', $po_content, $m_np ) ) {
		$nplurals = max( 1, (int) $m_np[1] );
	}

	$pattern = '/
		(
			(?:^[#][^\n]*\n)*                                   # コメント行（任意）
			msgid\s+(?:"(?:[^"\\\\]|\\\\.)*"(?:\s*"\s*)*)       # msgid
			(?:\nmsgid_plural\s+(?:"(?:[^"\\\\]|\\\\.)*"(?:\s*"\s*)*))? # plural
			(?:\nmsgstr(?:\[\d+\])?\s+"")+                      # 空msgstr群
		)
	/mx';

	if ( preg_match_all( $pattern, $po_content, $matches ) ) {
		foreach ( $matches[1] as $full_entry_block ) {
			preg_match( '/msgid\s+((?:"(?:[^"\\\\]|\\\\.)*"(?:\s*"\s*)*))/', $full_entry_block, $m_id );
			$msgid = '';
			if ( ! empty( $m_id[1] ) ) {
				preg_match_all( '/"((?:[^"\\\\]|\\\\.)*)"/', $m_id[1], $seg );
				$msgid = stripcslashes( implode( '', $seg[1] ) );
			}

			$is_plural    = strpos( $full_entry_block, 'msgid_plural' ) !== false;
			$msgid_plural = '';
			if ( $is_plural && preg_match( '/msgid_plural\s+((?:"(?:[^"\\\\]|\\\\.)*"(?:\s*"\s*)*))/', $full_entry_block, $m_pl ) ) {
				preg_match_all( '/"((?:[^"\\\\]|\\\\.)*)"/', $m_pl[1], $segp );
				$msgid_plural = stripcslashes( implode( '', $segp[1] ) );
			}

			$translated_singular = $translated_data[ $msgid ] ?? null;
			$translated_plural   = $is_plural ? ( $translated_data[ $msgid_plural ] ?? null ) : null;
			if ( null === $translated_singular ) {
				continue;
			}

			$index           = 0;
			$new_entry_block = preg_replace_callback(
				'/msgstr(?:\[(\d+)\])?\s+""/',
				function () use ( &$index, $translated_singular, $translated_plural, $nplurals, &$count, $is_plural ) {
					$translation = ( 0 === $index ) ? $translated_singular : ( $translated_plural ?? $translated_singular );

					if ( '' !== $translation ) {

						$count++;
					}

					$translation = str_replace( "\n", '\\n', $translation );

					if ( $is_plural ) {
						$line = 'msgstr[' . $index . '] "' . str_replace( '"', '\"', $translation ) . '"';
						$index++;

					} else {
						$line = 'msgstr "' . str_replace( '"', '\"', $translation ) . '"';
					}

					return $line;
				},
				$full_entry_block
			);

			$new_po_content = str_replace( $full_entry_block, $new_entry_block, $new_po_content );
		}
	}

	auto_translator_init_filesystem();
	global $wp_filesystem;
	if ( ! $wp_filesystem->put_contents( $resolved_path, $new_po_content, FS_CHMOD_FILE ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Failed to write to PO file.', 'quick-translate-pot-po-mo' ),
			)
		);
	}

	$message = sprintf(
		// translators: %s: Number of strings translated.
		__( '%s string(s) translated and saved to PO file.', 'quick-translate-pot-po-mo' ),
		number_format_i18n( $count )
	);
	wp_send_json_success( array( 'message' => $message ) );
}
add_action( 'wp_ajax_auto_translator_save', 'auto_translator_ajax_save' );

/**
 * Calls the selected translation API (Google or DeepL) with retries and handles string protection.
 *
 * @param string $service The API service ('google' or 'deepl').
 * @param string $key     The API key.
 * @param array  $strings Array of strings to translate.
 * @param string $target  The target language code (e.g., 'ja').
 * @param bool   $is_free Whether the DeepL Free API should be used.
 * @return array|WP_Error Translated string pairs or WP_Error on failure.
 */
function auto_translator_call_api( $service, $key, $strings, $target, $is_free = false ) {

	if ( empty( $service ) || empty( $key ) || empty( $strings ) ) {
		return new WP_Error( 'invalid_params', __( 'Service, key, or target strings are missing.', 'quick-translate-pot-po-mo' ) );
	}

	if ( strtolower( $service ) === 'deepl' && false === $is_free ) {
		$is_free = strpos( $key, ':fx' ) !== false;
	}

	$batch_size       = 40;
	$all_translations = array();
	$escaped_strings  = array();

	foreach ( $strings as $original ) {
		$escaped = $original;
		$escaped = str_replace( '\"', '#-QUOTE-&', $escaped );
		// phpcs:ignore WordPress.PHP.PregFunctions.UncheckedReturnValue -- Value is checked by $escaped variable assignment.
		$escaped = preg_replace( '/%(\d+\$)?(s|d)/ui', '<x>%\\1\\2</x>', $escaped );
		$escaped = str_replace( '<x>%%</x>', '%%', $escaped );

		$escaped_strings[ $original ] = $escaped;
	}

	/**
	 * Helper closure for making HTTP calls with exponential backoff retries.
	 *
	 * @param array $args Array containing 'url' and 'http' for wp_remote_post.
	 * @return array Result array with 'success' status, 'body', and optional 'error' or 'code'.
	 */
	$call_http_with_retries = function ( $args ) {
		$max_retries = 3;
		$delay_ms    = 500;

		for ( $i = 0; $i <= $max_retries; $i++ ) {
			$response = wp_remote_post( $args['url'], $args['http'] );
			if ( is_wp_error( $response ) ) {
				$err = $response;

			} else {
				$code = wp_remote_retrieve_response_code( $response );
				$body = wp_remote_retrieve_body( $response );

				if ( $code >= 200 && $code < 300 ) {
					return array(
						'success' => true,
						'body'    => $body,
					);
				}

				if ( $code >= 500 && $code < 600 ) {
					$message = sprintf(
						// translators: 1: HTTP status code, 2: Response body.
						__( 'HTTP %1$s: %2$s', 'quick-translate-pot-po-mo' ),
						$code,
						substr( $body, 0, 200 )
					);
					$err = new WP_Error( 'http_error', $message );

				} else {
					return array(
						'success' => false,
						'body'    => $body,
						'code'    => $code,
					);
				}
			}

			if ( $i < $max_retries ) {
				usleep( $delay_ms * 1000 );
				$delay_ms *= 2;
			}
		}

		$error_message = isset( $err ) ? $err : new WP_Error( 'unknown', __( 'Unknown HTTP error', 'quick-translate-pot-po-mo' ) );

		return array(
			'success' => false,
			'error'   => $error_message,
		);
	};

	$batches = array_chunk( $escaped_strings, $batch_size, true );

	foreach ( $batches as $batch_escaped ) {

		$original_keys = array_keys( $batch_escaped );

		if ( 'google' === strtolower( $service ) ) {

			$url = 'https://translation.googleapis.com/language/translate/v2?key=' . rawurlencode( $key );

			$body = array(
				'q'      => array_values( $batch_escaped ),
				'target' => $target,
				'format' => 'html',
			);

			$body_json = wp_json_encode( $body );

			$http = array(
				'timeout' => 20,
				'headers' => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				),
				'body'    => $body_json,
			);

			$result = $call_http_with_retries(
				array(
					'url'  => $url,
					'http' => $http,
				)
			);

			if ( ! $result['success'] ) {
				$error_message = isset( $result['error'] ) ? $result['error'] : new WP_Error( 'google_api_error', __( 'Google API Error', 'quick-translate-pot-po-mo' ) );
				return $error_message;
			}

			$json = json_decode( $result['body'], true );
			if ( ! $json || ! isset( $json['data']['translations'] ) ) {
				return new WP_Error( 'google_parse_error', __( 'Failed to parse Google API response', 'quick-translate-pot-po-mo' ) );
			}

			foreach ( $json['data']['translations'] as $idx => $translation_data ) {
				$original        = $original_keys[ $idx ];
				$translated_text = html_entity_decode( $translation_data['translatedText'], ENT_QUOTES | ENT_XML1, 'UTF-8' );
				$translated_text = str_replace( array( '<x>', '</x>' ), '', $translated_text );
				$translated_text = str_replace( '#-QUOTE-&', '\"', $translated_text );

				if ( false !== strpos( $translated_text, '\\' ) ) {
					$translated_text = stripslashes( $translated_text );
				}

				$all_translations[ $original ] = $translated_text;
			}

			usleep( 200 * 1000 );

		} elseif ( 'deepl' === strtolower( $service ) ) {
			$url = $is_free ? 'https://api-free.deepl.com/v2/translate' : 'https://api.deepl.com/v2/translate';

			$fields = array();

			foreach ( $batch_escaped as $text ) {
				$fields[] = 'text=' . rawurlencode( $text );
			}

			$fields[]    = 'target_lang=' . strtoupper( $target );
			$fields[]    = 'tag_handling=xml';
			$body_string = implode( '&', $fields );

			$http = array(
				'timeout' => 20,
				'headers' => array(
					'Accept'        => 'application/json',
					'Authorization' => 'DeepL-Auth-Key ' . $key,
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => $body_string,
			);

			$result = $call_http_with_retries(
				array(
					'url'  => $url,
					'http' => $http,
				)
			);

			if ( ! $result['success'] ) {
				$body_excerpt = isset( $result['body'] ) ? substr( $result['body'], 0, 300 ) : __( 'No response body', 'quick-translate-pot-po-mo' );
				// translators: %s: The error message returned from the DeepL API.
				$message       = __( 'DeepL API Error: %s', 'quick-translate-pot-po-mo' );
				$error_message = sprintf(
					$message,
					wp_kses_post( $body_excerpt )
				);
				return new WP_Error( 'deepl_api_error', $error_message );
			}

			$json = json_decode( $result['body'], true );
			if ( ! $json || ! isset( $json['translations'] ) ) {
				return new WP_Error( 'deepl_parse_error', __( 'Failed to parse DeepL API response', 'quick-translate-pot-po-mo' ) );
			}

			foreach ( $json['translations'] as $idx => $translation_data ) {

				$original        = $original_keys[ $idx ];
				$translated_text = $translation_data['text'];
				$translated_text = str_replace( array( '<x>', '</x>' ), '', $translated_text );
				$translated_text = str_replace( '#-QUOTE-&', '\"', $translated_text );

				if ( false !== strpos( $translated_text, '\\' ) ) {
					$translated_text = stripslashes( $translated_text );
				}

				$all_translations[ $original ] = $translated_text;
			}

			usleep( 200 * 1000 );

		} else {
			return new WP_Error( 'unknown_service', __( 'Unsupported translation service', 'quick-translate-pot-po-mo' ) );
		}
	}

	return $all_translations;
}

/**
 * Enqueues admin scripts and localizes strings for JavaScript.
 */
function auto_translator_admin_scripts() {

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'tools_page_auto-translator' !== $screen->id ) {
		return;
	}

	wp_enqueue_script( 'auto-translator-admin', plugins_url( 'assets/pafh-admin.js', __FILE__ ), array( 'jquery' ), '1.1.1', true );

	wp_localize_script(
		'auto-translator-admin',
		'AutoTranslatorAjax',
		array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'auto_translator_nonce_action' ),
			'i18n'     => array(
				'saving_key'                  => __( 'Saving API key...', 'quick-translate-pot-po-mo' ),
				'key_saved_success'           => __( 'API key saved successfully.', 'quick-translate-pot-po-mo' ),
				'key_saved_error'             => __( 'Failed to save API key.', 'quick-translate-pot-po-mo' ),
				'api_key_empty'               => __( 'API key cannot be empty.', 'quick-translate-pot-po-mo' ),
				'operation_unknown'           => __( 'Failed to retrieve operation result.', 'quick-translate-pot-po-mo' ),
				'server_communication_failed' => __( 'Failed to communicate with the server.', 'quick-translate-pot-po-mo' ),
				'save_key_button'             => __( 'Save Key', 'quick-translate-pot-po-mo' ),
				'preview_start'               => __( 'Fetching untranslated strings and calling API...', 'quick-translate-pot-po-mo' ),
				'preview_error'               => __( 'Preview failed:', 'quick-translate-pot-po-mo' ),
				'no_api_key'                  => __( 'API key is not set.', 'quick-translate-pot-po-mo' ),
				'no_plugin_selected'          => __( 'No plugin selected.', 'quick-translate-pot-po-mo' ),
				'selected_api'                => __( 'Selected API', 'quick-translate-pot-po-mo' ),
				// translators: %s: The name or purpose for which the key should be saved.
				'save_key_for'                => __( 'Please save the key for %s.', 'quick-translate-pot-po-mo' ),
				'translating'                 => __( 'Translating...', 'quick-translate-pot-po-mo' ),
				'translation_completed'       => __( 'Translation completed.', 'quick-translate-pot-po-mo' ),
				'ready_to_save'               => __( 'string(s) are ready to be saved.', 'quick-translate-pot-po-mo' ),
				'no_new_strings'              => __( 'No new strings were found for translation.', 'quick-translate-pot-po-mo' ),
				'translation_failed'          => __( 'Translation process failed.', 'quick-translate-pot-po-mo' ),
				'server_response'             => __( 'Server Response', 'quick-translate-pot-po-mo' ),
				'no_response'                 => __( 'No response from the server.', 'quick-translate-pot-po-mo' ),
				'preview_button'              => __( 'Translation Preview', 'quick-translate-pot-po-mo' ),
				'saving'                      => __( 'Saving to PO file...', 'quick-translate-pot-po-mo' ),
				'save_success'                => __( 'Save successful!', 'quick-translate-pot-po-mo' ),
				'save_error'                  => __( 'Save failed:', 'quick-translate-pot-po-mo' ),
				// translators: %s: The name of the PO file.
				'save_overwrite_warning'      => __( 'The untranslated parts of the PO file (<code>%s</code>) will be overwritten.', 'quick-translate-pot-po-mo' ),
				'save_confirm_warning'        => __( 'This action cannot be undone. Are you sure you want to proceed?', 'quick-translate-pot-po-mo' ),
				'save_completed'              => __( 'Save process completed.', 'quick-translate-pot-po-mo' ),
				'save_button'                 => __( 'Save', 'quick-translate-pot-po-mo' ),
				'processing_title'            => __( 'Processing...', 'quick-translate-pot-po-mo' ),
				'preview_title'               => __( 'Press the Preview button to translate untranslated strings and display the results.', 'quick-translate-pot-po-mo' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'auto_translator_admin_scripts' );

/**
 * Outputs the HTML structure for the modal dialog.
 */
function auto_translator_modal_html() {

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'tools_page_auto-translator' !== $screen->id ) {
		return;
	}

	wp_enqueue_style( 'auto-translator-admin', plugins_url( 'assets/pafh-admin.css', __FILE__ ), array(), '1.0.1' );

	?>
<div id="auto-translator-modal" class="auto-translator-modal" style="display: none;">
	<div class="auto-translator-modal-content">
		<span id="modal-close-xbutton" class="auto-translator-close-xbutton">&times;</span> 
		<div id="modal-message"></div>
		<div class="modal-footer">
			<button id="modal-confirm-button" class="button button-primary" style="display: none;"><?php esc_html_e( 'Yes, Overwrite and Save', 'quick-translate-pot-po-mo' ); ?></button>
			<button id="modal-close-button" class="button button-secondary"><?php esc_html_e( 'Close', 'quick-translate-pot-po-mo' ); ?></button>
		</div>
	</div>
</div>
	<?php
}
add_action( 'admin_footer', 'auto_translator_modal_html' );