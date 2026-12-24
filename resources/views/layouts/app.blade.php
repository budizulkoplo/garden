<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#047857">
    <link rel="manifest" href="{{ request()->getBaseUrl() }}/admin.webmanifest">
    <link rel="icon" type="image/png" href="{{ asset('Logo-apk.png') . '?v=' . filemtime(public_path('Logo-apk.png')) }}">
    <link rel="apple-touch-icon" href="{{ request()->getBaseUrl() }}/employee-mobile-icons/icon-192.png">
    <title>Garden System - @yield('title')</title>

    <style>
        .garden-navigation-loading { position: fixed; inset: 0; z-index: 10000; display: grid; place-items: center; padding: 24px; background: rgba(10, 30, 24, .28); opacity: 0; visibility: hidden; transition: opacity .2s ease, visibility .2s ease; backdrop-filter: blur(3px); }
        .garden-navigation-loading.is-visible { opacity: 1; visibility: visible; }
        .garden-navigation-loading__card { width: min(100%, 300px); padding: 22px 24px 20px; border: 1px solid rgba(16, 185, 129, .14); border-radius: 20px; background: #fff; box-shadow: 0 18px 55px rgba(6, 40, 29, .2); text-align: center; transform: translateY(8px) scale(.98); transition: transform .2s ease; }
        .garden-navigation-loading.is-visible .garden-navigation-loading__card { transform: translateY(0) scale(1); }
        .garden-navigation-loading img { display: block; width: 150px; height: 120px; margin: 0 auto 4px; object-fit: contain; }
        .garden-navigation-loading__title { color: #075c43; font-size: 15px; font-weight: 700; }
        .garden-navigation-loading__message { margin-top: 4px; color: #71847b; font-size: 12px; }
        .garden-navigation-loading__track { height: 4px; margin-top: 16px; overflow: hidden; border-radius: 99px; background: #e7f3ed; }
        .garden-navigation-loading__bar { width: 42%; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #059669, #6ee7b7); animation: garden-loading-progress 1.15s ease-in-out infinite; }
        @keyframes garden-loading-progress { 0% { transform: translateX(-110%); } 100% { transform: translateX(250%); } }
        @media (prefers-reduced-motion: reduce) { .garden-navigation-loading, .garden-navigation-loading__card { transition: none; } .garden-navigation-loading__bar { animation-duration: 2.5s; } }
    </style>

    <style>
        body.garden-counter-workspace:not(.garden-counter-sidebar-open) .navbar-static-side { display:none!important; }
        body.garden-counter-workspace:not(.garden-counter-sidebar-open) #page-wrapper { margin-left:0!important; }
        body.garden-counter-workspace.garden-counter-sidebar-open .navbar-static-side { display:block!important; z-index:2200; }
        body.garden-counter-workspace.garden-counter-sidebar-open #page-wrapper { margin-left:220px!important; }
        body.garden-counter-workspace #wrapper { min-width:0; overflow-x:hidden; }
        body.garden-counter-workspace .wrapper-content { padding-right:8px; padding-left:8px; }
        @media (max-width:767px) {
            body.garden-counter-workspace.garden-counter-sidebar-open #page-wrapper { margin-left:0!important; }
            body.garden-counter-workspace.garden-counter-sidebar-open .navbar-static-side { width:220px!important; box-shadow:8px 0 24px rgba(0,0,0,.16); }
        }
    </style>

    <link rel="stylesheet" href="{!! asset('css/vendor.css') !!}" />
    <link rel="stylesheet" href="{!! asset('css/app.css') !!}" />
    <link rel="stylesheet" href="{{ asset('css/theme-emerald.css') . '?v=' . filemtime(public_path('css/theme-emerald.css')) }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/select2/select2.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/dataTables/datatables.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/toastr/toastr.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/sweetalert/sweetalert.css') }}" />

    @yield('styles')
</head>
<body class="{{ request()->routeIs('pos.index', 'preorders.index', 'preorders.create', 'preorders.edit') ? 'garden-counter-workspace' : '' }}">

  <div id="gardenNavigationLoading" class="garden-navigation-loading" role="status" aria-live="polite" aria-hidden="true">
      <div class="garden-navigation-loading__card">
          <img src="{{ asset('mg-anim.gif') }}" alt="">
          <div class="garden-navigation-loading__title">Membuka halaman</div>
          <div class="garden-navigation-loading__message">Mohon tunggu sebentar...</div>
          <div class="garden-navigation-loading__track" aria-hidden="true"><div class="garden-navigation-loading__bar"></div></div>
      </div>
  </div>

  <!-- Wrapper-->
    <div id="wrapper">

        <!-- Navigation -->
        @include('layouts.navigation')

        <!-- Page wraper -->
        <div id="page-wrapper" class="gray-bg">

            <!-- Page wrapper -->
            @include('layouts.topnavbar')

            <!-- Main view  -->
            @yield('content')

            <!-- Footer -->
            @include('layouts.footer')

        </div>
        <!-- End page wrapper-->

    </div>
    <!-- End wrapper-->

<script src="{!! asset('js/app.js') . '?v=' . filemtime(public_path('js/app.js')) !!}" type="text/javascript"></script>
<script src="{{ asset('js/plugins/metisMenu/jquery.metisMenu.js') }}"></script>
<script src="{{ asset('js/plugins/select2/select2.full.min.js') }}"></script>
<script src="{{ asset('js/plugins/dataTables/datatables.min.js') }}"></script>
<script src="{{ asset('js/plugins/toastr/toastr.min.js') }}"></script>
<script src="{{ asset('js/plugins/sweetalert/sweetalert.min.js') }}"></script>
<script>
    (function () {
        const overlay = document.getElementById('gardenNavigationLoading');
        if (!overlay) return;

        let showTimer;
        document.addEventListener('click', function (event) {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!link || link.target === '_blank' || link.hasAttribute('download')) return;

            let destination;
            try { destination = new URL(link.href, window.location.href); } catch (_) { return; }
            if (destination.origin !== window.location.origin) return;
            if (destination.pathname === window.location.pathname && destination.search === window.location.search) return;

            window.clearTimeout(showTimer);
            showTimer = window.setTimeout(function () {
                overlay.classList.add('is-visible');
                overlay.setAttribute('aria-hidden', 'false');
            }, 120);
        });

        window.addEventListener('pageshow', function () {
            window.clearTimeout(showTimer);
            overlay.classList.remove('is-visible');
            overlay.setAttribute('aria-hidden', 'true');
        });
    }());

    (function () {
        const edits = new WeakMap();
        const dispatchInput = (input) => input.dispatchEvent(new Event('input', { bubbles: true }));

        document.addEventListener('focusin', function (event) {
            const input = event.target;
            if (!(input instanceof HTMLInputElement) || input.type !== 'number' || input.value === '') return;

            edits.set(input, { previousValue: input.value, changed: false });
            input.value = '';
            dispatchInput(input);
        });

        document.addEventListener('input', function (event) {
            const input = event.target;
            const edit = input instanceof HTMLInputElement ? edits.get(input) : null;
            if (edit && input.value !== '') edit.changed = true;
        });

        document.addEventListener('focusout', function (event) {
            const input = event.target;
            if (!(input instanceof HTMLInputElement)) return;
            const edit = edits.get(input);
            if (!edit) return;

            if (!edit.changed && input.value === '') {
                input.value = edit.previousValue;
                dispatchInput(input);
            }
            edits.delete(input);
        });
    }());

    if (window.toastr) {
        window.toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-bottom-right',
            timeOut: 3500,
        };
        @if (session('success'))
            window.toastr.success(@json(session('success')));
        @endif
        @if (session('error'))
            window.toastr.error(@json(session('error')));
        @endif
        @if ($errors->any())
            window.toastr.error(@json($errors->first()));
        @endif
    }

    document.addEventListener('click', function (event) {
        const clickTarget = event.target instanceof Element ? event.target : null;
        if (!clickTarget) {
            return;
        }

        const closeModal = (modal) => {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            if (modal._returnFocusElement) {
                modal._returnFocusElement.focus();
            }
        };

        const modalOpenButton = clickTarget.closest('[data-open-modal]');
        const modalCloseButton = clickTarget.closest('[data-close-modal]');
        const modalId = modalOpenButton
            ? modalOpenButton.dataset.openModal
            : (modalCloseButton ? modalCloseButton.dataset.closeModal : null);
        if (modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                if (modalOpenButton) {
                    document.querySelectorAll('.simple-modal-overlay.is-open').forEach((openModal) => {
                        openModal.classList.remove('is-open');
                        openModal.setAttribute('aria-hidden', 'true');
                    });
                    document.body.classList.add('modal-open');
                    modal._returnFocusElement = modalOpenButton;
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                    const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
                    if (firstInput) {
                        firstInput.focus();
                    }
                } else {
                    closeModal(modal);
                }
            }
            return;
        }

        const openButton = clickTarget.closest('[data-open-form]');
        const closeButton = clickTarget.closest('[data-close-form]');
        const targetId = openButton
            ? openButton.dataset.openForm
            : (closeButton ? closeButton.dataset.closeForm : null);
        if (!targetId) {
            return;
        }

        const panel = document.getElementById(targetId);
        if (!panel) {
            return;
        }

        panel.hidden = Boolean(closeButton);
        if (openButton) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    document.addEventListener('click', function (event) {
        const overlay = event.target instanceof Element ? event.target.closest('.simple-modal-overlay.is-open') : null;
        if (overlay && overlay.dataset.static !== 'true' && event.target === overlay) {
            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            if (overlay._returnFocusElement) {
                overlay._returnFocusElement.focus();
            }
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        const modal = document.querySelector('.simple-modal-overlay.is-open');
        if (modal && modal.dataset.static !== 'true') {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            if (modal._returnFocusElement) {
                modal._returnFocusElement.focus();
            }
        }
    });

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-confirm-delete')) {
            return;
        }

        event.preventDefault();
        if (!window.swal) {
            if (window.confirm(form.dataset.confirmMessage || 'Data yang sudah dihapus tidak dapat dipulihkan. Lanjutkan?')) {
                form.submit();
            }
            return;
        }

        window.swal({
            title: form.dataset.confirmTitle || 'Hapus data ini?',
            text: form.dataset.confirmMessage || 'Data yang sudah dihapus tidak dapat dipulihkan.',
            type: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            closeOnConfirm: true,
        }, function (confirmed) {
            if (confirmed) {
                form.submit();
            }
        });
    });

    (function () {
        if (!window.jQuery) {
            return;
        }

        window.jQuery(function ($) {
            const searchInput = document.getElementById('menuSearch');
            const searchResultCount = document.getElementById('searchResultCount');

            if (searchInput) {
                let searchTimeout;

                searchInput.addEventListener('keyup', function () {
                    clearTimeout(searchTimeout);

                    searchTimeout = setTimeout(() => {
                        const keyword = this.value.toLowerCase().trim();
                        const menuItems = document.querySelectorAll('#side-menu > li:not(.nav-header):not(.search-bar)');
                        let visibleCount = 0;

                        menuItems.forEach((item) => {
                            const menuText = item.innerText.toLowerCase();

                            if (keyword === '') {
                                item.style.display = '';
                                visibleCount++;

                                const submenu = item.querySelector('.nav-second-level');
                                if (submenu) {
                                    const startOpen = item.dataset.startOpen === 'true';
                                    submenu.classList.remove('collapsing');
                                    submenu.classList.toggle('in', startOpen);
                                    submenu.classList.toggle('collapse', !startOpen);
                                    submenu.style.height = '';
                                    item.classList.toggle('active', startOpen);
                                    item.querySelector('.nav-section-heading')?.setAttribute('aria-expanded', startOpen ? 'true' : 'false');
                                }
                            } else if (menuText.includes(keyword)) {
                                item.style.display = '';
                                visibleCount++;

                                const submenu = item.querySelector('.nav-second-level');
                                if (submenu) {
                                    submenu.classList.remove('collapsing');
                                    submenu.classList.add('collapse', 'in');
                                    submenu.style.height = '';
                                    item.classList.add('active');
                                    item.querySelector('.nav-section-heading')?.setAttribute('aria-expanded', 'true');
                                }
                            } else {
                                item.style.display = 'none';
                            }
                        });

                        if (searchResultCount) {
                            searchResultCount.innerText = keyword === ''
                                ? ''
                                : (visibleCount > 0 ? visibleCount + ' menu ditemukan' : 'Tidak ada');
                        }
                    }, 100);
                });
            }

            $('.js-select2').each(function () {
                const $element = $(this);

                if ($element.hasClass('select2-hidden-accessible')) {
                    return;
                }

                $element.select2({
                    width: '100%',
                    dropdownAutoWidth: true,
                });
            });

            $('.js-datatable').each(function () {
                const $table = $(this);

                if ($.fn.DataTable.isDataTable(this) || $table.find('tbody [colspan]').length) {
                    return;
                }

                $table.DataTable({
                    pageLength: 10,
                    order: [],
                    language: {
                        search: 'Cari:',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                        paginate: {
                            previous: 'Prev',
                            next: 'Next',
                        },
                        zeroRecords: 'Data tidak ditemukan',
                        infoEmpty: 'Belum ada data',
                    },
                });
            });
        });
    }());
</script>

@section('scripts')
@show
<script src="{{ asset('js/money-input-format.js') . '?v=' . filemtime(public_path('js/money-input-format.js')) }}"></script>

<script>
    (function () {
        const installButton = document.querySelector('[data-admin-pwa-install]');
        const installHelp = document.querySelector('[data-admin-pwa-install-help]');
        let deferredInstallPrompt = null;

        function isInstalled() {
            return window.matchMedia('(display-mode: standalone)').matches
                || navigator.standalone === true;
        }

        function hideInstallButton() {
            installButton.hidden = true;
            installHelp.hidden = true;
            deferredInstallPrompt = null;
        }

        function showInstallHelp() {
            const isAppleMobile = /iPad|iPhone|iPod/.test(navigator.userAgent)
                || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            installHelp.textContent = isAppleMobile
                ? 'Untuk memasang di iPad, ketuk Bagikan lalu pilih "Tambahkan ke Layar Utama".'
                : 'Buka menu browser lalu pilih "Install aplikasi" atau "Tambahkan ke layar utama". Pastikan aplikasi dibuka melalui koneksi HTTPS.';
            installHelp.hidden = false;
        }

        if (isInstalled()) {
            hideInstallButton();
        }

        window.addEventListener('beforeinstallprompt', function (event) {
            if (isInstalled()) {
                hideInstallButton();
                return;
            }

            event.preventDefault();
            deferredInstallPrompt = event;
            installHelp.hidden = true;
        });

        installButton.addEventListener('click', async function () {
            if (!deferredInstallPrompt) {
                showInstallHelp();
                return;
            }

            const installPrompt = deferredInstallPrompt;
            deferredInstallPrompt = null;
            installHelp.hidden = true;

            try {
                await installPrompt.prompt();
                const choice = await installPrompt.userChoice;
                if (choice.outcome === 'accepted') {
                    hideInstallButton();
                } else {
                    showInstallHelp();
                }
            } catch (error) {
                console.error('Prompt instalasi Garden System gagal.', error);
                showInstallHelp();
            }
        });

        window.addEventListener('appinstalled', hideInstallButton);

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker
                    .register(@json(request()->getBaseUrl().'/garden-admin-sw.js'), {
                        scope: @json(request()->getBaseUrl().'/'),
                    })
                    .catch((error) => console.error('Service worker Garden System gagal didaftarkan.', error));
            });
        }
    }());
</script>

</body>
</html>
