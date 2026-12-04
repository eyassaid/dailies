import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { i18n } from './i18n'
import '@fontsource-variable/inter'
import '@fontsource-variable/noto-sans-arabic'
import './assets/main.css'

const app = createApp(App)
app.use(createPinia()) // Pinia BEFORE router so guards can use stores
app.use(i18n)
app.use(router)
app.mount('#app')
