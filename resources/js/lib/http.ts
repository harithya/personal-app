export type HttpMethod = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';

export type RequestOptions = {
    signal?: AbortSignal;
};

export class HttpError extends Error {
    constructor(
        public readonly status: number,
        message: string,
        public readonly errors: Record<string, string[]> = {},
    ) {
        super(message);
        this.name = 'HttpError';
    }

    firstError(field?: string): string {
        if (field && this.errors[field]?.length) {
            return this.errors[field][0];
        }

        const first = Object.values(this.errors)[0];

        return first?.[0] ?? this.message;
    }
}

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : null;
}

function defaultErrorMessage(status: number): string {
    switch (status) {
        case 413:
            return 'Ukuran file melebihi batas server.';
        case 419:
            return 'Sesi kedaluwarsa. Muat ulang halaman.';
        case 502:
        case 503:
        case 504:
            return 'Server tidak merespons. Coba lagi nanti.';
        default:
            return 'Permintaan gagal diproses.';
    }
}

function parseJson(text: string): Record<string, unknown> {
    if (text.trim() === '') {
        return {};
    }

    try {
        const parsed: unknown = JSON.parse(text);

        return typeof parsed === 'object' && parsed !== null
            ? (parsed as Record<string, unknown>)
            : {};
    } catch {
        return {};
    }
}

export async function request<T>(
    method: HttpMethod,
    url: string,
    body?: unknown,
    options?: RequestOptions,
): Promise<T> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    const isFormData = body instanceof FormData;

    if (body !== undefined && !isFormData) {
        headers['Content-Type'] = 'application/json';
    }

    const token = xsrfToken();

    if (token) {
        headers['X-XSRF-TOKEN'] = token;
    }

    const response = await fetch(url, {
        method,
        headers,
        credentials: 'same-origin',
        signal: options?.signal,
        body:
            body === undefined
                ? undefined
                : isFormData
                  ? body
                  : JSON.stringify(body),
    });

    if (response.status === 204) {
        return undefined as T;
    }

    const text = await response.text();
    const payload = parseJson(text);

    if (!response.ok) {
        const message =
            typeof payload.message === 'string' && payload.message.trim() !== ''
                ? payload.message
                : defaultErrorMessage(response.status);

        throw new HttpError(
            response.status,
            message,
            (payload.errors as Record<string, string[]>) ?? {},
        );
    }

    return payload as T;
}

export const http = {
    get: <T>(url: string, options?: RequestOptions): Promise<T> =>
        request<T>('GET', url, undefined, options),
    post: <T>(url: string, body?: unknown): Promise<T> =>
        request<T>('POST', url, body),
    put: <T>(url: string, body?: unknown): Promise<T> =>
        request<T>('PUT', url, body),
    patch: <T>(url: string, body?: unknown): Promise<T> =>
        request<T>('PATCH', url, body),
    delete: <T>(url: string, body?: unknown): Promise<T> =>
        request<T>('DELETE', url, body),
};
