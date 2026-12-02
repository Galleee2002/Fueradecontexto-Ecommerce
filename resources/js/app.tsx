import { createInertiaApp } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

createInertiaApp({
    title: (title) => (title ? `${title} - Fuera de contexto` : 'Fuera de contexto'),
    resolve: (name) => {
        const pages = import.meta.glob<{ default: ResolvedComponent }>('./pages/**/*.tsx');
        const load = pages[`./pages/${name}.tsx`];

        if (!load) {
            throw new Error(`Página no encontrada: ${name}`);
        }

        return load().then((page) => page.default);
    },
    setup({ el, App, props }) {
        if (el) {
            createRoot(el).render(<App {...props} />);
        }
    },
});
