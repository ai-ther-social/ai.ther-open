import { InertiaLinkProps } from '@inertiajs/vue3';
import type { Component } from 'vue';

import type { ContentTypeMediaRule } from '@/lib/contentTypeMediaRules';

export type WorkspaceRole = 'owner' | 'admin' | 'member' | 'viewer';

export interface Workspace {
    id: string;
    name: string;
    logo_url: string | null;
    is_owner?: boolean;
    is_admin?: boolean;
    requires_approval?: boolean;
    [key: string]: unknown;
}

export interface AuthPlan {
    id: string;
    slug: string;
    name: string;
    interval: 'monthly' | 'yearly';
    next: {
        slug: string;
        name: string;
    } | null;
}

export interface AuthAccount {
    id: string;
    name: string;
    created_at: string | null;
    has_billing_address: boolean;
}

export interface Auth {
    user: User;
    currentWorkspace: Workspace | null;
    workspaces: Workspace[];
    account: AuthAccount | null;
    plan: AuthPlan | null;
    hasActiveSubscription: boolean;
    subscriptionPaymentIssue: boolean;
    paymentGraceEndsAt: string | null;
    paymentGraceDays: number;
    canManageBilling: boolean;
}

export interface Usage {
    workspaceCount: number;
    socialAccountCount: number;
    memberCount: number;
    pendingInviteCount: number;
    postCount: number;
    creditsUsed: number;
    contentUsed: number;
    publicationCreditsUsed: number;
}

export interface FeatureLimits {
    workspaceLimit: number;
    editorLimit: number;
    monthlyContentLimit: number;
    monthlyCreditsLimit: number;
    monthlyPublicationCreditsLimit: number;
}

export interface FlashData {
    banner?: string;
    bannerStyle?: 'success' | 'danger' | 'info' | 'warning';
    plainToken?: string;
    createdLabel?: { id: string; name: string; color: string };
    [key: string]: unknown;
}

export interface NavItem {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: Component;
    isActive?: boolean;
    activePattern?: string;
    exact?: boolean;
    excludeActive?: string[];
    badge?: string;
    count?: number;
    countTestId?: string;
}

export interface OnboardingProgress {
    completed: number;
    total: number;
}

export interface LegalLinks {
    terms: string;
    privacy: string;
    source: string;
    license: string;
}
export interface CanvaPresetOption {
    value: string;
    width: number;
    height: number;
    is_default: boolean;
}

export interface MediaSourceOption {
    source: 'google_drive' | 'google_photos' | 'canva' | 'unsplash';
    label: string;
    config: Record<string, string>;
    presets?: CanvaPresetOption[];
}

export interface MediaUploadLimits {
    max_bytes: { image: number; video: number; document: number };
    extensions: { image: string[]; video: string[]; document: string[] };
    upload_retention_hours: number;
    heic: boolean;
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash: FlashData;
    onboardingProgress?: OnboardingProgress | false;
    sidebarOpen: boolean;
    selfHosted: boolean;
    usage: Usage | null;
    features: FeatureLimits | null;
    allowMultipleSocialAccounts: boolean;
    publicationCreditPlatforms: string[];
    legal: LegalLinks;
    sourceUrl: string;
    botToken: string;
    contentTypeMediaRules?: Record<string, ContentTypeMediaRule>;
    [key: string]: unknown;
}

export type AppPageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & SharedData;

/** A provider people sign in with besides their password. */
export type SocialProvider = 'google' | 'github';

export interface User {
    id: string;
    name: string;
    first_name: string;
    email: string;
    has_photo: boolean;
    photo_url: string | null;
    timezone: string;
    theme: Theme;
    time_format: TimeFormat;
    week_starts_on: WeekStart;
    default_post_action: DefaultPostAction;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
}

export type BreadcrumbItem = {
    title: string;
    href?: string;
};

export interface PinterestBoard {
    id: string;
    name: string;
    cover_url?: string | null;
}

/** Per-account payload from ListPinterestBoards (Inertia + API/MCP). */
export interface PinterestBoardsPayload {
    boards: PinterestBoard[];
    truncated: boolean;
}

export interface ContentLanguageOption {
    value: string;
    label: string;
    englishName?: string;
}

/**
 * An AI content template, as serialized by PostController::create from an
 * AiContentTemplate. Shared by the post-creation screen and the AI wizard —
 * declaring it in both places is what let them drift apart before.
 */
export interface AiTemplate {
    key: string;
    name: string;
    description: string;
    preview: string;
    needs_account: boolean;
    supported_formats: string[];
    applies_brand_visuals: boolean;
}
