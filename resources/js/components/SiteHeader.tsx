import { Link, usePage } from '@inertiajs/react';
import { ShoppingBag, User } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import type { SharedProps } from '../types';

type HeaderTone = 'ink' | 'paper';

export function SiteHeader({ tone, sticky = true }: { tone: HeaderTone; sticky?: boolean }) {
    const onInk = tone === 'ink';
    const { auth } = usePage<SharedProps>().props;
    const [cartOpen, setCartOpen] = useState(false);
    const cartId = useId();
    const cartCount = 0;
    const [scrolled, setScrolled] = useState(false);
    const isAdmin = auth.user?.is_admin === true;
    const adminHref = isAdmin ? '/admin' : '/admin/login';
    const adminLabel = isAdmin ? 'Panel de administración' : 'Ingresar como administrador';

    useEffect(() => {
        if (!onInk) {
            return;
        }

        function syncScroll() {
            setScrolled(window.scrollY > 0);
        }

        syncScroll();
        window.addEventListener('scroll', syncScroll, { passive: true });

        return () => window.removeEventListener('scroll', syncScroll);
    }, [onInk]);

    function toggleCart() {
        setCartOpen((open) => !open);
    }

    const inkGlass =
        'border-white/20 bg-ink/85 text-paper shadow-[inset_0_1px_0_rgba(255,255,255,0.35)] supports-[backdrop-filter]:bg-transparent';
    const surface = onInk
        ? scrolled
            ? inkGlass
            : 'border-transparent bg-ink text-paper shadow-[inset_0_1px_0_rgba(255,255,255,0)]'
        : 'border-ink/10 bg-paper/90 text-ink supports-[backdrop-filter]:bg-transparent supports-[backdrop-filter]:bg-[linear-gradient(180deg,rgba(237,237,237,0.72),rgba(237,237,237,0.46))]';
    const panel = onInk
        ? 'border-white/15 bg-ink/80 text-paper supports-[backdrop-filter]:bg-ink/45'
        : 'border-ink/10 bg-paper/90 text-ink supports-[backdrop-filter]:bg-paper/60';
    const iconControl =
        'relative grid size-9 place-items-center after:pointer-events-none after:absolute after:-bottom-0.5 after:left-1/2 after:h-0.5 after:w-0 after:-translate-x-1/2 after:rounded-full after:bg-accent after:transition-[width] after:duration-150 after:ease-in-out after:content-[""] hover:after:w-5 focus-visible:after:w-5 motion-reduce:after:transition-none';

    return (
        <header
            className={`${sticky ? 'sticky top-0 z-30' : 'relative'} border-b transition-[background-color,border-color,box-shadow,backdrop-filter] duration-700 ease-out motion-reduce:transition-none ${onInk ? '' : 'backdrop-blur-[16px] backdrop-saturate-150'} ${surface}`}
            style={
                onInk
                    ? {
                          backdropFilter: scrolled ? 'blur(16px) saturate(1.5)' : 'blur(0px) saturate(1)',
                          WebkitBackdropFilter: scrolled ? 'blur(16px) saturate(1.5)' : 'blur(0px) saturate(1)',
                      }
                    : undefined
            }
            onKeyDown={(event) => {
                if (event.key === 'Escape') {
                    setCartOpen(false);
                }
            }}
        >
            {onInk ? (
                <div
                    aria-hidden="true"
                    className={`pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(255,255,255,0.16),rgba(255,255,255,0.05))] transition-opacity duration-700 ease-out motion-reduce:transition-none ${scrolled ? 'opacity-100' : 'opacity-0'}`}
                />
            ) : null}
            <div className="relative z-10 grid h-14 grid-cols-[1fr_auto_1fr] items-center gap-3 px-4 md:px-10">
                <Link
                    href="/catalogo"
                    className="justify-self-start font-mono text-[11px] font-medium uppercase tracking-[0.16em]"
                >
                    Catálogo
                </Link>
                <Link href="/" className="text-sm font-bold tracking-tight uppercase md:text-base">
                    Fuera de contexto
                </Link>
                <div className="relative flex items-center justify-end gap-4 justify-self-end">
                    <Link
                        href={adminHref}
                        aria-label={adminLabel}
                        className={iconControl}
                    >
                        <User aria-hidden="true" className="size-5" strokeWidth={1.75} />
                    </Link>
                    <button
                        type="button"
                        aria-expanded={cartOpen}
                        aria-controls={cartId}
                        aria-label={`Carrito, ${cartCount} productos`}
                        onClick={toggleCart}
                        className={iconControl}
                    >
                        <span className="relative">
                            <ShoppingBag aria-hidden="true" className="size-5" strokeWidth={1.75} />
                            {cartCount > 0 ? (
                                <span
                                    aria-hidden="true"
                                    className="absolute -top-2 -right-2.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-accent px-1 text-[11px] font-medium leading-none text-paper"
                                >
                                    {cartCount}
                                </span>
                            ) : null}
                        </span>
                    </button>
                    {cartOpen ? (
                        <div
                            id={cartId}
                            role="dialog"
                            aria-label="Carrito"
                            className={`absolute top-full right-0 z-40 mt-3 w-64 rounded-2xl border p-4 backdrop-blur-[16px] backdrop-saturate-150 ${panel}`}
                        >
                            <p className="text-sm">El carrito está vacío.</p>
                            <Link href="/catalogo" className="mt-3 inline-block text-sm font-medium text-accent">
                                Ver catálogo
                            </Link>
                        </div>
                    ) : null}
                </div>
            </div>
        </header>
    );
}
