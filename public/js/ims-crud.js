(function (window, $) {
    'use strict';

    var sessionExpiredPrompted = false;

    function handleSessionExpiry(xhr) {
        if (!xhr || (xhr.status !== 401 && xhr.status !== 419)) {
            return false;
        }
        if (sessionExpiredPrompted) {
            return true;
        }
        sessionExpiredPrompted = true;
        swal({
            title: 'Session expired',
            text: 'Your session has expired. Reload the page to sign in again.',
            type: 'warning',
            confirmButtonText: 'Reload Page',
            confirmButtonColor: '#0f766e'
        }).then(function () {
            window.location.reload();
        }).catch(function () {
            sessionExpiredPrompted = false;
        });
        return true;
    }

    window.imsToast = function (message, type) {
        var $stack = $('#ims-toast-stack');
        if (!$stack.length) {
            return;
        }
        var kind = type || 'success';
        var icon = kind === 'error' ? 'fa-exclamation-circle' : (kind === 'warning' ? 'fa-exclamation-triangle' : 'fa-check-circle');
        var $toast = $('<div class="ims-toast"></div>')
            .addClass('ims-toast-' + kind)
            .append($('<i class="fa ' + icon + '" aria-hidden="true"></i>'))
            .append($('<span></span>').text(message));

        $stack.append($toast);
        setTimeout(function () {
            $toast.fadeOut(180, function () { $toast.remove(); });
        }, 3000);
    };

    function extractMessage(xhr, fallback) {
        if (xhr && xhr.responseJSON) {
            if (xhr.responseJSON.message) {
                return xhr.responseJSON.message;
            }
            if (xhr.responseJSON.errors) {
                var keys = Object.keys(xhr.responseJSON.errors);
                if (keys.length && xhr.responseJSON.errors[keys[0]].length) {
                    return xhr.responseJSON.errors[keys[0]][0];
                }
            }
        }
        return fallback || 'Request failed. Please try again.';
    }

    function clearFormErrors($form) {
        $form.find('.form-group').removeClass('has-error');
        $form.find('.with-errors').text('');
        $form.find('.ims-form-alert').addClass('hidden').text('');
    }

    function showFormErrors($form, xhr) {
        if (handleSessionExpiry(xhr)) {
            return;
        }
        clearFormErrors($form);
        var json = xhr && xhr.responseJSON;

        if (json && json.errors) {
            var firstInput = null;
            Object.keys(json.errors).forEach(function (field) {
                var messages = json.errors[field];
                var $input = $form.find('[name="' + field + '"]');
                if ($input.length) {
                    var $group = $input.closest('.form-group');
                    $group.addClass('has-error');
                    $group.find('.with-errors').text(messages[0] || '');
                    if (!firstInput) {
                        firstInput = $input;
                    }
                }
            });

            if (firstInput) {
                firstInput.trigger('focus');
                return;
            }
        }

        var message = extractMessage(xhr, 'Unable to save changes. Please verify your input.');
        var $alert = $form.find('.ims-form-alert');
        if ($alert.length) {
            $alert.removeClass('hidden').text(message);
        } else {
            window.imsToast(message, 'error');
        }
    }

    // Global self-service Change Password modal handler
    $(function () {
        var $pwModal = $('#modal-password');
        var $pwForm = $('#form-change-password');
        if (!$pwForm.length) {
            return;
        }

        $pwModal.on('show.bs.modal', function () {
            $pwForm[0].reset();
            clearFormErrors($pwForm);
        });

        $pwModal.on('shown.bs.modal', function () {
            $pwForm.find('#account-current-password').trigger('focus');
        });

        $pwForm.on('submit', function (e) {
            e.preventDefault();
            if ($pwForm[0].checkValidity && !$pwForm[0].checkValidity()) {
                $pwForm[0].reportValidity();
                return false;
            }
            var $btn = $pwForm.find('button[type="submit"]');
            var label = $btn.text();
            $btn.prop('disabled', true).text('Updating...');
            clearFormErrors($pwForm);

            $.ajax({
                url: $pwForm.attr('action'),
                type: 'POST',
                data: $pwForm.serialize(),
                success: function (data) {
                    $pwModal.modal('hide');
                    window.imsToast((data && data.message) || 'Password updated.', 'success');
                },
                error: function (xhr) {
                    showFormErrors($pwForm, xhr);
                },
                complete: function () {
                    $btn.prop('disabled', false).text(label);
                }
            });
            return false;
        });
    });

    // Global Ctrl+K / Cmd+K Command Palette
    $(function () {
        var $palette = $('#modal-command-palette');
        var $input = $('#ims-cmd-input');
        var $results = $('#ims-cmd-results');
        if (!$palette.length) {
            return;
        }

        var searchUrl = $palette.data('search-url');
        var quickActions = $palette.data('quick-actions') || [];
        var debounceTimer = null;
        var activeIdx = 0;

        function renderItems(items) {
            $results.empty();
            activeIdx = 0;

            if (!items.length) {
                $results.html('<div class="ims-cmd-empty">No matching records or actions.</div>');
                return;
            }

            var grouped = {};
            items.forEach(function (item) {
                grouped[item.group] = grouped[item.group] || [];
                grouped[item.group].push(item);
            });

            var flatIdx = 0;
            Object.keys(grouped).forEach(function (group) {
                $results.append($('<div class="ims-cmd-group"></div>').text(group));
                grouped[group].forEach(function (item) {
                    var $link = $('<a class="ims-cmd-item" role="option"></a>')
                        .attr('href', item.url)
                        .toggleClass('is-active', flatIdx === 0)
                        .append($('<span></span>').text(item.title))
                        .append($('<small></small>').text(item.meta || ''));
                    $results.append($link);
                    flatIdx++;
                });
            });
        }

        function setActive(nextIdx) {
            var $items = $results.find('.ims-cmd-item');
            if (!$items.length) {
                return;
            }
            activeIdx = (nextIdx + $items.length) % $items.length;
            $items.removeClass('is-active').eq(activeIdx).addClass('is-active')[0].scrollIntoView({ block: 'nearest' });
        }

        $palette.on('show.bs.modal', function () {
            $input.val('');
            renderItems(quickActions);
        });

        $palette.on('shown.bs.modal', function () {
            $input.trigger('focus');
        });

        $input.on('input', function () {
            var q = $.trim($input.val());
            clearTimeout(debounceTimer);

            if (!q) {
                renderItems(quickActions);
                return;
            }

            var lower = q.toLowerCase();
            var matchedActions = quickActions.filter(function (a) {
                return a.title.toLowerCase().indexOf(lower) !== -1 || (a.meta || '').toLowerCase().indexOf(lower) !== -1;
            });

            debounceTimer = setTimeout(function () {
                $.getJSON(searchUrl, { q: q })
                    .done(function (res) {
                        renderItems((res.results || []).concat(matchedActions));
                    })
                    .fail(function (xhr) {
                        if (!handleSessionExpiry(xhr)) {
                            renderItems(matchedActions);
                        }
                    });
            }, 160);
        });

        $input.on('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                setActive(activeIdx + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setActive(activeIdx - 1);
            } else if (e.key === 'Enter') {
                var $active = $results.find('.ims-cmd-item.is-active');
                if ($active.length) {
                    e.preventDefault();
                    window.location.href = $active.attr('href');
                }
            }
        });

        $(document).on('keydown.imsCommandPalette', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if ($palette.hasClass('in')) {
                    $palette.modal('hide');
                } else {
                    $palette.modal('show');
                }
            }
        });
    });

    window.initCrudPage = function (config) {
        var $modal = $('#modal-form');
        var $form = $modal.find('form');
        var saveMethod = 'add';
        var submitting = false;

        var ajaxConfig = {
            url: config.ajaxUrl,
            error: function (xhr) {
                if (!handleSessionExpiry(xhr)) {
                    window.imsToast('Failed to load table data.', 'error');
                }
            }
        };

        if (typeof config.ajaxData === 'function') {
            ajaxConfig.data = config.ajaxData;
        }

        var table = $(config.tableSelector).DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            order: config.order || [[0, 'desc']],
            ajax: ajaxConfig,
            columns: config.columns,
            language: {
                processing: 'Loading records...',
                emptyTable: config.emptyMessage || 'No records yet.',
                zeroRecords: 'No matching records found.',
                search: '',
                searchPlaceholder: 'Search... (press /)'
            }
        });

        $modal.on('shown.bs.modal', function () {
            $form.find('input:visible, select:visible, textarea:visible').first().trigger('focus');
        });

        // Power-user keyboard shortcuts: "/" focuses search, "n" opens Add modal
        $(document).on('keydown.imsShortcuts', function (e) {
            if (e.ctrlKey || e.metaKey || e.altKey) {
                return;
            }
            var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            var isTyping = tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable);
            if (isTyping || $('.modal.in').length) {
                return;
            }
            if (e.key === '/') {
                e.preventDefault();
                $(config.tableSelector + '_filter input').trigger('focus').select();
            } else if (e.key === 'n' && typeof window.addForm === 'function') {
                e.preventDefault();
                window.addForm();
            }
        });

        window.addForm = function () {
            saveMethod = 'add';
            $form[0].reset();
            $form.find('#id').val('');
            $form.find('input[name=_method]').val('POST');
            clearFormErrors($form);
            $modal.find('.modal-title').text(config.addTitle || 'Add Record');
            if (typeof config.onAdd === 'function') {
                config.onAdd($form);
            }
            $modal.modal('show');
        };

        window.editForm = function (id) {
            saveMethod = 'edit';
            $form[0].reset();
            clearFormErrors($form);
            $form.find('input[name=_method]').val('PATCH');

            $.ajax({
                url: config.resourceUrl + '/' + id + '/edit',
                type: 'GET',
                dataType: 'JSON',
                success: function (data) {
                    $modal.find('.modal-title').text(config.editTitle || 'Edit Record');
                    $form.find('#id').val(data.id);

                    (config.fields || []).forEach(function (field) {
                        $form.find('#' + field).val(data[field]);
                    });

                    if (typeof config.onEdit === 'function') {
                        config.onEdit(data, $form);
                    }

                    $modal.modal('show');
                },
                error: function (xhr) {
                    if (!handleSessionExpiry(xhr)) {
                        window.imsToast(extractMessage(xhr, 'The selected record could not be loaded.'), 'error');
                    }
                }
            });
        };

        window.deleteData = function (id) {
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            swal({
                title: 'Delete this record?',
                text: config.deleteWarning || 'This action cannot be undone.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel'
            }).then(function () {
                $.ajax({
                    url: config.resourceUrl + '/' + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: csrfToken },
                    success: function (data) {
                        table.ajax.reload(null, false);
                        if (typeof config.onSuccess === 'function') {
                            config.onSuccess(data, 'delete');
                        }
                        window.imsToast((data && data.message) || 'Record deleted.', 'success');
                    },
                    error: function (xhr) {
                        if (!handleSessionExpiry(xhr)) {
                            swal({
                                title: 'Could not delete',
                                text: extractMessage(xhr, 'This record could not be deleted.'),
                                type: 'error'
                            }).catch(swal.noop);
                        }
                    }
                });
            }).catch(swal.noop);
        };

        $form.on('submit', function (e) {
            e.preventDefault();

            if (submitting) {
                return false;
            }

            if ($form[0].checkValidity && !$form[0].checkValidity()) {
                $form[0].reportValidity();
                return false;
            }

            var id = $form.find('#id').val();
            var url = saveMethod === 'add' ? config.resourceUrl : config.resourceUrl + '/' + id;
            var $submitBtn = $form.find('button[type="submit"]');
            var originalLabel = $submitBtn.text();

            submitting = true;
            clearFormErrors($form);
            $submitBtn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: url,
                type: 'POST',
                data: new FormData($form[0]),
                contentType: false,
                processData: false,
                success: function (data) {
                    $modal.modal('hide');
                    table.ajax.reload(null, false);
                    if (typeof config.onSuccess === 'function') {
                        config.onSuccess(data, saveMethod);
                    }
                    window.imsToast((data && data.message) || 'Changes saved.', 'success');
                },
                error: function (xhr) {
                    showFormErrors($form, xhr);
                },
                complete: function () {
                    submitting = false;
                    $submitBtn.prop('disabled', false).text(originalLabel);
                }
            });

            return false;
        });

        return table;
    };
})(window, window.jQuery);
