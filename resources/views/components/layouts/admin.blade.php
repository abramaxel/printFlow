<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Dashboard' }} - {{ config('app.brand.name', 'FC Murni Jaya') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .soft-scrollbar::-webkit-scrollbar { width: 5px; }
        .soft-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .soft-scrollbar::-webkit-scrollbar-thumb { background: #cfdfe4; border-radius: 10px; }
        .soft-scrollbar::-webkit-scrollbar-thumb:hover { background: #b3cbd3; }
    </style>

    @livewireStyles
</head>
<body class="bg-ice-100 text-gray-900 antialiased min-h-screen">

{{-- State sidebar mobile + wrapper --}}
<div x-data="{ sidebarOpen: false }" class="min-h-screen">

    @include('components.admin.sidebar')

    {{-- Konten: tanpa margin di mobile, ml-72 mulai layar besar --}}
    <div class="flex flex-col min-h-screen lg:ml-72">

        @include('components.admin.topbar')

        <main class="flex-1 px-4 sm:px-6 lg:px-8 pb-8 pt-2">
            {{-- Batas lebar agar tidak "melar" di monitor besar --}}
            <div class="mx-auto w-full max-w-[1600px]">
                {{ $slot }}
            </div>
        </main>
    </div>

</div>
    <script>
        window.copyText = function (text, btn) {
            var done = function () {
                if (!btn) return;
                var old = btn.innerHTML;
                btn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>';
                setTimeout(function () { btn.innerHTML = old; }, 1600);
            };
            var fallback = function () {
                var ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                document.body.removeChild(ta);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(fallback);
            } else {
                fallback();
            }
        };
    </script>
@livewireScripts
<script>
/* 419 (sesi/CSRF basi): reload otomatis, tanpa confirm native */
document.addEventListener('livewire:init', function () {
    if (window.Livewire && Livewire.hook) {
        Livewire.hook('request', function (ctx) {
            ctx.fail(function (f) {
                if (f.status === 419) { f.preventDefault(); window.location.reload(); }
            });
        });
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.28/dist/sweetalert2.all.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>.swal-bright{font-family:'Inter',system-ui,sans-serif;border-radius:1rem;border:1px solid #E5E7EB;box-shadow:0 20px 45px -15px rgb(17 24 39 / .25);} .swal-bright-title{color:#111827;font-weight:800;} .swal-bright-confirm{color:#fff !important;font-weight:700;border-radius:.625rem;padding:.625rem 1.25rem;} .swal-bright-cancel{color:#374151 !important;font-weight:600;border:1px solid #D1D5DB !important;border-radius:.625rem;padding:.625rem 1.25rem;}</style>
<script>
/* swal-bright: konfirmasi SweetAlert2 tema cerah, pengganti wire:confirm native */
window.swalConfirm = function (msg, method, args, wire) {
    Swal.fire({ title: 'Konfirmasi', text: msg, icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal', background: '#FFFFFF', color: '#1F2937', iconColor: '#16A34A', confirmButtonColor: '#22C55E', cancelButtonColor: '#F3F4F6', customClass: { popup: 'swal-bright', title: 'swal-bright-title', confirmButton: 'swal-bright-confirm', cancelButton: 'swal-bright-cancel' }, reverseButtons: true, focusCancel: true }).then(function (r) { if (r.isConfirmed) wire.call(method, ...args); });
};
</script>
</body>
</html>