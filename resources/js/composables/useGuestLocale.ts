import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { chooseGuestLocale, guestLocale } from '@/language';
import type { Language } from '@/types';

export const useGuestLocale = () => {
    const page = usePage();

    const languages = computed<Language[]>(
        () => page.props.languages as Language[],
    );

    const pageLocale = (): string => page.props.locale as string;

    const locale = computed<string>({
        get: () => guestLocale() ?? pageLocale(),
        set: (value) => {
            const language = languages.value.find(
                (candidate) => candidate.code === value,
            );

            if (language) {
                chooseGuestLocale(language);
            }
        },
    });

    // Sign-up always defaults to the app locale (pt-BR); the browser language
    // is deliberately ignored. Only an explicit pick overrides it.
    const signupLocale = computed(() => guestLocale() ?? pageLocale());

    return { locale, signupLocale, chosen: computed(guestLocale), languages };
};
