type Props = {
    order: {
        publicToken: string;
        status: string;
        needsReview: boolean;
        total: number;
        email: string;
    };
};

export default function CheckoutPending({ order }: Props) {
    return (
        <main>
            <h1>Pago pendiente</h1>
            <p>Pedido {order.publicToken}</p>
            <p>Estado: {order.status}</p>
            <p>Total: ${order.total}</p>
            <p>Email: {order.email}</p>
        </main>
    );
}
