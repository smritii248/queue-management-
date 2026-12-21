// @vitest-environment jsdom
import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { render, screen, fireEvent, waitFor, cleanup, act } from '@testing-library/react';
import CustomerPage from '../../resources/js/pages/CustomerPage';
import StaffDashboard from '../../resources/js/pages/StaffDashboard';
import StaffLogin from '../../resources/js/pages/StaffLogin';

const json = (status, body) => Promise.resolve({ ok: status < 400, status, json: () => Promise.resolve(body) });
const calls = () => fetch.mock.calls.map(([u, o]) => `${o?.method ?? 'GET'} ${u}`);

beforeEach(() => {
  document.head.innerHTML = '<meta name="csrf-token" content="tok">';
  localStorage.clear();
  globalThis.fetch = vi.fn();
});
afterEach(() => { cleanup(); vi.useRealTimers(); });

describe('customer', () => {
  it('shows validation error then creates ticket and polls', async () => {
    fetch.mockImplementationOnce(() => json(422, { message: 'x', errors: { name: ['The name field is required.'] } }));
    render(<CustomerPage />);
    fireEvent.click(screen.getByText('Get ticket'));
    expect(await screen.findByText('The name field is required.')).toBeTruthy();

    vi.useFakeTimers({ shouldAdvanceTime: true });
    fetch.mockImplementationOnce(() => json(201, { data: { public_id: 'abc', number: 7, name: 'Asha', status: 'waiting', people_ahead: 2, now_serving: null } }));
    fireEvent.change(screen.getByLabelText('Your name'), { target: { value: 'Asha' } });
    fireEvent.click(screen.getByText('Get ticket'));
    expect(await screen.findByText('#7')).toBeTruthy();
    expect(screen.getByText('2')).toBeTruthy();
    expect(screen.getByText('nobody yet')).toBeTruthy();
    expect(localStorage.getItem('queue.ticket')).toBe('abc');

    fetch.mockImplementation(() => json(200, { data: { public_id: 'abc', number: 7, name: 'Asha', status: 'serving', people_ahead: 0, now_serving: 7 } }));
    await act(async () => { await vi.advanceTimersByTimeAsync(4100); });
    expect(calls()).toContain('GET /api/tickets/abc');
    expect(await screen.findByText('It is your turn. Please go to the counter.')).toBeTruthy();

    fetch.mockImplementation(() => json(200, { data: { public_id: 'abc', number: 7, name: 'Asha', status: 'completed', people_ahead: 0, now_serving: null } }));
    await act(async () => { await vi.advanceTimersByTimeAsync(4100); });
    expect(await screen.findByText('Take a new ticket')).toBeTruthy();
    const n = fetch.mock.calls.length;
    await act(async () => { await vi.advanceTimersByTimeAsync(12000); });
    expect(fetch.mock.calls.length).toBe(n); // polling stopped on final status
    fireEvent.click(screen.getByText('Take a new ticket'));
    expect(screen.getByLabelText('Your name')).toBeTruthy();
    expect(localStorage.getItem('queue.ticket')).toBeNull();
  });

  it('restores a stored ticket and falls back to the form on 404', async () => {
    localStorage.setItem('queue.ticket', 'gone');
    fetch.mockImplementation(() => json(404, { message: 'Not Found' }));
    render(<CustomerPage />);
    expect(await screen.findByLabelText('Your name')).toBeTruthy();
    expect(localStorage.getItem('queue.ticket')).toBeNull();
  });

  it('shows connection problem on network error', async () => {
    localStorage.setItem('queue.ticket', 'abc');
    fetch.mockImplementation(() => Promise.reject(new Error('offline')));
    render(<CustomerPage />);
    expect(await screen.findByText('Connection problem. Retrying…')).toBeTruthy();
  });
});

describe('dashboard', () => {
  const q = (serving, waiting) => ({ data: { serving, waiting, completed: [], skipped: [], counts: { waiting: waiting.length, serving: serving ? 1 : 0, completed: 0, skipped: 0 } } });
  const t = (id, n, name, status) => ({ id, number: n, customer_name: name, status });

  it('call next, skip waiting row, and shows 409 message', async () => {
    let state = q(null, [t(1, 1, 'A', 'waiting'), t(2, 2, 'B', 'waiting')]);
    fetch.mockImplementation((url, o) => {
      if (url === '/staff/queue/call-next') { state = q(t(1, 1, 'A', 'serving'), [t(2, 2, 'B', 'waiting')]); return json(200, { data: {} }); }
      if (url === '/staff/tickets/2/skip') return json(409, { message: 'A waiting ticket cannot be changed to skipped.' });
      return json(200, state);
    });
    render(<StaffDashboard />);
    expect(await screen.findByText('Waiting (2)')).toBeTruthy();
    expect(screen.getByText('Nobody')).toBeTruthy();
    fireEvent.click(screen.getByText('Call next customer'));
    expect(await screen.findByText('#1 A')).toBeTruthy();
    await waitFor(() => expect(screen.getByText('Call next customer').disabled).toBe(true));
    expect(screen.getByText('Mark completed').disabled).toBe(false);
    fireEvent.click(screen.getAllByText('Skip').find((b) => b.closest('li')));
    expect(await screen.findByText('A waiting ticket cannot be changed to skipped.')).toBeTruthy();
    expect(calls()).toContain('POST /staff/tickets/2/skip');
  });

  it('redirects to login on 401', async () => {
    delete window.location; window.location = { href: '' };
    fetch.mockImplementation(() => json(401, { message: 'Unauthenticated.' }));
    render(<StaffDashboard />);
    await waitFor(() => expect(window.location.href).toBe('/staff/login'));
  });
});

describe('login', () => {
  it('shows field errors, then redirects on success', async () => {
    fetch.mockImplementationOnce(() => json(422, { message: 'x', errors: { email: ['These credentials do not match our records.'] } }));
    render(<StaffLogin />);
    fireEvent.change(screen.getByLabelText('Email'), { target: { value: 'a@b.co' } });
    fireEvent.change(screen.getByLabelText('Password'), { target: { value: 'x' } });
    fireEvent.click(screen.getByText('Log in'));
    expect(await screen.findByText('These credentials do not match our records.')).toBeTruthy();
    expect(screen.getByLabelText('Email').value).toBe('a@b.co');

    delete window.location; window.location = { assign: vi.fn() };
    fetch.mockImplementationOnce(() => json(200, { redirect: 'http://localhost/staff' }));
    fireEvent.click(screen.getByText('Log in'));
    await waitFor(() => expect(window.location.assign).toHaveBeenCalledWith('http://localhost/staff'));
    expect(JSON.parse(fetch.mock.calls.at(-1)[1].body)).toEqual({ email: 'a@b.co', password: 'x' });
  });

  it('shows throttle message', async () => {
    fetch.mockImplementation(() => json(429, { message: 'Too Many Attempts.' }));
    render(<StaffLogin />);
    fireEvent.click(screen.getByText('Log in'));
    expect(await screen.findByText('Too Many Attempts.')).toBeTruthy();
  });
});
