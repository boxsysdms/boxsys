import type { ErrorResponse } from "@boxsys/types";

/** The kernel answered with an error status. */
export class ApiError extends Error {
  override readonly name: string = "ApiError";
  readonly status: number;

  constructor(status: number, message: string) {
    super(message);
    this.status = status;
  }
}

/** The kernel rejected the input, or the credentials, with a 422. */
export class ValidationError extends ApiError {
  override readonly name = "ValidationError";
  readonly errors: Record<string, string[]>;

  constructor(message: string, errors: Record<string, string[]>) {
    super(422, message);
    this.errors = errors;
  }
}

export async function toApiError(response: Response): Promise<ApiError> {
  // A proxy in front of the kernel can answer with a body that is not JSON.
  const body: Partial<ErrorResponse> | null = await response
    .json()
    .catch(() => null);
  const message = body?.message || `Request failed with ${response.status}`;

  return response.status === 422
    ? new ValidationError(message, body?.errors ?? {})
    : new ApiError(response.status, message);
}
