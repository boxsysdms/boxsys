import type * as Preset from "@docusaurus/preset-classic";
import type { Config } from "@docusaurus/types";

const config: Config = {
  title: "Boxsys",
  // TODO: replace with the public URL of the site once it is known.
  url: "http://localhost:3002",
  baseUrl: "/",

  future: {
    v4: true,
  },

  onBrokenLinks: "throw",

  // The default locale lives in docs/, the others in i18n/<locale>/.
  i18n: {
    defaultLocale: "pt-PT",
    locales: ["pt-PT", "en"],
    localeConfigs: {
      "pt-PT": { label: "Português" },
      en: { label: "English" },
    },
  },

  presets: [
    [
      "classic",
      {
        docs: {
          routeBasePath: "/",
          sidebarPath: "./sidebars.ts",
        },
        blog: false,
        theme: {
          customCss: "./src/css/custom.css",
        },
      } satisfies Preset.Options,
    ],
  ],

  themeConfig: {
    colorMode: {
      respectPrefersColorScheme: true,
    },
    navbar: {
      title: "Boxsys",
      items: [
        {
          type: "docSidebar",
          sidebarId: "users",
          label: "Utilizadores",
          position: "left",
        },
        {
          type: "docSidebar",
          sidebarId: "developers",
          label: "Desenvolvedores",
          position: "left",
        },
        {
          type: "localeDropdown",
          position: "right",
        },
      ],
    },
  } satisfies Preset.ThemeConfig,
};

export default config;
