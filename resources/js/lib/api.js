export class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors; // Laravel validation errors: { field: [messages] }
    }
}

export function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

/** JSON request helper. Returns the parsed body; throws ApiError for any non-2xx response. */
export async function request(url, { method = 'GET', body } = {}) {
    const hasBody = body !== undefined;
    const res = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            ...(hasBody && { 'Content-Type': 'application/json' }),
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: hasBody ? JSON.stringify(body) : undefined,
    });

    const json = await res.json().catch(() => ({}));

    if (!res.ok) {
        throw new ApiError(json.message || 'Something went wrong. Please try again.', res.status, json.errors);
    }

    return json;
}
