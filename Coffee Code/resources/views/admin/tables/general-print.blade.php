<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Coffee Code Menu QR</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100svh; margin: 0; padding: 16px; display: grid; place-items: center; color: #111; font-family: Arial, sans-serif; }
        .print-shell { width: min(100%, 320px); }
        .card { width: 100%; padding: clamp(18px, 7vw, 28px); border: 2px solid #111; text-align: center; overflow-wrap: anywhere; }
        .card h1 { margin: 0; font-family: Georgia, serif; }
        .card img { display: block; width: min(260px, 100%); height: auto; margin: 20px auto; }
        .card p { font-weight: bold; letter-spacing: .12em; }
        .print-action { width: 100%; min-height: 44px; margin-top: 12px; padding: 10px 16px; border: 0; border-radius: 6px; background: #111; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }

        @media print {
            body { min-height: auto; padding: 0; }
            .print-action { display: none; }
            .card { border: 2px solid #000; }
            @page { margin: 10mm; }
        }
    </style>
</head>
<body>
    <main class="print-shell">
        <section class="card" aria-labelledby="general-qr-heading">
            <h1 id="general-qr-heading">COFFEE CODE</h1>
            <img src="{{ route('admin.tables.general-qr') }}" alt="Coffee Code menu and order QR code">
            <p>SCAN TO VIEW MENU &amp; ORDER</p>
            <small>No table assigned</small>
        </section>
        <button class="print-action" type="button" onclick="window.print()">Print</button>
    </main>
</body>
</html>
