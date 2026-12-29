/** The envelope the kernel wraps every resource in. */
export interface ResourceResponse<T> {
  data: T;
}

/** The body of the error responses of the kernel. */
export interface ErrorResponse {
  message: string;
  /** The messages of each invalid field. Only in validation errors. */
  errors?: Record<string, string[]>;
}
