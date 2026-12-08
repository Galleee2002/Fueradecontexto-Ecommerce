import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useId, useRef, useState, type FormEvent } from 'react';

type HeaderTone = 'ink' | 'paper';

export function SiteHeader({ tone, sticky = true }: { tone: HeaderTone; sticky?: boolean }) {
    const onInk = tone === 'ink';
    const pageUrl = usePage().url;
    const initialQuery = new URLSearchParams(pageUrl.split('?')[1] ?? '').get('q') ?? '';
    const [searchOpen, setSearchOpen] = useState(initialQuery !== '');
    const [term, setTerm] = useState(initialQuery);
    const [cartOpen, setCartOpen] = useState(false);
    const searchId = useId();
    const cartId = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const skipFocus = useRef(true);
    const cartCount = 0;
    const [scrolled, setScrolled] = useState(false);

    useEffect(() => {
        if (skipFocus.current) {
            skipFocus.current = false;
            return;
        }

        if (searchOpen) {
            inputRef.current?.focus();
        }
    }, [searchOpen]);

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

    function toggleSearch() {
        setCartOpen(false);
        setSearchOpen((open) => !open);
    }

    function toggleCart() {
        setSearchOpen(false);
        setCartOpen((open) => !open);
    }

    function submitSearch(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const q = term.trim();

        router.get('/catalogo', q === '' ? {} : { q });
    }

    const inkGlass =
        'border-white/20 bg-ink/85 text-paper shadow-[inset_0_1px_0_rgba(255,255,255,0.35)] supports-[backdrop-filter]:bg-transparent';
    const surface = onInk
        ? scrolled
            ? inkGlass
            : 'border-transparent bg-ink text-paper shadow-[inset_0_1px_0_rgba(255,255,255,0)]'
        : 'border-ink/10 bg-paper/90 text-ink supports-[backdrop-filter]:bg-transparent supports-[backdrop-filter]:bg-[linear-gradient(180deg,rgba(237,237,237,0.72),rgba(237,237,237,0.46))]';
    const chip = onInk ? 'border-white/15 bg-white/10' : 'border-ink/15 bg-ink/5';
    const panel = onInk
        ? 'border-white/15 bg-ink/80 text-paper supports-[backdrop-filter]:bg-ink/45'
        : 'border-ink/10 bg-paper/90 text-ink supports-[backdrop-filter]:bg-paper/60';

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
                    setSearchOpen(false);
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
                <div className="relative flex items-center justify-end gap-2 justify-self-end sm:gap-4">
                    <button
                        type="button"
                        aria-expanded={searchOpen}
                        aria-controls={searchId}
                        onClick={toggleSearch}
                        className={`inline-flex items-center gap-2 rounded-full border px-3 py-1.5 font-mono text-[11px] font-medium uppercase tracking-[0.16em] ${chip}`}
                    >
                        <span aria-hidden="true" className={`size-3.5 rounded-full border ${chip}`} />
                        <span className="hidden sm:inline">Buscar</span>
                    </button>
                    <button
                        type="button"
                        aria-expanded={cartOpen}
                        aria-controls={cartId}
                        aria-label={`Carrito, ${cartCount} productos`}
                        onClick={toggleCart}
                        className="inline-flex items-center gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.16em]"
                    >
                        <span className="hidden sm:inline">Carrito</span>
                        <span
                            aria-hidden="true"
                            className={`grid size-5 place-items-center rounded-full border text-[10px] ${chip}`}
                        >
                            {cartCount}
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
            {searchOpen ? (
                <form id={searchId} onSubmit={submitSearch} className="relative z-10 px-4 pb-3 md:px-10">
                    <label htmlFor={`${searchId}-input`} className="sr-only">
                        Buscar una prenda
                    </label>
                    <div className="flex gap-2">
                        <input
                            id={`${searchId}-input`}
                            ref={inputRef}
                            type="search"
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                            placeholder="Buscar una prenda"
                            className={`min-w-0 flex-1 rounded-full border bg-transparent px-4 py-2 text-sm outline-none placeholder:text-current/50 ${chip}`}
                        />
                        <button
                            type="submit"
                            className="rounded-full bg-accent px-4 py-2 text-sm font-medium text-paper"
                        >
                            Buscar
                        </button>
                    </div>
                </form>
            ) : null}
        </header>
    );
}
