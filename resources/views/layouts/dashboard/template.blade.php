<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Primary Meta Tags -->
    <title>Dashboard - SIHUMAS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="title" content="Dashboard - Humas">
    <meta name="author" content="Themesberg">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://demo.themesberg.com/volt-pro">
    <meta property="og:title" content="Volt - Free Bootstrap 5 Dashboard">
    <meta property="og:description"
        content="Volt Pro is a Premium Bootstrap 5 Admin Dashboard featuring over 800 components, 10+ plugins and 20 example pages using Vanilla JS.">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://demo.themesberg.com/volt-pro">
    <meta property="twitter:title" content="Volt - Free Bootstrap 5 Dashboard">
    <meta property="twitter:description"
        content="Volt Pro is a Premium Bootstrap 5 Admin Dashboard featuring over 800 components, 10+ plugins and 20 example pages using Vanilla JS.">

    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="120x120" href="{{ asset('volt/assets/img/favicon/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32"
        href="{{ asset('volt/assets/img/favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16"
        href="{{ asset('volt/assets/img/favicon/favicon-16x16.png') }}">
    <link rel="manifest" href="{{ asset('volt/assets/img/favicon/site.webmanifest') }}">
    <link rel="mask-icon" href="{{ asset('volt/assets/img/favicon/favicon-16x16.png') }}" color="#ffffff">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="theme-color" content="#ffffff">

    <!-- Notyf -->
    <link type="text/css" href="{{ asset('volt/vendor/notyf/notyf.min.css') }}" rel="stylesheet">

    <!-- Volt CSS -->
    <link type="text/css" href="{{ asset('volt/css/volt.css') }}" rel="stylesheet">

    {{--  datatables CSS  --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.css">

    {{-- Select2 CSS --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">

    {{-- Flatpickr CSS (Time Picker 24 Jam) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        /* Pastikan scroll horizontal DataTables HANYA berada di bawah tabel dan header tidak memiliki scrollbar */
        div.dataTables_scrollHead,
        div.dt-scroll-head,
        .dataTables_scrollHead,
        .dt-scroll-head,
        .dataTables_wrapper .dataTables_scrollHead,
        .dt-container .dt-scroll-head {
            overflow: hidden !important;
            overflow-x: hidden !important;
            overflow-y: hidden !important;
            position: relative !important;
            border: 0 !important;
            width: 100% !important;
            scrollbar-width: none !important;
            -ms-overflow-style: none !important;
        }

        /* Sembunyikan scrollbar di area header pada browser WebKit (Chrome, Edge, Safari) */
        div.dataTables_scrollHead::-webkit-scrollbar,
        div.dt-scroll-head::-webkit-scrollbar,
        .dataTables_scrollHead::-webkit-scrollbar,
        .dt-scroll-head::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }

        /* Card yang memuat tabel tidak boleh overflow horizontal */
        .card:has(.table-responsive) {
            overflow: hidden;
        }

        /* Navbar dan dropdown menu di dalamnya harus selalu terlihat (tidak terpotong) */
        .navbar,
        .navbar .card,
        .navbar .card-body,
        .navbar .dropdown,
        .navbar .dropdown-menu {
            overflow: visible !important;
        }

        .card-body > .table-responsive {
            overflow-x: auto;
            scrollbar-width: thin;
        }

        @media (min-width: 992px) {
            .card-body > .table-responsive {
                overflow-x: hidden !important;
            }
        }

        /* Styling tabel presisi & compact agar pas di 1 layar tanpa overflow dan memenuhi lebar (fillwidth) */
        .table-responsive .table,
        table.dataTable {
            width: 100% !important;
            max-width: 100% !important;
            font-size: 0.8125rem !important; /* ~13px */
            table-layout: auto !important;
            margin-bottom: 0 !important;
        }

        .dataTables_wrapper,
        .dataTables_wrapper table.dataTable {
            width: 100% !important;
        }

        .table-responsive .table th {
            font-size: 0.725rem !important; /* ~11.5px */
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            padding: 0.45rem 0.35rem !important;
            vertical-align: middle !important;
            white-space: nowrap !important;
            color: #374151 !important;
            background-color: #f9fafb !important;
            border-bottom: 2px solid #e5e7eb !important;
        }

        .table-responsive .table td,
        .table td.text-break,
        .table td.text-wrap {
            font-size: 0.8125rem !important; /* ~13px */
            padding: 0.4rem 0.35rem !important;
            vertical-align: middle !important;
            line-height: 1.35 !important;
            white-space: normal !important;
            word-wrap: break-word !important;
            word-break: break-word !important;
        }

        /* Compact badges di dalam tabel */
        .table-responsive .table .badge {
            font-size: 0.72rem !important;
            padding: 0.25rem 0.5rem !important;
            font-weight: 600 !important;
            letter-spacing: 0.02em !important;
            line-height: 1.2 !important;
        }

        /* Compact action buttons di dalam tabel */
        .table-responsive .table .btn-sm,
        .table-responsive .table .btn-xs,
        .table-responsive .table .btn {
            font-size: 0.75rem !important;
            padding: 0.2rem 0.45rem !important;
            line-height: 1.2 !important;
            border-radius: 0.375rem !important;
        }

        /* Styling Select2 agar serasi dengan tema Volt Dashboard */
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px !important;
            border-color: #d1d5db !important;
            border-radius: 0.5rem !important;
            font-size: 0.875rem !important;
            display: flex !important;
            align-items: center !important;
        }
        .select2-container--bootstrap-5.select2-container--focus .select2-selection {
            border-color: #1f2937 !important;
            box-shadow: 0 0 0 0.2rem rgba(31, 41, 55, 0.15) !important;
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            color: #1f2937 !important;
            font-size: 0.875rem !important;
            padding-left: 0.5rem !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown {
            border-color: #d1d5db !important;
            border-radius: 0.5rem !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05) !important;
            font-size: 0.875rem !important;
            z-index: 9999 !important;
        }
        .select2-container--bootstrap-5 .select2-search__field {
            border-radius: 0.375rem !important;
            border: 1px solid #d1d5db !important;
            font-size: 0.875rem !important;
            padding: 0.4rem 0.75rem !important;
        }
        .select2-container--bootstrap-5 .select2-search__field:focus {
            border-color: #1f2937 !important;
            box-shadow: 0 0 0 0.2rem rgba(31, 41, 55, 0.15) !important;
        }
        .select2-container--bootstrap-5 .select2-results__option--highlighted[aria-selected] {
            background-color: #1f2937 !important;
            color: #ffffff !important;
        }
        .select2-container--bootstrap-5 .select2-results__option--selected {
            background-color: #f3f4f6 !important;
            color: #111827 !important;
            font-weight: 600 !important;
        }

        /* Transisi & Mode Hidden Sidebar */
        .sidebar {
            transition: transform 0.3s ease-in-out, margin-left 0.3s ease-in-out !important;
        }
        .content {
            transition: margin-left 0.3s ease-in-out !important;
        }
        @media (min-width: 992px) {
            html.sidebar-hidden #sidebarMenu,
            body.sidebar-hidden #sidebarMenu {
                transform: translateX(-100%) !important;
            }
            html.sidebar-hidden .content,
            body.sidebar-hidden .content {
                margin-left: 0 !important;
            }
        }
        #sidebarToggle {
            transition: all 0.2s ease-in-out;
        }
        #sidebarToggle:hover {
            background-color: #e5e7eb !important;
            color: #111827 !important;
        }

        /* Penyeragaman tinggi elemen di dalam seluruh input-group (form-control, input-group-text, btn) */
        .input-group:not(.input-group-sm):not(.input-group-lg) {
            display: flex !important;
            align-items: stretch !important;
        }
        .input-group:not(.input-group-sm):not(.input-group-lg) > .input-group-text,
        .input-group:not(.input-group-sm):not(.input-group-lg) > .form-control,
        .input-group:not(.input-group-sm):not(.input-group-lg) > .btn,
        .input-group:not(.input-group-sm):not(.input-group-lg) > a.btn {
            height: 42px !important;
            min-height: 42px !important;
            max-height: 42px !important;
            box-sizing: border-box !important;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
            font-size: 0.875rem !important;
            line-height: 1.5 !important;
        }
        .input-group:not(.input-group-sm):not(.input-group-lg) > .btn,
        .input-group:not(.input-group-sm):not(.input-group-lg) > a.btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            align-self: stretch !important;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            padding-left: 1rem !important;
            padding-right: 1rem !important;
            white-space: nowrap !important;
        }

        /* Global Styling SweetAlert2: Proporsional, Compact, Rapi & Profesional */
        .swal2-popup:not(.swal2-toast) {
            width: 24rem !important;
            max-width: 92vw !important;
            padding: 1.25rem 1.25rem 1.15rem !important;
            border-radius: 0.75rem !important;
            font-size: 0.85rem !important;
            box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.18), 0 8px 10px -6px rgba(15, 23, 42, 0.1) !important;
        }
        .swal2-icon,
        .swal2-icon *,
        .swal2-icon *::before,
        .swal2-icon *::after {
            box-sizing: content-box !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-icon {
            transform: scale(0.75) !important;
            margin: 0.1rem auto 0.35rem !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-icon .swal2-icon-content {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1 !important;
            margin: 0 !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-title {
            font-size: 1.05rem !important;
            font-weight: 700 !important;
            color: #1f2937 !important;
            padding: 0.15rem 0.5rem 0 !important;
            line-height: 1.35 !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-html-container,
        .swal2-popup:not(.swal2-toast) .swal2-content {
            font-size: 0.825rem !important;
            color: #4b5563 !important;
            margin: 0.35rem 0.25rem 0.2rem !important;
            line-height: 1.45 !important;
            text-align: center !important;
            text-align-last: auto !important;
            word-spacing: normal !important;
            letter-spacing: normal !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-html-container p {
            font-size: 0.825rem !important;
            line-height: 1.45 !important;
            text-align: center !important;
            text-align-last: auto !important;
            word-spacing: normal !important;
            letter-spacing: normal !important;
            margin-bottom: 0.5rem !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-input,
        .swal2-popup:not(.swal2-toast) .swal2-textarea {
            width: 100% !important;
            box-sizing: border-box !important;
            font-size: 0.825rem !important;
            border-radius: 0.5rem !important;
            border: 1px solid #d1d5db !important;
            padding: 0.6rem 0.75rem !important;
            margin: 0.65rem 0 0.2rem !important;
            box-shadow: none !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-textarea {
            min-height: 92px !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-input:focus,
        .swal2-popup:not(.swal2-toast) .swal2-textarea:focus {
            border-color: #1f2937 !important;
            box-shadow: 0 0 0 0.18rem rgba(31, 41, 55, 0.12) !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-actions {
            margin: 0.9rem auto 0 !important;
            gap: 0.5rem !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-styled {
            font-size: 0.8rem !important;
            font-weight: 600 !important;
            padding: 0.45rem 1rem !important;
            border-radius: 0.5rem !important;
            margin: 0 !important;
            box-shadow: none !important;
            letter-spacing: 0.01em !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.35rem !important;
        }
        .swal2-popup:not(.swal2-toast) .swal2-styled:focus {
            box-shadow: none !important;
        }
        .swal2-popup.swal2-toast {
            padding: 0.6rem 0.9rem !important;
            border-radius: 0.6rem !important;
            box-shadow: 0 10px 15px -3px rgba(15, 23, 42, 0.12), 0 4px 6px -4px rgba(15, 23, 42, 0.08) !important;
        }
        .swal2-popup.swal2-toast .swal2-title {
            font-size: 0.8125rem !important;
            font-weight: 600 !important;
            margin: 0 0.4rem !important;
        }
        .swal2-popup.swal2-toast .swal2-icon {
            font-size: 0.9rem !important;
            margin: 0 0.55rem 0 0 !important;
            align-self: center !important;
        }
    </style>

    <script>
        if (window.innerWidth >= 992 && localStorage.getItem('sidebar_hidden') === 'true') {
            document.documentElement.classList.add('sidebar-hidden');
        }
    </script>

    @stack('style')
</head>

<body>

    <!-- navbar -->
    <nav class="navbar navbar-dark navbar-theme-primary px-4 col-12 d-lg-none">
        <a class="navbar-brand me-lg-5" href="{{ route('dashboard') }}">
            <img class="navbar-brand-dark" src="{{ asset('volt/assets/img/favicon/uis.png') }}" alt="camera" />
            <img class="navbar-brand-light" src="{{ asset('volt/assets/img/brand/dark.svg') }}" alt="camera" />
        </a>
        <div class="d-flex align-items-center">
            <button class="navbar-toggler d-lg-none collapsed" type="button" data-bs-toggle="collapse"
                data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false"
                aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>
    <!-- end navbar -->

    @include('layouts.dashboard.sidebar')

    <main class="content">

        <!-- navbar -->
        @include('layouts.dashboard.nav')
        @sweetAlert

        @yield('content')

        @include('layouts.dashboard.footer')
    </main>

    {{--  fontawesome  --}}
    <script src="https://kit.fontawesome.com/63b8672806.js" crossorigin="anonymous"></script>

    <!-- Core -->
    <script src="{{ asset('volt/vendor/@popperjs/core/dist/umd/popper.min.js') }}"></script>
    <script src="{{ asset('volt/vendor/bootstrap/dist/js/bootstrap.min.js') }}"></script>

    <!-- Vendor JS -->
    <script src="{{ asset('volt/vendor/onscreen/dist/on-screen.umd.min.js') }}"></script>

    <!-- Slider -->
    <script src="{{ asset('volt/vendor/nouislider/dist/nouislider.min.js') }}"></script>

    <!-- Smooth scroll -->
    <script src="{{ asset('volt/vendor/smooth-scroll/dist/smooth-scroll.polyfills.min.js') }}"></script>

    <!-- Charts -->
    <script src="{{ asset('volt/vendor/chartist/dist/chartist.min.js') }}"></script>
    <script src="{{ asset('volt/vendor/chartist-plugin-tooltips/dist/chartist-plugin-tooltip.min.js') }}"></script>


    <!-- Datepicker -->
    <script src="{{ asset('volt/vendor/vanillajs-datepicker/dist/js/datepicker.min.js') }}"></script>

    <!-- Sweet Alerts 2 -->
    <script src="{{ asset('volt/vendor/sweetalert2/dist/sweetalert2.all.min.js') }}"></script>

    <!-- Moment JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.27.0/moment.min.js"></script>

    <!-- Vanilla JS Datepicker -->
    <script src="{{ asset('volt/vendor/vanillajs-datepicker/dist/js/datepicker.min.js') }}"></script>

    <!-- Notyf -->
    <script src="{{ asset('volt/vendor/notyf/notyf.min.js') }}"></script>

    <!-- Simplebar -->
    <script src="{{ asset('volt/vendor/simplebar/dist/simplebar.min.js') }}"></script>

    <!-- Volt JS -->
    <script src="{{ asset('volt/assets/js/volt.js') }}"></script>


    {{-- datatables --}}
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.datatables.net/2.3.2/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.3.2/js/dataTables.bootstrap5.js"></script>
    {{-- ckeditor --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ckeditor/4.16.2/ckeditor.js"></script>
    {{-- Select2 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    {{-- Flatpickr JS (Time Picker 24 Jam) --}}
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof flatpickr === 'function') {
                flatpickr('input.time-24h', {
                    enableTime: true,
                    noCalendar: true,
                    dateFormat: 'H:i',
                    time_24hr: true,
                    allowInput: true,
                    minuteIncrement: 1
                });
            }
        });
    </script>

    @stack('scripts')
    @stack('style')
    <script>
        $(document).ready(function() {
            // Sinkronisasi horizontal scroll antara tbody dan thead pada DataTables (hanya dari body ke head)
            $(document).on('scroll', '.dataTables_scrollBody, .dt-scroll-body', function() {
                var scrollLeft = this.scrollLeft;
                var head = $(this).closest('.dataTables_scroll, .dt-scroll')
                                  .find('.dataTables_scrollHead, .dt-scroll-head');
                if (head.length && head[0].scrollLeft !== scrollLeft) {
                    head[0].scrollLeft = scrollLeft;
                }
            });

            // Otomatis sesuaikan ukuran kolom saat DataTables selesai di-draw atau init
            $(document).on('init.dt draw.dt', function(e, settings) {
                if (window.$ && $.fn.dataTable) {
                    setTimeout(function() {
                        var api = new $.fn.dataTable.Api(settings);
                        api.columns.adjust();
                    }, 50);
                }
            });

            // Sesuaikan kolom saat resize browser
            $(window).on('resize', function() {
                if (window.$ && $.fn.dataTable) {
                    $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
                }
            });

            // Hilangkan badge notifikasi saat menu diklik secara instan
            $(document).on('click', 'a.nav-with-badge, a[href*="pengajuan"]', function() {
                var $badges = $(this).find('.badge-group, .badge-dot, .badge');
                $badges.fadeOut(150);
                if (window.fetch) {
                    fetch('{{ route("notifications.mark-as-read") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        body: JSON.stringify({ type: 'pengajuan' })
                    }).catch(function() {});
                }
            });

            $(document).on('click', 'a[href*="kotak-masuk-pengajuan"]', function() {
                var $badges = $(this).find('.badge-kotak-masuk, [style*="position:absolute"], .badge');
                $badges.fadeOut(150);
                if (window.fetch) {
                    fetch('{{ route("notifications.mark-as-read") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        body: JSON.stringify({ type: 'kotak_masuk' })
                    }).catch(function() {});
                }
            });

            // SweetAlert konfirmasi Validasi / Setujui Pelaporan
            $(document).on('submit', '.form-validasi-setujui', function(e) {
                e.preventDefault();
                const form = this;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Setujui Laporan Kegiatan?',
                        text: 'Laporan kegiatan ini akan divalidasi dan disetujui.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#10b981',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: '<i class="fa-solid fa-clipboard-check me-1"></i> Ya, Setujui',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    });
                } else {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });

            // SweetAlert konfirmasi Tolak Validasi Pelaporan
            $(document).on('submit', '.form-validasi-tolak', function(e) {
                e.preventDefault();
                const form = this;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Tolak Validasi Laporan?',
                        text: 'Tuliskan catatan / instruksi perbaikan untuk PIC Humas (opsional):',
                        input: 'textarea',
                        inputPlaceholder: 'Tuliskan catatan perbaikan jika ada...',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: '<i class="fa-solid fa-clipboard-xmark me-1"></i> Ya, Tolak Validasi',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const inputCatatan = form.querySelector('input[name="catatan_validasi"]');
                            if (inputCatatan) {
                                inputCatatan.value = result.value || '';
                            }
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    });
                } else {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });

            // SweetAlert konfirmasi Hapus Data
            $(document).on('submit', '.form-action-delete', function(e) {
                e.preventDefault();
                const form = this;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Yakin Ingin Menghapus Data?',
                        text: 'Data yang dihapus tidak dapat dikembalikan!',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: '<i class="fa-solid fa-trash-can me-1"></i> Ya, Hapus',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            HTMLFormElement.prototype.submit.call(form);
                        }
                    });
                } else {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            if (window.innerWidth >= 992 && localStorage.getItem('sidebar_hidden') === 'true') {
                document.body.classList.add('sidebar-hidden');
            }

            const toggleBtn = document.getElementById('sidebarToggle');
            const sidebarMenu = document.getElementById('sidebarMenu');

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (window.innerWidth >= 992) {
                        document.body.classList.toggle('sidebar-hidden');
                        document.documentElement.classList.toggle('sidebar-hidden');
                        const isHidden = document.body.classList.contains('sidebar-hidden');
                        localStorage.setItem('sidebar_hidden', isHidden ? 'true' : 'false');

                        // Sesuaikan kolom datatables jika ada tabel di halaman
                        if (window.$ && $.fn.dataTable) {
                            setTimeout(function() {
                                $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
                            }, 310);
                        }
                    } else {
                        if (sidebarMenu) {
                            if (window.bootstrap && bootstrap.Collapse) {
                                const bsCollapse = bootstrap.Collapse.getInstance(sidebarMenu) || new bootstrap.Collapse(sidebarMenu, { toggle: false });
                                bsCollapse.toggle();
                            } else {
                                sidebarMenu.classList.toggle('show');
                            }
                        }
                    }
                });
            }
        });
    </script>


</body>

</html>
