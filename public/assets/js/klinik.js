(function ($) {
    'use strict';

    // Attach CSRF token to all AJAX requests
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfNameMeta = document.querySelector('meta[name="csrf-name"]');
    if (csrfMeta && csrfNameMeta) {
        $.ajaxSetup({
            beforeSend: function (xhr, settings) {
                if (!/^(GET|HEAD|OPTIONS|TRACE)$/i.test(settings.type)) {
                    xhr.setRequestHeader('X-CSRF-TOKEN', csrfMeta.getAttribute('content'));
                }
            }
        });
    }

    // Sidebar toggle
    const body = document.body;
    if (localStorage.getItem('klinik_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
        body.classList.add('sidebar-collapsed');
    }

    $('#btnSidebarToggle').on('click', function () {
        if (window.innerWidth < 992) {
            body.classList.toggle('sidebar-mobile-open');
        } else {
            body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('klinik_sidebar_collapsed', body.classList.contains('sidebar-collapsed') ? '1' : '0');
        }
    });

    $('#klSidebarBackdrop').on('click', function () {
        body.classList.remove('sidebar-mobile-open');
    });

    // Quick Jump Command Palette (Ctrl+K / Cmd+K)
    const quickJumpModalEl = document.getElementById('modalQuickJump');
    const quickJumpInput = document.getElementById('quickJumpInput');
    if (quickJumpModalEl && quickJumpInput) {
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                const modal = bootstrap.Modal.getOrCreateInstance(quickJumpModalEl);
                modal.toggle();
            }
        });

        quickJumpModalEl.addEventListener('shown.bs.modal', function () {
            quickJumpInput.value = '';
            $('#quickJumpList .kl-cmd-item').show();
            quickJumpInput.focus();
        });

        quickJumpInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            $('#quickJumpList .kl-cmd-item').each(function () {
                const text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(q) !== -1);
            });
        });
    }

    // Global helper namespace
    window.KlinikUI = {
        formatRupiah: function (num) {
            const val = Math.round(Number(num) || 0);
            return 'Rp ' + val.toLocaleString('id-ID');
        },
        setBtnLoading: function ($btn, isLoading, loadingText) {
            if (!$btn || !$btn.length) return;
            if (isLoading) {
                $btn.data('orig-html', $btn.html());
                $btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1" role="status"></span>' + (loadingText || 'Menyimpan...')
                );
            } else {
                const orig = $btn.data('orig-html');
                if (orig) $btn.html(orig);
                $btn.prop('disabled', false);
            }
        },
        announceA11y: function (msg) {
            const live = document.getElementById('a11yLiveRegion');
            if (live && msg) {
                live.textContent = '';
                setTimeout(() => { live.textContent = msg; }, 50);
            }
        },
        toastSuccess: function (msg) {
            this.announceA11y(msg);
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: msg,
                timer: 2200,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        },
        toastError: function (msg) {
            const txt = msg || 'Terjadi kesalahan pada server.';
            this.announceA11y(txt);
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: txt,
                confirmButtonColor: '#0f766e'
            });
        },
        confirm: function (options) {
            return Swal.fire(Object.assign({
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0f766e',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }, options));
        }
    };

    // Auto-init DataTables on .js-datatable
    $(document).ready(function () {
        if ($.fn.DataTable) {
            $('.js-datatable').each(function () {
                if (!$.fn.DataTable.isDataTable(this)) {
                    $(this).DataTable({
                        pageLength: 15,
                        language: {
                            search: 'Cari:',
                            lengthMenu: 'Tampilkan _MENU_ data',
                            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                            infoEmpty: 'Tidak ada data',
                            zeroRecords: 'Data tidak ditemukan',
                            paginate: { previous: '‹', next: '›' }
                        }
                    });
                }
            });
        }

        // Smooth client-side status filter pills integrated with DataTables
        if ($.fn.DataTable && $('.kl-filter-pills[data-target-table]').length) {
            const activeStatusByTable = {};

            $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                const tableId = settings.nTable.getAttribute('id');
                if (!tableId || !(tableId in activeStatusByTable)) {
                    return true;
                }
                const wanted = activeStatusByTable[tableId];
                if (!wanted) return true;
                const rowNode = settings.aoData[dataIndex]?.nTr;
                return rowNode ? (rowNode.getAttribute('data-status') === wanted) : true;
            });

            $('.kl-filter-pills[data-target-table]').each(function () {
                const $group = $(this);
                const tableSelector = $group.data('target-table');
                const $table = $(tableSelector);
                if (!$table.length) return;
                const tableId = $table.attr('id');

                // Create sliding indicator pill
                const $indicator = $('<span class="kl-pill-indicator"></span>');
                $group.prepend($indicator).addClass('has-indicator');

                function moveIndicator($targetPill, instant) {
                    if (!$targetPill || !$targetPill.length) return;
                    const el = $targetPill[0];
                    if (instant) {
                        $indicator.css('transition', 'none');
                    }
                    $indicator.css({
                        width: el.offsetWidth + 'px',
                        height: el.offsetHeight + 'px',
                        transform: `translate3d(${el.offsetLeft}px, ${el.offsetTop}px, 0)`
                    });
                    if (instant) {
                        $indicator[0].offsetHeight; // force reflow
                        $indicator.css('transition', '');
                    }
                }

                const $initialPill = $group.find('.kl-filter-pill.active').first();
                const initial = $initialPill.data('status') || '';
                activeStatusByTable[tableId] = initial;
                moveIndicator($initialPill, true);

                $(window).on('resize', function () {
                    moveIndicator($group.find('.kl-filter-pill.active').first(), true);
                });

                if (initial && $.fn.DataTable.isDataTable($table)) {
                    $table.DataTable().draw();
                }

                $group.on('click', '.kl-filter-pill', function () {
                    const $pill = $(this);
                    if ($pill.hasClass('active')) return;

                    $group.find('.kl-filter-pill').removeClass('active');
                    $pill.addClass('active');
                    moveIndicator($pill, false);

                    const status = $pill.data('status') || '';
                    activeStatusByTable[tableId] = status;

                    const $wrap = $table.closest('.table-responsive');
                    $wrap.removeClass('is-revealed').addClass('kl-table-fade is-switching');
                    setTimeout(function () {
                        if ($.fn.DataTable.isDataTable($table)) {
                            $table.DataTable().draw();
                        }
                        $wrap.removeClass('is-switching').addClass('is-revealed');
                    }, 150);

                    const url = new URL(window.location.href);
                    if (status) {
                        url.searchParams.set('status', status);
                    } else {
                        url.searchParams.delete('status');
                    }
                    window.history.replaceState({}, '', url.toString());
                });
            });
        }

        // Soft sliding indicator for segmented tabs (.kl-rme-tabs)
        if (window.jQuery) {
            $('.kl-rme-tabs').each(function () {
                const $tabs = $(this);
                if ($tabs.hasClass('has-indicator')) return;

                const $indicator = $('<span class="kl-pill-indicator"></span>');
                $tabs.prepend($indicator).addClass('has-indicator');

                function moveTabIndicator($targetTab, instant) {
                    if (!$targetTab || !$targetTab.length) return;
                    const el = $targetTab[0];
                    const li = el.closest('.nav-item') || el;
                    const left = li === el ? el.offsetLeft : (li.offsetLeft + el.offsetLeft);
                    const top  = li === el ? el.offsetTop : (li.offsetTop + el.offsetTop);
                    if (instant) {
                        $indicator.css('transition', 'none');
                    }
                    $indicator.css({
                        width: el.offsetWidth + 'px',
                        height: el.offsetHeight + 'px',
                        transform: `translate3d(${left}px, ${top}px, 0)`
                    });
                    if (instant) {
                        $indicator[0].offsetHeight;
                        $indicator.css('transition', '');
                    }
                }

                const $initialTab = $tabs.find('.nav-link.active').first();
                moveTabIndicator($initialTab, true);

                $tabs.on('shown.bs.tab', '.nav-link', function () {
                    moveTabIndicator($(this), false);
                });

                $tabs.on('click', '.nav-link', function () {
                    moveTabIndicator($(this), false);
                });

                $(window).on('resize', function () {
                    moveTabIndicator($tabs.find('.nav-link.active').first(), true);
                });
            });
        }

        // Confirm delete forms
        $(document).on('submit', 'form.js-confirm-delete', function (e) {
            const form = this;
            if ($(form).data('confirmed')) return true;
            e.preventDefault();
            KlinikUI.confirm({
                title: 'Hapus Data?',
                text: $(form).data('message') || 'Data yang dihapus tidak dapat dikembalikan.',
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Ya, Hapus'
            }).then((res) => {
                if (res.isConfirmed) {
                    $(form).data('confirmed', true);
                    form.submit();
                }
            });
        });

        // Real-time Topbar Notifications Polling
        const $notifList = $('#notifDropdownList');
        const $notifBadge = $('#notifBadgeCount');
        if ($notifList.length) {
            function fetchNotifications() {
                $.get('/notifications/poll').done(function (res) {
                    const items = res.items || [];
                    if (items.length > 0) {
                        $notifBadge.text(items.length).removeClass('d-none');
                        let html = '';
                        items.forEach(function (it) {
                            html += '<li><a href="' + it.url + '" class="dropdown-item py-2 px-3 border-bottom d-flex align-items-start gap-2">' +
                                '<i class="bi ' + it.icon + ' fs-6 mt-1"></i>' +
                                '<div class="text-wrap"><div class="fw-semibold small text-dark">' + it.title + '</div>' +
                                '<div class="text-muted" style="font-size:0.74rem;">' + it.sub + '</div></div></a></li>';
                        });
                        $notifList.html(html);
                    } else {
                        $notifBadge.addClass('d-none');
                        $notifList.html('<li class="px-3 py-3 text-center text-muted small">Tidak ada notifikasi aktif saat ini.</li>');
                    }
                });
            }
            fetchNotifications();
            setInterval(fetchNotifications, 20000);
        }

        // Smooth page transition on internal navigation
        $(window).on('pageshow', function () {
            $('.kl-content').removeClass('is-leaving');
        });
        $(document).on('click', 'a[href]', function (e) {
            if (e.isDefaultPrevented() || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            const a = this;
            const href = a.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || a.target === '_blank' || a.hasAttribute('download')) return;
            if (a.hasAttribute('data-bs-toggle') || /\/(export|backup|template|print|kwitansi)\b/i.test(href)) return;
            if (a.origin !== window.location.origin) return;

            const $content = $('.kl-content');
            if (!$content.length) return;
            e.preventDefault();
            $content.addClass('is-leaving');
            setTimeout(function () {
                window.location.href = href;
            }, 125);
        });
    });
})(jQuery);

// WCAG 2.1 AA Runtime Enhancement: auto-pair labels, modal ARIA, close buttons, and icon-only button labels
document.addEventListener('DOMContentLoaded', function () {
    let autoId = 1;
    document.querySelectorAll('label.form-label:not([for])').forEach(function (lbl) {
        const parent = lbl.parentElement;
        if (!parent) return;
        const field = parent.querySelector('input:not([type="hidden"]), select, textarea');
        if (!field) return;
        if (!field.id) field.id = 'klAutoField_' + (autoId++);
        lbl.setAttribute('for', field.id);
    });

    document.querySelectorAll('.modal').forEach(function (modal) {
        const title = modal.querySelector('.modal-title');
        if (title && !modal.getAttribute('aria-labelledby')) {
            if (!title.id) title.id = (modal.id || 'klModal_' + (autoId++)) + 'Title';
            modal.setAttribute('aria-labelledby', title.id);
        }
    });

    document.querySelectorAll('.btn-close:not([aria-label])').forEach(function (btn) {
        btn.setAttribute('aria-label', 'Tutup');
    });

    document.querySelectorAll('button[title]:not([aria-label]), a[title]:not([aria-label])').forEach(function (el) {
        if (el.textContent.trim() === '') {
            el.setAttribute('aria-label', el.getAttribute('title'));
        }
    });
});
