import {
    IconAlertTriangle,
    IconCash,
    IconChartBar,
    IconChartDots,
    IconChartFunnel,
    IconCreditCard,
    IconDiscount,
    IconGauge,
    IconHeartbeat,
    IconLayoutDashboard,
    IconReceiptRefund,
    IconUsers,
} from '@tabler/icons-vue';
import type { Component } from 'vue';

import { dashboard } from '@/routes/admin';
import { index as insightsIndex } from '@/routes/admin/billing/insights';
import { index as offersIndex } from '@/routes/admin/billing/offers';
import { index as refundsIndex } from '@/routes/admin/billing/refunds';
import { index as revenueIndex } from '@/routes/admin/billing/revenue';
import { index as subscriptionsIndex } from '@/routes/admin/billing/subscriptions';
import { index as networksIndex } from '@/routes/admin/networks';
import { index as adminPostsIndex } from '@/routes/admin/posts';
import { index as failedPostsIndex } from '@/routes/admin/posts/failed';
import { index as quotasIndex } from '@/routes/admin/quotas';
import { index as usersIndex } from '@/routes/admin/users';
import { index as userInsightsIndex } from '@/routes/admin/users/insights';

export type AdminNavRouteKey =
    | 'dashboardUrl'
    | 'usersUrl'
    | 'userInsightsUrl'
    | 'revenueUrl'
    | 'billingInsightsUrl'
    | 'subscriptionsUrl'
    | 'offersUrl'
    | 'refundsUrl'
    | 'postsUrl'
    | 'failedPostsUrl'
    | 'networksUrl'
    | 'quotasUrl';

export interface AdminNavUrls {
    overviewUrl: string;
    accountsUrl: string;
    commercialUrl: string;
    refundsUrl?: string;
    helpdeskUrl: string;
    supportMcpUrl: string;
    securityUrl: string;
    dashboardUrl?: string;
    usersUrl?: string;
    userInsightsUrl?: string;
    revenueUrl?: string;
    billingInsightsUrl?: string;
    subscriptionsUrl?: string;
    offersUrl?: string;
    postsUrl?: string;
    failedPostsUrl?: string;
    networksUrl?: string;
    quotasUrl?: string;
    coolifyUrl: string | null;
    horizonUrl: string | null;
    appUrl: string;
}

interface AdminNavItem {
    name: string;
    navKey: AdminNavRouteKey;
    title: string;
    href: string;
    icon: Component;
    exact?: boolean;
    /** Pages under this item's path that are items of their own. */
    excludeActive?: string[];
    excludeActiveNavKeys?: AdminNavRouteKey[];
}

interface AdminNavGroup {
    key: string;
    label: string;
    items: AdminNavItem[];
}

export const ADMIN_NAV_GROUPS: AdminNavGroup[] = [
    {
        key: 'overview',
        label: 'Overview',
        items: [
            {
                name: 'dashboard',
                navKey: 'dashboardUrl',
                title: 'Dashboard',
                href: dashboard.url(),
                icon: IconLayoutDashboard,
                exact: true,
            },
        ],
    },
    {
        key: 'people',
        label: 'People',
        items: [
            {
                name: 'users',
                navKey: 'usersUrl',
                title: 'Users',
                href: usersIndex.url(),
                icon: IconUsers,
                excludeActive: [userInsightsIndex.url()],
                excludeActiveNavKeys: ['userInsightsUrl'],
            },
            {
                name: 'users-insights',
                navKey: 'userInsightsUrl',
                title: 'Insights',
                href: userInsightsIndex.url(),
                icon: IconChartDots,
            },
        ],
    },
    {
        key: 'billing',
        label: 'Billing',
        items: [
            {
                name: 'revenue',
                navKey: 'revenueUrl',
                title: 'Revenue',
                href: revenueIndex.url(),
                icon: IconCash,
            },
            {
                name: 'insights',
                navKey: 'billingInsightsUrl',
                title: 'Insights',
                href: insightsIndex.url(),
                icon: IconChartFunnel,
            },
            {
                name: 'subscriptions',
                navKey: 'subscriptionsUrl',
                title: 'Subscriptions',
                href: subscriptionsIndex.url(),
                icon: IconCreditCard,
            },
            {
                name: 'offers',
                navKey: 'offersUrl',
                title: 'Offers',
                href: offersIndex.url(),
                icon: IconDiscount,
            },
            {
                name: 'refunds',
                navKey: 'refundsUrl',
                title: 'Refunds',
                href: refundsIndex.url(),
                icon: IconReceiptRefund,
            },
        ],
    },
    {
        key: 'publishing',
        label: 'Publishing',
        items: [
            {
                name: 'posts',
                navKey: 'postsUrl',
                title: 'Posts',
                href: adminPostsIndex.url(),
                icon: IconChartBar,
                exact: true,
            },
            {
                name: 'failed-posts',
                navKey: 'failedPostsUrl',
                title: 'Failed posts',
                href: failedPostsIndex.url(),
                icon: IconAlertTriangle,
            },
            {
                name: 'networks',
                navKey: 'networksUrl',
                title: 'Networks',
                href: networksIndex.url(),
                icon: IconHeartbeat,
            },
        ],
    },
    {
        key: 'usage',
        label: 'Usage',
        items: [
            {
                name: 'quotas',
                navKey: 'quotasUrl',
                title: 'Quotas and spend',
                href: quotasIndex.url(),
                icon: IconGauge,
            },
        ],
    },
];
