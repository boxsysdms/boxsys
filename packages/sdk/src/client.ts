import { Auth } from "./auth";
import { HttpClient, type HttpOptions } from "./http";

export type ClientOptions = HttpOptions;

export interface Client {
  auth: Auth;
}

/** Creates a client of the kernel API. */
export function createClient(options: ClientOptions): Client {
  const http = new HttpClient(options);

  return { auth: new Auth(http) };
}
