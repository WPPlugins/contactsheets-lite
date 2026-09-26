jQuery(document).ready(function ($) {
	// Suppress lingering third-party admin notices outside the setup wizard container
	if ($('.wpsslc-setup-wizard-overlay').length) {
		$('#wpbody-content > .notice:not(#wpsslc-wizard-notices *), #wpbody-content > .updated:not(#wpsslc-wizard-notices *), #wpbody-content > .error:not(#wpsslc-wizard-notices *), #wpbody-content > .update-nag, #wpbody-content > .e-notice, #wpbody-content > .elementor-message').hide();
	}

	// Setup wizard parameters localized in PHP
	var ajaxUrl = wpsslc_wizard_params.ajax_url;
	var nonce = wpsslc_wizard_params.nonce;
	var adminUrl = wpsslc_wizard_params.admin_url;
	var cf7SettingsUrl = wpsslc_wizard_params.cf7_settings_url;
	var alertTimer = null;

	// Helper: Show modern dismissible alert banner
	function showAlert(type, message, container) {
		if (alertTimer) {
			clearTimeout(alertTimer);
			alertTimer = null;
		}
		$('.wpsslc-wizard-alert').remove();
		var iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
		if (type === 'success' || type === 'updated' || type === 'passed') {
			iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
		}
		var alertHtml = '<div class="wpsslc-wizard-alert ' + type + '">' +
			'<span class="wpsslc-alert-icon">' + iconSvg + '</span>' +
			'<span class="wpsslc-wizard-alert-text">' + message + '</span>' +
			'<button type="button" class="wpsslc-wizard-alert-close" aria-label="Dismiss alert">&times;</button>' +
		'</div>';
		var $notices = $('#wpsslc-wizard-notices');
		if ($notices.length) {
			$notices.html(alertHtml).show();
			$('html, body').animate({ scrollTop: Math.max(0, $notices.offset().top - 30) }, 300);
		} else {
			var $target = container ? $(container) : $('.wpsslc-wizard-step-content').first();
			$target.prepend(alertHtml);
			var $alert = $target.find('.wpsslc-wizard-alert').first();
			if ($alert.length) {
				$('html, body').animate({ scrollTop: $alert.offset().top - 60 }, 300);
			}
		}

		// Automatically dismiss success and updated messages after 4 seconds
		if (type === 'success' || type === 'updated' || type === 'passed') {
			alertTimer = setTimeout(function () {
				$('.wpsslc-wizard-alert').slideUp(250, function () {
					$(this).remove();
				});
				alertTimer = null;
			}, 4000);
		}
	}

	// Close alert handler
	$(document).on('click', '.wpsslc-wizard-alert-close', function (e) {
		e.preventDefault();
		if (alertTimer) {
			clearTimeout(alertTimer);
			alertTimer = null;
		}
		$(this).closest('.wpsslc-wizard-alert').slideUp(200, function () {
			$(this).remove();
		});
	});

	// Change Log drawer toggle
	$(document).on('click', '.whatsNew-toggle', function (e) {
		e.preventDefault();
		$('.whatsNew-block').addClass('active');
		$('.whatsNew-backdrop').addClass('active');
	});

	$(document).on('click', '.whatsNew-block .close-block, .whatsNew-backdrop', function (e) {
		e.preventDefault();
		$('.whatsNew-block').removeClass('active');
		$('.whatsNew-backdrop').removeClass('active');
	});

	// Clear active wizard session flag on explicit exit or finish
	$(document).on('click', '.wpsslc-exit-link, #wpsslc-wizard-finish', function () {
		sessionStorage.removeItem('wpsslc_wizard_active');
	});

	// Helpers to show / clear inline field error
	function clearFieldError($input) {
		var $box = $input.closest('.wpsslc-custom-input-box');
		$box.removeClass('has-error');
		$box.next('.wpsslc-field-error-msg').remove();
	}

	function showFieldError($input, msg) {
		clearFieldError($input);
		var $box = $input.closest('.wpsslc-custom-input-box');
		$box.addClass('has-error');
		var errorHtml = '<div class="wpsslc-field-error-msg"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg> ' + msg + '</div>';
		$box.after(errorHtml);
		if ($box.length) {
			var boxTop = $box.offset().top;
			if (boxTop < $(window).scrollTop() + 50 || boxTop > $(window).scrollTop() + $(window).height() - 50) {
				$('html, body').animate({ scrollTop: Math.max(0, boxTop - 80) }, 200);
			}
		}
		if ($input[0] && typeof $input[0].focus === 'function') {
			$input[0].focus({ preventScroll: true });
		} else {
			$input.trigger('focus');
		}
	}

	$(document).on('input', 'input[name="new_spreadsheet_name"], input[name="new_sheet_name"], input[name="new_sheet_name_existing"]', function () {
		clearFieldError($(this));
	});

	$(document).on('change', '#spreadsheet_id, #sheet_name, #form_id', function () {
		clearFieldError($(this));
	});

	// ----------------------------------------------------
	// STEP 1: API INTEGRATION
	// ----------------------------------------------------
	// Tab toggling
	$(document).on('click', '#wpsslc-toggle-to-manual', function (e) {
		e.preventDefault();
		$('#wpsslc-direct-setup-section').hide();
		$('#wpsslc-manual-setup-section').show();
	});

	$(document).on('click', '#wpsslc-toggle-to-direct', function (e) {
		e.preventDefault();
		$('#wpsslc-manual-setup-section').hide();
		$('#wpsslc-direct-setup-section').show();
	});

	// Direct OAuth setup handler
	$(document).on('click', '#wpsslc-api-connect-direct', function (e) {
		e.preventDefault();
		var btn = $(this);
		btn.prop('disabled', true).text('Initiating connection...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_save_api_direct',
				nonce: nonce,
				is_wizard: 1
			},
			success: function (response) {
				if (response.success) {
					window.location.href = response.data.auth_url;
				} else {
					showAlert('error', response.data.message);
					btn.prop('disabled', false).text('Connect with Google');
				}
			},
			error: function () {
				showAlert('error', 'Failed to connect to direct auth service. Please try again.');
				btn.prop('disabled', false).text('Connect with Google');
			}
		});
	});

	$(document).on('submit', '#wpsslc-api-form', function (e) {
		e.preventDefault();
		var clientId = $('#client_id').val();
		var clientSecret = $('#client_secret').val();
		var btn = $(this).find('button[type="submit"]');

		btn.prop('disabled', true).text('Saving credentials...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_save_api',
				nonce: nonce,
				client_id: clientId,
				client_secret: clientSecret,
				is_wizard: 1
			},
			success: function (response) {
				if (response.success) {
					// Redirect to Google Authorization page
					window.location.href = response.data.auth_url;
				} else {
					showAlert('error', response.data.message);
					btn.prop('disabled', false).text('Authorize & Connect');
				}
			},
			error: function () {
				showAlert('error', 'An unexpected connection error occurred. Please try again.');
				btn.prop('disabled', false).text('Authorize & Connect');
			}
		});
	});

	// Shared reset handler for both direct and manual disconnect
	$(document).on('click', '#wpsslc-api-reset, #wpsslc-api-reset-manual', function (e) {
		e.preventDefault();
		if (!confirm('Are you sure you want to disconnect your Google Sheets connection? This will clear your current credentials.')) {
			return;
		}

		var btn = $(this);
		btn.prop('disabled', true).text('Resetting...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_reset_api',
				nonce: nonce
			},
			success: function (response) {
				if (response.success) {
					window.location.href = adminUrl;
				} else {
					showAlert('error', response.data.message);
					btn.prop('disabled', false).text('Disconnect');
				}
			},
			error: function () {
				showAlert('error', 'Failed to reset credentials. Please try again.');
				btn.prop('disabled', false).text('Disconnect');
			}
		});
	});

	// ----------------------------------------------------
	// STEP 2: DATABASE SETUP
	// ----------------------------------------------------
	$('#wpsslc-initialize-db').on('click', function (e) {
		e.preventDefault();
		var btn = $(this);
		btn.prop('disabled', true).text('Creating database tables...');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_setup_db',
				nonce: nonce
			},
			success: function (response) {
				if (response.success) {
					window.location.href = (response.data && response.data.redirect_url) ? response.data.redirect_url : adminUrl + '&step=form&wizard=1';
				} else {
					showAlert('error', response.data.message);
					btn.prop('disabled', false).text('Initialize Database Tables');
				}
			},
			error: function () {
				showAlert('error', 'Failed to configure database. Please verify connection.');
				btn.prop('disabled', false).text('Initialize Database Tables');
			}
		});
	});

	// ----------------------------------------------------
	// STEP 3: FORM CONFIGURATION
	// ----------------------------------------------------
	if ($('#wpsslc-step-form').length) {
		// Radio card click handling
		$(document).on('click', '.wpsslc-radio-card', function (e) {
			var $radio = $(this).find('input[type="radio"]');
			if (!$radio.prop('checked')) {
				$radio.prop('checked', true).trigger('change');
			}
		});

		// Toggle spreadsheet fields
		$('input[name="spreadsheet_selection"]').on('change', function () {
			var val = $(this).val();
			$('.wpsslc-radio-card').removeClass('active');
			$(this).closest('.wpsslc-radio-card').addClass('active');

			// Dismiss any stale alerts when switching options
			$('.wpsslc-wizard-alert').remove();

			if ('new' === val) {
				$('#wpsslc-new-spreadsheet-fields').show();
				$('#wpsslc-existing-spreadsheet-fields').hide();
			} else {
				$('#wpsslc-new-spreadsheet-fields').hide();
				$('#wpsslc-existing-spreadsheet-fields').show();
				// Load existing spreadsheets if not yet loaded or only contains placeholder
				var $select = $('#spreadsheet_id');
				if ($select.find('option').length <= 1) {
					loadSpreadsheets();
				} else {
					var curVal = $select.val();
					if (curVal && $('#sheet_name').find('option').length <= 1) {
						loadWorksheetTabs(curVal);
					}
				}
			}
		});

		// Trigger initial state
		$('input[name="spreadsheet_selection"]:checked').trigger('change');

		// Handle Form selection changes to reload/update mapping fields
		$('#form_id').on('change', function () {
			var formId = $(this).val();
			if (formId) {
				window.location.href = adminUrl + '&step=form&wizard=1&form_id=' + encodeURIComponent(formId);
			}
		});

		// Trigger fetch worksheet tabs when spreadsheet changes
		$('#spreadsheet_id').on('change', function () {
			var id = $(this).val();
			if (id) {
				loadWorksheetTabs(id);
			} else {
				$('#sheet_name').html('<option value="">Select Sheet</option>').trigger('change');
			}
		});

		$(document).on('change', '#sheet_name', function () {
			var val = $(this).val();
			if ('new' === val) {
				$('#wpsslc-new-sheet-name-group').show();
			} else {
				$('#wpsslc-new-sheet-name-group').hide();
			}
		});
	}

	function loadSpreadsheets() {
		var select = $('#spreadsheet_id');
		var currentSelected = select.data('selected') || select.val();

		select.html('<option value="">Loading spreadsheets...</option>');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_get_sheets',
				nonce: nonce
			},
			success: function (response) {
				if (response.success && response.data && response.data.sheets) {
					var options = '<option value="">Select Google Spreadsheet List</option>';
					var exists = false;
					$.each(response.data.sheets, function (id, name) {
						if (id !== 'new') {
							var isMatch = (currentSelected && id == currentSelected);
							if (isMatch) exists = true;
							var selectedAttr = isMatch ? ' selected' : '';
							options += '<option value="' + id + '"' + selectedAttr + '>' + name + '</option>';
						}
					});
					select.html(options);

					// Only trigger change and load tabs if the pre-selected sheet actually exists in Drive
					if (exists && currentSelected) {
						select.val(currentSelected).trigger('change');
					} else {
						select.val('');
						$('#sheet_name').html('<option value="">Select Sheet</option>');
					}
				} else {
					var errMsg = (response.data && response.data.message) ? response.data.message : 'Could not fetch spreadsheets. Google API credentials may be invalid.';
					showAlert('error', errMsg);
					select.html('<option value="">Select Google Spreadsheet List</option>');
				}
			},
			error: function () {
				showAlert('error', 'Failed to communicate with server to fetch spreadsheets.');
				select.html('<option value="">Select Google Spreadsheet List</option>');
			}
		});
	}

	function loadWorksheetTabs(spreadsheetId) {
		if (!spreadsheetId) {
			return;
		}
		var select = $('#sheet_name');
		var currentSelected = select.data('selected') || select.val();

		select.html('<option value="">Loading sheet tabs...</option>');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_get_tabs',
				nonce: nonce,
				spreadsheet_id: spreadsheetId
			},
			success: function (response) {
				if (response.success && response.data && response.data.tabs) {
					var options = '<option value="">Select Sheet Tab</option>';
					$.each(response.data.tabs, function (index, name) {
						var selectedAttr = (name == currentSelected) ? ' selected' : '';
						options += '<option value="' + name + '"' + selectedAttr + '>' + name + '</option>';
					});
					options += '<option value="new">Create New Sheet</option>';
					select.html(options).trigger('change');
				} else {
					if ($('input[name="spreadsheet_selection"]:checked').val() === 'existing') {
						var errMsg = (response.data && response.data.message) ? response.data.message : 'Could not load spreadsheet tabs.';
						showAlert('error', errMsg);
					}
					select.html('<option value="">Select Sheet Tab</option>');
				}
			},
			error: function () {
				if ($('input[name="spreadsheet_selection"]:checked').val() === 'existing') {
					showAlert('error', 'Failed to fetch worksheet tabs.');
				}
				select.html('<option value="">Select Sheet Tab</option>');
			}
		});
	}

	$('#wpsslc-form-config').on('submit', function (e) {
		e.preventDefault();
		var btn = $(this).find('button[type="submit"]');

		// Clear previous inline errors
		$('#wpsslc-form-config .wpsslc-custom-input-box').removeClass('has-error');
		$('#wpsslc-form-config .wpsslc-field-error-msg').remove();
		$('.wpsslc-wizard-alert').remove();

		// Validate form selection if form_id select exists
		if ($('#form_id').length && !$('#form_id').val()) {
			showFieldError($('#form_id'), 'Please select a form.');
			return false;
		}

		var mode = $('input[name="spreadsheet_selection"]:checked').val() || 'new';
		if ('existing' === mode) {
			var spId = $('#spreadsheet_id').val();
			if (!spId) {
				showFieldError($('#spreadsheet_id'), 'Please select an existing spreadsheet.');
				return false;
			}
			var shName = $('#sheet_name').val();
			if (!shName) {
				showFieldError($('#sheet_name'), 'Please select a sheet tab.');
				return false;
			}
			if (shName === 'new') {
				var newShVal = ($('#new_sheet_name_existing').val() || '').trim();
				if (!newShVal) {
					showFieldError($('#new_sheet_name_existing'), 'Please enter a name for the new sheet tab.');
					return false;
				}
				// Check if a sheet tab with this name already exists in the dropdown
				var existingTabMatch = false;
				$('#sheet_name option').each(function () {
					var val = $(this).val();
					if (val && val !== 'new' && val.toLowerCase() === newShVal.toLowerCase()) {
						existingTabMatch = val;
						return false;
					}
				});
				if (existingTabMatch) {
					showFieldError($('#new_sheet_name_existing'), 'A sheet tab named "' + existingTabMatch + '" already exists in this spreadsheet. Please enter another name or select it from the dropdown above.');
					return false;
				}
			}
		} else {
			var newSpVal = $('#new_spreadsheet_name').val();
			if (!newSpVal || !newSpVal.trim()) {
				showFieldError($('#new_spreadsheet_name'), 'Please enter a name for the new spreadsheet.');
				return false;
			}
			var newShVal = $('#new_sheet_name').val();
			if (!newShVal || !newShVal.trim()) {
				showFieldError($('#new_sheet_name'), 'Please enter a sheet tab name.');
				return false;
			}
		}

		btn.prop('disabled', true).text('Saving form config...');

		var data = $(this).serialize() + '&action=wpsslc_setup_wizard_save_form&nonce=' + nonce;

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: data,
			success: function (response) {
				if (response.success) {
					window.location.href = (response.data && response.data.redirect_url) ? response.data.redirect_url : adminUrl + '&step=mapping&wizard=1';
				} else {
					showAlert('error', response.data.message);
					btn.prop('disabled', false).text('Save & Continue');
				}
			},
			error: function () {
				showAlert('error', 'An unexpected error occurred while saving.');
				btn.prop('disabled', false).text('Save & Continue');
			}
		});
	});

	// ----------------------------------------------------
	// STEP 4: FIELD MAPPING
	// ----------------------------------------------------
	if ($('#sortable').length) {
		$('#sortable').sortable({
			handle: '.drag-drop-handle:not(.disabled-pro-version)',
			placeholder: 'ui-sortable-placeholder',
			forcePlaceholderSize: true,
			opacity: 0.8,
			cursor: 'grabbing'
		});
	}

	// Prevent any confirmation popup alert when toggling/disabling headers in the setup wizard
	$(document).off('change', '.wpsslc_active');

	// Toggle links
	$('#selectall').on('click', function (e) {
		e.preventDefault();
		$('#sortable input.wpsslc_active').prop('checked', true);
	});

	$('#selectnone').on('click', function (e) {
		e.preventDefault();
		$('#sortable input.wpsslc_active').prop('checked', false);
	});

	// Inline Edit header name
	$(document).on('click', '.edit-pencil-icon-btn:not(.disabled-pro-version)', function (e) {
		e.preventDefault();
		var wrapper = $(this).closest('.orderSheet-left');
		wrapper.find('.contacttextfield').hide();
		$(this).hide();
		wrapper.find('.edit-header-input').show().focus();
	});

	$(document).on('blur', '.edit-header-input', function () {
		var input = $(this);
		var wrapper = input.closest('.orderSheet-left');
		var textVal = input.val().trim();
		if (textVal) {
			wrapper.find('.contacttextfield').text(textVal);
		}
		input.hide();
		wrapper.find('.contacttextfield').show();
		wrapper.find('.edit-pencil-icon-btn').show();
	});

	$(document).on('keypress', '.edit-header-input', function (e) {
		if (e.which === 13) { // Enter key
			e.preventDefault();
			$(this).blur();
		}
	});

	$('#wpsslc-mapping-form').on('submit', function (e) {
		e.preventDefault();
		var btn = $(this).find('button[type="submit"]');

		btn.prop('disabled', true).text('Saving field mappings...');

		var data = $(this).serialize() + '&action=wpsslc_setup_wizard_save_mapping&nonce=' + nonce;

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: data,
			success: function (response) {
				if (response.success) {
					window.location.href = (response.data && response.data.redirect_url) ? response.data.redirect_url : adminUrl + '&step=settings&wizard=1';
				} else {
					showAlert('error', response.data.message);
					btn.prop('disabled', false).text('Save & Continue');
				}
			},
			error: function () {
				showAlert('error', 'Failed to update mapping settings.');
				btn.prop('disabled', false).text('Save & Continue');
			}
		});
	});

	// ----------------------------------------------------
	// STEP 5: SETTINGS
	// ----------------------------------------------------
	$('#wpsslc-settings-form').on('submit', function (e) {
		e.preventDefault();
		var btn = $(this).find('button[type="submit"]');
		btn.prop('disabled', true).text('Saving options...');

		// Handle checkboxes serialize
		var dbSave = $('input[name="db_save"]').is(':checked') ? 'yes' : 'no';
		var freezeHeader = $('input[name="freeze_header"]').is(':checked') ? 'yes' : '';
		var formId = $('input[name="form_id"]').val();

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_save_settings',
				nonce: nonce,
				form_id: formId,
				db_save: dbSave,
				freeze_header: freezeHeader
			},
			success: function (response) {
				if (response.success) {
					window.location.href = (response.data && response.data.redirect_url) ? response.data.redirect_url : adminUrl + '&step=testing&wizard=1';
				} else {
					showAlert('error', response.data.message);
					btn.prop('disabled', false).text('Save & Continue');
				}
			},
			error: function () {
				showAlert('error', 'Failed to save settings.');
				btn.prop('disabled', false).text('Save & Continue');
			}
		});
	});

	// ----------------------------------------------------
	// STEP 5: TEST LIVE SYNC
	// ----------------------------------------------------
	$(document).on('click', '#wpsslc-run-test-btn', function (e) {
		e.preventDefault();
		var btn = $(this);
		var resultDiv = $('#wpsslc-test-result');
		var formId = $('#wpsslc-step-testing').data('form-id') || getQueryParam('form_id') || 0;

		btn.prop('disabled', true).text('Sending test data to Google Sheets...');
		resultDiv.hide();

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_run_test',
				nonce: nonce,
				form_id: formId
			},
			success: function (response) {
				btn.prop('disabled', false).text('Run Test Sync');
				if (response.success) {
					var linksHtml = '<div class="wpsslc-test-result-links">' +
						'<div class="wpsslc-test-result-row">' +
							'<div class="wpsslc-test-target-info"><strong>Item Synced:</strong> <span class="wpsslc-test-sheet-name">' + (response.data.test_item || 'Contact Form 7 Test Entry Row') + '</span></div>' +
							(response.data.spreadsheet_url ? 
								'<a href="' + response.data.spreadsheet_url + '" target="_blank" class="wpsslc-test-sheet-link">' +
								'View In Google Sheets ' +
								'<svg width="13" height="13" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">' +
								'<path d="M1.5 10.5L10.5 1.5M10.5 1.5H3.75M10.5 1.5V8.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>' +
								'</svg>' +
								'</a>' : '') +
						'</div>' +
						'</div>';

					var html = '<div class="wpsslc-test-result-card success">' +
						'<div class="wpsslc-test-result-header">' +
							'<span class="wpsslc-test-result-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#00a32a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M8 12l3 3 5-6"></path></svg></span>' +
							'<div class="wpsslc-test-result-title"><strong>Success:</strong> ' + response.data.message + '</div>' +
						'</div>' +
						linksHtml +
						'</div>';
					resultDiv.html(html).fadeIn();
					$('#wpsslc-continue-complete-btn').text('Finish Setup →');
				} else {
					var html = '<div class="wpsslc-test-result-card error">' +
						'<div class="wpsslc-test-result-header">' +
							'<span class="wpsslc-test-result-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d63638" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M15 9l-6 6M9 9l6 6"></path></svg></span>' +
							'<div class="wpsslc-test-result-title"><strong>Test Failed:</strong> ' + ((response.data && response.data.message) ? response.data.message : 'Unknown error during test sync.') + '</div>' +
						'</div>' +
						'</div>';
					resultDiv.html(html).fadeIn();
				}
			},
			error: function () {
				btn.prop('disabled', false).text('Run Test Sync');
				var html = '<div class="wpsslc-test-result-card error">' +
					'<div class="wpsslc-test-result-header">' +
						'<span class="wpsslc-test-result-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d63638" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M15 9l-6 6M9 9l6 6"></path></svg></span>' +
						'<div class="wpsslc-test-result-title"><strong>Error:</strong> Server connection failed while executing test sync.</div>' +
					'</div>' +
					'</div>';
				resultDiv.html(html).fadeIn();
			}
		});
	});

	// ----------------------------------------------------
	// STEP 7: COMPLETE
	// ----------------------------------------------------
	$('#wpsslc-wizard-finish').on('click', function (e) {
		e.preventDefault();
		finishWizard(adminUrl);
	});

	$('#wpsslc-wizard-view-settings').on('click', function (e) {
		e.preventDefault();
		finishWizard(cf7SettingsUrl);
	});

	function finishWizard(redirectUrl) {
		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'wpsslc_setup_wizard_complete',
				nonce: nonce
			},
			success: function () {
				window.location.href = redirectUrl;
			},
			error: function () {
				window.location.href = redirectUrl; // fallback
			}
		});
	}

	// Helper to extract query parameters
	function getQueryParam(name) {
		var results = new RegExp('[\?&]' + name + '=([^&#]*)').exec(window.location.href);
		if (results == null) {
			return null;
		}
		return decodeURI(results[1]) || 0;
	}

	function getUrlParameter(sParam) {
		var sPageURL = window.location.search.substring(1),
			sURLVariables = sPageURL.split('&'),
			sParameterName,
			i;

		for (i = 0; i < sURLVariables.length; i++) {
			sParameterName = sURLVariables[i].split('=');

			if (sParameterName[0] === sParam) {
				return sParameterName[1] === undefined ? true : decodeURIComponent(sParameterName[1]);
			}
		}
		return false;
	}
});

function wpsslcCopy(id, targetid) {
	var copyText = document.getElementById(id);
	var textArea = document.createElement("textarea");
	textArea.value = copyText ? copyText.textContent : "";
	document.body.appendChild(textArea);
	textArea.select();
	document.execCommand("Copy");
	textArea.remove();
	if (!jQuery("#" + targetid).hasClass("tooltip-click")) {
		jQuery("#" + targetid).addClass("tooltip-click");
		setTimeout(
			function () {
				jQuery("#" + targetid).removeClass("tooltip-click");
			},
			1000
		);
	}
}
