import type {
  IssueTokenInput,
  LoginInput,
  ResourceResponse,
  Token,
  User,
} from "@boxsys/types";
import type { HttpClient } from "./http";

export class Auth {
  readonly #http: HttpClient;

  constructor(http: HttpClient) {
    this.#http = http;
  }

  /**
   * Logs in with a token, for the API and the mobile apps. The client sends it
   * from now on. Store the returned token to pass it to `createClient` later:
   * the kernel does not show it again.
   */
  async issueToken(input: IssueTokenInput): Promise<Token> {
    const { data } = await this.#http.post<ResourceResponse<Token>>(
      "/tokens",
      input,
    );
    this.#http.token = data.token;

    return data;
  }

  /** Logs in with a session cookie, for the web apps. Browsers only. */
  async login(input: LoginInput): Promise<void> {
    await this.#http.post("/login", input);
  }

  /**
   * Ends the web session. With a token, the client only forgets it: the kernel
   * cannot revoke tokens yet, so it stays valid.
   */
  async logout(): Promise<void> {
    if (this.#http.token) {
      this.#http.token = undefined;

      return;
    }

    await this.#http.post("/logout");
  }

  /** Gets the authenticated user. */
  async getUser(): Promise<User> {
    const { data } = await this.#http.get<ResourceResponse<User>>("/user");

    return data;
  }
}
