import type { Page } from '@inertiajs/core';
import type { PostHog } from 'posthog-js';

import type { Auth, Usage } from '@/types';

const apiKey = import.meta.env.VITE_POSTHOG_API_KEY as string | undefined;
const host = import.meta.env.VITE_POSTHOG_HOST as string | undefined;
// Vite stringifies env vars, so explicit equality with 'true' avoids the
// gotcha where 'false' would be truthy. Mirrors backend `POSTHOG_ENABLED`.
const enabled = import.meta.env.VITE_POSTHOG_ENABLED === 'true' && !!apiKey;
let initialized = false;
let postHogPromise: Promise<PostHog | null> | null = null;

const hasAnalyticsConsent = (): boolean => {
    if (typeof window === 'undefined') {
        return false;
    }

    const cookieConsent = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('analytics_consent='))
        ?.split('=')[1];

    if (cookieConsent) {
        return cookieConsent === 'granted';
    }

    try {
        return window.localStorage.getItem('analytics_consent') === 'granted';
    } catch {
        return false;
    }
};

const loadPostHog = (): Promise<PostHog | null> | null => {
    if (!enabled || !hasAnalyticsConsent()) {
        return null;
    }

    postHogPromise ??= import('posthog-js')
        .then(({ default: posthog }) => posthog)
        .catch(() => null);

    return postHogPromise;
};

const withPostHog = (callback: (posthog: PostHog) => void): void => {
    const pendingPostHog = loadPostHog();

    if (!pendingPostHog) {
        return;
    }

    void pendingPostHog.then((posthog) => {
        if (posthog) {
            callback(posthog);
        }
    });
};

export const initializePostHog = (): void => {
    if (initialized || !enabled || !hasAnalyticsConsent()) {
        return;
    }

    initialized = true;
    withPostHog((posthog) => {
        posthog.init(apiKey as string, {
            api_host: host || 'https://us.i.posthog.com',
            ui_host: 'https://us.posthog.com',
            capture_pageview: false,
            capture_pageleave: true,
            cross_subdomain_cookie: true,
            enable_recording_console_log: true,
            session_recording: {
                maskAllInputs: true,
                maskTextSelector: '.ph-no-capture',
            },
        });
    });
};

/**
 * Identify the current person and refresh the dual group context (account +
 * workspace) using the metrics already shipped by Inertia in shared props.
 *
 * Called once at boot and on every Inertia navigation so:
 * - Counts on the `account` group (workspaces, social accounts, posts,
 *   members, credits) stay reactive without per-domain backend triggers.
 * - Workspace switches re-attach the right `workspace` group (the
 *   navigation event carries the fresh `auth.currentWorkspace`).
 *
 * Hierarchy mirrors the backend `app/Jobs/PostHog/SyncUser.php`:
 * person → User, group `account` → billing/plan parent,
 * group `workspace` → collaboration child (carries `account_id`).
 */
export const syncPostHogContext = (page: Page): void => {
    if (!enabled || !hasAnalyticsConsent()) {
        return;
    }

    const auth = page.props.auth as Auth | undefined;
    const usage = page.props.usage as Usage | null | undefined;

    if (!auth?.user) {
        return;
    }

    withPostHog((posthog) => {
        posthog.identify(auth.user.id, {
            $email: auth.user.email,
            $name: auth.user.name,
        });

        if (auth.account) {
            posthog.group('account', auth.account.id, {
                name: auth.account.name,
                workspaces_count: usage?.workspaceCount,
                social_accounts_count: usage?.socialAccountCount,
                members_count: usage?.memberCount,
                posts_count: usage?.postCount,
                credits_used: usage?.creditsUsed,
            });
        }

        if (auth.currentWorkspace) {
            posthog.group('workspace', auth.currentWorkspace.id, {
                name: auth.currentWorkspace.name,
                account_id: auth.account?.id,
            });
        }
    });
};

/**
 * Capture an Inertia-driven pageview. The base SDK is configured with
 * `capture_pageview: false`, so this needs to be invoked explicitly on
 * every navigation (and once at boot for the first page).
 */
export const capturePageview = (): void => {
    if (!enabled || !hasAnalyticsConsent()) {
        return;
    }
    withPostHog((posthog) => {
        posthog.capture('$pageview', { $current_url: window.location.href });
    });
};

export const resetPostHog = (): void => {
    if (!postHogPromise) {
        return;
    }

    void postHogPromise.then((posthog) => posthog?.reset());
};
