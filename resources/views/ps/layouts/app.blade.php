<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <script>
      (function() {
         try {
            var t = localStorage.getItem('omsystem-theme') || 'light';
            if (t !== 'dark' && t !== 'light') t = 'light';
            document.documentElement.setAttribute('data-theme', t);
            document.documentElement.setAttribute('data-bs-theme', t);
            document.documentElement.style.colorScheme = t;
         } catch (e) {}
      })();
   </script>
   <meta name="csrf-token" content="{{ csrf_token() }}">
   <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
   <meta http-equiv="Pragma" content="no-cache">
   <meta http-equiv="Expires" content="0">
   <title>{{ $title ?? 'Dashboard' }} - OMSystem</title>

   <!-- Bootstrap 5 CSS CDN -->
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

   <!-- Icons CDN -->
   <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
   <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
   <link href="https://cdn.jsdelivr.net/npm/remixicon@4.1.0/fonts/remixicon.css" rel="stylesheet">

   <!-- DataTables CSS -->
   <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
   <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
   <link rel="icon" type="image/x-icon" href="/favicon.ico">

   <!-- Universal Custom Enterprise CSS -->
   <link href="{{ asset('assets/css/custom.css') }}?v=8" rel="stylesheet">

   <!-- Projects / Sites Module Global Polish (Buttons, DataTables & Dark Mode) -->
   <style>
      /* Modern Excel & PDF DataTables Buttons */
      .dt-buttons {
         display: inline-flex;
         gap: 8px;
         margin-bottom: 12px;
      }

      .dt-buttons .dt-button.buttons-excel,
      .dt-buttons .dt-button.buttons-pdf {
         display: inline-flex !important;
         align-items: center;
         gap: 6px;
         padding: 6px 14px !important;
         border-radius: 9px !important;
         font-size: 0.8rem !important;
         font-weight: 600 !important;
         border: 1px solid transparent !important;
         background-image: none !important;
         box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
         transition: all 0.15s ease !important;
      }

      /* Excel - Soft Green */
      .dt-buttons .dt-button.buttons-excel {
         background-color: #ecfdf5 !important;
         border-color: #a7f3d0 !important;
         color: #047857 !important;
      }
      .dt-buttons .dt-button.buttons-excel:hover {
         background-color: #16a34a !important;
         border-color: #16a34a !important;
         color: #ffffff !important;
      }

      /* PDF - Soft Red */
      .dt-buttons .dt-button.buttons-pdf {
         background-color: #fef2f2 !important;
         border-color: #fecaca !important;
         color: #b91c1c !important;
      }
      .dt-buttons .dt-button.buttons-pdf:hover {
         background-color: #dc2626 !important;
         border-color: #dc2626 !important;
         color: #ffffff !important;
      }

      /* DataTables Search & Pagination Polish */
      .dataTables_wrapper .dataTables_filter input {
         border-radius: 9px;
         border: 1px solid #cbd5e1;
         padding: 4px 10px;
         font-size: 0.82rem;
         background-color: #f8fafc;
      }
      .dataTables_wrapper .dataTables_filter input:focus {
         background-color: #ffffff;
         border-color: #1d3557;
         box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
      }
      .dataTables_wrapper .page-link {
         border-radius: 8px !important;
         margin: 0 2px;
         font-size: 0.78rem;
         font-weight: 600;
      }

      /* Dark Mode Support */
      [data-theme="dark"] .dt-buttons .dt-button.buttons-excel {
         background-color: rgba(22, 163, 74, 0.15) !important;
         border-color: rgba(22, 163, 74, 0.35) !important;
         color: #4ade80 !important;
      }
      [data-theme="dark"] .dt-buttons .dt-button.buttons-excel:hover {
         background-color: #16a34a !important;
         color: #ffffff !important;
      }
      [data-theme="dark"] .dt-buttons .dt-button.buttons-pdf {
         background-color: rgba(220, 38, 38, 0.15) !important;
         border-color: rgba(220, 38, 38, 0.35) !important;
         color: #f87171 !important;
      }
      [data-theme="dark"] .dt-buttons .dt-button.buttons-pdf:hover {
         background-color: #dc2626 !important;
         color: #ffffff !important;
      }
      [data-theme="dark"] .dataTables_wrapper .dataTables_filter input {
         background-color: rgba(255, 255, 255, 0.05);
         border-color: rgba(255, 255, 255, 0.16);
         color: #f1f5f9;
      }
   </style>

   @yield('styles')
</head>

<body>

   <!-- Header -->
   @include('ps.layouts.header')

   <!-- Sidebar -->
   @include('ps.layouts.sidebar')

   <!-- Main Content -->
   <main id="main" class="main">
      @yield('content')
   </main>

   <!-- Vendor Scripts -->
   <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
   <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
   <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
   <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
   <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
   <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
   <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
   <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
   <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
   <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

   <!-- Sidebar Toggle Script -->
   <script src="{{ asset('assets/js/custom.js') }}?v=4"></script>
   <script src="{{ asset('assets/js/form-validation.js') }}"></script>
   @yield('scripts')
</body>

</html>