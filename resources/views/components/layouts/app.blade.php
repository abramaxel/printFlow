<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ordering System</title>
    
    <!-- Load Tailwind CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Load Livewire Styles -->
    @livewireStyles
</head>
<body class="bg-gray-100 min-h-screen">
    
    <!-- Konten dari Login/Register akan muncul di sini -->
    {{ $slot }}
    
    <!-- Load Livewire Scripts -->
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