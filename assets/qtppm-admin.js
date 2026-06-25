(function($){
	const modal             = $('#mmpt-modal');
	const modalMessage      = $('#mmpt-modal-message');
	const modalActions      = $('#mmpt-modal-actions');
	const confirmButton     = $('#mmpt-modal-confirm');
	const cancelButton      = $('#mmpt-modal-cancel');
	const closeButton       = $('.mmpt-close-button');
	const modalCloseActions = $('#mmpt-modal-close-actions');
	const modalCloseBtn     = $('#mmpt-modal-close-btn');

	function showModal(message, isConfirm = false, onConfirm = null) {
		modalMessage.text(message);
		modal.show();
		if (isConfirm) {
			modalActions.show();
			modalCloseActions.hide();
			confirmButton.off().on('click', function() {
				modal.hide();
				if (onConfirm) onConfirm();
			});
			cancelButton.off().on('click', function() {
				modal.hide();
			});
		} else {
			modalActions.hide();
			modalCloseActions.show();
			modalCloseBtn.off().on('click', function() {
				modal.hide();
			});
		}
	}

	closeButton.on('click', function() {
		modal.hide();
	});
	$(window).on('click', function(event) {
		if ($(event.target).is(modal)) {
			modal.hide();
		}
	});

	$('#mmpt-generate-pot-btn').on('click', function(e) {
		e.preventDefault();
		const pluginSlug = $('#mmpt-generate-pot-select').val();
		if (!pluginSlug) {
			showModal(QuickTranslate.i18n.select_plugin);
			return false;
		}
		const doGeneratePot = function() {
			showModal(QuickTranslate.i18n.generation_started);
			$.post(QuickTranslate.ajax_url, {
				action: 'mmpt_generate_pot',
				plugin_slug: pluginSlug,
				_ajax_nonce: QuickTranslate.nonce
			}).done(function(res) {
				if (res.success) {
					showModal(res.data.message);
				} else {
					showModal(QuickTranslate.i18n.error_prefix + res.data);
				}
			}).fail(function(jqXHR, textStatus, errorThrown) {
				showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for POT generation.');
			});
		};
		$.post(QuickTranslate.ajax_url, {
			action: 'mmpt_check_i18n',
			plugin_slug: pluginSlug,
			_ajax_nonce: QuickTranslate.nonce
		}).done(function(res) {
			if (res.success && res.data === true) {
				$.post(QuickTranslate.ajax_url, {
					action: 'mmpt_check_pot_file',
					plugin_slug: pluginSlug,
					_ajax_nonce: QuickTranslate.nonce
				}).done(function(res2) {
					if (res2.success && res2.data === true) {
						showModal(QuickTranslate.i18n.pot_overwrite_confirm, true, function() {
							doGeneratePot();
						});
					} else {
						doGeneratePot();
					}
				}).fail(function(jqXHR, textStatus, errorThrown) {
					showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for POT file check.');
				});
			} else {
				showModal(QuickTranslate.i18n.no_i18n_found);
			}
		}).fail(function(jqXHR, textStatus, errorThrown) {
			showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for i18n check.');
		});
	});

	$('#mmpt-download-pot-btn').on('click', function(e) {
		e.preventDefault();
		const pluginSlug = $('#mmpt-generate-pot-select').val();
		if (!pluginSlug) {
			showModal(QuickTranslate.i18n.select_plugin);
			return false;
		}
		showModal(QuickTranslate.i18n.loading);
		$.post(QuickTranslate.ajax_url, {
			action: 'mmpt_check_pot_file',
			plugin_slug: pluginSlug,
			_ajax_nonce: QuickTranslate.nonce
		}).done(function(res) {
			modal.hide();
			if (res.success && res.data === true) {
				const url = QuickTranslate.ajax_url + '?action=mmpt_download_pot&plugin_slug=' + pluginSlug + '&_ajax_nonce=' + QuickTranslate.nonce;
				window.location.href = url;
			} else {
				showModal(QuickTranslate.i18n.download_pot_error);
			}
		}).fail(function(jqXHR, textStatus, errorThrown) {
			modal.hide();
			showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for POT file download check.');
		});
	});

	$('#mmpt-generate-po-btn').on('click', function(e) {
		e.preventDefault();
		const pluginSlug = $('#mmpt-generate-po-select').val();
		if (!pluginSlug) {
			showModal(QuickTranslate.i18n.select_plugin);
			return false;
		}
		const doGeneratePo = function() {
			showModal(QuickTranslate.i18n.generation_started);
			$.post(QuickTranslate.ajax_url, {
				action: 'mmpt_generate_po',
				plugin_slug: pluginSlug,
				_ajax_nonce: QuickTranslate.nonce
			}).done(function(res) {
				if (res.success) {
					showModal(res.data.message);
				} else {
					showModal(QuickTranslate.i18n.error_prefix + res.data);
				}
			}).fail(function(jqXHR, textStatus, errorThrown) {
				showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for PO generation.');
			});
		};
		$.post(QuickTranslate.ajax_url, {
			action: 'mmpt_check_pot_file',
			plugin_slug: pluginSlug,
			_ajax_nonce: QuickTranslate.nonce
		}).done(function(res) {
			if (res.success && res.data === true) {
				$.post(QuickTranslate.ajax_url, {
					action: 'mmpt_check_po_file',
					plugin_slug: pluginSlug,
					_ajax_nonce: QuickTranslate.nonce
				}).done(function(res2) {
					if (res2.success && res2.data === true) {
						showModal(QuickTranslate.i18n.po_overwrite_confirm, true, function() {
							doGeneratePo();
						});
					} else {
						doGeneratePo();
					}
				}).fail(function(jqXHR, textStatus, errorThrown) {
					showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for PO file check.');
				});
			} else {
				showModal(QuickTranslate.i18n.pot_file_not_found);
			}
		}).fail(function(jqXHR, textStatus, errorThrown) {
			showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for POT file check.');
		});
	});

	$('#mmpt-download-po-btn').on('click', function(e) {
		e.preventDefault();
		const pluginSlug = $('#mmpt-generate-po-select').val();
		if (!pluginSlug) {
			showModal(QuickTranslate.i18n.select_plugin);
			return false;
		}
		showModal(QuickTranslate.i18n.loading);
		$.post(QuickTranslate.ajax_url, {
			action: 'mmpt_check_po_file',
			plugin_slug: pluginSlug,
			_ajax_nonce: QuickTranslate.nonce
		}).done(function(res) {
			modal.hide();
			if (res.success && res.data === true) {
				const url = QuickTranslate.ajax_url + '?action=mmpt_download_po&plugin_slug=' + pluginSlug + '&_ajax_nonce=' + QuickTranslate.nonce;
				window.location.href = url;
			} else {
				showModal(QuickTranslate.i18n.download_po_error);
			}
		}).fail(function(jqXHR, textStatus, errorThrown) {
			modal.hide();
			showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for PO file download check.');
		});
	});

	$('#mmpt-load-po').on('click', function(e){
		e.preventDefault();
		const pluginSlug = $('#mmpt-select-plugin').val();
		if (!pluginSlug) {
			showModal(QuickTranslate.i18n.select_plugin);
			return;
		}
		$('#mmpt-plugin-slug').val(pluginSlug);
		$('#mmpt-po-editor').hide();
		showModal(QuickTranslate.i18n.loading);
		$.post( QuickTranslate.ajax_url, {
			action: 'mmpt_load_po',
			plugin_slug: pluginSlug,
			_ajax_nonce: QuickTranslate.nonce
		}, function(res){
			if (res.success) {
				modal.hide();
				$('#mmpt-po-table-wrap').html(res.data.html);
				$('#mmpt-po-editor').show();
				window.scrollTo(0, document.body.scrollHeight);
			} else {
				$('#mmpt-po-editor').hide();
				showModal(res.data);
			}
		}).fail(function(jqXHR, textStatus, errorThrown) {
			$('#mmpt-po-editor').hide();
			showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed.');
		});
	});

	$('#mmpt-save-po-form').on('submit', function(e){
		e.preventDefault();
		showModal(QuickTranslate.i18n.confirm_save, true, function() {
			const data = $('#mmpt-save-po-form').serializeArray();
			data.push({name:'action', value:'mmpt_save_po'});
			data.push({name:'_ajax_nonce', value: QuickTranslate.nonce});
			$.post( QuickTranslate.ajax_url, data, function(res){
				if (res.success) {
					showModal(QuickTranslate.i18n.save_complete);
				} else {
					showModal(QuickTranslate.i18n.error_prefix + res.data);
				}
			}).fail(function(jqXHR, textStatus, errorThrown) {
					showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed.');
			});
		});
	});

	$('#mmpt-delete-mo-btn').on('click', function(e) {
		e.preventDefault();
		const pluginSlug = $('#mmpt-select-plugin').val();
		if (!pluginSlug) {
			showModal(QuickTranslate.i18n.select_plugin);
			return;
		}
		showModal(QuickTranslate.i18n.loading);
		$.post(QuickTranslate.ajax_url, {
			action: 'mmpt_check_mo_file',
			plugin_slug: pluginSlug,
			_ajax_nonce: QuickTranslate.nonce
		}).done(function(res) {
			if (res.success && res.data === true) {
				modal.hide();
				showModal(QuickTranslate.i18n.confirm_delete_mo, true, function() {
					$.post(QuickTranslate.ajax_url, {
						action: 'mmpt_delete_mo_file',
						plugin_slug: pluginSlug,
						_ajax_nonce: QuickTranslate.nonce
					}).done(function(res2) {
						if (res2.success) {
							showModal(res2.data.message);
						} else {
							showModal(QuickTranslate.i18n.error_prefix + res2.data);
						}
					}).fail(function(jqXHR, textStatus, errorThrown) {
						showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for MO deletion.');
					});
				});
			} else {
				showModal(QuickTranslate.i18n.delete_mo_not_found);
			}
		}).fail(function(jqXHR, textStatus, errorThrown) {
			showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for MO file check.');
		});
	});

	$('#mmpt-download-mo-btn').on('click', function(e) {
		e.preventDefault();
		const pluginSlug = $('#mmpt-select-plugin').val();
		if (!pluginSlug) {
			showModal(QuickTranslate.i18n.select_plugin);
			return false;
		}
		showModal(QuickTranslate.i18n.loading);
		$.post(QuickTranslate.ajax_url, {
			action: 'mmpt_check_mo_file',
			plugin_slug: pluginSlug,
			_ajax_nonce: QuickTranslate.nonce
		}).done(function(res) {
			modal.hide();
			if (res.success && res.data === true) {
				const url = QuickTranslate.ajax_url + '?action=mmpt_download_mo&plugin_slug=' + pluginSlug + '&_ajax_nonce=' + QuickTranslate.nonce;
				window.location.href = url;
			} else {
				showModal(QuickTranslate.i18n.download_mo_error);
			}
		}).fail(function(jqXHR, textStatus, errorThrown) {
			modal.hide();
			showModal(QuickTranslate.i18n.error_prefix + 'AJAX request failed for MO file download check.');
		});
	});

	$('#mmpt-link-btn').on('click', function(e) {
		e.preventDefault();
		showModal(
			QuickTranslate.i18n.confirm_auto_fill,
			true,
			function() {
				window.location.href = QuickTranslate.admin_url_auto_translator;
			}
		);
	});

})(jQuery);
