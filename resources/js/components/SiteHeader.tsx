import { Link } from '@inertiajs/react';

type HeaderTone = 'ink' | 'paper';

export function SiteHeader({ tone }: { tone: HeaderTone }) {
    const onInk = tone === 'ink';

    return (
        <header className={onInk ? 'text-paper' : 'border-b border-ink/15 bg-paper text-ink'}>
            <div className="grid grid-cols-[1fr_auto_1fr] items-center gap-3 px-4 py-4 md:px-10">
                <Link
                    href="/catalogo"
                    className="justify-self-start font-mono text-[11px] font-medium uppercase tracking-[0.16em]"
                >
                    Catálogo
                </Link>
                <Link href="/" className="text-sm font-bold tracking-tight uppercase md:text-base">
                    Fuera de contexto
                </Link>
                <span className="justify-self-end" />
            </div>
        </header>
    );
}
