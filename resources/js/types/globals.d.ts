import { AppPageProps } from '@/types/index';

export type HelpdeskProvider =
    | 'crisp'
    | 'chatwoot'
    | 'intercom'
    | 'tawk'
    | 'wired_support'
    | 'custom_url';

export interface HelpdeskPublicConfig {
    enabled: boolean;
    provider: HelpdeskProvider | null;
    customUrl: string | null;
    hideDefaultLauncher: boolean;
}

declare global {
    /** The full commit the bundle was built from, empty when unknown (`vite.config.ts`). */
    const __BUILD_COMMIT__: string;
    /** When the bundle was built, as an ISO instant (`vite.config.ts`). */
    const __BUILD_DATE__: string;

    interface Window {
        dataLayer: Record<string, unknown>[];
        $crisp?: {
            push: (command: unknown[]) => void;
        };
        $chatwoot?: {
            toggle: (state?: 'open' | 'close') => void;
            setUser?: (
                identifier: string,
                user: { email?: string; name?: string },
            ) => void;
        };
        Intercom?: (command: string, ...args: unknown[]) => void;
        Tawk_API?: {
            showWidget?: () => void;
            hideWidget?: () => void;
            maximize?: () => void;
        };
        WiredSupport?: {
            init: (cfg: Record<string, unknown>) => void;
            open: () => void;
            close: () => void;
            toggle: () => void;
        };
    }
}

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    interface PageProps extends InertiaPageProps, AppPageProps {
        helpdesk?: HelpdeskPublicConfig;
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
