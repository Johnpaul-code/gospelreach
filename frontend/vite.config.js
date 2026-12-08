import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig } from 'vite'

export default defineConfig(({ command, isPreview, mode }) => ({
  plugins: [react(), tailwindcss()],
  // This is true only for Vite's development server, never for any build or preview server.
  define: {
    __GOSPEL_REVIEW_DEV__: JSON.stringify(command === 'serve' && !isPreview && mode !== 'production'),
    __GOSPEL_REVIEW_ROOT__: JSON.stringify(command === 'serve' && !isPreview && mode === 'review'),
  },
  server: { allowedHosts: ['.e2b.app'], proxy: { '/api': 'http://127.0.0.1:8000' } },
}))
