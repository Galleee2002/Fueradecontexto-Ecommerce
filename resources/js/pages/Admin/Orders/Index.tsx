import type { AdminOrdersIndexProps } from '../../../types/admin';

export default function AdminOrdersIndex({ orders }: AdminOrdersIndexProps) {
    return (
        <main>
            <h1>Pedidos</h1>
            <ul>
                {orders.data.map((order) => (
                    <li key={order.id}>
                        <a href={`/admin/pedidos/${order.id}`}>
                            {order.publicToken} — {order.statusLabel} — {order.customerName} — $
                            {order.total}
                        </a>
                    </li>
                ))}
            </ul>
        </main>
    );
}
