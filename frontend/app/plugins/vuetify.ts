import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'

export default defineNuxtPlugin(app => {
  app.vueApp.use(createVuetify({
    components, directives,
    theme: { defaultTheme: 'light', themes: { light: { colors: { primary: '#184e77', secondary: '#168aad', background: '#f4f7fb' } } } }
  }))
})
