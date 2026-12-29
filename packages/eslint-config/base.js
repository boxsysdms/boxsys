import { createRequire } from "node:module";
import babelParser from "@babel/eslint-parser";
import js from "@eslint/js";
import eslintConfigPrettier from "eslint-config-prettier";
import turboPlugin from "eslint-plugin-turbo";
import onlyWarn from "eslint-plugin-only-warn";

const require = createRequire(import.meta.url);

/**
 * A shared ESLint configuration for the repository.
 *
 * @type {import("eslint").Linter.Config[]}
 * */
export const config = [
  {
    // ESLint only lints .js, .mjs and .cjs files unless a config lists more.
    files: ["**/*.{js,mjs,cjs,jsx,ts,mts,cts,tsx}"],
  },
  js.configs.recommended,
  eslintConfigPrettier,
  {
    languageOptions: {
      parser: babelParser,
      parserOptions: {
        requireConfigFile: false,
        babelOptions: {
          presets: [require.resolve("@babel/preset-typescript")],
        },
      },
    },
    plugins: {
      turbo: turboPlugin,
    },
    rules: {
      "turbo/no-undeclared-env-vars": "warn",
    },
  },
  {
    // Babel only parses JSX when the jsx plugin is on. It stays off in .ts
    // files, where it would break `<T>value` type assertions.
    files: ["**/*.{jsx,tsx}"],
    languageOptions: {
      parserOptions: {
        babelOptions: {
          parserOpts: { plugins: ["jsx"] },
          presets: [require.resolve("@babel/preset-typescript")],
        },
      },
    },
  },
  {
    // With the Babel parser, no-unused-vars does not see imports used only as
    // types or as JSX components. TypeScript checks this instead, through
    // noUnusedLocals and noUnusedParameters in @boxsys/typescript-config.
    // no-undef reports types as undefined variables, and TypeScript checks it too.
    files: ["**/*.{ts,mts,cts,tsx}"],
    rules: {
      "no-undef": "off",
      "no-unused-vars": "off",
    },
  },
  {
    plugins: {
      onlyWarn,
    },
  },
  {
    ignores: ["dist/**"],
  },
];
