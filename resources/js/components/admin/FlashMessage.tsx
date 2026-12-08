import { usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useState } from 'react';
import type { SharedProps } from '../../types';

function Notice({ text, tone, onClose }: { text: string; tone: 'success' | 'warning'; onClose: () => void }) {
    const border = tone === 'success' ? 'border-success' : 'border-warning';

    return (
        <div
            role="status"
            className={`flex items-start justify-between gap-3 border-l-4 ${border} bg-ink/5 px-3 py-2 text-sm`}
        >
            <p>{text}</p>
            <button
                type="button"
                onClick={onClose}
                aria-label="Cerrar aviso"
                className="shrink-0 p-1 focus-visible:outline-2 focus-visible:outline-accent"
            >
                <X size={16} aria-hidden="true" />
            </button>
        </div>
    );
}

export function FlashMessage() {
    const { flash } = usePage<SharedProps>().props;
    const [closed, setClosed] = useState<string[]>([]);

    const notices = [
        { text: flash.success, tone: 'success' as const },
        { text: flash.desactivado, tone: 'warning' as const },
    ].filter((n): n is { text: string; tone: 'success' | 'warning' } => n.text !== null && !closed.includes(n.text));

    if (notices.length === 0) {
        return null;
    }

    return (
        <div className="mb-6 flex flex-col gap-2">
            {notices.map((n) => (
                <Notice key={n.text} text={n.text} tone={n.tone} onClose={() => setClosed((c) => [...c, n.text])} />
            ))}
        </div>
    );
}
