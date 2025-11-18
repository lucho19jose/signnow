import { createApp } from 'vue';
import { Quasar, Notify, Dialog, Loading } from 'quasar';
import { createPinia } from 'pinia';
import router from './router';
import App from './App.vue';

// Import Quasar css
import 'quasar/dist/quasar.css';
import '@quasar/extras/material-icons/material-icons.css';
import '@quasar/extras/fontawesome-v6/fontawesome-v6.css';

const app = createApp(App);

app.use(Quasar, {
  plugins: {
    Notify,
    Dialog,
    Loading
  },
  config: {
    brand: {
      primary: '#1976D2',
      secondary: '#26A69A',
      accent: '#9C27B0',
      positive: '#21BA45',
      negative: '#C10015',
      info: '#31CCEC',
      warning: '#F2C037'
    }
  }
});

app.use(createPinia());
app.use(router);

app.mount('#q-app');
