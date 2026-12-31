@php
    $t = $doc->technical_info ?? [];
    $f = $doc->financial_info ?? [];
    $num = fn ($v) => $v === null || $v === '' || (float) $v == 0 ? '-' : number_format((float) $v, 0, ',', '.');
    $pct = fn ($v) => $v === null || $v === '' ? '-' : rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',').'%';
    $plain = fn ($v) => $v === null || $v === '' ? '-' : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $site = $doc->siteData();
    $siteStatus = $doc->irr_type === 'RENEWAL' ? 'Renewal Site' : 'New Site';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $signers->isNotEmpty() ? 'IRR' : 'Pre-IRR' }} {{ $doc->document_no }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Calibri, Arial, sans-serif; font-size: 12px; color: #000; margin: 0; padding: 24px 32px; }
        .top { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 4px; }
        .top td { border: 0; padding: 1px 12px 1px 0; } .top table { width: auto; }
        .site-title { font-size: 18px; font-weight: bold; text-align: right; }
        table { border-collapse: collapse; width: 100%; }
        .main { border: 2px solid #000; table-layout: fixed; }
        .main > thead > tr > th { border: 1px solid #000; border-bottom: 2px solid #000; font-size: 14px; padding: 3px; text-align: center; }
        .main > tbody > tr > td { vertical-align: top; padding: 4px 0; border-left: 1px solid #000; }
        .main > tbody > tr > td:first-child { border-left: 0; }
        .kv td { border: 0; padding: 2px 8px; } .kv td.v { text-align: right; white-space: nowrap; }
        .kv td.l { text-align: left; }
        /* Site Information: label tidak turun baris, titik dua sejajar, isi panjang yang membungkus */
        .site td { vertical-align: top; } .site td:first-child { width: 1%; white-space: nowrap; padding-right: 6px; }
        .site td.c { width: 1%; padding-left: 0; padding-right: 0; }
        .sect { font-weight: bold; padding: 2px 4px; }
        .box td { font-weight: bold; } .box { border: 2px solid #000; width: 94%; margin: 8px auto 0; }
        .notes { border-top: 2px solid #000; }
        .notes > tr > td, .foot td { border: 0; vertical-align: top; padding: 4px 8px; }
        .tabrow { display: flex; justify-content: space-between; gap: 12px; }
        .tabrow > span:first-child { flex: 1 1 auto; min-width: 0; } .tabrow > span:not(:first-child) { flex: none; white-space: nowrap; text-align: right; }
        .rich p { margin: 0 0 3px; } .rich ul, .rich ol { margin: 0; padding-left: 20px; } .rich table { width: auto; } .rich td, .rich th { border: 1px solid #000; padding: 1px 5px; }
        .rich .indent-1 { margin-left: 24px; } .rich .indent-2 { margin-left: 48px; } .rich .indent-3 { margin-left: 72px; } .rich .indent-4 { margin-left: 96px; } .rich .indent-5 { margin-left: 120px; }
        .noprint { margin-bottom: 8px; } @media print { .noprint { display: none; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <button class="noprint" onclick="window.print()">Cetak / Simpan PDF</button>

    <div class="top">
        <table>
            <tr><td><b>Product :</b></td><td><b>{{ $doc->permit->permit_desc }}</b></td></tr>
            <tr><td><b>Status P&amp;L</b></td><td><b>{{ $doc->irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</b></td></tr>
            <tr><td><b>No. Dokumen</b></td><td><b>{{ $doc->document_no }}</b></td></tr>
        </table>
        <div>
            <div class="site-title">{{ $site['site_name'] ?? '' }}</div>
            <table style="width:auto; margin-left:auto"><tr><td style="border:0"><b>Tanggal P&amp;L:</b></td><td style="border:0; text-align:right"><b>{{ $doc->created_at->format('d/m/Y') }}</b></td></tr></table>
        </div>
    </div>

    <table class="main">
        <colgroup><col style="width:31%"><col style="width:31%"><col style="width:38%"></colgroup>
        <thead><tr><th>Site Information</th><th>Technical Information</th><th>Financial Summary</th></tr></thead>
        <tbody>
            <tr style="height:250px">
                <td>
                    <table class="kv site">
                        <tr><td class="l">Site Name</td><td class="c">:</td><td class="l">{{ $site['site_name'] ?? '' }}</td></tr>
                        <tr><td class="l">Address</td><td class="c">:</td><td class="l">{{ $site['address'] ?: '-' }}</td></tr>
                        <tr><td class="l">Area building</td><td class="c">:</td><td class="l">{{ $site['region'] ?: '-' }}</td></tr>
                        <tr><td class="l">Type of building</td><td class="c">:</td><td class="l">{{ $site['building_type'] ?: '-' }}</td></tr>
                        <tr><td class="l">Status</td><td class="c">:</td><td class="l">{{ $siteStatus }}</td></tr>
                        <tr><td class="l">Total floor</td><td class="c">:</td><td class="l">{{ $site['total_floor'] ?: '-' }}</td></tr>
                        <tr><td class="l">No of building tower</td><td class="c">:</td><td class="l">{{ $site['building_tower_count'] ?: '-' }}</td></tr>
                    </table>
                </td>
                <td>
                    <div class="rich" style="padding:2px 8px 2px 2px">{!! \App\Support\Html::rich($t['others'] ?? '', tabs: true) !!}</div>
                </td>
                <td>
                    <table class="kv">
                        @foreach ($f['extra'] ?? [] as $x)
                            <tr><td class="l">{{ $x['title'] }}</td><td class="v">{{ ($x['value'] ?? '') === '' ? '-' : $x['value'] }}</td></tr>
                        @endforeach
                    </table>
                    <table class="kv box">
                        <tr><td class="l">IRR</td><td class="v">{{ $pct($f['irr'] ?? null) }}</td></tr>
                        <tr><td class="l">NPV</td><td class="v">{{ $num($f['npv'] ?? null) }}</td></tr>
                        <tr><td class="l">EBITDA margin</td><td class="v">{{ $pct($f['ebitda_margin'] ?? null) }}</td></tr>
                        <tr><td class="l">Payback (year)</td><td class="v">{{ $plain($f['payback_year'] ?? null) }}</td></tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="border-top:2px solid #000; border-left:0; height:110px">
                    <div class="sect">Notes:</div>
                    <div class="rich" style="padding:1px 4px">{!! \App\Support\Html::rich($doc->footnote) !!}</div>
                </td>
                <td style="border-top:2px solid #000; text-align:center">
                    <b>Prepared by</b><br>
                    @if ($signers->isNotEmpty())
                        <div style="width:110px; margin:4px auto">{!! \App\Support\QrSign::svg(\App\Support\QrSign::url($doc->id, 'prep'), 110) !!}</div>
                    @endif
                    <b>{{ $doc->creator->name }}</b>
                </td>
            </tr>
        </tbody>
    </table>

    @if ($signers->isNotEmpty())
        <table style="margin-top:14px; table-layout:fixed"><tr>
            @foreach ($signers as $h)
                <td style="border:1px solid #000; padding:6px; text-align:center; vertical-align:top">
                    <div style="font-size:11px">Approved by system</div>
                    <div style="width:110px; margin:4px auto">{!! \App\Support\QrSign::svg(\App\Support\QrSign::url($doc->id, $h->id), 110) !!}</div>
                    <b>{{ $h->user->name }}</b><br><span style="font-size:11px">{{ \Illuminate\Support\Carbon::parse($h->acted_at)->format('d/m/Y H:i') }}</span>
                </td>
            @endforeach
        </tr></table>
    @endif
</body>
</html>
