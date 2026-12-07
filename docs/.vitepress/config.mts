import tailwindcss from '@tailwindcss/vite'
import { defineConfig } from 'vitepress'

export default defineConfig({
  vite: {
    plugins: [tailwindcss()],
  },
  title: 'Laravel Repository',
  description: 'A lightweight and flexible implementation of the Repository Pattern for Laravel applications.',
  base: '/laravel-repository/',
  lastUpdated: true,

  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/laravel-repository/logo.svg' }],
  ],

  themeConfig: {
    logo: '/logo.svg',
    siteTitle: 'Laravel Repository',

    nav: [
      { text: 'Guide', link: '/guide/getting-started' },
      { text: 'Caching', link: '/guide/caching' },
      { text: 'Configuration', link: '/reference/configuration' },
      { text: 'Changelog', link: '/changelog' },
    ],

    sidebar: [
      {
        text: 'Introduction',
        items: [
          { text: 'Getting Started', link: '/guide/getting-started' },
          { text: 'Artisan Commands', link: '/guide/artisan-commands' },
        ],
      },
      {
        text: 'Core Usage',
        items: [
          { text: 'CRUD & Querying', link: '/guide/core-usage' },
          { text: 'Filters & Scopes', link: '/guide/filters-and-scopes' },
          { text: 'Transformers & Presenters', link: '/guide/transformers' },
        ],
      },
      {
        text: 'Caching',
        items: [
          { text: 'Repository Caching', link: '/guide/caching' },
        ],
      },
      {
        text: 'Reference',
        items: [
          { text: 'Configuration', link: '/reference/configuration' },
        ],
      },
      {
        text: 'Project',
        items: [
          { text: 'Testing & Contributing', link: '/contributing' },
          { text: 'Changelog', link: '/changelog' },
        ],
      },
    ],

    search: {
      provider: 'local',
    },

    editLink: {
      pattern: 'https://github.com/puncoz-official/laravel-repository/edit/main/docs/:path',
      text: 'Edit this page on GitHub',
    },

    socialLinks: [
      { icon: 'github', link: 'https://github.com/puncoz-official/laravel-repository' },
    ],

    footer: {
      message: 'Released under the MIT License.',
      copyright: 'Copyright © Puncoz Nepal & Contributors',
    },
  },
})
