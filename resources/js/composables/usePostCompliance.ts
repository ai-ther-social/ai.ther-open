import { trans } from 'laravel-vue-i18n';
import { getMediaValidationWarning } from '@/composables/useMedia';
import { getMediaRulesForContentType } from '@/composables/useMediaRules';
import { ContentType } from '@/types/content-type';
import type { MediaItem } from '@/types/media';
import { Platform } from '@/types/platform';

// Why a channel can't publish as-is. `docsUrl` points at the media limits
// section of the help centre when the blocker is the attached media; null for
// editor-side gaps (missing variant, missing text) the docs wouldn't help with.
export interface PlatformIssue {
    message: string;
    docsUrl: string | null;
}

export const PLATFORM_VARIANTS: Record<string, string[]> = {
    [Platform.Facebook]: [ContentType.FacebookPost, ContentType.FacebookReel, ContentType.FacebookStory],
    [Platform.Instagram]: [ContentType.InstagramFeed, ContentType.InstagramReel, ContentType.InstagramStory],
    [Platform.InstagramFacebook]: [ContentType.InstagramFeed, ContentType.InstagramReel, ContentType.InstagramStory],
    [Platform.LinkedIn]: [ContentType.LinkedInPost],
    [Platform.LinkedInPage]: [ContentType.LinkedInPagePost],
    [Platform.TikTok]: [ContentType.TikTokVideo, ContentType.TikTokPhoto],
    [Platform.Pinterest]: [ContentType.PinterestPin, ContentType.PinterestVideoPin, ContentType.PinterestCarousel],
};

// Content types whose post needs text to publish — YouTube Shorts derive their
// required title from the post content, so an empty post can't be scheduled.
const CONTENT_TYPES_REQUIRING_TEXT = new Set<string>([ContentType.YouTubeShort]);

type MetaRule = (meta: Record<string, any>) => { valid: boolean; tooltipKey: string | null };

// Platforms whose `meta` blob has publish-time requirements. `valid` gates
// scheduling; `tooltipKey` (when set) surfaces a platform-specific message
// — null means "blocks the publish but no dedicated message, fall through
// to the generic incomplete tooltip".
const PLATFORM_META_RULES: Record<string, MetaRule> = {
    [Platform.TikTok]: (meta) => {
        const disclosureIncomplete = Boolean(meta.disclose)
            && !meta.brand_organic_toggle
            && !meta.brand_content_toggle;
        const privacyLevelMissing = !meta.privacy_level;
        let tooltipKey: string | null = null;
        if (disclosureIncomplete) {
            tooltipKey = 'posts.form.tiktok.compliance_incomplete';
        } else if (privacyLevelMissing) {
            tooltipKey = 'posts.form.tiktok.privacy_required';
        }
        return {
            valid: !disclosureIncomplete && !privacyLevelMissing,
            tooltipKey,
        };
    },
    [Platform.Pinterest]: (meta) => ({
        valid: Boolean(meta.board_id),
        tooltipKey: meta.board_id ? null : 'posts.form.pinterest.board_required',
    }),
    [Platform.Discord]: (meta) => ({
        valid: Boolean(meta.channel_id),
        tooltipKey: meta.channel_id ? null : 'posts.form.discord.channel_required',
    }),
};

/**
 * Evaluates a platform's publish-time meta requirements. Single source of truth
 * shared by the post editor's compliance gate and the automation Generate node.
 */
export const evaluatePlatformMeta = (
    platform: string,
    meta: Record<string, any>,
): { valid: boolean; tooltipKey: string | null } => {
    const rule = PLATFORM_META_RULES[platform];
    if (!rule) return { valid: true, tooltipKey: null };
    return rule(meta ?? {});
};

/**
 * Translated meta issue for a platform (or null when compliant) — the same
 * requirement the post editor enforces before scheduling.
 */
export const getPlatformMetaIssue = (platform: string, meta: Record<string, any>): string | null => {
    const result = evaluatePlatformMeta(platform, meta);
    if (result.valid) return null;
    return result.tooltipKey ? trans(result.tooltipKey) : trans('posts.edit.compliance_incomplete');
};

// The editor's compliance copy keyed by the shared media-warning core's key.
// Detection + rule evaluation live once in getMediaValidationWarning; only the
// wording (and a couple of params) differ between the settings dialogs and this
// publish gate.
const COMPLIANCE_KEY_BY_WARNING: Record<string, string> = {
    no_variant: 'no_content_type',
    requires_media: 'requires_media',
    max_files_exceeded: 'too_many_files',
    min_files_required: 'too_few_files',
    no_video_allowed: 'no_videos',
    no_image_allowed: 'no_images',
    no_document_allowed: 'no_documents',
    no_mixed_media: 'no_mixed_media',
    document_not_alone: 'document_not_alone',
    gif_not_allowed: 'no_gifs',
    mov_not_allowed: 'no_movs',
    image_too_large: 'image_too_large',
    video_too_large: 'video_too_large',
    document_too_large: 'document_too_large',
    video_too_long: 'video_too_long',
    aspect_ratio_too_narrow: 'aspect_ratio_invalid',
    aspect_ratio_too_wide: 'aspect_ratio_invalid',
};

export const getMediaIncompatibilityReason = (
    contentType: string,
    mediaItems: MediaItem[],
): string | null => {
    const warning = getMediaValidationWarning(contentType, mediaItems);
    if (!warning) return null;

    const complianceKey = COMPLIANCE_KEY_BY_WARNING[warning.key];
    if (!complianceKey) return trans('posts.edit.compliance_incomplete');

    const params: Record<string, string> = {};
    if (warning.key === 'max_files_exceeded') params.max = warning.params.max;
    if (warning.key === 'min_files_required') params.min = warning.params.min;
    if (warning.key === 'video_too_long') {
        params.seconds = String(getMediaRulesForContentType(contentType).maxVideoDurationSec ?? '');
    }

    return trans(`posts.edit.compliance.${complianceKey}`, params);
};

export const firstCompatibleVariant = (
    platform: string,
    mediaItems: MediaItem[],
): string | null => {
    const variants = PLATFORM_VARIANTS[platform];
    if (!variants) return null;
    return variants.find((ct) => !getMediaIncompatibilityReason(ct, mediaItems)) ?? null;
};

