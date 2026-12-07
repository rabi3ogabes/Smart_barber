import { usePage } from '@inertiajs/vue3';

/**
 * Prefixes a Super Admin console path with the console base: '' on admin.{domain}, '/admin' when
 * the console runs under a path (ADR-022). On salon pages the base is '', so shared screens can
 * use it too.
 */
export function useConsoleUrl() {
    const page = usePage();

    return (path: string): string => {
        const base = typeof page.props.consoleBase === 'string' ? page.props.consoleBase : '';

        return base !== '' && path === '/' ? base : `${base}${path}`;
    };
}
