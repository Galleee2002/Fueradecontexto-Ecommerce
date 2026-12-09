import { usePage } from '@inertiajs/react';
import type { Ref, SelectHTMLAttributes } from 'react';
import type { SharedProps } from '../types';

type Props = Omit<SelectHTMLAttributes<HTMLSelectElement>, 'children'>;

/**
 * Selector de provincia: valor = código de MiCorreo (una letra), etiqueta = nombre.
 * Compatible con React Hook Form (`{...register('province')}`) por usar ref y props nativas.
 */
export function ProvinceSelect({ ref, ...props }: Props & { ref?: Ref<HTMLSelectElement> }) {
    const { provinces } = usePage<SharedProps>().props;

    return (
        <select ref={ref} defaultValue="" {...props}>
            <option value="" disabled>
                Elegí una provincia
            </option>
            {provinces.map((province) => (
                <option key={province.code} value={province.code}>
                    {province.name}
                </option>
            ))}
        </select>
    );
}
