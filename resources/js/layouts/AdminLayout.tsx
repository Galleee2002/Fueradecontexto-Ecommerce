import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { FlashMessage } from '../components/admin/FlashMessage';

const links = [
    { href: '/admin/pedidos', label: 'Pedidos' },
    { href: '/admin/productos', label: 'Productos' },
    { href: '/admin/ajustes', label: 'Ajustes' },
];

export default function AdminLayout({ children }: { children: ReactNode }) {
    const path = usePage().url.split('?')[0];

    return (
        <div className="min-h-screen bg-paper font-sans text-ink lg:flex">
            <header className="border-b border-ink/15 lg:w-54 lg:shrink-0 lg:border-r lg:border-b-0">
                <div className="flex items-center justify-between px-4 py-3 lg:flex-col lg:items-start lg:gap-1 lg:px-6 lg:py-6">
                    <p className="font-bold">Fuera de contexto</p>
                    <p className="hidden text-sm lg:block">Admin</p>
                    <button
                        type="button"
                        onClick={() => router.post('/admin/logout')}
                        className="px-2 py-1 text-sm underline focus-visible:outline-2 focus-visible:outline-accent lg:hidden"
                    >
                        Salir
                    </button>
                </div>
                <nav aria-label="Administración" className="flex gap-1 px-2 lg:flex-col lg:px-0">
                    {links.map((link) => {
                        const active = path === link.href || path.startsWith(`${link.href}/`);

                        return (
                            <Link
                                key={link.href}
                                href={link.href}
                                aria-current={active ? 'page' : undefined}
                                className={`border-b-4 px-3 py-2 focus-visible:outline-2 focus-visible:outline-accent lg:border-b-0 lg:border-l-4 lg:px-6 ${
                                    active ? 'border-accent font-bold' : 'border-transparent'
                                }`}
                            >
                                {link.label}
                            </Link>
                        );
                    })}
                </nav>
                <div className="hidden px-6 py-6 lg:block">
                    <button
                        type="button"
                        onClick={() => router.post('/admin/logout')}
                        className="text-sm underline focus-visible:outline-2 focus-visible:outline-accent"
                    >
                        Salir
                    </button>
                </div>
            </header>
            <main className="min-w-0 flex-1 px-4 py-6 lg:px-10 lg:py-8">
                <div className="mx-auto max-w-270">
                    <FlashMessage />
                    {children}
                </div>
            </main>
        </div>
    );
}
