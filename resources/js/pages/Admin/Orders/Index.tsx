type OrderRow = {
    id: number;
    publicToken: string;
    status: string;
    statusLabel: string;
    customerName: string;
    email: string;
    total: number;
    createdAt: string | null;
    needsReview: boolean;
};

type Props = {
    orders: {
        data: OrderRow[];
    };
    perPage: number;
};

export default function AdminOrdersIndex({ orders }: Props) {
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
