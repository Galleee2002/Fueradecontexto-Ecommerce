type Transition = {
    status: string;
    label: string;
};

type OrderShow = {
    id: number;
    publicToken: string;
    status: string;
    statusLabel: string;
    total: number;
    email: string;
    firstName: string;
    lastName: string;
    needsReview: boolean;
    internalNote: string | null;
    allowedTransitions: Transition[];
    items: {
        id: number;
        name: string;
        size: string;
        color: string;
        unitPrice: number;
        quantity: number;
    }[];
};

type Props = {
    order: OrderShow;
};

export default function AdminOrdersShow({ order }: Props) {
    return (
        <main>
            <h1>Pedido {order.publicToken}</h1>
            <p>
                Estado: {order.statusLabel}
                {order.needsReview ? ' (revisar)' : ''}
            </p>
            <p>
                Cliente: {order.firstName} {order.lastName} ({order.email})
            </p>
            <p>Total: ${order.total}</p>
            {order.internalNote ? <p>Nota: {order.internalNote}</p> : null}
            <p>
                Transiciones: {order.allowedTransitions.map((t) => t.label).join(', ') || 'ninguna'}
            </p>
            <ul>
                {order.items.map((item) => (
                    <li key={item.id}>
                        {item.name} {item.size}/{item.color} × {item.quantity} — ${item.unitPrice}
                    </li>
                ))}
            </ul>
        </main>
    );
}
