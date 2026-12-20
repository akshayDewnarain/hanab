import 'vue-router';

/**
 * Vue Router meta fields used across Hanab admin and auth routes.
 *
 * @property requiresAuth - When true, navigation guard loads the user and redirects to login if missing.
 * @property requiresScope - Reserved for scope checks on nested admin routes.
 * @property requiresSuperAdmin - When true, only a user with the super-admin role may open the route.
 * @property requiresPortal - When true, only a user with customer portal membership may open the route.
 * @property titleKey - i18n key for the browser tab page segment (see {@link useDocumentTitle}).
 * @property title - Optional raw page title fallback when `titleKey` is not set.
 */
declare module 'vue-router' {
    interface RouteMeta {
        requiresAuth?: boolean;
        requiresScope?: boolean;
        requiresSuperAdmin?: boolean;
        requiresPortal?: boolean;
        titleKey?: string;
        title?: string;
        /** `segment` uses the URL piece. `false` omits the crumb. A string is a fixed label. */
        breadcrumb?: string | false | 'segment';
    }
}

export {};
