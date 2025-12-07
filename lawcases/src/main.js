import { createApp } from 'vue'
import App from './App.vue'

// Import custom styles
import './css/style.css'

document.addEventListener('DOMContentLoaded', () => {
	const root = document.getElementById('app-content')
	if (root) {
		const app = createApp(App)
		app.mount(root)
	} else {
		console.error('Could not find #app-content element to mount Vue app')
	}
})
