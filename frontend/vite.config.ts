import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'
import { VitePWA } from 'vite-plugin-pwa'

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    react(),
    VitePWA({
      registerType: 'autoUpdate',
      manifest: {
        name: 'Meal Assist',
        short_name: 'Meal Assist',
        lang: 'de',
        display: 'standalone',
        theme_color: '#2f6f4f',
        background_color: '#ffffff',
        icons: [{ src: 'favicon.svg', sizes: 'any', type: 'image/svg+xml' }],
      },
    }),
  ],
  server: {
    // Dev: API vom Laravel-Container (compose.yaml) durchreichen
    proxy: { '/api': 'http://localhost:8000' },
  },
})
