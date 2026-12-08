import { useEffect, useRef } from 'react';

type Props = {
    open: boolean;
    title: string;
    message?: string;
    confirmLabel?: string;
    tone?: 'default' | 'danger';
    processing?: boolean;
    onConfirm: () => void;
    onCancel: () => void;
};

export function ConfirmDialog({
    open,
    title,
    message,
    confirmLabel = 'Confirmar',
    tone = 'default',
    processing = false,
    onConfirm,
    onCancel,
}: Props) {
    const ref = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = ref.current;

        if (!dialog) {
            return;
        }

        if (open && !dialog.open) {
            dialog.showModal();
        } else if (!open && dialog.open) {
            dialog.close();
        }
    }, [open]);

    const confirmBg = tone === 'danger' ? 'bg-danger' : 'bg-accent';

    return (
        <dialog
            ref={ref}
            onCancel={(event) => {
                event.preventDefault();
                onCancel();
            }}
            onClick={(event) => {
                if (event.target === ref.current) {
                    onCancel();
                }
            }}
            className="m-auto w-[calc(100%-2rem)] max-w-md border border-ink/15 bg-paper p-6 text-ink backdrop:bg-ink/50"
        >
            <h2 className="text-xl font-bold">{title}</h2>
            {message ? <p className="mt-2">{message}</p> : null}
            <div className="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    onClick={onCancel}
                    className="border border-ink/15 px-4 py-2 focus-visible:outline-2 focus-visible:outline-accent"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    onClick={onConfirm}
                    disabled={processing}
                    className={`${confirmBg} px-4 py-2 font-bold text-ink focus-visible:outline-2 focus-visible:outline-ink disabled:opacity-50`}
                >
                    {confirmLabel}
                </button>
            </div>
        </dialog>
    );
}
