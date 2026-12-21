import { useRef, useState } from 'react';
import Layout from '../components/Layout';
import usePolling from '../hooks/usePolling';
import { request } from '../lib/api';

const STORAGE_KEY = 'queue.ticket';
const POLL_MS = 4000;
const FINAL_STATUSES = ['completed', 'skipped'];

const MESSAGES = {
    waiting: 'Please wait. This page updates by itself.',
    serving: 'It is your turn. Please go to the counter.',
    completed: 'Your service is complete. Thank you.',
    skipped: 'Your ticket was skipped. Take a new ticket if you still need service.',
};

// localStorage can throw (private mode, blocked storage); the page still works without it.
const storage = {
    get() {
        try {
            return localStorage.getItem(STORAGE_KEY);
        } catch {
            return null;
        }
    },
    set(value) {
        try {
            localStorage.setItem(STORAGE_KEY, value);
        } catch {
            /* ignore */
        }
    },
    clear() {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch {
            /* ignore */
        }
    },
};

export default function CustomerPage() {
    // A returning visitor picks their existing ticket back up.
    const [ticketId, setTicketId] = useState(() => storage.get());
    const [ticket, setTicket] = useState(null);
    const [name, setName] = useState('');
    const [formError, setFormError] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [connectionError, setConnectionError] = useState(false);
    const activeId = useRef(ticketId); // ignore late responses for a ticket we have moved away from

    const isFinal = ticket !== null && FINAL_STATUSES.includes(ticket.status);

    function showForm() {
        storage.clear();
        activeId.current = null;
        setTicketId(null);
        setTicket(null);
        setName('');
        setConnectionError(false);
    }

    async function refresh() {
        const id = activeId.current;
        try {
            const { data } = await request(`/api/tickets/${encodeURIComponent(id)}`);
            if (activeId.current !== id) return;
            setTicket(data);
            setConnectionError(false);
        } catch (e) {
            if (activeId.current !== id) return;
            if (e.status === 404) showForm(); // ticket no longer exists
            else setConnectionError(true);
        }
    }

    // Poll every 4s while a ticket is open; stop once it is completed or skipped.
    // Run immediately only when restoring a ticket we have no data for yet.
    usePolling(refresh, POLL_MS, {
        enabled: ticketId !== null && !isFinal,
        immediate: ticket === null,
        resetKey: ticketId,
    });

    async function handleSubmit(event) {
        event.preventDefault();
        setFormError('');
        setSubmitting(true);
        try {
            const { data } = await request('/api/tickets', { method: 'POST', body: { name } });
            storage.set(data.public_id);
            activeId.current = data.public_id;
            setTicket(data);
            setTicketId(data.public_id);
        } catch (e) {
            setFormError(e.errors?.name?.[0] || e.message);
        } finally {
            setSubmitting(false);
        }
    }

    return (
        <Layout>
            <div className="narrow">
                <h1>Service queue</h1>

                {ticketId === null ? (
                    <section className="card">
                        <form onSubmit={handleSubmit} noValidate>
                            <label htmlFor="name">Your name</label>
                            <input
                                id="name"
                                name="name"
                                maxLength={100}
                                autoComplete="name"
                                required
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                            />
                            <p className="error" role="alert">
                                {formError}
                            </p>
                            <button type="submit" disabled={submitting}>
                                Get ticket
                            </button>
                        </form>
                    </section>
                ) : (
                    <section className="card">
                        {ticket === null ? (
                            <p className="muted tight">Loading your ticket…</p>
                        ) : (
                            <>
                                <p className="muted tight">Your ticket</p>
                                <p className="ticket-number">#{ticket.number}</p>
                                <p className="ticket-name">{ticket.name}</p>
                                <p className="tight">
                                    Status: <strong>{ticket.status}</strong>
                                </p>
                                <p className="tight">
                                    Customers ahead of you:{' '}
                                    <strong>{ticket.status === 'waiting' ? ticket.people_ahead : '0'}</strong>
                                </p>
                                <p className="tight muted">
                                    Now serving: <span>{ticket.now_serving ? `#${ticket.now_serving}` : 'nobody yet'}</span>
                                </p>
                                <p className="ticket-message">{MESSAGES[ticket.status] ?? ''}</p>
                            </>
                        )}
                        <p className="error" role="alert">
                            {connectionError ? 'Connection problem. Retrying…' : ''}
                        </p>
                        {isFinal && (
                            <button type="button" className="secondary" onClick={showForm}>
                                Take a new ticket
                            </button>
                        )}
                    </section>
                )}
            </div>
        </Layout>
    );
}
