import { router } from '@inertiajs/vue3';

import type { HelpdeskPublicConfig } from '@/types/globals';

const openCrisp = (): boolean => {
    const crisp = window.$crisp;

    if (!crisp) {
        return false;
    }

    crisp.push(['do', 'chat:show']);
    crisp.push(['do', 'chat:open']);

    return true;
};

const openChatwoot = (): boolean => {
    const chatwoot = window.$chatwoot;

    if (!chatwoot) {
        return false;
    }

    chatwoot.toggle('open');

    return true;
};

const openIntercom = (): boolean => {
    if (typeof window.Intercom !== 'function') {
        return false;
    }

    window.Intercom('show');

    return true;
};

const openTawk = (): boolean => {
    const tawk = window.Tawk_API;

    if (!tawk || typeof tawk.maximize !== 'function') {
        return false;
    }

    tawk.showWidget?.();
    tawk.maximize();

    return true;
};

const openWiredSupport = (): boolean => {
    if (typeof window.WiredSupport?.open !== 'function') {
        return false;
    }

    window.WiredSupport.open();

    return true;
};

const openCustomUrl = (customUrl: string | null): boolean => {
    if (!customUrl || !customUrl.startsWith('https://')) {
        return false;
    }

    window.open(customUrl, '_blank', 'noopener,noreferrer');

    return true;
};

export const openSupportChat = (
    config?: HelpdeskPublicConfig | null,
): void => {
    if (config?.enabled) {
        let opened = false;

        switch (config.provider) {
            case 'crisp':
                opened = openCrisp();
                break;
            case 'chatwoot':
                opened = openChatwoot();
                break;
            case 'intercom':
                opened = openIntercom();
                break;
            case 'tawk':
                opened = openTawk();
                break;
            case 'wired_support':
                opened = openWiredSupport();
                break;
            case 'custom_url':
                opened = openCustomUrl(config.customUrl);
                break;
        }

        if (opened) {
            return;
        }
    } else if (openCrisp()) {
        return;
    }

    router.visit('/docs');
};
