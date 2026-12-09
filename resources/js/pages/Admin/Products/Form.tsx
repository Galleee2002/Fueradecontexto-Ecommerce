type ProductTypeOption = {
    id: number;
    code: string;
    name: string;
};

type ProductPayload = {
    id: number;
    name: string;
    description: string | null;
    active: boolean;
    productTypeId: number;
    weightGrams: number | null;
    widthCm: number | null;
    heightCm: number | null;
    lengthCm: number | null;
} | null;

type VariantRow = {
    id: number;
    size: string;
    color: string;
    stock: number;
};

type Props = {
    product: ProductPayload;
    variants: VariantRow[];
    productTypes: ProductTypeOption[];
    sizes: string[];
};

export default function AdminProductsForm({ product, variants, productTypes }: Props) {
    return (
        <main>
            <h1>{product ? 'Editar producto' : 'Nuevo producto'}</h1>
            <p>Tipos: {productTypes.map((t) => t.name).join(', ')}</p>
            {product ? (
                <>
                    <p>
                        {product.name} (tipo {product.productTypeId})
                        {product.active ? '' : ' [inactivo]'}
                    </p>
                    <ul>
                        {variants.map((variant) => (
                            <li key={variant.id}>
                                {variant.size} / {variant.color}: {variant.stock}
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
        </main>
    );
}
