<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Coffee Code Table QR Codes</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: clamp(12px, 3vw, 20px); color: #111; font-family: Arial, sans-serif; }
        .print-action { min-height: 44px; margin: 0 0 18px; padding: 10px 16px; border: 0; border-radius: 6px; background: #111; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .card { min-width: 0; padding: 18px; border: 1px dashed #777; text-align: center; overflow-wrap: anywhere; break-inside: avoid; }
        .card h1 { margin: 4px; font-family: Georgia, serif; }
        .card img { display: block; width: 220px; max-width: 100%; height: auto; margin: 0 auto; }
        .card small { display: block; }

        @media (max-width: 600px) {
            .print-action { width: 100%; }
            .sheet { grid-template-columns: 1fr; }
            .card { padding: 14px; }
        }

        @media print {
            body { margin: 0; }
            .print-action { display: none; }
            .sheet { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6mm; }
            .card { padding: 6mm; border: 1px solid #bbb; }
            @page { margin: 8mm; }
        }
    </style>
</head>
<body>
    <button class="print-action" type="button" onclick="window.print()">Print QR sheet</button>
    <main class="sheet">
        @foreach($tables as $table)
            <article class="card">
                <strong>COFFEE CODE</strong>
                <h1>{{ $table->name }}</h1>
                <p>Scan to view menu &amp; order</p>
                <img src="{{ route('admin.tables.qr',$table) }}" alt="QR code for {{ $table->name }}">
                <small>Ferzoul, Zahle</small>
            </article>
        @endforeach
    </main>
</body>
</html>
