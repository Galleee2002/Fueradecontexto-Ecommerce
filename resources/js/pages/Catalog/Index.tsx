import type { CatalogIndexProps } from '../../types/catalog';
import AppLayout from '../../layouts/AppLayout';

export default function CatalogIndex({ types, query }: CatalogIndexProps) {
    const listed = query === '' ? types : types.filter((type) => type.products.length > 0);
    const empty = listed.every((type) => type.products.length === 0);

    return (
        <AppLayout>
            <main>
                <h1>Catálogo</h1>
                {query !== '' ? <p>Resultados para “{query}”</p> : null}
                {empty ? (
                    <p>{query !== '' ? 'Ningún producto coincide.' : 'Próximamente'}</p>
                ) : (
                    <ul>
                        {listed.map((type) => (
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
