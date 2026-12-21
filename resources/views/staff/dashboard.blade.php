@extends('layouts.app')
@section('title', 'Staff dashboard')

@section('content')
<div class="topbar">
    <h1>Queue</h1>
    <form method="POST" action="{{ route('logout') }}">@csrf <button class="secondary">Log out</button></form>
</div>

<p id="banner" class="error" role="alert"></p>

<section class="card" style="margin-bottom:16px">
    <h2>Now serving</h2>
    <p id="serving-line" style="font-size:1.4rem;margin:0 0 12px"></p>
    <button id="call-btn">Call next customer</button>
    <button id="complete-btn" class="secondary">Mark completed</button>
    <button id="skip-serving-btn" class="danger">Skip</button>
</section>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px">
    <section class="card"><h2>Waiting (<span id="c-waiting">0</span>)</h2><ul id="list-waiting" style="padding-left:0;list-style:none;margin:0"></ul></section>
    <section class="card"><h2>Completed today (<span id="c-completed">0</span>)</h2><ul id="list-completed" style="padding-left:0;list-style:none;margin:0"></ul></section>
    <section class="card"><h2>Skipped today (<span id="c-skipped">0</span>)</h2><ul id="list-skipped" style="padding-left:0;list-style:none;margin:0"></ul></section>
</div>
@endsection

@push('scripts')
<script>
    const POLL_MS = 4000;
    const $ = (id) => document.getElementById(id);
    let serving = null;
    let busy = false;
    let timer = null;

    async function request(url, method = 'GET') {
        const res = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });
        if (res.status === 401 || res.status === 419) { location.href = '{{ route('login') }}'; return; }
        const body = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(body.message || 'Something went wrong.');
        return body.data;
    }

    function fillList(id, tickets, withSkip) {
        const ul = $(id);
        ul.replaceChildren();
        if (!tickets.length) {
            const li = document.createElement('li');
            li.className = 'muted';
            li.textContent = 'None';
            ul.append(li);
            return;
        }
        tickets.forEach((t) => {
            const li = document.createElement('li');
            li.style.cssText = 'display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 0;border-top:1px solid var(--line)';
            const label = document.createElement('span');
            label.textContent = '#' + t.number + ' ' + t.customer_name;
            li.append(label);
            if (withSkip) {
                const b = document.createElement('button');
                b.textContent = 'Skip';
                b.className = 'danger';
                b.addEventListener('click', () => act('/staff/tickets/' + t.id + '/skip'));
                li.append(b);
            }
            ul.append(li);
        });
    }

    function render(q) {
        serving = q.serving;
        $('serving-line').textContent = serving ? '#' + serving.number + ' ' + serving.customer_name : 'Nobody';
        $('call-btn').disabled = !!serving || q.counts.waiting === 0;
        $('complete-btn').disabled = !serving;
        $('skip-serving-btn').disabled = !serving;
        $('c-waiting').textContent = q.counts.waiting;
        $('c-completed').textContent = q.counts.completed;
        $('c-skipped').textContent = q.counts.skipped;
        fillList('list-waiting', q.waiting, true);
        fillList('list-completed', q.completed, false);
        fillList('list-skipped', q.skipped, false);
    }

    async function load() {
        if (busy) return;
        try {
            render(await request('/staff/queue'));
            $('banner').textContent = '';
        } catch (e) {
            $('banner').textContent = 'Could not refresh the queue. Retrying…';
        }
    }

    async function act(url) {
        busy = true;
        try {
            await request(url, 'POST');
            $('banner').textContent = '';
        } catch (e) {
            $('banner').textContent = e.message; // e.g. "A customer is already being served..."
        } finally {
            busy = false;
            await load();
        }
    }

    $('call-btn').addEventListener('click', () => act('/staff/queue/call-next'));
    $('complete-btn').addEventListener('click', () => serving && act('/staff/tickets/' + serving.id + '/complete'));
    $('skip-serving-btn').addEventListener('click', () => serving && act('/staff/tickets/' + serving.id + '/skip'));

    (function poll() { load().finally(() => { timer = setTimeout(poll, POLL_MS); }); })();
</script>
@endpush
