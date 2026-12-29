export interface IssueTokenInput {
  email: string;
  password: string;
  device_name: string;
}

export interface LoginInput {
  email: string;
  password: string;
  remember?: boolean;
}

export interface Token {
  token: string;
}

export interface User {
  uuid: string;
  name: string;
  email: string;
  /** ISO 8601 date, or null while the email is not verified. */
  email_verified_at: string | null;
}
