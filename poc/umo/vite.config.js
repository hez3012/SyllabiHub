import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
    plugins: [vue()],
    // Keep the build output away from `/poc/umo`, otherwise PHP's built-in
    // server serves the static index.html before Laravel routes are reached.
    base: '/poc/umo-app/',
    build: {
        outDir: '../../public/poc/umo-app',
        emptyOutDir: true,
    },
})
