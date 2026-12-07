import { router } from '@inertiajs/vue3';
import type { Locale } from '@/types';
import { useConsoleUrl } from '@/Composables/useConsoleUrl';

/**
 * Switching language reloads the page so direction, fonts and server messages all change together.
 */
export function useLocale() {
    const cu = useConsoleUrl();
    const setLocale = (locale: Locale): void => {
        router.post(cu('/locale'), { locale }, { preserveScroll: true, onSuccess: () => window.location.reload() });
    };

    return { setLocale };
}
