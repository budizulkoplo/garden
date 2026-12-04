<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('logo-garden.png') . '?v=' . filemtime(public_path('logo-garden.png')) }}">
    <title>Garden System - @yield('title')</title>

    <style>
        .garden-loading { position: fixed; inset: 0; z-index: 10000; display: none; align-items: center; justify-content: center; flex-direction: column; gap: 10px; background: #fff; color: #087f5b; font-weight: 600; }
        .garden-loading.is-visible { display: flex; }
        .garden-loading img { display: block; width: 320px; height: 320px; object-fit: contain; }
    </style>

    <link rel="stylesheet" href="{!! asset('css/vendor.css') !!}" />
    <link rel="stylesheet" href="{!! asset('css/app.css') !!}" />
    <link rel="stylesheet" href="{{ asset('css/theme-emerald.css') . '?v=' . filemtime(public_path('css/theme-emerald.css')) }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/select2/select2.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/dataTables/datatables.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/toastr/toastr.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/plugins/sweetalert/sweetalert.css') }}" />

</head>
<body>

  <div id="gardenLoading" class="garden-loading" role="status" aria-live="polite" aria-hidden="true">
      <img src="{{ asset('mg-anim.gif') }}" alt="">
      <span>Memuat data...</span>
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
        const loading = document.getElementById('gardenLoading');
        if (!loading) return;
        const showLoading = () => {
            loading.classList.add('is-visible');
            loading.setAttribute('aria-hidden', 'false');
        };
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (form instanceof HTMLFormElement && form.method.toLowerCase() !== 'dialog') showLoading();
        });
        document.addEventListener('click', function (event) {
            const target = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!target || target.target === '_blank' || target.hasAttribute('download') || target.getAttribute('href').startsWith('#')) return;
            const url = new URL(target.href, window.location.href);
            if (url.origin === window.location.origin && url.pathname === window.location.pathname && url.search === window.location.search) return;
            showLoading();
        });
        window.addEventListener('pageshow', function () {
            loading.classList.remove('is-visible');
            loading.setAttribute('aria-hidden', 'true');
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
                    modal._returnFocusElement = modalOpenButton;
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                    const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
                    if (firstInput) {
                        firstInput.focus();
                    }
                } else {
                    modal.classList.remove('is-open');
                    modal.setAttribute('aria-hidden', 'true');
                    if (modal._returnFocusElement) {
                        modal._returnFocusElement.focus();
                    }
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
        if (overlay && event.target === overlay) {
            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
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
        if (modal) {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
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

</body>
</html>
