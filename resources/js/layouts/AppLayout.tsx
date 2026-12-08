import type { ReactNode } from 'react';
import { SiteFooter } from '../components/SiteFooter';
import { SiteHeader } from '../components/SiteHeader';

export default function AppLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-paper font-sans text-ink">
            <SiteHeader tone="paper" />
            <div className="flex-1 px-4 py-8 md:px-10">{children}</div>
            <SiteFooter />
        </div>
    );
}
