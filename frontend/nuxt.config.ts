export default defineNuxtConfig({
  ssr: false,
  compatibilityDate: '2025-07-15',
  css: ['vuetify/styles'],
  build: { transpile: ['vuetify'] },
  runtimeConfig: { backendUrl: 'http://api:8080', appOrigin: 'http://localhost:3000', oidcPublic: 'http://localhost:8081/realms/affiliate-flow', oidcInternal: 'http://keycloak:8080/realms/affiliate-flow' },
  typescript: { strict: true }
})
