import { router } from '@inertiajs/react';
import { useId } from 'react';

const perPageOptions = [10, 15, 25, 50];

type Props = {
    currentPage: number;
    lastPage: number;
    perPage: number;
    total: number;
    from: number | null;
    to: number | null;
};

function pageNumbers(current: number, last: number): (number | null)[] {
    if (last <= 7) {
        return Array.from({ length: last }, (_, i) => i + 1);
    }

    const pages = new Set([1, last, current - 1, current, current + 1].filter((p) => p >= 1 && p <= last));
    const sorted = [...pages].sort((a, b) => a - b);
    const out: (number | null)[] = [];

    sorted.forEach((page, i) => {
        if (i > 0 && page - sorted[i - 1] > 1) {
            out.push(null);
        }
        out.push(page);
    });

    return out;
}

export function Pagination({ currentPage, lastPage, perPage, total, from, to }: Props) {
    const selectId = useId();
    const path = typeof window === 'undefined' ? '' : window.location.pathname;

    function go(page: number, size: number) {
        router.get(path, { page, per_page: size }, { preserveScroll: true });
    }

    const pageButton = 'min-w-9 px-2 py-1 focus-visible:outline-2 focus-visible:outline-accent';

    return (
        <div className="mt-6 flex flex-col gap-4 text-sm md:flex-row md:items-center md:justify-between">
            <p className="tabular-nums">{total === 0 ? 'Sin resultados' : `${from}–${to} de ${total}`}</p>
            <div className="flex items-center gap-2">
                <label htmlFor={selectId}>Por página</label>
                <select
                    id={selectId}
                    value={perPage}
                    onChange={(event) => go(1, Number(event.target.value))}
                    className="border border-ink/15 bg-paper px-2 py-1 focus-visible:outline-2 focus-visible:outline-accent"
                >
                    {perPageOptions.map((option) => (
                        <option key={option} value={option}>
                            {option}
                        </option>
                    ))}
                </select>
            </div>
            {lastPage > 1 ? (
                <nav aria-label="Paginación" className="flex flex-wrap items-center gap-1">
                    <button
                        type="button"
                        disabled={currentPage <= 1}
                        onClick={() => go(currentPage - 1, perPage)}
                        className={`${pageButton} disabled:opacity-40`}
                    >
                        Anterior
                    </button>
                    {pageNumbers(currentPage, lastPage).map((page, i) =>
                        page === null ? (
                            <span key={`gap-${i}`} aria-hidden="true">
                                …
                            </span>
                        ) : (
                            <button
                                key={page}
                                type="button"
                                aria-current={page === currentPage ? 'page' : undefined}
                                onClick={() => go(page, perPage)}
                                className={`${pageButton} tabular-nums ${
                                    page === currentPage ? 'border-b-4 border-accent font-bold' : ''
                                }`}
                            >
                                {page}
                            </button>
                        ),
                    )}
                    <button
                        type="button"
                        disabled={currentPage >= lastPage}
                        onClick={() => go(currentPage + 1, perPage)}
                        className={`${pageButton} disabled:opacity-40`}
                    >
                        Siguiente
                    </button>
                </nav>
            ) : null}
        </div>
    );
}
