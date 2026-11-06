import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { useWorkspaceRole } from '@/composables/useWorkspaceRole';
import { index as billingIndex } from '@/routes/app/billing';
import type { FeatureLimits, Usage } from '@/types';

export const usePlanUpgrade = () => {
    const page = usePage();
    const { canManageBilling } = useWorkspaceRole();

    const usage = computed<Usage | null>(
        () => (page.props.usage as Usage | null) ?? null,
    );
    const features = computed<FeatureLimits | null>(
        () => (page.props.features as FeatureLimits | null) ?? null,
    );
    const nextPlan = computed(() => page.props.auth.plan?.next ?? null);
    const selfHosted = computed(() => Boolean(page.props.selfHosted));
    const upgradeHref = computed(() => {
        if (nextPlan.value) {
            return billingIndex.url({ query: { plan: nextPlan.value.slug } });
        }

        return 'mailto:sales@ai.ther.social';
    });

    const reaches = (current?: number, limit?: number): boolean =>
        !selfHosted.value &&
        current !== undefined &&
        limit !== undefined &&
        limit > 0 &&
        current >= limit;

    return {
        canManageBilling,
        nextPlan,
        upgradeHref,
        workspaceLimitReached: computed(() =>
            reaches(
                usage.value?.workspaceCount,
                features.value?.workspaceLimit,
            ),
        ),
        creditsLimitReached: computed(() =>
            reaches(
                usage.value?.creditsUsed,
                features.value?.monthlyCreditsLimit,
            ),
        ),
        contentLimitReached: computed(() =>
            reaches(
                usage.value?.contentUsed,
                features.value?.monthlyContentLimit,
            ),
        ),
        publicationCreditsLimitReached: computed(() =>
            reaches(
                usage.value?.publicationCreditsUsed,
                features.value?.monthlyPublicationCreditsLimit,
            ),
        ),
    };
};
