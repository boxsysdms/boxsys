import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ApiError, createClient, ValidationError } from "../index";

const baseUrl = "https://kernel.test";
const credentials = { email: "maria@example.com", password: "password" };
const user = {
  uuid: "01a2c1a1-29b0-7b7c-a86c-ada424eac1da",
  name: "Maria",
  email: "maria@example.com",
  email_verified_at: null,
};

const fetchMock = vi.fn<typeof fetch>();

/** The requests sent so far, in order. */
function requests() {
  return fetchMock.mock.calls.map(([url, init]) => ({
    request: `${init?.method} ${String(url).replace(baseUrl, "")}`,
    headers: Object.fromEntries(new Headers(init?.headers)),
    body: init?.body ? JSON.parse(String(init.body)) : undefined,
    credentials: init?.credentials,
  }));
}

function respond(status: number, body?: object) {
  fetchMock.mockResolvedValueOnce(
    new Response(body && JSON.stringify(body), { status }),
  );
}

/** Answers with a new CSRF cookie, like the kernel does. */
function respondWithCsrfCookie(value: string) {
  fetchMock.mockImplementationOnce(async () => {
    document.cookie = `theme=dark; XSRF-TOKEN=${encodeURIComponent(value)}`;

    return new Response(null, { status: 204 });
  });
}

beforeEach(() => {
  fetchMock.mockReset();
});

afterEach(() => {
  vi.unstubAllGlobals();
});

describe("with a token", () => {
  it("issues a token and sends it from then on", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    respond(201, { data: { token: "1|secret" } });
    respond(200, { data: user });

    const token = await client.auth.issueToken({
      ...credentials,
      device_name: "Pixel 9",
    });

    expect(token).toEqual({ token: "1|secret" });
    await expect(client.auth.getUser()).resolves.toEqual(user);
    const [issue, getUser] = requests();
    expect(issue).toMatchObject({
      request: "POST /tokens",
      headers: {
        accept: "application/json",
        "content-type": "application/json",
      },
      body: { ...credentials, device_name: "Pixel 9" },
    });
    expect(getUser).toMatchObject({
      request: "GET /user",
      headers: { authorization: "Bearer 1|secret" },
      credentials: "omit",
    });
  });

  it("starts with a token issued before", async () => {
    const client = createClient({
      baseUrl,
      fetch: fetchMock,
      token: "1|stored",
    });
    respond(200, { data: user });

    await client.auth.getUser();

    expect(requests()[0]?.headers.authorization).toBe("Bearer 1|stored");
  });

  it("forgets the token on logout, without a request", async () => {
    const client = createClient({
      baseUrl,
      fetch: fetchMock,
      token: "1|stored",
    });

    await client.auth.logout();

    expect(fetchMock).not.toHaveBeenCalled();
    respond(401, { message: "Unauthenticated." });
    await expect(client.auth.getUser()).rejects.toThrow(ApiError);
    expect(requests()[0]?.headers).not.toHaveProperty("authorization");
  });
});

describe("with a web session", () => {
  beforeEach(() => {
    vi.stubGlobal("document", { cookie: "" });
  });

  it("gets the CSRF cookie before the login", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    respondWithCsrfCookie("csrf=1");
    respond(200, { two_factor: false });

    await client.auth.login({ ...credentials, remember: true });

    const [csrf, login] = requests();
    expect(csrf).toMatchObject({
      request: "GET /sanctum/csrf-cookie",
      credentials: "include",
    });
    expect(login).toMatchObject({
      request: "POST /login",
      headers: { "x-xsrf-token": "csrf=1" },
      body: { ...credentials, remember: true },
      credentials: "include",
    });
    expect(login?.headers).not.toHaveProperty("authorization");
  });

  it("gets the user with the session cookie", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    respond(200, { data: user });

    await expect(client.auth.getUser()).resolves.toEqual(user);

    expect(requests()).toMatchObject([
      { request: "GET /user", credentials: "include" },
    ]);
  });

  it("ends the session on logout, with the current CSRF cookie", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    document.cookie = "XSRF-TOKEN=current";
    respond(204);

    await client.auth.logout();

    expect(requests()).toMatchObject([
      { request: "POST /logout", headers: { "x-xsrf-token": "current" } },
    ]);
  });

  it("renews the CSRF cookie and tries again when it expired", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    document.cookie = "XSRF-TOKEN=expired";
    respond(419, { message: "CSRF token mismatch." });
    respondWithCsrfCookie("renewed");
    respond(204);

    await client.auth.logout();

    expect(requests()).toMatchObject([
      { request: "POST /logout", headers: { "x-xsrf-token": "expired" } },
      { request: "GET /sanctum/csrf-cookie" },
      { request: "POST /logout", headers: { "x-xsrf-token": "renewed" } },
    ]);
  });

  it("gives up when the renewed CSRF cookie is rejected too", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    document.cookie = "XSRF-TOKEN=expired";
    respond(419, { message: "CSRF token mismatch." });
    respondWithCsrfCookie("renewed");
    respond(419, { message: "CSRF token mismatch." });

    await expect(client.auth.logout()).rejects.toMatchObject({ status: 419 });

    expect(fetchMock).toHaveBeenCalledTimes(3);
  });

  it("does not log in when the CSRF cookie request fails", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    respond(500, { message: "Server Error" });

    await expect(client.auth.login(credentials)).rejects.toMatchObject({
      status: 500,
    });

    expect(fetchMock).toHaveBeenCalledTimes(1);
  });
});

describe("errors", () => {
  it("throws a ValidationError with the messages of each field", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    const errors = { email: ["These credentials do not match our records."] };
    respond(422, { message: errors.email[0], errors });

    const error = await client.auth
      .issueToken({ ...credentials, device_name: "Pixel 9" })
      .catch((error: unknown) => error);

    expect(error).toBeInstanceOf(ValidationError);
    expect(error).toMatchObject({
      status: 422,
      message: errors.email[0],
      errors,
    });
  });

  it.each([
    { status: 401, message: "Unauthenticated." },
    { status: 429, message: "Too Many Attempts." },
  ])(
    "throws an ApiError with the message of a $status",
    async ({ status, message }) => {
      const client = createClient({ baseUrl, fetch: fetchMock });
      respond(status, { message });

      const error = await client.auth
        .getUser()
        .catch((error: unknown) => error);

      expect(error).toBeInstanceOf(ApiError);
      expect(error).not.toBeInstanceOf(ValidationError);
      expect(error).toMatchObject({ status, message });
    },
  );

  it("throws an ApiError when the body is not JSON", async () => {
    const client = createClient({ baseUrl, fetch: fetchMock });
    fetchMock.mockResolvedValueOnce(
      new Response("<h1>Bad Gateway</h1>", { status: 502 }),
    );

    await expect(client.auth.getUser()).rejects.toMatchObject({
      status: 502,
      message: "Request failed with 502",
    });
  });
});

describe("options", () => {
  it("accepts a base URL with a trailing slash and extra headers", async () => {
    const client = createClient({
      baseUrl: `${baseUrl}/`,
      fetch: fetchMock,
      headers: { "Accept-Language": "pt" },
    });
    respond(200, { data: user });

    await client.auth.getUser();

    expect(requests()).toMatchObject([
      { request: "GET /user", headers: { "accept-language": "pt" } },
    ]);
  });

  it("uses the global fetch by default", async () => {
    vi.stubGlobal("fetch", fetchMock);
    respond(200, { data: user });

    await expect(createClient({ baseUrl }).auth.getUser()).resolves.toEqual(
      user,
    );
  });
});
