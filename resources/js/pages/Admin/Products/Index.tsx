type ProductRow = {
    id: number;
    name: string;
    typeName: string;
    active: boolean;
    stockTotal: number;
};

type PaginatedProducts = {
    data: ProductRow[];
};

type Props = {
    products: PaginatedProducts;
    perPage: number;
};

export default function AdminProductsIndex({ products, perPage }: Props) {
    return (
        <main>
            <h1>Productos</h1>
            <p>Por página: {perPage}</p>
            <ul>
                {products.data.map((product) => (
                    <li key={product.id}>
                        {product.name} ({product.typeName}) — stock {product.stockTotal}
                        {product.active ? '' : ' [inactivo]'}
                    </li>
                ))}
            </ul>
        </main>
    );
}
