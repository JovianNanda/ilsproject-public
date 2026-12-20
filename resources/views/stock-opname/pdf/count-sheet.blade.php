<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Stock Opname Count Sheet — {{ $sheet['store']->name }}</title>
    <style>
        @page {
            margin: 16mm 12mm 16mm 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            line-height: 1.35;
            color: #1c1917;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #8c5a3c;
            padding-bottom: 8px;
            margin-bottom: 10px;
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
            font-size: 8.8px;
            color: #57534e;
            margin: 0;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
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
        table.sheet {
            width: 100%;
            border-collapse: collapse;
        }
        table.sheet thead {
            display: table-header-group;
        }
        table.sheet th {
            background-color: #1e1b18;
            color: #fafaf9;
            font-size: 7.5px;
            text-transform: uppercase;
            text-align: left;
            padding: 5px 5px;
            border: 1px solid #1e1b18;
        }
        table.sheet td {
            padding: 6px 5px;
            border: 1px solid #d6d0c4;
            font-size: 8px;
            vertical-align: middle;
        }
        table.sheet tbody tr:nth-child(even) td {
            background-color: #fcfbf9;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.5px;
        }
        .text-right {
            text-align: right;
        }
        .write-cell {
            background-color: #ffffff !important;
            height: 18px;
        }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            padding: 0 24px;
            vertical-align: bottom;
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
            font-size: 7.5px;
            color: #78716c;
            border-top: 1px solid #d6d0c4;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">UMKM Ilsproject &mdash; Inventory Management System</div>
        <div class="title">Physical Stock Opname Count Sheet</div>
        <p class="subtitle">Record shelf counts by hand, then enter the verified figures into Stock Opname in the web app.</p>
    </div>

    <table class="meta">
        <tr>
            <td>
                <span class="meta-label">Store</span>
                <strong>{{ $sheet['store']->name }} ({{ $sheet['store']->code }})</strong>
            </td>
            <td>
                <span class="meta-label">Category</span>
                <strong>{{ $sheet['category']?->name ?? 'All Categories' }}</strong>
            </td>
            <td>
                <span class="meta-label">Count Date</span>
                <strong>______________________</strong>
            </td>
            <td>
                <span class="meta-label">Counter Name</span>
                <strong>______________________</strong>
            </td>
            <td>
                <span class="meta-label">Printed At</span>
                <strong>{{ $sheet['generated_at']->format('d M Y, H:i') }}</strong>
            </td>
        </tr>
    </table>

    <table class="sheet">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 15%;">SKU</th>
                <th style="width: 11%;">Model</th>
                <th style="width: 12%;">Category</th>
                <th style="width: 12%;">Color</th>
                <th style="width: 6%;">Size</th>
                <th style="width: 9%;" class="text-right">System</th>
                <th style="width: 12%;">Physical Count</th>
                <th style="width: 19%;">Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sheet['rows'] as $index => $inventory)
                @php $variant = $inventory->productVariant; @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="mono">{{ $variant?->sku }}</td>
                    <td>{{ $variant?->product?->name }}</td>
                    <td>{{ $variant?->product?->category?->name }}</td>
                    <td>{{ $variant?->color?->name }}</td>
                    <td>{{ $variant?->size?->name }}</td>
                    <td class="text-right">{{ number_format($inventory->quantity) }}</td>
                    <td class="write-cell">&nbsp;</td>
                    <td class="write-cell">&nbsp;</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line"></div>
                <div class="sig-label">Counted By (Name &amp; Signature)</div>
            </td>
            <td>
                <div class="sig-line"></div>
                <div class="sig-label">Verified By (Owner / Supervisor)</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Total variants listed: {{ number_format($sheet['rows']->count()) }} &middot; Printed by {{ $generatedBy }} &middot; Ilsproject Inventory System
    </div>
</body>
</html>
