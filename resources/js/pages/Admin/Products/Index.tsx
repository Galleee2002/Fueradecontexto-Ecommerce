import AdminLayout from '../../../layouts/AdminLayout';
import type { AdminProductsIndexProps } from '../../../types/admin';

export default function AdminProductsIndex({ products, perPage }: AdminProductsIndexProps) {
    return (
        <AdminLayout>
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
        </AdminLayout>
    );
}
