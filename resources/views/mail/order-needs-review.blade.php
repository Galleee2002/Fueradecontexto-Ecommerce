El pedido {{ $order->public_token }} quedó marcado para revisión.

Cliente: {{ $order->first_name }} {{ $order->last_name }} ({{ $order->email }})
Total: ${{ number_format($order->total, 0, ',', '.') }}
Estado: {{ $order->status->value }}
needs_review: sí

Revisá el stock y contactá al cliente si hace falta.
