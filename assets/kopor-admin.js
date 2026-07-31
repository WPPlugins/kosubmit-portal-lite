jQuery(document).ready(function($) {

    console.log('kosubmit portal lite JS Loaded - Version 12.2.3 (Compliant)');

    // --- 1. Tab Switching Logic & Memory ---
    var forceSettings = $('.kopor-toast-trigger').length > 0;
    var activeTab = forceSettings ? 'settings' : (localStorage.getItem('koporActiveTab') || 'submissions');
    
    // Initial load state
    $('.kopor-tab-button').removeClass('active');
    $('.kopor-tab-content').removeClass('active');
    $('.kopor-tab-button[data-tab="' + activeTab + '"]').addClass('active');
    $('#' + activeTab).addClass('active');

    $('.kopor-tab-button').on('click', function() {
        var targetTab = $(this).data('tab');
        
        $('.kopor-tab-button').removeClass('active');
        $('.kopor-tab-content').removeClass('active');
        
        $(this).addClass('active');
        $('#' + targetTab).addClass('active');
        
        // Save state to browser memory!
        localStorage.setItem('koporActiveTab', targetTab);
    });

    // --- 1.5 Process Server-Side Toasts ---
    $('.kopor-toast-trigger').each(function() {
        var msg = $(this).data('message');
        var type = $(this).data('type');
        setTimeout(function() { koporShowToast(msg, type); }, 100); 
        $(this).remove(); // clean up DOM
    });

    // --- 2. 🔒 Save Button Handler for Admin Controls (SMART SAVING) ---
    
    // Store initial values so we only fire AJAX if something actually changed
    $('.kopor-assign-select-manual').each(function() {
        $(this).data('initial-value', $(this).val());
    });
    $('.kopor-status-select-manual').each(function() {
        $(this).data('initial-value', $(this).val());
    });

    $(document).on('click', '.kopor-save-admin-controls', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var entryId = $button.data('entry-id');
        var assignNonce = $button.data('assign-nonce');
        var statusNonce = $button.data('status-nonce');
        var $statusSpan = $('#admin-controls-status-' + entryId);
        
        var $staffSelect = $('.kopor-assign-select-manual[data-entry-id="' + entryId + '"]');
        var $statusSelect = $('.kopor-status-select-manual[data-entry-id="' + entryId + '"]');
        
        var newStaff = $staffSelect.val() || '';
        var initialStaff = $staffSelect.data('initial-value') || '';

        var newStatus = $statusSelect.val() || '';
        var initialStatus = $statusSelect.data('initial-value') || '';

        var doStaff = (newStaff != initialStaff);
        var doStatus = (newStatus != initialStatus);
        
        if (!doStaff && !doStatus) {
            koporShowToast('No changes made.', 'info');
            return;
        }
        
        $button.prop('disabled', true).text('Saving...');
        
        var savedCount = 0;
        var totalSaves = (doStaff ? 1 : 0) + (doStatus ? 1 : 0);
        var errors = [];
        
        // 1. Save Staff Assignment (Only if changed)
        if (doStaff) {
            $.ajax({
                url: kopor_ajax.ajaxurl,
                type: 'POST',
                cache: false,
                data: {
                    action: 'kopor_ajax_assign_staff',
                    nonce: assignNonce,
                    entry_id: entryId,
                    staff_login: newStaff
                },
                success: function(response) {
                    savedCount++;
                    
                    if (!response.success) {
                        errors.push('Staff assignment: ' + (response.data || 'Unknown error'));
                    } else {
                        // Update initial value so subsequent clicks don't fire redundantly
                        $staffSelect.data('initial-value', newStaff);
                        
                        // Update Overview Card dynamically
                        var $overviewStaff = $('.kopor-overview-card .kopor-detail-item:contains("Assigned Staff")').find('span').not('strong');
                        if ($overviewStaff.length) {
                            var displayStaff = newStaff ? $staffSelect.find('option:selected').text().trim() : 'Unassigned';
                            $overviewStaff.text(displayStaff);
                        }
                    }
                    checkComplete();
                },
                error: function() {
                    savedCount++;
                    errors.push('Staff assignment network error');
                    checkComplete();
                }
            });
        }
        
        // 2. Save Status (Only if changed)
        if (doStatus) {
            $.ajax({
                url: kopor_ajax.ajaxurl,
                type: 'POST',
                cache: false,
                data: {
                    action: 'kopor_update_submission_status',
                    nonce: statusNonce,
                    entry_id: entryId,
                    new_status: newStatus
                },
                success: function(response) {
                    savedCount++;
                    
                    if (!response.success) {
                        errors.push('Status update: ' + (response.data || 'Unknown error'));
                    } else {
                        $statusSelect.data('initial-value', newStatus);
                        
                        var newStatusSlug = response.data.new_status_slug;
                        var newStatusText = response.data.new_status_text;
                        
                        // Update Overview Card - Status Badge dynamically
                        var $statusBadge = $('.kopor-overview-card .kopor-status-badge');
                        if ($statusBadge.length) {
                            $statusBadge
                                .removeClass(function(index, className) {
                                    return (className.match(/\bkopor-status-\S+/g) || []).join(' ');
                                })
                                .addClass('kopor-status-badge kopor-status-' + newStatusSlug)
                                .text(newStatusText);
                        }
                    }
                    checkComplete();
                },
                error: function() {
                    savedCount++;
                    errors.push('Status update network error');
                    checkComplete();
                }
            });
        }
        
        function checkComplete() {
            if (savedCount >= totalSaves) {
                $button.prop('disabled', false).text('Save Changes');
                
                if (errors.length === 0) {
                    koporShowToast('Changes saved successfully!', 'success');
                } else {
                    koporShowToast(errors.join('. '), 'error'); 
                }
            }
        }
    });

    // --- 4. MODAL Triggers ---
    $(document).on('click', '.kopor-modal-trigger', function(e) {
        e.preventDefault();
        
        var targetId = $(this).data('target');
        var $formContainer = $(targetId);
        
        if ($('.kopor-modal-overlay').length === 0) {
            $('body').append('<div class="kopor-modal-overlay"><div class="kopor-modal-content"><button class="kopor-modal-close" aria-label="Close">×</button><div class="kopor-modal-inner"></div></div></div>');
        }
        
        var $overlay = $('.kopor-modal-overlay');
        var $modalInner = $overlay.find('.kopor-modal-inner');
        
        $formContainer.data('original-parent', $formContainer.parent());
        
        $formContainer.css('display', 'block');
        $formContainer.appendTo($modalInner);
        
        $overlay.fadeIn(300);
        $('body').css('overflow', 'hidden');
    });
    
    $(document).on('click', '.kopor-modal-close', function() {
        var $overlay = $('.kopor-modal-overlay');
        var $modalInner = $overlay.find('.kopor-modal-inner');
        
        $modalInner.find('.kopor-hidden-form-container').each(function() {
            var $form = $(this);
            var $originalParent = $form.data('original-parent');
            if ($originalParent && $originalParent.length) {
                $form.css('display', 'none');
                $form.appendTo($originalParent);
            }
        });
        
        $overlay.fadeOut(300, function() {
            $('body').css('overflow', ''); 
        });
    });
    
    $(document).on('click', '.kopor-modal-overlay', function(e) {
        if ($(e.target).is('.kopor-modal-overlay')) {
            $(this).find('.kopor-modal-close').click();
        }
    });
    
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && $('.kopor-modal-overlay').is(':visible')) {
            $('.kopor-modal-close').click();
        }
    });

    // --- 5. Filter Reset ---
    $('.kopor-filter-form').on('submit', function() {
        $(this).find('input[name="kopor_paged"]').val('1');
    });
    
    // --- 6. Auto-refresh ONLY for main list views ---
    if (!window.location.search.includes('entry_id=')) {
        var lastRefreshTime = Date.now();
        var refreshInterval = 30000; 
        
        var checkForNewEntries = function() {
            if ($('input:focus, select:focus, textarea:focus').length > 0) {
                return;
            }
            
            $.ajax({
                url: kopor_ajax.ajaxurl,
                type: 'POST',
                cache: false,
                data: {
                    action: 'kopor_check_new_entries',
                    nonce: kopor_ajax.v5_nonce,
                    last_check: Math.floor(lastRefreshTime / 1000)
                },
                success: function(response) {
                    if (response.success && response.data.has_new_entries) {
                        var $notification = $('<div class="kopor-new-entries-notification">' +
                            '🔄 New entries available. <a href="#" class="kopor-refresh-now">Refresh now</a>' +
                            '</div>');
                        
                        if ($('.kopor-new-entries-notification').length === 0) {
                            $('.kopor-submissions-wrapper').prepend($notification);
                            setTimeout(function() {
                                $notification.fadeOut(300, function() {
                                    $(this).remove();
                                });
                            }, 10000);
                        }
                        lastRefreshTime = Date.now();
                    }
                }
            });
        };
        
        setTimeout(checkForNewEntries, 5000);
        setInterval(checkForNewEntries, refreshInterval);
        
        $(document).on('click', '.kopor-refresh-now', function(e) {
            e.preventDefault();
            location.reload();
        });
    }

    // --- 7. Delete Staff Notes (AJAX DOM UPDATE) ---
    $(document).on('click', '.kopor-delete-staff-note', function(e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to delete this staff note? This action cannot be undone.')) {
            return;
        }
        
        var $button = $(this);
        var entryId = $button.data('entry-id');
        var metaKey = $button.data('meta-key');
        var $row = $button.closest('tr');
        
        $button.prop('disabled', true).text('⏳');
        
        $.ajax({
            url: kopor_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'kopor_delete_staff_note',
                nonce: kopor_ajax.v5_nonce,
                entry_id: entryId,
                meta_key: metaKey
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $row.remove();
                        // Handle Empty State dynamically
                        if ($('#kopor-staff-notes-body tr').length === 0) {
                            $('#kopor-staff-notes-table').hide();
                            $('#kopor-empty-staff-notes').fadeIn();
                        }
                    });
                    koporShowToast('Note deleted', 'info');
                } else {
                    koporShowToast(response.data || 'Failed to delete note', 'error');
                    $button.prop('disabled', false).text('❌');
                }
            }
        });
    });

    // --- 8. Delete Document Requests (AJAX DOM UPDATE) ---
    $(document).on('click', '.kopor-delete-doc-request', function(e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to delete this document request? This action cannot be undone.')) {
            return;
        }
        
        var $button = $(this);
        var entryId = $button.data('entry-id');
        var metaKey = $button.data('meta-key');
        var $row = $button.closest('tr');
        
        $button.prop('disabled', true).text('⏳');
        
        $.ajax({
            url: kopor_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'kopor_delete_doc_request',
                nonce: kopor_ajax.v5_nonce,
                entry_id: entryId,
                meta_key: metaKey
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $row.remove();
                        // Handle Empty State dynamically
                        if ($('#kopor-doc-requests-body tr').length === 0) {
                            $('#kopor-doc-requests-table').hide();
                            $('#kopor-empty-doc-requests').fadeIn();
                        }
                    });
                    koporShowToast('Request deleted', 'info');
                } else {
                    koporShowToast(response.data || 'Failed to delete request', 'error');
                    $button.prop('disabled', false).text('❌');
                }
            }
        });
    });

    // --- 9. Delete Uploaded Document ---
    $(document).on('click', '.kopor-delete-document', function(e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
            return;
        }
        
        var $button = $(this);
        var entryId = $button.data('entry-id');
        var documentEntryId = $button.data('document-entry-id');
        var nonce = $button.data('nonce');
        
        $button.prop('disabled', true).text('⏳');
        
        $.ajax({
            url: kopor_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'kopor_delete_uploaded_document',
                entry_id: entryId,
                document_entry_id: documentEntryId,
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    $button.closest('tr').fadeOut(300, function() { $(this).remove(); });
                    koporShowToast('Document deleted successfully', 'success');
                } else {
                    koporShowToast(response.data || 'Failed to delete document', 'error');
                    $button.prop('disabled', false).text('❌');
                }
            }
        });
    });

    // --- 10. AJAX - Add Staff Note (INSTANT INJECTION) ---
    $(document).on('click', '.kopor-add-note-btn', function(e) {
        e.preventDefault();
        var $button = $(this);
        var $form = $button.closest('.kopor-notes-form');
        var $textarea = $form.find('textarea[name="kopor_staff_notes"]');
        var entryId = $button.data('entry-id');
        var nonce = $button.data('nonce');
        var noteText = $textarea.val().trim();
        
        if (!noteText) {
            koporShowToast('Please enter a note before saving.', 'error');
            return;
        }
        
        $button.prop('disabled', true).text('Saving...');
        
        $.ajax({
            url: kopor_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'kopor_add_staff_note',
                nonce: nonce,
                entry_id: entryId,
                note_text: noteText
            },
            success: function(response) {
                if (response.success) {
                    koporShowToast('Note added successfully!', 'success');
                    $textarea.val(''); // Clear the input
                    
                    // Manage UI state
                    $('#kopor-empty-staff-notes').hide();
                    $('#kopor-staff-notes-table').show();
                    
                    // Slide down the new row smoothly
                    var $newRow = $(response.data.html);
                    $('#kopor-staff-notes-body').prepend($newRow);
                    $newRow.slideDown(300);
                    
                } else {
                    koporShowToast(response.data || 'Failed to add note', 'error');
                }
                $button.prop('disabled', false).text('Add Note');
            }
        });
    });

    // --- 11. AJAX - Add Document Request (INSTANT INJECTION) ---
    $(document).on('click', '.kopor-add-doc-request-btn', function(e) {
        e.preventDefault();
        var $button = $(this);
        var $form = $button.closest('.kopor-doc-request-form');
        var $textarea = $form.find('textarea[name="kopor_doc_request_text"]');
        var entryId = $button.data('entry-id');
        var nonce = $button.data('nonce');
        var requestText = $textarea.val().trim();
        
        if (!requestText) {
            koporShowToast('Please enter a request message before saving.', 'error');
            return;
        }
        
        $button.prop('disabled', true).text('Sending...');
        
        $.ajax({
            url: kopor_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'kopor_add_doc_request',
                nonce: nonce,
                entry_id: entryId,
                request_text: requestText
            },
            success: function(response) {
                if (response.success) {
                    koporShowToast('Document request sent!', 'success');
                    $textarea.val(''); // Clear the input
                    
                    // Manage UI state
                    $('#kopor-empty-doc-requests').hide();
                    $('#kopor-doc-requests-table').show();
                    
                    // Slide down the new row smoothly
                    var $newRow = $(response.data.html);
                    $('#kopor-doc-requests-body').prepend($newRow);
                    $newRow.slideDown(300);
                    
                    // Update main status badge to Awaiting Docs
                    var $statusBadge = $('.kopor-overview-card .kopor-status-badge');
                    if ($statusBadge.length) {
                        $statusBadge
                            .removeClass(function(index, className) {
                                return (className.match(/\bkopor-status-\S+/g) || []).join(' ');
                            })
                            .addClass('kopor-status-badge kopor-status-awaiting_client_docs')
                            .text('Awaiting Client Documents');
                    }
                    
                } else {
                    koporShowToast(response.data || 'Failed to send request', 'error');
                }
                $button.prop('disabled', false).text('Send Request');
            }
        });
    });

    // --- 12. Toast Notification System (MODERNIZED) ---
    function koporShowToast(message, type) {
        type = type || 'info'; 
        
        var $container = $('#kopor-toast-container');
        if (!$container.length) {
            $('body').append('<div id="kopor-toast-container" class="kopor-toast-container"></div>');
            $container = $('#kopor-toast-container');
        }
        
        // Removed hardcoded emojis to rely on sleek CSS styling
        var $toast = $('<div class="kopor-toast kopor-toast-' + type + '"><span class="kopor-toast-msg">' + message + '</span></div>');
        
        $container.append($toast);
        
        setTimeout(function() { $toast.addClass('show'); }, 10);
        
        setTimeout(function() {
            $toast.removeClass('show');
            setTimeout(function() { $toast.remove(); }, 300);
        }, 4000);
    }

    // --- 13. Collapsible Filter Toggle ---
    var hasActiveFilters = false;
    $('.kopor-filter-form select, .kopor-filter-form input[type="date"]').each(function() {
        if ($(this).val()) {
            hasActiveFilters = true;
            return false;
        }
    });
    
    if ($('.kopor-filter-form').length) {
        var toggleHtml = '<div class="kopor-filter-toggle"><h3>Filters</h3><span class="kopor-filter-toggle-icon">▼</span></div>';
        $('.kopor-filter-form').before(toggleHtml);
        $('.kopor-filter-form').wrap('<div class="kopor-filter-content' + (hasActiveFilters ? ' show' : '') + '"></div>');
        
        if (hasActiveFilters) {
            $('.kopor-filter-toggle').addClass('active');
        }
    }
    
    $(document).on('click', '.kopor-filter-toggle', function() {
        $(this).toggleClass('active');
        $(this).next('.kopor-filter-content').toggleClass('show');
    });

    // --- 14. Staff Management ---

    $(document).on('click', '.kopor-delete-staff-btn', function(e) {
        e.preventDefault();
        var username = $(this).data('username');
        if (!confirm('Delete ' + username + '? This cannot be undone.')) return;
        
        var $btn = $(this);
        var userId = $btn.data('user-id');
        var nonce = $btn.attr('data-nonce'); // FIX: Forces fresh DOM read
        var $row = $btn.closest('tr');
        
        $btn.prop('disabled', true).text('...');
        
        $.ajax({
            url: kopor_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'kopor_delete_staff',
                user_id: userId,
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() { $(this).remove(); });
                    koporShowToast('Staff user deleted', 'success');
                } else {
                    koporShowToast(response.data || 'Failed to delete user', 'error');
                    $btn.prop('disabled', false).text('Delete');
                }
            },
            error: function(xhr, status, error) {
                koporShowToast('Server error: ' + error, 'error');
                $btn.prop('disabled', false).text('Delete');
            }
        });
    });
});