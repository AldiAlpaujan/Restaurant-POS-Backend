<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - Order #{{ $order->id }}</title>
    <style>
        body { font-family: sans-serif; font-size: 13px; color: #333; }
        h1 { text-align: center; font-size: 18px; margin-bottom: 4px; }
        .center { text-align: center; }
        .divider { border-top: 1px dashed #999; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; border-bottom: 1px solid #ccc; padding: 4px 0; }
        td { padding: 4px 0; vertical-align: top; }
        .amount { text-align: right; }
        .total { font-weight: bold; font-size: 14px; }
    </style>
</head>
<body>
    <h1>{{ $restaurantName }}</h1>
    <p class="center">
        Table #{{ $order->table->number }}<br>
        Order #{{ $order->id }}<br>
        {{ $order->opened_at->format('d M Y, H:i') }}
    </p>

    <div class="divider"></div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th class="amount">Price</th>
                <th class="amount">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->foodItem->name }}</td>
                <td>{{ $item->quantity }}</td>
                <td class="amount">{{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="amount">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if ($item->notes)
            <tr>
                <td colspan="4" style="font-style: italic; color: #666; padding-left: 8px;">
                    Note: {{ $item->notes }}
                </td>
            </tr>
            @endif
            @endforeach
        </tbody>
    </table>

    <div class="divider"></div>

    <table>
        <tr>
            <td class="total">Total</td>
            <td class="amount total">Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    <p class="center">
        Served by: {{ $order->user->name }}<br>
        Closed at: {{ $order->closed_at?->format('d M Y, H:i') ?? '-' }}<br><br>
        Thank you!
    </p>
</body>
</html>
