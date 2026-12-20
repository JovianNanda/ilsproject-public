<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Stock Opname {{ $opname->reference_number }}</title>
    <style>
        @page {
            margin: 16mm 12mm 16mm 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 8.8px;
            line-height: 1.4;
            color: #1c1917;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #8c5a3c;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .brand {
            font-size: 10px;
            font-weight: bold;
            color: #8c5a3c;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            margin: 2px 0;
        }
        .subtitle {
            font-size: 9px;
            color: #57534e;
            margin: 0;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f7f6f3;
            border: 1px solid #d6d0c4;
        }
        .meta td {
            padding: 5px 8px;
            border-right: 1px solid #e4e0d8;
            font-size: 8.3px;
        }
        .meta td:last-child {
            border-right: none;
        }
        .meta-label {
            display: block;
            font-size: 7px;
            text-transform: uppercase;
            color: #78716c;
            font-weight: bold;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data thead {
            display: table-header-group;
        }
        table.data th {
            background-color: #1e1b18;
            color: #fafaf9;
            font-size: 7.5px;
            text-transform: uppercase;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #1e1b18;
        }
        table.data td {
            padding: 5px 6px;
            border: 1px solid #e4e0d8;
            font-size: 8.2px;
        }
        table.data tbody tr:nth-child(even) td {
            background-color: #fcfbf9;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.7px;
        }
        .text-right {
            text-align: right;
        }
        .pos {
            color: #166534;
            font-weight: bold;
        }
        .neg {
            color: #991b1b;
            font-weight: bold;
        }
        .note-box {
            margin-top: 10px;
            padding: 7px 9px;
            border: 1px solid #d6d0c4;
            background-color: #f7f6f3;
            font-size: 8.3px;
        }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            padding: 0 24px;
        }
        .sig-line {
            border-bottom: 1px solid #1c1917;
            height: 36px;
            margin-bottom: 4px;
        }
        .sig-label {
            font-size: 8px;
            color: #57534e;
        }
        .footer {
            margin-top: 12px;
            border-top: 1px solid #d6d0c4;
            padding-top: 5px;
            font-size: 7.6px;
            color: #78716c;
        }
    </style>
</head>
<body>
    @php
        $discrepancies = $opname->items->where('difference', '!=', 0)->count();
    @endphp
    <div class="header">
        <div class="brand">UMKM Ilsproject &mdash; Inventory Management System</div>
        <div class="title">Stock Opname Report &mdash; {{ $opname->reference_number }}</div>
        <p class="subtitle">Physical shelf count discrepancy summary and reconciliation record.</p>
    </div>

    <table class="meta">
        <tr>
            <td>
                <span class="meta-label">Store</span>
                <strong>{{ $opname->store?->name }} ({{ $opname->store?->code }})</strong>
            </td>
            <td>
                <span class="meta-label">Opname Date</span>
                <strong>{{ $opname->opname_date?->format('d M Y') }}</strong>
            </td>
            <td>
                <span class="meta-label">Status</span>
                <strong>{{ $opname->status?->label() }}</strong>
            </td>
            <td>
                <span class="meta-label">Conducted By</span>
                <strong>{{ $opname->conductor?->name ?? '—' }}</strong>
            </td>
            <td>
                <span class="meta-label">Discrepancies</span>
                <strong>{{ number_format($discrepancies) }} / {{ number_format($opname->items->count()) }}</strong>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Model</th>
                <th>Color</th>
                <th>Size</th>
                <th class="text-right">System Qty</th>
                <th class="text-right">Physical Qty</th>
                <th class="text-right">Difference</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($opname->items as $item)
                @php $variant = $item->productVariant; @endphp
                <tr>
                    <td class="mono">{{ $variant?->sku }}</td>
                    <td>{{ $variant?->product?->name }}</td>
                    <td>{{ $variant?->color?->name }}</td>
                    <td>{{ $variant?->size?->name }}</td>
                    <td class="text-right">{{ number_format($item->system_quantity) }}</td>
                    <td class="text-right">{{ number_format($item->physical_quantity) }}</td>
                    <td class="text-right {{ $item->difference > 0 ? 'pos' : ($item->difference < 0 ? 'neg' : '') }}">
                        {{ $item->difference > 0 ? '+' : '' }}{{ number_format($item->difference) }}
                    </td>
                    <td>{{ $item->notes ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($opname->notes)
        <div class="note-box"><strong>Session Notes:</strong> {{ $opname->notes }}</div>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line"></div>
                <div class="sig-label">Conducted By ({{ $opname->conductor?->name ?? 'Staff' }})</div>
            </td>
            <td>
                <div class="sig-line"></div>
                <div class="sig-label">Approved By (Owner)</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Generated {{ $generatedAt->format('d M Y, H:i') }} &middot; Ilsproject Inventory Management System
    </div>
</body>
</html>
