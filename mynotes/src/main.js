// import Vue from 'vue'
// import App from './App.vue'
// Vue.mixin({ methods: { t, n } })

// const View = Vue.extend(App)
// new View().$mount('#mynotes')

import { createApp } from 'vue'
import App from './App.vue'
import { t, n } from '@nextcloud/l10n'

const app = createApp(App)

app.mixin({ methods: { t, n } })

app.mount('#mynotes')
