<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $sale->sale_number }}</title>
    <style>
        body { font-family: monospace; font-size: 13px; width: 320px; margin: 20px auto; }
        h1 { font-size: 16px; text-align: center; margin: 0 0 4px; }
        .center { text-align: center; }
        .small { font-size: 11px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        td { padding: 3px 0; vertical-align: top; }
        .right { text-align: right; }
        .total { border-top: 1px dashed #000; margin-top: 8px; padding-top: 8px; font-weight: bold; font-size: 14px; }
        .footer { margin-top: 12px; text-align: center; font-size: 11px; }
        @media print { body { margin: 0; } }
    </style>
</head>
<body>
    <h1>{{ $sale->branch->name }}</h1>
    <div class="center small">{{ $sale->branch->address }}</div>
    <div class="center small">{{ $sale->branch->phone }}</div>
    <hr>
    <div>Receipt: <strong>{{ $sale->sale_number }}</strong></div>
    <div>Date: {{ $sale->sale_date->format('d M Y H:i') }}</div>
    <div>Cashier: {{ $sale->cashier->name }}</div>
    @if($sale->customer)
        <div>Customer: {{ $sale->customer->display_name }}</div>
    @endif
    <hr>
    <table>
        @foreach($sale->items as $item)
            <tr>
                <td colspan="2">{{ $item->product_name }}</td>
            </tr>
            <tr>
                <td class="small">
                    {{ $item->quantity }} × {{ number_format($item->unit_price, 2) }}
                    @if($item->tax_amount > 0) (tax {{ number_format($item->tax_amount, 2) }}) @endif
                </td>
                <td class="right">{{ number_format($item->line_total, 2) }}</td>
            </tr>
        @endforeach
    </table>
    <div class="total">
        <div class="right">TOTAL: TZS {{ number_format($sale->total_amount, 2) }}</div>
        <div class="right">PAID: TZS {{ number_format($sale->paid_amount, 2) }}</div>
        @if($sale->balance_amount > 0)
            <div class="right" style="color:red">BALANCE: TZS {{ number_format($sale->balance_amount, 2) }}</div>
        @endif
    </div>
    <div class="footer">
        Asante kwa biashara yako!<br>
        Thank you for your business!
    </div>
    <div class="center" style="margin-top:10px">
        <button onclick="window.print()">Print</button>
    </div>
</body>
</html>