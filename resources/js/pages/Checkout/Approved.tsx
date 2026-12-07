type Props = {
    order: {
        publicToken: string;
        status: string;
        needsReview: boolean;
        total: number;
        email: string;
    };
};

export default function CheckoutApproved({ order }: Props) {
    return (
        <main>
            <h1>Pago recibido</h1>
            <p>Pedido {order.publicToken}</p>
            <p>Estado: {order.status}</p>
            <p>Total: ${order.total}</p>
            <p>Email: {order.email}</p>
            {order.needsReview ? <p>Vamos a revisar tu pedido y te contactamos.</p> : null}
        </main>
    );
}
