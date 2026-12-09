type StepVisual = 'garments' | 'upload' | 'preview' | 'cart';

const steps = [
    {
        number: '01',
        title: 'Elegí tu prenda',
        description: 'Remeras, buzos, gorras y cubrecalzados.',
        visual: 'garments',
    },
    {
        number: '02',
        title: 'Subí tu diseño',
        description: 'Cargá tu imagen o estampa favorita.',
        visual: 'upload',
    },
    {
        number: '03',
        title: 'Visualizá el resultado',
        description: 'Comprobá cómo queda tu diseño en la prenda.',
        visual: 'preview',
    },
    {
        number: '04',
        title: '¡Agregá al carrito!',
        description: 'Si está todo OK, continuá con tu compra.',
        visual: 'cart',
    },
] as const satisfies readonly {
    number: string;
    title: string;
    description: string;
    visual: StepVisual;
}[];

function StepArtwork({ visual }: { visual: StepVisual }) {
    switch (visual) {
        case 'garments':
            return (
                <div className="flex h-16 w-[6.2rem] shrink-0 items-end justify-end sm:h-20 sm:w-[7.4rem]">
                    <img
                        src="/img/pasos/buzo-beige.png"
                        alt="Buzo beige con estampa de mariposa"
                        width={499}
                        height={525}
                        className="h-14 w-auto object-contain sm:h-[4.6rem]"
                    />
                    <span className="relative -ml-1 h-10 w-14 shrink-0 overflow-hidden sm:h-12 sm:w-[4.6rem]">
                        <img
                            src="/img/pasos/gorra.png"
                            alt="Gorra azul"
                            width={270}
                            height={161}
                            className="absolute inset-y-0 left-0 h-full w-[130%] max-w-none object-cover object-left"
                        />
                    </span>
                </div>
            );
        case 'upload':
            return (
                <div className="relative h-16 w-[4.6rem] shrink-0" aria-hidden="true">
                    <div className="absolute inset-y-1 right-3 left-0 grid place-items-center rounded-2xl bg-paper">
                        <svg viewBox="0 0 48 32" className="h-7 w-9 text-ink/40">
                            <circle cx="15" cy="11" r="2.4" fill="currentColor" />
                            <path
                                d="M7 26.5 16.5 17l6.5 6 4.5-4 8.5 7.5"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            />
                        </svg>
                    </div>
                    <span className="absolute right-0 bottom-0 grid size-8 place-items-center rounded-full bg-accent text-paper">
                        <svg viewBox="0 0 16 16" className="size-3.5" fill="none" aria-hidden="true">
                            <path
                                d="M8 12.5V3.5M8 3.5 4.5 7M8 3.5 11.5 7"
                                stroke="currentColor"
                                strokeWidth="1.8"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            />
                        </svg>
                    </span>
                </div>
            );
        case 'preview':
            return (
                <div className="h-24 w-[4.8rem] shrink-0 overflow-hidden">
                    <img
                        src="/img/pasos/buzo-celeste.png"
                        alt="Buzo celeste con la estampa aplicada"
                        width={318}
                        height={400}
                        className="h-full w-full scale-105 object-contain object-top"
                    />
                </div>
            );
        case 'cart':
            return (
                <svg viewBox="0 0 78 64" className="h-16 w-[4.7rem] shrink-0 text-accent" aria-hidden="true">
                    <path d="M20 20h38l-3.2 30H23.2L20 20Z" fill="currentColor" />
                    <path
                        d="M31 20v-2.5a8 8 0 0 1 16 0V20"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="3"
                        strokeLinecap="round"
                    />
                    <path
                        d="m33 37 5 5 11-12"
                        fill="none"
                        stroke="var(--color-paper)"
                        strokeWidth="3"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                    <path
                        d="M66 27c3 1 5 1 7.2 0M68 35.5c3.2.5 5.2.4 7.2-.4M66 44c3 .1 5.2.6 7.2 1.5"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                    />
                </svg>
            );
        default: {
            const unreachable: never = visual;
            return unreachable;
        }
    }
}

function FlowArrow({ className }: { className: string }) {
    return (
        <svg viewBox="0 0 92 68" className={className} fill="none" aria-hidden="true">
            <path
                d="M8 18c22-8 30 26 70 16"
                stroke="currentColor"
                strokeWidth="2.5"
                strokeLinecap="round"
            />
            <path
                d="M62 26c4 3 10 7 16 8M66 44c5-2 10-6 12-10"
                stroke="currentColor"
                strokeWidth="2.5"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}

function DownArrow() {
    return (
        <svg viewBox="0 0 48 40" className="mx-auto mt-3 h-8 w-10 text-accent lg:hidden" fill="none" aria-hidden="true">
            <path d="M10 8c12 2 16 14 22 22" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" />
            <path
                d="M22 22c3 4 8 8 12 10M26 32c2-3 6-6 8-8"
                stroke="currentColor"
                strokeWidth="2.5"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}

export function HowItWorks() {
    return (
        <section className="bg-paper px-4 py-16 text-ink md:px-10 md:py-24" aria-labelledby="como-funciona-titulo">
            <div className="mx-auto max-w-6xl">
                <p className="text-center text-[13px] font-semibold tracking-[0.18em] text-accent uppercase">
                    ¿Cómo funciona?
                </p>
                <h2
                    id="como-funciona-titulo"
                    className="mx-auto mt-3 max-w-3xl text-center text-[1.65rem] leading-[1.15] font-extrabold tracking-tight text-balance md:text-4xl lg:text-[2.65rem]"
                >
                    Personalizá tu prenda <span className="text-accent">en 4 simples pasos</span>
                </h2>

                <div className="relative mx-auto mt-12 max-w-5xl lg:mt-16">
                    <ol className="grid gap-0 lg:grid-cols-2 lg:gap-x-20 lg:gap-y-16 xl:gap-x-28">
                        {steps.map((step, index) => (
                            <li key={step.number} className={index % 2 === 0 ? 'lg:col-start-1' : 'lg:col-start-2'}>
                                <article className="relative mt-7 flex items-center gap-3 rounded-[1.7rem] bg-white py-4 pr-4 pl-11 shadow-[0_10px_28px_rgba(22,24,28,0.05)] sm:gap-4 sm:py-5 sm:pr-5 sm:pl-12 lg:mt-0 lg:h-full">
                                    <span className="absolute top-0 left-0 z-10 grid size-11 -translate-x-3 -translate-y-4 place-items-center rounded-full bg-accent text-sm font-bold text-paper shadow-[0_8px_16px_rgba(22,24,28,0.12)] ring-[3px] ring-paper sm:size-12">
                                        {step.number}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <h3 className="text-[15px] leading-tight font-bold tracking-tight sm:text-base">
                                            {step.title}
                                        </h3>
                                        <p className="mt-1 text-[13px] leading-snug text-ink/70">{step.description}</p>
                                    </div>
                                    <StepArtwork visual={step.visual} />
                                </article>
                                {index < steps.length - 1 ? <DownArrow /> : null}
                            </li>
                        ))}
                    </ol>

                    <div className="pointer-events-none absolute inset-0 hidden text-accent lg:block">
                        <FlowArrow className="absolute top-[18%] left-1/2 w-20 -translate-x-1/2" />
                        <FlowArrow className="absolute top-[48%] left-1/2 w-20 -translate-x-1/2 -scale-x-100" />
                        <FlowArrow className="absolute top-[76%] left-1/2 w-[4.5rem] -translate-x-1/2" />
                    </div>
                </div>
            </div>
        </section>
    );
}
