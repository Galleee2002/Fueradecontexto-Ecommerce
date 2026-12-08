import { router, useForm } from '@inertiajs/react';
import { useEffect, useState, type FormEvent } from 'react';
import { FieldError } from '../../components/admin/FieldError';

const inputClass =
    'mt-1 min-h-11 w-full border border-ink/15 bg-paper px-3 focus-visible:outline-2 focus-visible:outline-accent';

export default function AdminLogin() {
    const { data, setData, post, processing, errors, clearErrors } = useForm({
        email: '',
        password: '',
    });
    const [throttled, setThrottled] = useState(false);

    useEffect(
        () =>
            router.on('httpException', (event) => {
                if (event.detail.response.status === 429) {
                    event.preventDefault();
                    setThrottled(true);
                }
            }),
        [],
    );

    function change(field: 'email' | 'password', value: string) {
        setData(field, value);
        clearErrors(field);
        setThrottled(false);
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        setThrottled(false);
        post('/admin/login');
    }

    return (
        <main className="mx-auto flex min-h-screen w-full max-w-sm flex-col justify-center bg-paper px-4 py-10 font-sans text-ink">
            <p className="text-xl font-bold">Fuera de contexto</p>
            <h1 className="mb-8">Admin</h1>
            <form onSubmit={submit} noValidate className="flex flex-col gap-5">
                <div>
                    <label htmlFor="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        value={data.email}
                        onChange={(e) => change('email', e.target.value)}
                        autoComplete="username"
                        autoFocus
                        aria-invalid={errors.email ? true : undefined}
                        aria-describedby={errors.email ? 'email-error' : undefined}
                        className={inputClass}
                    />
                    <FieldError id="email-error" message={errors.email} />
                </div>
                <div>
                    <label htmlFor="password">Contraseña</label>
                    <input
                        id="password"
                        type="password"
                        value={data.password}
                        onChange={(e) => change('password', e.target.value)}
                        autoComplete="current-password"
                        aria-invalid={errors.password ? true : undefined}
                        aria-describedby={errors.password ? 'password-error' : undefined}
                        className={inputClass}
                    />
                    <FieldError id="password-error" message={errors.password} />
                </div>
                {throttled ? (
                    <FieldError message="Demasiados intentos. Esperá un minuto y volvé a intentar." />
                ) : null}
                <button
                    type="submit"
                    disabled={processing}
                    className="min-h-11 bg-accent px-4 font-bold text-ink focus-visible:outline-2 focus-visible:outline-ink disabled:opacity-50"
                >
                    {processing ? 'Entrando…' : 'Entrar'}
                </button>
            </form>
        </main>
    );
}
