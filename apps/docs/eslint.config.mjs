import { config } from "@boxsys/eslint-config/react-internal";

/** @type {import("eslint").Linter.Config[]} */
export default [...config, { ignores: [".docusaurus/**", "build/**"] }];
