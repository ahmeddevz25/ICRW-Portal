<!-- Core JS -->
<!-- build:js assets/vendor/js/core.js -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('admin') }}/assets/vendor/libs/jquery/jquery.js"></script>
<script src="{{ asset('admin') }}/assets/vendor/libs/popper/popper.js"></script>
<script src="{{ asset('admin') }}/assets/vendor/js/bootstrap.js"></script>
<script src="{{ asset('admin') }}/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>

<script src="{{ asset('admin') }}/assets/vendor/js/menu.js"></script>
<!-- endbuild -->

<!-- Vendors JS -->
<script src="{{ asset('admin') }}/assets/vendor/libs/apex-charts/apexcharts.js"></script>
<!-- Add in your layout head section if not already included -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Main JS -->
<script src="{{ asset('admin') }}/assets/js/main.js"></script>

<!-- Page JS -->
<script src="{{ asset('admin') }}/assets/js/dashboards-analytics.js"></script>

<!-- Place this tag in your head or just before your close body tag. -->
<script async defer src="https://buttons.github.io/buttons.js"></script>

<script>
    function confirmation(ev) {
        ev.preventDefault();
        var target = ev.currentTarget;
        var urlToRedirect = target.getAttribute('href') || target.dataset.url;
        var title = target.dataset.title || 'Are you sure?';
        var text = target.dataset.text || "You won't be able to revert this!";

        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            focusCancel: true,
            customClass: {
                confirmButton: 'btn btn-danger me-2',
                cancelButton: 'btn btn-outline-secondary'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    text: 'Please wait...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                window.location.href = urlToRedirect;
            }
        });
    }
</script>
<script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>

<!-- JS (before </body>) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<!-- Toastr Flash Messages -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "toast-top-right",
            "timeOut": "5000"
        };

        @if ($errors->any())
            @foreach ($errors->all() as $error)
                toastr.error(@json($error));
            @endforeach
        @endif

        @if (session('error'))
            toastr.error(@json(session('error')));
        @endif

        @if (session('success'))
            toastr.success(@json(session('success')));
        @endif
    });
</script>
<script>
    $(document).ready(function() {
        if ($('#example').length && !$.fn.DataTable.isDataTable('#example')) {
            $('#example').DataTable({
                ordering: false
            });
        }

        // Safeguard: Remove any inline onclick="...confirm..." on delete elements so SweetAlert2 handles them cleanly
        $('.action-btn-delete, .btn-delete, [data-confirm-delete]').removeAttr('onclick');

        // Global SweetAlert2 Confirmation for all delete buttons/links across all modules
        $(document).on('click', '.action-btn-delete, .btn-delete, .confirm-delete, [data-confirm-delete]', function(e) {
            // Let dedicated AJAX delete handlers manage their own requests
            if ($(this).hasClass('ajax-delete-btn') || $(this).hasClass('delete-page-btn') || $(this).hasClass('delete-section-btn') || $(this).hasClass('delete-store-ajax-btn') || $(this).hasClass('deletePlotBtn') || $(this).hasClass('deleteBlockBtn') || $(this).hasClass('deletePhaseBtn')) {
                return;
            }

            e.preventDefault();
            var btn = $(this);
            var url = btn.attr('href') || btn.data('url');
            var title = btn.data('title') || 'Are you sure?';
            var text = btn.data('text') || "You won't be able to revert this!";
            var confirmText = btn.data('confirm-text') || 'Yes, delete it!';
            var cancelText = btn.data('cancel-text') || 'Cancel';

            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: cancelText,
                reverseButtons: true,
                focusCancel: true,
                customClass: {
                    confirmButton: 'btn btn-danger me-2',
                    cancelButton: 'btn btn-outline-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    if (url && url !== '#' && !url.startsWith('javascript:')) {
                        Swal.fire({
                            title: 'Deleting...',
                            text: 'Please wait...',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        window.location.href = url;
                    } else if (btn.closest('form').length) {
                        btn.closest('form').submit();
                    }
                }
            });
        });

        // Global AJAX Delete Handler
        $(document).on('click', '.ajax-delete-btn', function(e) {
            e.preventDefault();
            var btn = $(this);
            var url = btn.data('url');
            var row = btn.closest('tr');

            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        headers: {
                            'Accept': 'application/json'
                        },
                        beforeSend: function() {
                            btn.prop('disabled', true);
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire(
                                    'Deleted!',
                                    response.message,
                                    'success'
                                );
                                // Remove row with fade out
                                row.fadeOut(300, function() {
                                    $(this).remove();
                                });
                            } else {
                                Swal.fire(
                                    'Error!',
                                    response.message ||
                                    'Failed to delete record.',
                                    'error'
                                );
                                btn.prop('disabled', false);
                            }
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Error!',
                                'Something went wrong.',
                                'error'
                            );
                            btn.prop('disabled', false);
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        });

        // Global AJAX Form Submission Handler with Button Loading Spinner
        $(document).on('submit', '.modal form, form.ajax-form', function(e) {
            var form = $(this);

            // Skip if explicitly opted out
            if (form.data('no-ajax') === true || form.hasClass('no-ajax')) {
                return true;
            }

            e.preventDefault();

            var submitBtn = form.find('button[type="submit"], input[type="submit"]');
            var originalBtnHtml = submitBtn.is('button') ? submitBtn.html() : submitBtn.val();

            // Set loading state on submit button
            submitBtn.prop('disabled', true);
            if (submitBtn.is('button')) {
                submitBtn.data('original-html', originalBtnHtml);
                submitBtn.html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Please wait...');
            } else {
                submitBtn.val('Please wait...');
            }

            // Remove existing validation highlights
            form.find('.is-invalid').removeClass('is-invalid');
            form.find('.invalid-feedback').remove();

            var formData = new FormData(this);

            $.ajax({
                url: form.attr('action'),
                type: form.attr('method') || 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.status || response.success) {
                        toastr.success(response.message || 'Operation completed successfully.');

                        // Close modal if inside one
                        var modalEl = form.closest('.modal');
                        if (modalEl.length) {
                            var bsModal = bootstrap.Modal.getInstance(modalEl[0]);
                            if (bsModal) {
                                bsModal.hide();
                            } else {
                                modalEl.modal('hide');
                            }
                        }

                        // If linked to an AJAX DataTable, reload table without refreshing entire page!
                        var tableSelector = form.data('ajax-table');
                        if (tableSelector && $(tableSelector).length && $.fn.DataTable.isDataTable(tableSelector)) {
                            $(tableSelector).DataTable().ajax.reload(null, false);
                            restoreSubmitBtn(submitBtn, originalBtnHtml);
                            form[0].reset();
                        } else {
                            // Smoothly refresh after brief feedback delay
                            setTimeout(function() {
                                window.location.reload();
                            }, 500);
                        }
                    } else {
                        restoreSubmitBtn(submitBtn, originalBtnHtml);
                        toastr.error(response.message || 'An error occurred.');
                    }
                },
                error: function(xhr) {
                    restoreSubmitBtn(submitBtn, originalBtnHtml);

                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        var errors = xhr.responseJSON.errors;
                        $.each(errors, function(field, messages) {
                            var input = form.find('[name="' + field + '"]');
                            if (!input.length) {
                                input = form.find('[name="' + field + '[]"]');
                            }
                            if (input.length) {
                                input.addClass('is-invalid');
                            }
                            $.each(messages, function(i, msg) {
                                toastr.error(msg);
                            });
                        });
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        toastr.error(xhr.responseJSON.message);
                    } else {
                        toastr.error('Something went wrong. Please try again.');
                    }
                }
            });
        });

        function restoreSubmitBtn(btn, originalHtml) {
            btn.prop('disabled', false);
            if (btn.is('button')) {
                btn.html(originalHtml);
            } else {
                btn.val(originalHtml);
            }
        }

    });
</script>

<!-- BreakZone SaaS Sidebar Controller -->
<script>
    (function() {
        function initBreakZoneSidebar() {
            var toggleBtn = document.getElementById('saas-sidebar-toggle');
            var toggleIcon = document.getElementById('saas-sidebar-toggle-icon');
            var mobileToggleBtn = document.getElementById('saas-mobile-toggle');
            var html = document.documentElement;
            var body = document.body;

            function syncIconState() {
                if (!toggleIcon) return;
                var isCollapsed = html.classList.contains('layout-menu-collapsed');
                if (window.innerWidth >= 1200) {
                    if (isCollapsed) {
                        toggleIcon.className = 'bx bx-chevron-right bx-sm align-middle';
                        if (toggleBtn) toggleBtn.setAttribute('title', 'Expand Sidebar');
                    } else {
                        toggleIcon.className = 'bx bx-chevron-left bx-sm align-middle';
                        if (toggleBtn) toggleBtn.setAttribute('title', 'Collapse Sidebar');
                    }
                } else {
                    toggleIcon.className = 'bx bx-chevron-left bx-sm align-middle';
                    if (toggleBtn) toggleBtn.setAttribute('title', 'Close Menu');
                }
            }

            function toggleSidebarState() {
                if (window.innerWidth >= 1200) {
                    // Desktop: Toggle collapsed state
                    var willCollapse = !html.classList.contains('layout-menu-collapsed');
                    if (willCollapse) {
                        html.classList.add('layout-menu-collapsed');
                        body.classList.add('layout-menu-collapsed');
                        try { localStorage.setItem('breakzone_sidebar_collapsed', 'true'); } catch(err) {}
                    } else {
                        html.classList.remove('layout-menu-collapsed');
                        body.classList.remove('layout-menu-collapsed');
                        try { localStorage.setItem('breakzone_sidebar_collapsed', 'false'); } catch(err) {}
                    }

                    // Reset menu body scroll position to top
                    var menuInner = document.querySelector('.saas-menu-inner');
                    if (menuInner) {
                        menuInner.scrollTop = 0;
                    }

                    syncIconState();

                    // Re-layout charts and data tables after smooth transition
                    setTimeout(function() {
                        window.dispatchEvent(new Event('resize'));
                    }, 280);
                } else {
                    // Mobile: Toggle drawer
                    html.classList.toggle('layout-menu-expanded');
                    body.classList.toggle('layout-menu-expanded');
                }
            }

            // Sync icon on startup
            syncIconState();

            // Toggle Button Click Handler (Arrow button)
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    if (window.innerWidth >= 1200) {
                        toggleSidebarState();
                    } else {
                        // Mobile: Close drawer
                        html.classList.remove('layout-menu-expanded');
                        body.classList.remove('layout-menu-expanded');
                    }
                });
            }

            // Hamburger in Header (Works on both desktop and mobile!)
            if (mobileToggleBtn) {
                mobileToggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleSidebarState();
                });
            }

            // Overlay Click to close mobile drawer
            $(document).on('click', '.layout-overlay', function() {
                html.classList.remove('layout-menu-expanded');
                body.classList.remove('layout-menu-expanded');
            });

            // Window resize watcher
            var resizeTimer = null;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    syncIconState();
                }, 150);
            });

            // Quick Module Search & Navigator
            var searchInput = document.getElementById('bzGlobalSearch');
            var searchDropdown = document.getElementById('bzSearchDropdown');
            var appModules = [
                { name: 'Dashboard', url: '{{ route("dashboard") }}', icon: 'bx-grid-alt' },
                { name: 'CMS Pages & Sections', url: '{{ route("cms.pages.index") }}', icon: 'bx-book-content' },
                { name: 'Site Settings & Global SEO', url: '{{ route("cms.settings.index") }}', icon: 'bx-cog' },
                { name: 'Users', url: '{{ route("users.index") }}', icon: 'bx-user-pin' },
                { name: 'Roles', url: '{{ route("roles") }}', icon: 'bx-shield-quarter' },
                { name: 'Permissions', url: '{{ route("permissions") }}', icon: 'bx-key' },
                { name: 'Activity Logs', url: '{{ route("logs.index") }}', icon: 'bx-history' },
                { name: 'Cache Clear', url: '{{ route("clearcache") }}', icon: 'bx-refresh' }
            ];

            if (searchInput && searchDropdown) {
                searchInput.addEventListener('input', function() {
                    var q = this.value.trim().toLowerCase();
                    if (!q) {
                        searchDropdown.style.display = 'none';
                        searchDropdown.innerHTML = '';
                        return;
                    }

                    var matches = appModules.filter(function(m) {
                        return m.name.toLowerCase().indexOf(q) !== -1;
                    });

                    if (matches.length === 0) {
                        searchDropdown.innerHTML = '<div class="px-3 py-2 text-muted small">No module found</div>';
                    } else {
                        var html = '';
                        matches.forEach(function(m) {
                            html += '<a href="' + m.url + '" class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded-2" style="font-size: 13px; font-weight: 600;">' +
                                        '<i class="bx ' + m.icon + ' text-primary"></i>' +
                                        '<span>' + m.name + '</span>' +
                                    '</a>';
                        });
                        searchDropdown.innerHTML = html;
                    }
                    searchDropdown.style.display = 'block';
                });

                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        var firstLink = searchDropdown.querySelector('a.dropdown-item');
                        if (firstLink) {
                            e.preventDefault();
                            window.location.href = firstLink.getAttribute('href');
                        }
                    } else if (e.key === 'Escape') {
                        searchDropdown.style.display = 'none';
                    }
                });

                document.addEventListener('click', function(e) {
                    if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
                        searchDropdown.style.display = 'none';
                    }
                });

                // Ctrl + K shortcut
                document.addEventListener('keydown', function(e) {
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                        e.preventDefault();
                        searchInput.focus();
                        searchInput.select();
                    }
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initBreakZoneSidebar);
        } else {
            initBreakZoneSidebar();
        }
    })();
</script>

@auth
<!-- Hidden Auto-Logout Form (Idle Timeout) -->
<form id="icrwIdleLogoutForm" action="{{ route('logout') }}" method="POST" style="display: none;">
    @csrf
    <input type="hidden" name="reason" value="idle">
</form>

<!-- ICRW Executive Idle Session Auto-Logout Guard (Wall-Clock + Multi-Tab Synced) -->
<script>
    (function () {
        const TIMEOUT_MINUTES = {{ max(1, min(240, (int) cms_setting('admin_idle_timeout_minutes', 15))) }};
        const TIMEOUT_MS = TIMEOUT_MINUTES * 60 * 1000;
        const WARNING_LEAD_MS = TIMEOUT_MINUTES <= 1 ? 15000 : 60000;
        const STORAGE_KEY = 'icrw_admin_last_activity';
        const LOGOUT_SYNC_KEY = 'icrw_admin_force_logout';

        let lastActivity = Date.now();
        let warningOpen = false;
        let isLoggingOut = false;
        let lastEventStamp = 0;

        try {
            localStorage.setItem(STORAGE_KEY, String(lastActivity));
            localStorage.removeItem(LOGOUT_SYNC_KEY);
        } catch (e) {}

        function recordActivity() {
            if (warningOpen || isLoggingOut) return;
            const now = Date.now();
            if (now - lastEventStamp < 3000) return; // Throttle to every 3s
            lastEventStamp = now;
            lastActivity = now;
            try {
                localStorage.setItem(STORAGE_KEY, String(now));
            } catch (e) {}
        }

        function triggerIdleLogout() {
            if (isLoggingOut) return;
            isLoggingOut = true;
            try {
                localStorage.setItem(LOGOUT_SYNC_KEY, String(Date.now()));
            } catch (e) {}

            if (typeof Swal !== 'undefined') {
                Swal.close();
            }

            const form = document.getElementById('icrwIdleLogoutForm');
            if (form) {
                form.submit();
            } else {
                window.location.href = "{{ route('login') }}";
            }
        }

        function keepSessionAlive() {
            warningOpen = false;
            lastActivity = Date.now();
            try {
                localStorage.setItem(STORAGE_KEY, String(lastActivity));
            } catch (e) {}

            fetch("{{ route('admin.keep-alive') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function (res) {
                if (res.status === 401) {
                    triggerIdleLogout();
                } else if (typeof toastr !== 'undefined') {
                    toastr.success('Session extended for another ' + TIMEOUT_MINUTES + ' minutes.');
                }
            }).catch(function () {});
        }

        function openWarningModal(secondsLeft) {
            if (warningOpen || isLoggingOut || typeof Swal === 'undefined') return;
            warningOpen = true;

            Swal.fire({
                title: 'Session About to Expire',
                html: 'No activity detected. For security, you will be automatically logged out in <strong id="icrwIdleCountdown" style="color: #092145;">' + secondsLeft + 's</strong>.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Stay Signed In',
                cancelButtonText: 'Logout Now',
                allowOutsideClick: false,
                allowEscapeKey: false,
                customClass: {
                    confirmButton: 'btn btn-primary me-2',
                    cancelButton: 'btn btn-outline-danger'
                },
                buttonsStyling: false
            }).then(function (result) {
                if (result.isConfirmed) {
                    keepSessionAlive();
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    triggerIdleLogout();
                }
            });
        }

        function checkIdleState() {
            if (isLoggingOut) return;

            // Sync across multiple open admin tabs
            try {
                const stored = parseInt(localStorage.getItem(STORAGE_KEY) || '0', 10);
                if (stored > lastActivity) {
                    lastActivity = stored;
                    if (warningOpen && (Date.now() - lastActivity) < (TIMEOUT_MS - WARNING_LEAD_MS)) {
                        warningOpen = false;
                        if (typeof Swal !== 'undefined') Swal.close();
                    }
                }
            } catch (e) {}

            const elapsed = Date.now() - lastActivity;
            const remainingMs = TIMEOUT_MS - elapsed;

            if (remainingMs <= 0) {
                triggerIdleLogout();
                return;
            }

            if (remainingMs <= WARNING_LEAD_MS) {
                const secs = Math.max(1, Math.ceil(remainingMs / 1000));
                if (!warningOpen) {
                    openWarningModal(secs);
                } else {
                    const el = document.getElementById('icrwIdleCountdown');
                    if (el) el.textContent = secs + 's';
                }
            }
        }

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (evt) {
            window.addEventListener(evt, recordActivity, { passive: true });
        });

        // Re-check immediately when user returns to this tab or unlocks screen
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                checkIdleState();
            }
        });
        window.addEventListener('focus', checkIdleState);

        // Sync forced logout across all open admin tabs
        window.addEventListener('storage', function (e) {
            if (e.key === LOGOUT_SYNC_KEY && e.newValue) {
                window.location.href = "{{ route('login') }}";
            }
        });

        // Global jQuery AJAX 401 session expiry redirect
        if (window.jQuery) {
            jQuery(document).ajaxError(function (event, xhr) {
                if (xhr && xhr.status === 401 && xhr.responseJSON && xhr.responseJSON.session_expired) {
                    window.location.href = xhr.responseJSON.redirect || "{{ route('login') }}";
                }
            });
        }

        setInterval(checkIdleState, 1000);
    })();
</script>

@can_perm('registrations.view')
<script>
    /**
     * Global Live Student Registration Notification Poller
     * - Updates sidebar "Registrations Desk" pending count badge in real-time
     * - Shows clickable Toastr notifications across all admin pages when a new student registers
     * - Notifies Registrations Desk page to live-refresh DataTable & KPI cards
     */
    (function () {
        const POLL_URL = "{{ route('registrations.live-poll') }}";
        const REG_DESK_URL = "{{ route('registrations.index') }}";
        const LAST_ID_KEY = 'icrw_admin_last_seen_reg_id';
        const POLL_INTERVAL_MS = 7000;
        let isPolling = false;

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function playNotificationChime() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;

                [880, 1174.66].forEach(function (freq, idx) {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                    gain.gain.setValueAtTime(0.001, now + idx * 0.11);
                    gain.gain.exponentialRampToValueAtTime(0.08, now + idx * 0.11 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.28);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.11);
                    osc.stop(now + idx * 0.11 + 0.3);
                });
            } catch (e) {}
        }

        function updateSidebarBadge(pendingCount) {
            const badge = document.getElementById('sidebarPendingRegBadge');
            if (!badge) return;
            const count = Number(pendingCount) || 0;
            badge.dataset.count = count;
            if (count > 0) {
                badge.textContent = count + ' New';
                badge.classList.remove('d-none');
            } else {
                badge.textContent = '0 New';
                badge.classList.add('d-none');
            }
        }

        function pollLiveRegistrations(silentOnly) {
            if (isPolling) return;
            if (document.hidden && !silentOnly) return;
            isPolling = true;

            let storedLastId = 0;
            try {
                storedLastId = parseInt(localStorage.getItem(LAST_ID_KEY) || '0', 10) || 0;
            } catch (e) {}

            fetch(POLL_URL + '?last_id=' + encodeURIComponent(storedLastId), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            })
            .then(function (res) {
                if (!res.ok) return null;
                return res.json();
            })
            .then(function (data) {
                if (!data || typeof data.latest_id === 'undefined') return;

                updateSidebarBadge(data.pending_count);

                const latestId = parseInt(data.latest_id, 10) || 0;

                // First load or database reset: sync last seen ID without spamming old records
                if (storedLastId === 0 || latestId < storedLastId) {
                    try { localStorage.setItem(LAST_ID_KEY, String(latestId)); } catch (e) {}
                } else if (Array.isArray(data.new_registrations) && data.new_registrations.length > 0) {
                    // Save latest ID immediately to prevent duplicate notifications across tabs
                    try { localStorage.setItem(LAST_ID_KEY, String(latestId)); } catch (e) {}

                    if (!silentOnly && typeof toastr !== 'undefined') {
                        playNotificationChime();
                        data.new_registrations.forEach(function (reg) {
                            const htmlMsg =
                                '<strong>' + escapeHtml(reg.student_name) + '</strong> registered for ' +
                                '<em>' + escapeHtml(reg.workshop_title) + '</em> (PKR ' + escapeHtml(reg.payment_amount) + ')' +
                                '<br><small style="opacity:0.9;">ID: ' + escapeHtml(reg.registration_code) + ' &bull; Click to view</small>';

                            toastr.info(htmlMsg, 'New Student Registration!', {
                                closeButton: true,
                                progressBar: true,
                                timeOut: 10000,
                                extendedTimeOut: 4000,
                                positionClass: 'toast-top-right',
                                onclick: function () {
                                    window.location.href = REG_DESK_URL;
                                }
                            });
                        });
                    }
                }

                // Notify Registrations Desk page (if open) to update KPIs & DataTable live
                window.dispatchEvent(new CustomEvent('icrw:registrations-updated', { detail: data }));
            })
            .catch(function () {})
            .finally(function () {
                isPolling = false;
            });
        }

        // Expose globally so Verify/Reject actions can refresh KPIs & sidebar badge immediately
        window.refreshAdminRegLiveStatus = function () {
            pollLiveRegistrations(true);
        };

        // Initial check after page settles, then poll periodically
        setTimeout(function () { pollLiveRegistrations(false); }, 1500);
        setInterval(function () { pollLiveRegistrations(false); }, POLL_INTERVAL_MS);

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                pollLiveRegistrations(false);
            }
        });
    })();
</script>
@endcan_perm
@endauth


