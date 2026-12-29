import { toApiError } from "./errors";

export interface HttpOptions {
  /** The URL of the kernel. */
  baseUrl: string;
  /** A token issued before. Without it, requests use the web session. */
  token?: string;
  /** Headers to send with every request. */
  headers?: Record<string, string>;
  /** Replaces the global fetch. */
  fetch?: typeof fetch;
}

type Method = "GET" | "POST";

const CSRF_MISMATCH = 419;

export class HttpClient {
  /** The token sent with every request, or undefined to use the web session. */
  token: string | undefined;

  readonly #baseUrl: string;
  readonly #headers: Record<string, string>;
  readonly #fetch: typeof fetch;

  constructor(options: HttpOptions) {
    this.token = options.token;
    this.#baseUrl = options.baseUrl.replace(/\/+$/, "");
    this.#headers = options.headers ?? {};
    this.#fetch = options.fetch ?? ((...args) => globalThis.fetch(...args));
  }

  get<T>(path: string): Promise<T> {
    return this.#request("GET", path);
  }

  post<T = void>(path: string, body?: object): Promise<T> {
    return this.#request("POST", path, body);
  }

  async #request<T>(method: Method, path: string, body?: object): Promise<T> {
    // Only browsers have the CSRF cookie, and only the session needs it.
    const needsCsrf =
      method !== "GET" && !this.token && typeof document !== "undefined";

    if (needsCsrf && !readCsrfToken()) {
      await this.#refreshCsrfCookie();
    }

    let response = await this.#send(method, path, body);

    if (needsCsrf && response.status === CSRF_MISMATCH) {
      await this.#refreshCsrfCookie();
      response = await this.#send(method, path, body);
    }

    if (!response.ok) {
      throw await toApiError(response);
    }

    return response.status === 204 ? (undefined as T) : response.json();
  }

  async #refreshCsrfCookie(): Promise<void> {
    const response = await this.#send("GET", "/sanctum/csrf-cookie");

    if (!response.ok) {
      throw await toApiError(response);
    }
  }

  #send(method: Method, path: string, body?: object): Promise<Response> {
    const headers = new Headers(this.#headers);
    headers.set("Accept", "application/json");

    if (body) {
      headers.set("Content-Type", "application/json");
    }

    if (this.token) {
      headers.set("Authorization", `Bearer ${this.token}`);
    } else if (method !== "GET") {
      const csrfToken = readCsrfToken();

      if (csrfToken) {
        headers.set("X-XSRF-TOKEN", csrfToken);
      }
    }

    return this.#fetch(`${this.#baseUrl}${path}`, {
      method,
      headers,
      body: body && JSON.stringify(body),
      // The kernel prefers the session over the token, so never send both.
      credentials: this.token ? "omit" : "include",
    });
  }
}

/** Reads the cookie each time: the kernel changes it on login and logout. */
function readCsrfToken(): string | undefined {
  if (typeof document === "undefined") {
    return undefined;
  }

  const value = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1];

  return value && decodeURIComponent(value);
}
