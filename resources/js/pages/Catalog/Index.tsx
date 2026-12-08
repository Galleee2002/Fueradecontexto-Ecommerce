import type { CatalogIndexProps } from '../../types/catalog';
import AppLayout from '../../layouts/AppLayout';

export default function CatalogIndex({ types }: CatalogIndexProps) {
    return (
        <AppLayout>
            <main>
                <h1>Catálogo</h1>
                {types.every((type) => type.products.length === 0) ? (
                    <p>Próximamente</p>
                ) : (
                    <ul>
                        {types.map((type) => (
                            <li key={type.code}>
                                <h2>
                                    {type.name} desde ${type.fromPrice}
                                </h2>
                                <ul>
                                    {type.products.map((product) => (
                                        <li key={product.id}>
                                            <a href={`/catalogo/${product.id}`}>{product.name}</a>
                                        </li>
                                    ))}
                                </ul>
                            </li>
                        ))}
                    </ul>
                )}
            </main>
        </AppLayout>
    );
}
