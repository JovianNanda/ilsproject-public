<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }} — Ilsproject Inventory</title>
    <style>
        @page {
            margin: 18mm 14mm 18mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 9px;
            line-height: 1.4;
            color: #1c1917;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #8c5a3c;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .brand {
            font-size: 10.5px;
            font-weight: bold;
            letter-spacing: 0.04em;
            color: #8c5a3c;
            text-transform: uppercase;
        }
        .title {
            font-size: 17px;
            font-weight: bold;
            margin: 3px 0 2px;
            color: #1c1917;
        }
        .subtitle {
            font-size: 9.5px;
            color: #4a4540;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f6f4ef;
            border: 1px solid #cfc9bc;
        }
        .meta-table td {
            padding: 5px 8px;
            font-size: 8.5px;
            border-right: 1px solid #e3ded4;
        }
        .meta-table td:last-child {
            border-right: none;
        }
        .meta-label {
            color: #666059;
            text-transform: uppercase;
            font-size: 7.2px;
            display: block;
            font-weight: bold;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .kpi-table td {
            width: 25%;
            padding: 7px 9px;
            border: 1px solid #cfc9bc;
            background-color: #ffffff;
        }
        .kpi-label {
            font-size: 7.2px;
            text-transform: uppercase;
            color: #666059;
            font-weight: bold;
        }
        .kpi-value {
            font-size: 14px;
            font-weight: bold;
            color: #1c1917;
            margin-top: 2px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table.data thead {
            display: table-header-group;
        }
        table.data th {
            background-color: #191614;
            color: #fafaf9;
            font-size: 7.6px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #191614;
        }
        table.data td {
            font-size: 8.2px;
            padding: 4px 6px;
            border: 1px solid #e3ded4;
            vertical-align: top;
        }
        table.data tbody tr:nth-child(even) td {
            background-color: #faf8f4;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.8px;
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
        .warn {
            color: #92400e;
            font-weight: bold;
        }
        .empty {
            padding: 18px;
            text-align: center;
            border: 1px dashed #cfc9bc;
            color: #4a4540;
            background-color: #faf8f4;
        }
        .footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #cfc9bc;
            font-size: 7.8px;
            color: #666059;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">UMKM Ilsproject &mdash; {{ __('ui.nav.brand_sub') }}</div>
        <div class="title">{{ $report['title'] }}</div>
        <p class="subtitle">{{ $report['subtitle'] }}</p>
    </div>

    <table class="meta-table">
        <tr>
            @foreach ($report['filter_labels'] as $label => $value)
                <td>
                    <span class="meta-label">{{ $label }}</span>
                    <strong>{{ $value }}</strong>
                </td>
            @endforeach
            <td>
                <span class="meta-label">{{ __('ui.reports.generated_by') }}</span>
                <strong>{{ $generatedBy }}</strong>
            </td>
            <td>
                <span class="meta-label">{{ __('ui.reports.generated_at') }}</span>
                <strong>{{ $report['generated_at']->format('d M Y, H:i') }}</strong>
            </td>
        </tr>
    </table>

    @if ($report['report_type'] === 'stock_summary')
        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-label">Tracked Rows</div>
                    <div class="kpi-value">{{ number_format($report['stats']['tracked_rows']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">{{ __('ui.table.total_stock') }}</div>
                    <div class="kpi-value">{{ number_format($report['stats']['total_units']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">{{ __('ui.status.out_of_stock') }}</div>
                    <div class="kpi-value">{{ number_format($report['stats']['out_of_stock']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">{{ __('ui.status.low_stock') }}</div>
                    <div class="kpi-value">{{ number_format($report['stats']['low_stock']) }}</div>
                </td>
            </tr>
        </table>

        @if ($report['rows']->isEmpty())
            <div class="empty">{{ __('ui.empty.no_report_message') }}</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ __('ui.table.sku') }}</th>
                        <th>{{ __('ui.table.model') }}</th>
                        <th>{{ __('ui.table.category') }}</th>
                        <th>{{ __('ui.table.color') }}</th>
                        <th>{{ __('ui.table.size') }}</th>
                        <th>{{ __('ui.table.store') }}</th>
                        <th class="text-right">{{ __('ui.table.qty') }}</th>
                        <th class="text-right">{{ __('ui.table.min_short') }}</th>
                        <th>{{ __('ui.table.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['rows'] as $inventory)
                        @php
                            $variant = $inventory->productVariant;
                            $isOut = $inventory->quantity === 0;
                            $isLow = $inventory->minimum_stock > 0 && $inventory->quantity <= $inventory->minimum_stock;
                        @endphp
                        <tr>
                            <td class="mono">{{ $variant?->sku }}</td>
                            <td>{{ $variant?->product?->name }}</td>
                            <td>{{ $variant?->product?->category?->name }}</td>
                            <td>{{ $variant?->color?->name }}</td>
                            <td>{{ $variant?->size?->name }}</td>
                            <td>{{ $inventory->store?->name }}</td>
                            <td class="text-right {{ $isOut ? 'neg' : '' }}">{{ number_format($inventory->quantity) }}</td>
                            <td class="text-right">{{ number_format($inventory->minimum_stock) }}</td>
                            <td class="{{ $isOut ? 'neg' : ($isLow ? 'warn' : 'pos') }}">
                                {{ $isOut ? __('ui.status.out_of_stock') : ($isLow ? __('ui.status.low_stock') : __('ui.status.available')) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @elseif ($report['report_type'] === 'stock_movements')
        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-label">Total Movements</div>
                    <div class="kpi-value">{{ number_format($report['stats']['total_movements']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">Total Inflow (+)</div>
                    <div class="kpi-value pos">+{{ number_format($report['stats']['total_inflow']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">Total Outflow (-)</div>
                    <div class="kpi-value neg">-{{ number_format($report['stats']['total_outflow']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">Net Change</div>
                    <div class="kpi-value">{{ $report['stats']['net_change'] >= 0 ? '+' : '' }}{{ number_format($report['stats']['net_change']) }}</div>
                </td>
            </tr>
        </table>

        @if ($report['rows']->isEmpty())
            <div class="empty">{{ __('ui.empty.no_movements_message') }}</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ __('ui.table.occurred_at') }}</th>
                        <th>{{ __('ui.table.type') }}</th>
                        <th>{{ __('ui.table.store') }}</th>
                        <th>{{ __('ui.table.sku') }}</th>
                        <th>{{ __('ui.table.variant') }}</th>
                        <th class="text-right">{{ __('ui.table.before') }}</th>
                        <th class="text-right">{{ __('ui.table.change') }}</th>
                        <th class="text-right">{{ __('ui.table.after') }}</th>
                        <th>{{ __('ui.table.reference') }}</th>
                        <th>{{ __('ui.table.user') }}</th>
                        <th>{{ __('ui.table.notes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['rows'] as $movement)
                        @php $variant = $movement->productVariant; @endphp
                        <tr>
                            <td>{{ $movement->occurred_at?->format('d M Y H:i') }}</td>
                            <td>{{ $movement->movementTypeLabel() }}</td>
                            <td>{{ $movement->store?->code ?? $movement->store?->name }}</td>
                            <td class="mono">{{ $variant?->sku }}</td>
                            <td>{{ $variant?->product?->name }} / {{ $variant?->color?->name }} / {{ $variant?->size?->name }}</td>
                            <td class="text-right">{{ number_format($movement->quantity_before) }}</td>
                            <td class="text-right {{ $movement->quantity_change >= 0 ? 'pos' : 'neg' }}">
                                {{ $movement->quantity_change >= 0 ? '+' : '' }}{{ number_format($movement->quantity_change) }}
                            </td>
                            <td class="text-right">{{ number_format($movement->quantity_after) }}</td>
                            <td class="mono">{{ $movement->referenceNumber() ?: '-' }}</td>
                            <td>{{ $movement->user?->name ?? '-' }}</td>
                            <td>{{ $movement->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @else
        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-label">{{ __('ui.priority.high') }} (0)</div>
                    <div class="kpi-value neg">{{ number_format($report['stats']['high_count']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">{{ __('ui.priority.medium') }} (1)</div>
                    <div class="kpi-value warn">{{ number_format($report['stats']['medium_count']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">{{ __('ui.priority.low') }} (2 / &le; Min)</div>
                    <div class="kpi-value pos">{{ number_format($report['stats']['low_count']) }}</div>
                </td>
                <td>
                    <div class="kpi-label">{{ __('ui.table.deficit') }}</div>
                    <div class="kpi-value">{{ number_format($report['stats']['total_deficit_units']) }}</div>
                </td>
            </tr>
        </table>

        @if ($report['rows']->isEmpty())
            <div class="empty">{{ __('ui.empty.no_restock_message') }}</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ __('ui.table.priority') }}</th>
                        <th>{{ __('ui.table.sku') }}</th>
                        <th>{{ __('ui.table.model') }}</th>
                        <th>{{ __('ui.table.category') }}</th>
                        <th>{{ __('ui.table.color') }}</th>
                        <th>{{ __('ui.table.size') }}</th>
                        <th>{{ __('ui.table.store') }}</th>
                        <th class="text-right">{{ __('ui.table.qty') }}</th>
                        <th class="text-right">{{ __('ui.table.min_short') }}</th>
                        <th class="text-right">{{ __('ui.table.deficit') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['rows'] as $inventory)
                        @php
                            $variant = $inventory->productVariant;
                            $meta = \App\Services\RestockPriorityService::classifyPriority($inventory);
                        @endphp
                        <tr>
                            <td class="{{ $meta['level'] === 'high' ? 'neg' : ($meta['level'] === 'medium' ? 'warn' : 'pos') }}">
                                {{ $meta['label'] }}
                            </td>
                            <td class="mono">{{ $variant?->sku }}</td>
                            <td>{{ $variant?->product?->name }}</td>
                            <td>{{ $variant?->product?->category?->name }}</td>
                            <td>{{ $variant?->color?->name }}</td>
                            <td>{{ $variant?->size?->name }}</td>
                            <td>{{ $inventory->store?->name }}</td>
                            <td class="text-right">{{ number_format($inventory->quantity) }}</td>
                            <td class="text-right">{{ number_format($inventory->minimum_stock) }}</td>
                            <td class="text-right neg">{{ number_format($meta['deficit']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    <div class="footer">
        {{ __('ui.reports.pdf_footer', ['count' => number_format($report['rows']->count())]) }}
    </div>
</body>
</html>
