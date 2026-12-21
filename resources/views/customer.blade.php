@extends('layouts.app')
@section('title', 'Get a ticket')

@section('content')
<div style="max-width:480px;margin:0 auto">
    <h1>Service queue</h1>

    <section id="form-view" class="card">
        <form id="ticket-form" novalidate>
            <label for="name">Your name</label>
            <input id="name" name="name" maxlength="100" autocomplete="name" required>
            <p id="form-error" class="error" role="alert"></p>
            <button type="submit" id="submit-btn">Get ticket</button>
        </form>
    </section>

    <section id="ticket-view" class="card" hidden>
        <p class="muted" style="margin:0">Your ticket</p>
        <p id="t-number" style="font-size:3.5rem;font-weight:700;margin:0;line-height:1.1"></p>
        <p id="t-name" style="margin:0 0 12px"></p>
        <p style="margin:0">Status: <strong id="t-status"></strong></p>
        <p style="margin:0">Customers ahead of you: <strong id="t-ahead"></strong></p>
        <p style="margin:0" class="muted">Now serving: <span id="t-now"></span></p>
        <p id="t-message" style="margin:12px 0 0"></p>
        <p id="t-error" class="error" role="alert"></p>
        <button id="new-btn" class="secondary" hidden>Take a new ticket</button>
    </section>
</div>
@endsection

@push('scripts')
<script>
    const STORAGE_KEY = 'queue.ticket';
    const POLL_MS = 4000;
    const $ = (id) => document.getElementById(id);
    let timer = null;

    async function request(url, options = {}) {
        const res = await fetch(url, {
            ...options,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });
        const body = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(body.message || 'Something went wrong. Please try again.');
            err.status = res.status;
            err.errors = body.errors || {};
            throw err;
        }
        return body.data;
    }

    const MESSAGES = {
        waiting: 'Please wait. This page updates by itself.',
        serving: 'It is your turn. Please go to the counter.',
        completed: 'Your service is complete. Thank you.',
        skipped: 'Your ticket was skipped. Take a new ticket if you still need service.',
    };

    function showForm() {
        localStorage.removeItem(STORAGE_KEY);
        clearTimeout(timer);
        $('ticket-view').hidden = true;
        $('form-view').hidden = false;
        $('name').value = '';
    }

    function showTicket(t) {
        $('form-view').hidden = true;
        $('ticket-view').hidden = false;
        $('t-number').textContent = '#' + t.number;
        $('t-name').textContent = t.name;
        $('t-status').textContent = t.status;
        $('t-ahead').textContent = t.status === 'waiting' ? t.people_ahead : '0';
        $('t-now').textContent = t.now_serving ? '#' + t.now_serving : 'nobody yet';
        $('t-message').textContent = MESSAGES[t.status] || '';
        $('new-btn').hidden = !['completed', 'skipped'].includes(t.status);
        $('t-error').textContent = '';
    }

    async function refresh() {
        const id = localStorage.getItem(STORAGE_KEY);
        if (!id) return;
        try {
            const t = await request('/api/tickets/' + encodeURIComponent(id));
            showTicket(t);
            if (['completed', 'skipped'].includes(t.status)) return; // final: stop polling
        } catch (e) {
            if (e.status === 404) return showForm(); // ticket no longer exists
            $('t-error').textContent = 'Connection problem. Retrying…';
        }
        timer = setTimeout(refresh, POLL_MS);
    }

    $('ticket-form').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        $('form-error').textContent = '';
        $('submit-btn').disabled = true;
        try {
            const t = await request('/api/tickets', {
                method: 'POST',
                body: JSON.stringify({ name: $('name').value }),
            });
            localStorage.setItem(STORAGE_KEY, t.public_id);
            showTicket(t);
            timer = setTimeout(refresh, POLL_MS);
        } catch (e) {
            $('form-error').textContent = (e.errors.name && e.errors.name[0]) || e.message;
        } finally {
            $('submit-btn').disabled = false;
        }
    });

    $('new-btn').addEventListener('click', showForm);

    // Returning visitor: pick the existing ticket back up.
    if (localStorage.getItem(STORAGE_KEY)) {
        $('form-view').hidden = true;
        refresh();
    }
</script>
@endpush
