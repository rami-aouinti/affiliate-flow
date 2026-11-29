export default defineNuxtConfig({
  ssr: false,
  compatibilityDate: '2025-07-15',
  css: ['vuetify/styles'],
  build: { transpile: ['vuetify'] },
  runtimeConfig: { backendUrl: 'http://api:8080' },
  typescript: { strict: true }
})
