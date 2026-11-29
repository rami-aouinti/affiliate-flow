import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'

export default defineNuxtPlugin(app => {
  app.vueApp.use(createVuetify({
    components, directives,
    defaults: { VTextField: { variant: 'outlined', density: 'comfortable' }, VSelect: { variant: 'outlined', density: 'comfortable' }, VBtn: { elevation: 0 } },
    theme: { defaultTheme: 'light', themes: { light: { colors: { primary: '#087e70', secondary: '#18364e', background: '#f4f6fa', surface: '#ffffff' } }, dark: { dark: true, colors: { primary: '#7ee2c1', secondary: '#a8c9ec', background: '#101827', surface: '#192638' } } } }
  }))
})
