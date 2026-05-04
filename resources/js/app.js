import './bootstrap';
import { createApp } from 'vue';
import LoginPage from './pages/LoginPage.vue';
import DashboardPage from './pages/DashboardPage.vue';

const path = window.location.pathname;
const rootComponent = path.startsWith('/dashboard') ? DashboardPage : LoginPage;

createApp(rootComponent).mount('#app');
