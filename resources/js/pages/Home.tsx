import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, Clock, CreditCard, Shirt, Truck, type LucideIcon } from 'lucide-react';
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

const benefitIcons = {
    truck: Truck,
    card: CreditCard,
    clock: Clock,
    shirt: Shirt,
} as const satisfies Record<BenefitIconName, LucideIcon>;

function BenefitIcon({ name }: { name: BenefitIconName }) {
    const Icon = benefitIcons[name];

    return <Icon className="size-6 shrink-0" strokeWidth={2} aria-hidden />;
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
            <div className="flex h-dvh flex-col bg-ink text-paper">
            <SiteHeader tone="ink" />
            <section className="grid min-h-0 flex-1 grid-rows-[auto_minmax(0,1fr)_auto] bg-ink text-paper md:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)] md:grid-rows-[minmax(0,1fr)_auto]">
                    <div className="@container relative z-10 flex flex-col justify-center px-4 py-6 md:col-start-1 md:row-start-1 md:justify-start md:px-10 md:pt-8 md:pb-6">
                        <p className="text-[clamp(0.75rem,2cqw,1.05rem)] font-semibold tracking-[0.16em] text-accent uppercase">
                            Tu idea, tu prenda.
                        </p>
                        <h1 className="mt-3 flex flex-col gap-[0.28em] text-[clamp(1.2rem,6.2cqw,2.75rem)] leading-[0.95] font-extrabold tracking-tight uppercase md:text-[clamp(1.35rem,2.55vw,2rem)] lg:text-[clamp(1.9rem,3.05vw,4rem)] xl:text-[clamp(2.2rem,3.2vw,4.15rem)]">
                            <span className="block text-paper whitespace-nowrap">Vos lo imaginás.</span>
                            <span className="block text-accent whitespace-nowrap">Nosotros lo estampamos.</span>
                        </h1>
                        <p className="mt-3 w-full text-base md:mt-4 md:text-lg">Prendas personalizadas que convierten ideas en identidad: diseño cuidado, detalles reales y piezas hechas para destacar.</p>
                        <div className="mt-4 flex flex-wrap gap-3">
                            <Link
                                href="/catalogo"
                                className="inline-flex items-center gap-1.5 rounded-full bg-accent px-6 py-3 text-sm font-medium text-paper"
                            >
                                Ver catálogo
                                <ArrowRight className="size-4" strokeWidth={1.75} aria-hidden />
                            </Link>
                            <a
                                href="#envios"
                                className="rounded-full border border-accent px-6 py-3 text-sm font-medium text-accent"
                            >
                                Cómo personalizar
                            </a>
                        </div>
                    </div>
                    <div className="relative min-h-48 md:col-start-2 md:row-start-1 md:min-h-0">
                        <img
                            src="/img/Coleccio%CC%81n%20streetwear%20en%20estudio%20oscuro.png"
                            alt="Remeras, buzos y gorras en estudio oscuro"
                            width={1536}
                            height={1024}
                            className="absolute inset-0 h-full w-full object-contain object-top"
                        />
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-ink to-transparent md:inset-y-0 md:left-0 md:h-auto md:w-2/5 md:bg-gradient-to-r"
                        />
                    </div>
                <ul id="envios" className="grid grid-cols-1 border-t border-paper/20 sm:grid-cols-4 md:col-span-2">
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
