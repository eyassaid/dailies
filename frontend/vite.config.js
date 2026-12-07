import { fileURLToPath, URL } from "node:url";
import process from "node:process";

import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";
import { VitePWA } from "vite-plugin-pwa";

// Hostnames the dev server answers to besides localhost (e.g. the domain a host proxy forwards)
const allowedHosts = (process.env.VITE_ALLOWED_HOSTS ?? "")
  .split(",")
  .map((host) => host.trim())
  .filter(Boolean);

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    vue(),
    tailwindcss(),
    // Installable app (PWA). Only the app shell is cached: API data and bill pictures are private
    // and always come from the network. The service worker runs in production builds only.
    VitePWA({
      registerType: "prompt", // src/composables/usePwa.js asks before reloading into a new version
      injectRegister: false,
      manifest: {
        name: "My Daily",
        short_name: "My Daily",
        description: "Your diary, tasks, goals and bills — organized in one place.",
        id: "/",
        start_url: "/",
        scope: "/",
        display: "standalone",
        orientation: "portrait",
        theme_color: "#4f46e5",
        background_color: "#f8fafc",
        icons: [
          { src: "pwa-64x64.png", sizes: "64x64", type: "image/png" },
          { src: "pwa-192x192.png", sizes: "192x192", type: "image/png" },
          { src: "pwa-512x512.png", sizes: "512x512", type: "image/png" },
          {
            src: "maskable-icon-512x512.png",
            sizes: "512x512",
            type: "image/png",
            purpose: "maskable",
          },
        ],
        shortcuts: [
          {
            name: "Add bill",
            short_name: "Add bill",
            url: "/bills?new=1",
            icons: [{ src: "pwa-192x192.png", sizes: "192x192" }],
          },
          {
            name: "Tasks",
            short_name: "Tasks",
            url: "/tasks",
            icons: [{ src: "pwa-192x192.png", sizes: "192x192" }],
          },
        ],
      },
      workbox: {
        globPatterns: ["**/*.{js,css,html,svg,png,ico,woff2}"],
        navigateFallback: "/index.html",
        // Never answer API/OAuth requests from the cache
        navigateFallbackDenylist: [/^\/api\//, /^\/oauth\//],
        cleanupOutdatedCaches: true,
        // Push notification handlers (goal reminders), served from public/
        importScripts: ["push-sw.js"],
      },
    }),
  ],
  // vue-i18n feature flags: Composition API only (drops the legacy API from the bundle)
  define: {
    __VUE_I18N_FULL_INSTALL__: true,
    __VUE_I18N_LEGACY_API__: false,
    __INTLIFY_PROD_DEVTOOLS__: false,
  },
  resolve: {
    alias: {
      "@": fileURLToPath(new URL("./src", import.meta.url)),
    },
  },
  server: {
    host: "0.0.0.0",
    port: 5173,
    strictPort: true,
    watch: { usePolling: true },
    // The browser calls /api on the Vite server, which forwards it to Laravel.
    // Same origin for the browser, so no CORS setup is needed in development.
    proxy: {
      "/api": {
        target: process.env.API_PROXY_TARGET ?? "http://localhost:8081",
        changeOrigin: true,
      },
      "/oauth": {
        target: process.env.API_PROXY_TARGET ?? "http://localhost:8081",
        changeOrigin: true,
      },
    },
  },
});
