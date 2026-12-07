import type { AdminSettingsEditProps } from '../../../types/admin';

export default function AdminSettingsEdit({
    shippingFreeFrom,
    productTypes,
    printSizes,
}: AdminSettingsEditProps) {
    return (
        <main>
            <h1>Ajustes</h1>
            <p>Envío gratis desde: ${shippingFreeFrom}</p>
            <ul>
                {productTypes.map((type) => (
                    <li key={type.id}>
                        {type.name}: ${type.basePrice}
                    </li>
                ))}
            </ul>
            <ul>
                {printSizes.map((size) => (
                    <li key={size.id}>
                        {size.code}: +${size.surcharge}
                    </li>
                ))}
            </ul>
        </main>
    );
}
