<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { SharedData } from '@/types';

const page = usePage<SharedData>();
withDefaults(
    defineProps<{
        showSentence?: boolean;
    }>(),
    {
        showSentence: true,
    },
);

const sentence = computed(() =>
    trans('auth.legal', {
        terms_url: page.props.legal.terms,
        privacy_url: page.props.legal.privacy,
    }),
);
</script>

<template>
    <!-- eslint-disable-next-line vue/no-v-html -->
    <div data-testid="legal-links">
        <div
            v-if="showSentence"
            class="text-center text-xs text-muted-foreground [&_a]:underline [&_a]:underline-offset-4 [&_a]:hover:text-primary"
            v-html="sentence"
        />
        <p
            class="mt-2 text-center text-xs text-muted-foreground [&_a]:underline [&_a]:underline-offset-4 [&_a]:hover:text-primary"
        >
            <a
                data-testid="legal-source-link"
                :href="page.props.legal.source"
                target="_blank"
                rel="noopener noreferrer"
            >
                Source code (AGPL-3.0)
            </a>
            <span> · </span>
            <a
                :href="page.props.legal.license"
                target="_blank"
                rel="noopener noreferrer"
            >
                License
            </a>
            <span> · No warranty</span>
        </p>
    </div>
</template>
