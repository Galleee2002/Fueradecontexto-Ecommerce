import { Link, usePage } from '@inertiajs/react';
import { SiteFooter } from '../components/SiteFooter';
import { SiteHeader } from '../components/SiteHeader';
import { formatPesos } from '../lib/money';
import type { SharedProps } from '../types';

const garments = [
    { name: 'Remeras', detail: 'Con estampa' },
    { name: 'Buzos', detail: 'Cuello redondo y con capucha' },
    { name: 'Gorras', detail: 'Trucker y gabardina' },
    { name: 'Cubrecalzados', detail: 'Sin estampa' },
] as const;

type BenefitIconName = 'truck' | 'card' | 'clock' | 'shirt';

function BenefitIcon({ name }: { name: BenefitIconName }) {
    const props = {
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: 1.6,
        strokeLinecap: 'round' as const,
        strokeLinejoin: 'round' as const,
        className: 'size-6 shrink-0',
        'aria-hidden': true as const,
    };

    switch (name) {
        case 'truck':
            return (
                <svg {...props}>
                    <path d="M3 7h11v8H3zM14 10h4.2L21 13.2V15h-7" />
                    <circle cx="7" cy="17.5" r="1.5" />
                    <circle cx="17.5" cy="17.5" r="1.5" />
                </svg>
            );
        case 'card':
            return (
                <svg {...props}>
                    <rect x="3" y="5" width="18" height="14" rx="2" />
                    <path d="M3 10h18M7 15h4" />
                </svg>
            );
        case 'clock':
            return (
                <svg {...props}>
                    <circle cx="12" cy="12" r="8" />
                    <path d="M12 8v4.5l3 2" />
                </svg>
            );
        case 'shirt':
            return (
                <svg {...props}>
                    <path d="M8 7.2 6 8.4 3.5 7.2 5 11l2-.8V20h10V10.2l2 .8 1.5-3.8-2.5 1.2L16 7.2a4 4 0 0 1-8 0Z" />
                </svg>
            );
        default: {
            const unreachable: never = name;
            return unreachable;
        }
    }
}

export default function Home() {
    const { shippingFreeFrom } = usePage<SharedProps>().props;
    const envioGratis = formatPesos(shippingFreeFrom);

    const benefits = [
        { title: `Envío gratis desde ${envioGratis}`, detail: 'Sin compra mínima', icon: 'truck' },
        { title: 'Pago con Mercado\u00A0Pago', detail: 'Total anticipado', icon: 'card' },
        { title: '4 a 7 días hábiles', detail: 'A domicilio o a sucursal', icon: 'clock' },
        { title: 'Estampá tu prenda', detail: 'Remeras, buzos y gorras', icon: 'shirt' },
    ] as const satisfies readonly { title: string; detail: string; icon: BenefitIconName }[];

    return (
        <div className="min-h-screen bg-paper font-sans text-ink">
            <div className="flex min-h-dvh flex-col bg-ink text-paper">
            <div className="sticky top-0 z-30">
                <p className="flex h-8 items-center justify-center bg-ink px-4 text-center font-mono text-[11px] font-medium tracking-[0.14em] text-paper uppercase">
                    Envío gratis desde {envioGratis}
                    <span aria-hidden="true"> · </span>
                    <span className="sr-only">. </span>
                    Entrega 4 a 7 días hábiles
                    <span aria-hidden="true"> · </span>
                    <span className="sr-only">. </span>
                    Sin compra mínima
                </p>
                <SiteHeader tone="ink" sticky={false} />
            </div>
            <section className="flex flex-1 flex-col bg-ink text-paper">
                <div className="grid flex-1 grid-rows-[auto_minmax(11rem,1fr)] md:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)] md:grid-rows-1 md:items-stretch">
                    <div className="flex flex-col justify-center px-4 pt-5 pb-3 md:px-10 md:py-8">
                        <h1 className="text-[clamp(2.75rem,8vw,5.5rem)] leading-[0.88] font-bold tracking-tight uppercase">
                            <span className="block">Fuera de</span>
                            <span className="block">contexto</span>
                        </h1>
                        <p className="mt-3 max-w-md text-base md:mt-4 md:text-lg">Prendas con tu estampa.</p>
                        <div className="mt-4 flex flex-wrap gap-3">
                            <Link
                                href="/catalogo"
                                className="rounded-full bg-accent px-6 py-3 text-sm font-medium text-paper"
                            >
                                Ver catálogo
                            </Link>
                            <a
                                href="#envios"
                                className="rounded-full border border-accent px-6 py-3 text-sm font-medium text-accent"
                            >
                                Envíos
                            </a>
                        </div>
                    </div>
                    <div className="relative h-full min-h-[11rem]">
                        <img
                            src="/img/Tri%CC%81o%20de%20sudaderas%20premium%20sobre%20fondo%20oscuro.png"
                            alt="Tres buzos con capucha en negro, gris y beige"
                            width={1536}
                            height={1024}
                            className="absolute inset-0 h-full w-full object-cover object-[center_42%] md:object-[68%_center]"
                        />
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-ink to-transparent md:inset-y-0 md:left-0 md:h-auto md:w-2/5 md:bg-gradient-to-r"
                        />
                    </div>
                </div>
                <ul id="envios" className="grid grid-cols-1 border-t border-paper/20 sm:grid-cols-4">
                    {benefits.map((benefit, index) => (
                        <li
                            key={benefit.title}
                            className="relative flex items-center gap-3 border-paper/20 px-4 py-3.5 md:px-8 md:py-4 [&:not(:last-child)]:border-b sm:[&:not(:last-child)]:border-r sm:[&:not(:last-child)]:border-b-0"
                        >
                            <BenefitIcon name={benefit.icon} />
                            <div className="min-w-0 flex-1">
                                <p className="text-sm leading-snug font-semibold">{benefit.title}</p>
                                <p className="mt-1 text-[13px] leading-snug text-paper/70">{benefit.detail}</p>
                            </div>
                            {index < benefits.length - 1 ? (
                                <span
                                    aria-hidden="true"
                                    className="absolute top-1/2 right-0 hidden size-1.5 translate-x-1/2 -translate-y-1/2 rounded-full bg-paper sm:block"
                                />
                            ) : null}
                        </li>
                    ))}
                </ul>
            </section>
            </div>

            <section className="bg-paper px-4 py-14 text-ink md:px-10 md:py-20">
                <h2 className="text-3xl font-bold tracking-tight">Prendas</h2>
                <ul className="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {garments.map((garment) => (
                        <li key={garment.name}>
                            <Link
                                href="/catalogo"
                                className="flex h-full flex-col justify-end rounded-2xl border border-ink/15 px-5 py-8"
                            >
                                <span className="text-xl font-bold tracking-tight">{garment.name}</span>
                                <span className="mt-2 text-sm">{garment.detail}</span>
                            </Link>
                        </li>
                    ))}
                </ul>
            </section>

            <SiteFooter />
        </div>
    );
}
