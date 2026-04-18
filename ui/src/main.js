import { createApp } from 'vue';
import { createPinia } from 'pinia';
import PrimeVue from 'primevue/config';
import Aura from '@primeuix/themes/aura';
import App from './App.vue';

// Import Tailwind CSS
import './assets/main.css';

const app = createApp(App);

// Pinia store
const pinia = createPinia();
app.use(pinia);

// PrimeVue with custom theme
app.use(PrimeVue, {
  theme: {
    preset: Aura,
    options: {
      prefix: 'wh',
    },
  },
});

// Mount to Bitrix container
app.mount('#warehouse-app');
