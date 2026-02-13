import './bootstrap';
import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';

// Import Bootstrap
import * as bootstrap from 'bootstrap';

// Make Bootstrap available globally
window.bootstrap = bootstrap;

createInertiaApp({
    title: (title) => `${title} - ${import.meta.env.VITE_APP_NAME || 'E-Shop'}`,
    
    // SIMPLIFIED RESOLVE FUNCTION - THIS IS THE KEY FIX!
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    
    setup({ el, App, props, plugin }) {
        const vueApp = createApp({ render: () => h(App, props) });
        
        vueApp.use(plugin);
        vueApp.use(ZiggyVue);
        
        // Initialize Bootstrap tooltips and popovers globally
        vueApp.mixin({
            mounted() {
                // Initialize tooltips
                const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
                tooltips.forEach(tooltip => {
                    new bootstrap.Tooltip(tooltip);
                });
                
                // Initialize popovers
                const popovers = document.querySelectorAll('[data-bs-toggle="popover"]');
                popovers.forEach(popover => {
                    new bootstrap.Popover(popover);
                });
            }
        });
        
        vueApp.mount(el);
        
        return vueApp;
    },
    
    progress: {
        color: '#3b82f6',
        showSpinner: true,
    },
});