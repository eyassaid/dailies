import { fileURLToPath, URL } from 'node:url'
import process from 'node:process'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'

// Hostnames the dev server answers to besides localhost (e.g. the domain a host proxy forwards)
const allowedHosts = (process.env.VITE_ALLOWED_HOSTS ?? '')
  .split(',')
  .map((host) => host.trim())
  .filter(Boolean)

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue(), vueDevTools(), tailwindcss()],
  // vue-i18n feature flags: Composition API only (drops the legacy API from the bundle)
  define: {
    __VUE_I18N_FULL_INSTALL__: true,
    __VUE_I18N_LEGACY_API__: false,
    __INTLIFY_PROD_DEVTOOLS__: false,
  },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    allowedHosts:["eyasdev.com","www.eyasdev.com"],
    watch: { usePolling: true },
    // The browser calls /api on the Vite server, which forwards it to Laravel.
    // Same origin for the browser, so no CORS setup is needed in development.
    proxy: {
      '/api': { target: process.env.API_PROXY_TARGET ?? 'http://localhost:8081', changeOrigin: true },
      '/oauth': { target: process.env.API_PROXY_TARGET ?? 'http://localhost:8081', changeOrigin: true },
    },
  },
})
