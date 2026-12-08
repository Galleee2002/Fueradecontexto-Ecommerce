import type { CatalogShowProps } from '../../types/catalog';
import AppLayout from '../../layouts/AppLayout';

export default function CatalogShow({ product, variants }: CatalogShowProps) {
    return (
        <AppLayout>
            <main>
                <h1>{product.name}</h1>
                <p>{product.description}</p>
                <p>
                    Tipo: {product.typeCode} · ancho: {product.widthCm} cm
                </p>
                <ul>
                    {variants.map((variant) => (
                        <li key={variant.id}>
                            {variant.size} / {variant.color}: {variant.stock} en stock
                        </li>
                    ))}
                </ul>
            </main>
        </AppLayout>
    );
}
