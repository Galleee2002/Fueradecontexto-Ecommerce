export function FieldError({ message, id }: { message?: string | null; id?: string }) {
    if (!message) {
        return null;
    }

    return (
        <p id={id} role="alert" className="mt-1 border-l-4 border-danger pl-2 text-sm">
            {message}
        </p>
    );
}
