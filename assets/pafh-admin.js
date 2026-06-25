jQuery(document).ready(function($) {
	let currentTranslatedData = null;
	let currentPoFilePath = '';

	// -----------------------------------------------------------
	// Modal Display Function
	// -----------------------------------------------------------
	function showModal( message, isConfirmation = false, onConfirm = null ) {
		const modal = $('#auto-translator-modal');
		$('#modal-message').html(message);

		const $confirmBtn = $('#modal-confirm-button');
		if (isConfirmation) {
			$confirmBtn.show().off('click').on('click', function() {
				if (typeof onConfirm === 'function') onConfirm();
				modal.hide();
			});
			$confirmBtn.text(AutoTranslatorAjax.i18n.confirm_button);
		} else {
			$confirmBtn.hide();
		}

		modal.show();

		$('#modal-close-button')
			.off('click')
			.on('click', function() {
				modal.hide();
			});

		$('#modal-close-xbutton')
			.off('click')
			.on('click', function() {
				modal.hide();
			});

		modal.off('click').on('click', function(e) {
			if ($(e.target).is('#auto-translator-modal')) {
				modal.hide();
			}
		});
	}

	// -----------------------------------------------------------
	// API Key Saving
	// -----------------------------------------------------------
	$(document).on('click', '.save-key-button', function() {
		const $this = $(this);
		const api = $this.data('api');
		const $keyInput = $(`#${api}_key`);
		const key = $keyInput.val();
		const saved_key = $this.data('extra');

		if (!key) {
			$keyInput.val(saved_key);
			showModal(
				`${AutoTranslatorAjax.i18n.api_key_empty}`
			);
			return;
		}

		$this.prop('disabled', true).val(AutoTranslatorAjax.i18n.saving_key);

		$.post(AutoTranslatorAjax.ajax_url, {
			action: 'auto_translator_save_key',
			nonce: AutoTranslatorAjax.nonce,
			api: api,
			key: key

		}, function(response) {
			const message = response?.data?.message || AutoTranslatorAjax.i18n.operation_unknown;
			if (response.success) {
				showModal(
					`${AutoTranslatorAjax.i18n.key_saved_success}`
				);
				$this.data('extra', key);
			} else {
				showModal(
					`<strong>${AutoTranslatorAjax.i18n.key_saved_error}</strong><p>${message}</p>`
				);
			}
		}).fail(function() {
			showModal(
				AutoTranslatorAjax.i18n.server_communication_failed
			);
		}).always(function() {
			$this.prop('disabled', false).val(AutoTranslatorAjax.i18n.save_key_button);
		});
	});

	// -----------------------------------------------------------
	// Translation Preview
	// -----------------------------------------------------------
	$(document).on('click', '#preview-button', function() {
		const $this = $(this);
		const pluginPath = $('#plugin_select').val();
		const apiService = $('input[name="api_service"]:checked').val();
		const apiKey = $(`#${apiService}_key`).val();

		if (!pluginPath) {
			showModal(
				`${AutoTranslatorAjax.i18n.no_plugin_selected}`
			);
			return;
		}

		if (!apiKey) {
			const displayService = apiService ? apiService.toUpperCase() : AutoTranslatorAjax.i18n.selected_api;
			showModal(
				`<b>${AutoTranslatorAjax.i18n.no_api_key}</b><p>${AutoTranslatorAjax.i18n.save_key_for.replace('%s', displayService)}</p>`
			);
			return;
		}

		$('#translation-preview-area').html('<p>' + AutoTranslatorAjax.i18n.preview_start + '</p>');
		$('#save-button').prop('disabled', true);

		$this.prop('disabled', true).text(AutoTranslatorAjax.i18n.translating);

		$.post(AutoTranslatorAjax.ajax_url, {
			action: 'auto_translator_preview',
			nonce: AutoTranslatorAjax.nonce,
			plugin_path: pluginPath,
			api_service: apiService,
			api_key: apiKey
		}, function(response) {
			const message = response?.data?.message || AutoTranslatorAjax.i18n.translation_completed;
			const translatedCount = response.data.translated_count || 0;

			if (response.success) {
				$('#translation-preview-area').html(response.data.preview_html || '');
				currentTranslatedData = response.data.translated_data || {};
				currentPoFilePath = response.data.po_file_path || '';

				if (Object.keys(currentTranslatedData).length > 0) {
					$('#save-button').prop('disabled', false);
					const completeMessage = `<b>${message}</b><p>${translatedCount} ${AutoTranslatorAjax.i18n.ready_to_save}</p>`;
					showModal(
						completeMessage
					);
				} else {
					$('#save-button').prop('disabled', true);
					showModal(
						`<b>${message}</b><p>${AutoTranslatorAjax.i18n.no_new_strings}</p>`
					);
					$('#translation-preview-area').html('<p>' + AutoTranslatorAjax.i18n.preview_title + '</p>');

				}
			} else {
				const errMsg = response?.data?.message || AutoTranslatorAjax.i18n.translation_failed;
				showModal(
					`<b>${AutoTranslatorAjax.i18n.preview_error}</b><p>${errMsg}</p>`
				);
				$('#translation-preview-area').html('<p>' + AutoTranslatorAjax.i18n.preview_title + '</p>');
			}
		}).fail(function(jqXHR) {
			const errorMsg = jqXHR.responseText
				? `${AutoTranslatorAjax.i18n.server_response}: <code>${jqXHR.responseText.substring(0, 100)}...</code>`
				: AutoTranslatorAjax.i18n.no_response;
			showModal(
				AutoTranslatorAjax.i18n.server_communication_failed + '<br>' + errorMsg
			);
			$('#translation-preview-area').html('<p>' + AutoTranslatorAjax.i18n.preview_title + '</p>');
		}).always(function() {
			$this.prop('disabled', false).text(AutoTranslatorAjax.i18n.preview_button);
		});
	});

	// -----------------------------------------------------------
	// Saving Translation Results
	// -----------------------------------------------------------
	$(document).on('click', '#save-button', function() {
		if (!currentTranslatedData || Object.keys(currentTranslatedData).length === 0) {
			$('#save-button').prop('disabled', true);
			return;
		}

		const message = `
			<p>${AutoTranslatorAjax.i18n.save_overwrite_warning.replace('%s', currentPoFilePath)}</p>
			<p>${AutoTranslatorAjax.i18n.save_confirm_warning}</p>
		`;

		showModal( message, true, function() {
			const $this = $('#save-button');
			$this.prop('disabled', true).text(AutoTranslatorAjax.i18n.saving);

			$.post(AutoTranslatorAjax.ajax_url, {
				action: 'auto_translator_save',
				nonce: AutoTranslatorAjax.nonce,
				po_file_path: currentPoFilePath,
				translated_data: JSON.stringify(currentTranslatedData)
			}, function(response) {
				const message = response?.data?.message || AutoTranslatorAjax.i18n.save_completed;
				if (response.success) {

					showModal(
						`<b>${AutoTranslatorAjax.i18n.save_success}</b><p>${message}</p>`
					);
				} else {
					showModal(
						`<b>${AutoTranslatorAjax.i18n.save_error}</b><p>${message}</p>`
					);
				}
			}).fail(function() {
				showModal(
					AutoTranslatorAjax.i18n.server_communication_failed
				);
			}).always(function() {
				$this.text(AutoTranslatorAjax.i18n.save_button);
			});
		});
	});
});
