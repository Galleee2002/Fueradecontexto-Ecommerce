import { Link, usePage } from '@inertiajs/react';
import { formatPesos } from '../lib/money';
import type { SharedProps } from '../types';

export function SiteFooter() {
    const { shippingFreeFrom } = usePage<SharedProps>().props;

    return (
        <footer className="bg-ink px-4 py-12 text-paper md:px-10">
            <div className="grid gap-10 md:grid-cols-3">
                <div>
                    <p className="font-bold tracking-tight uppercase">Fuera de contexto</p>
                    <Link
                        href="/catalogo"
                        className="mt-4 inline-block font-mono text-[11px] font-medium uppercase tracking-[0.16em]"
                    >
                        Catálogo
                    </Link>
                </div>
                <div>
                    <h2 className="font-mono text-[11px] font-medium uppercase tracking-[0.16em]">Envíos</h2>
                    <p className="mt-4 text-sm leading-6">
                        Envío gratis desde {formatPesos(shippingFreeFrom)}. Entrega estimada de 4 a 7 días
                        hábiles, a domicilio o a sucursal. Sin compra mínima.
                    </p>
                </div>
                <div className="space-y-6">
                    <div>
                        <h2 className="font-mono text-[11px] font-medium uppercase tracking-[0.16em]">
                            Devoluciones
                        </h2>
                        <p className="mt-4 text-sm leading-6">
                            Devoluciones solo por error de estampado o desperfecto de la prenda.
                        </p>
                    </div>
                    <div>
                        <h2 className="font-mono text-[11px] font-medium uppercase tracking-[0.16em]">
                            Mayoristas
                        </h2>
                        <p className="mt-4 text-sm leading-6">
                            Compras mayoristas: el cliente contacta directamente a la dueña del negocio.
                        </p>
                    </div>
                </div>
            </div>
        </footer>
    );
}
