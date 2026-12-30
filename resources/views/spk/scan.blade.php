<!doctype html>
<html lang="id"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b3d2e">
<title>Kartu Kerja {{ $order->spk_number }}</title>
<style>body{margin:0;background:#eef4f2;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}</style>
</head><body>
<livewire:spk-work-card :order-id="$order->id" />
</body></html>
