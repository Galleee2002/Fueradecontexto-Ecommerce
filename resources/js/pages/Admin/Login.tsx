import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function AdminLogin() {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post('/admin/login');
    }

    return (
        <main>
            <h1>Admin</h1>
            <form onSubmit={submit}>
                <label>
                    Email
                    <input
                        type="email"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        autoComplete="username"
                    />
                </label>
                {errors.email ? <p>{errors.email}</p> : null}
                <label>
                    Contraseña
                    <input
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        autoComplete="current-password"
                    />
                </label>
                {errors.password ? <p>{errors.password}</p> : null}
                <button type="submit" disabled={processing}>
                    Entrar
                </button>
            </form>
        </main>
    );
}
