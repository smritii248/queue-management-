import { useState } from 'react';
import Layout from '../components/Layout';
import { request } from '../lib/api';

export default function StaffLogin() {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [errors, setErrors] = useState({});
    const [formError, setFormError] = useState('');
    const [submitting, setSubmitting] = useState(false);

    async function handleSubmit(event) {
        event.preventDefault();
        setErrors({});
        setFormError('');
        setSubmitting(true);
        try {
            const { redirect } = await request('/staff/login', { method: 'POST', body: { email, password } });
            window.location.assign(redirect);
        } catch (e) {
            if (Object.keys(e.errors).length > 0) setErrors(e.errors);
            else setFormError(e.message); // e.g. "Too Many Attempts."
            setSubmitting(false);
        }
    }

    return (
        <Layout>
            <div className="narrow-sm">
                <h1>Staff login</h1>
                <form className="card" onSubmit={handleSubmit} noValidate>
                    <div className="field">
                        <label htmlFor="email">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            required
                            autoFocus
                        />
                    </div>
                    <div className="field">
                        <label htmlFor="password">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            required
                        />
                    </div>
                    {errors.email && (
                        <p className="error" role="alert">
                            {errors.email[0]}
                        </p>
                    )}
                    {errors.password && (
                        <p className="error" role="alert">
                            {errors.password[0]}
                        </p>
                    )}
                    {formError && (
                        <p className="error" role="alert">
                            {formError}
                        </p>
                    )}
                    <p />
                    <button type="submit" disabled={submitting}>
                        Log in
                    </button>
                </form>
            </div>
        </Layout>
    );
}
