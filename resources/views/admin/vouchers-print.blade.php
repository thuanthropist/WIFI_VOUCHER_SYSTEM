@php
    use chillerlan\QRCode\QRCode;
    use chillerlan\QRCode\QROptions;

    $qr = new QRCode(new QROptions(['outputBase64' => false, 'svgAddXmlHeader' => false]));
    $brand = \App\Models\Tenant::current()?->name ?? config('app.name');
@endphp
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <title>{{ $brand }} — Vouchers</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; margin: 0; padding: 12mm; color: #0f172a; }
        .bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8mm; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4mm; }
        .card { border: 1.5px dashed #94a3b8; border-radius: 3mm; padding: 4mm; text-align: center; break-inside: avoid; }
        .brand { font-weight: 700; font-size: 11pt; }
        .plan { font-size: 9pt; color: #475569; margin: 1mm 0 2mm; }
        .qr svg { width: 28mm; height: 28mm; }
        .code { font-family: ui-monospace, monospace; font-size: 15pt; font-weight: 700; letter-spacing: 1.5mm; margin-top: 1mm; }
        .hint { font-size: 7.5pt; color: #64748b; margin-top: 1.5mm; }
        @media print { .bar { display: none; } body { padding: 8mm; } }
    </style>
</head>
<body>
    <div class="bar">
        <strong>{{ $vouchers->count() }} voucher(s)</strong>
        <button onclick="window.print()">Print</button>
    </div>

    <div class="grid">
        @forelse ($vouchers as $voucher)
            <div class="card">
                <div class="brand">{{ $voucher->site?->name ?? $brand }}</div>
                <div class="plan">
                    {{ $voucher->plan?->name }}
                    @if ($voucher->plan?->dataLabel()) · {{ $voucher->plan->dataLabel() }} @endif
                </div>
                {{-- QR opens the portal with this code filled in; the code below works on its own too. --}}
                <div class="qr">{!! $qr->render(route('portal.home', array_filter(['site' => $voucher->site?->radius_nas_ip, 'code' => $voucher->code]))) !!}</div>
                <div class="code">{{ $voucher->code }}</div>
                <div class="hint">Weka namba hii kama username na password &middot; Use as username and password</div>
                <div class="hint">Tumia kabla ya / Use before {{ $voucher->expires_at?->format('d/m/Y H:i') }}</div>
            </div>
        @empty
            <p>No vouchers found.</p>
        @endforelse
    </div>
</body>
</html>
