import { useRef, useState } from 'react';
import Layout from '../components/Layout';
import TicketList from '../components/TicketList';
import usePolling from '../hooks/usePolling';
import { csrfToken, request } from '../lib/api';

const POLL_MS = 4000;
const LOGIN_URL = '/staff/login';

export default function StaffDashboard() {
    const [queue, setQueue] = useState(null);
    const [refreshError, setRefreshError] = useState(''); // cleared by the next successful refresh
    const [actionError, setActionError] = useState(''); // kept until staff try the next action
    const busy = useRef(false); // true while a staff action is in flight; polling pauses meanwhile

    const serving = queue?.serving ?? null;

    function sessionExpired(error) {
        if (error.status === 401 || error.status === 419) {
            window.location.href = LOGIN_URL;
            return true;
        }
        return false;
    }

    async function load() {
        if (busy.current) return;
        try {
            const { data } = await request('/staff/queue');
            setQueue(data);
            setRefreshError('');
        } catch (e) {
            if (!sessionExpired(e)) setRefreshError('Could not refresh the queue. Retrying…');
        }
    }

    async function act(url) {
        busy.current = true;
        setActionError('');
        try {
            await request(url, { method: 'POST' });
        } catch (e) {
            if (!sessionExpired(e)) setActionError(e.message); // e.g. "A customer is already being served..."
        } finally {
            busy.current = false;
            await load();
        }
    }

    usePolling(load, POLL_MS);

    return (
        <Layout>
            <div className="topbar">
                <h1>Queue</h1>
                <form method="POST" action="/staff/logout">
                    <input type="hidden" name="_token" value={csrfToken()} />
                    <button type="submit" className="secondary">
                        Log out
                    </button>
                </form>
            </div>

            <p className="error" role="alert">
                {actionError || refreshError}
            </p>

            <section className="card serving-card">
                <h2>Now serving</h2>
                <p className="serving-line">
                    {queue === null ? 'Loading…' : serving ? `#${serving.number} ${serving.customer_name}` : 'Nobody'}
                </p>
                <button
                    type="button"
                    disabled={queue === null || serving !== null || queue.counts.waiting === 0}
                    onClick={() => act('/staff/queue/call-next')}
                >
                    Call next customer
                </button>
                <button
                    type="button"
                    className="secondary"
                    disabled={!serving}
                    onClick={() => act(`/staff/tickets/${serving.id}/complete`)}
                >
                    Mark completed
                </button>
                <button
                    type="button"
                    className="danger"
                    disabled={!serving}
                    onClick={() => act(`/staff/tickets/${serving.id}/skip`)}
                >
                    Skip
                </button>
            </section>

            <div className="columns">
                <section className="card">
                    <h2>Waiting ({queue?.counts.waiting ?? 0})</h2>
                    <TicketList tickets={queue?.waiting ?? []} onSkip={(t) => act(`/staff/tickets/${t.id}/skip`)} />
                </section>
                <section className="card">
                    <h2>Completed today ({queue?.counts.completed ?? 0})</h2>
                    <TicketList tickets={queue?.completed ?? []} />
                </section>
                <section className="card">
                    <h2>Skipped today ({queue?.counts.skipped ?? 0})</h2>
                    <TicketList tickets={queue?.skipped ?? []} />
                </section>
            </div>
        </Layout>
    );
}
