import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';

export default defineConfig({
  site: process.env.SITE_URL || (process.env.VERCEL_URL && `https://${process.env.VERCEL_URL}`) || 'http://localhost:4400',
  // CSS встраивается в страницу: нет блокирующих запросов стилей, быстрее первая отрисовка
  build: { inlineStylesheets: 'always' },
  // Панель разработчика Astro не нужна
  devToolbar: { enabled: false },
  // sitemap-index.xml для поисковиков
  integrations: [sitemap()],
});
