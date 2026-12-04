import { fileURLToPath, URL } from 'node:url'
import process from 'node:process'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'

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
    allowedHosts: true,
    // The browser reaches Vite through nginx, so HMR must connect to nginx's port
    hmr: { clientPort: Number(process.env.APP_PORT ?? 8080) },
    watch: { usePolling: true },
    // When opened directly on :5173, forward API calls to nginx -> Laravel
    proxy: {
      '/api': 'http://nginx',
      '/oauth': 'http://nginx',
    },
  },
})
