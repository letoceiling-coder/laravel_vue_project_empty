import Home from "../Pages/Main/index.vue";
import MediaManager from "../UI/Media/index.vue";

/**
 * Конфигурация маршрутов приложения
 */
const routes = [
    /**
     * Медиа-менеджер
     * Доступен по адресу: /admin/media
     */
    {
        path: '/admin/media',
        component: MediaManager,
        name: 'admin.media',
        meta: {
            title: 'Медиа-менеджер',
            requiresAuth: true,
        },
    },

    /**
     * Главная страница с динамической маршрутизацией
     * Все остальные роуты обрабатываются здесь
     */
    {
        path: '/:template?/:action?/:params?',
        component: Home,
        name: 'home',
        props: true,
    },
];

export default routes;
