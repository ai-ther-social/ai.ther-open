<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconArrowRight,
    IconBolt,
    IconCalendarEvent,
    IconCheck,
    IconChevronRight,
    IconCreditCard,
    IconFlag,
    IconPhoto,
    IconPlugConnected,
    IconRobot,
} from '@tabler/icons-vue';
import type { Component } from 'vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

import AitherBrandLink from '@/components/AitherBrandLink.vue';
import MarketingLanguageSwitcher from '@/components/marketing/MarketingLanguageSwitcher.vue';import { Button } from '@/components/ui/button';
import { docsCopy } from '@/data/docsCopy';
import { homeCopy, type HomeLocale } from '@/data/homeCopy';
import { marketingCopy } from '@/data/marketingCopy';

import { home as appHome } from '@/routes/app';
import { index as mcpSettings } from '@/routes/app/mcp';
import { pricing as marketingPricing } from '@/routes/marketing';

const sectionIcons: Record<string, Component> = {
    comecando: IconFlag,
    calendario: IconCalendarEvent,
    compositor: IconPhoto,
    automacoes: IconBolt,
    ia: IconRobot,
    'mcp-api': IconPlugConnected,
    planos: IconCreditCard,
    problemas: IconAlertTriangle,
};

const page = usePage();
const copy = computed(
    () =>
        docsCopy[page.props.locale as keyof typeof docsCopy] ?? docsCopy['en'],
);
const navCopy = computed(() => {
    const locale = page.props.locale as HomeLocale;

    return (homeCopy[locale] ?? homeCopy.en).nav;
});
const footerCopy = computed(
    () =>
        (
            marketingCopy[page.props.locale as keyof typeof marketingCopy] ??
            marketingCopy.en
        ).footer,
);

const activeSection = ref<string>('comecando');
let observer: IntersectionObserver | null = null;

const scrollToSection = (id: string, updateUrl = true): void => {
    const el = document.getElementById(id);
    if (!el) {
        return;
    }

    activeSection.value = id;

    if (updateUrl && window.history.replaceState) {
        window.history.replaceState(null, '', `#${id}`);
    }

    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

onMounted(() => {
    const url = new URL(page.url, window.location.origin);
    const requested =
        url.searchParams.get('section') ??
        window.location.hash.replace(/^#/, '');

    if (requested && document.getElementById(requested)) {
        window.requestAnimationFrame(() => scrollToSection(requested));
    }

    observer = new IntersectionObserver(
        (entries) => {
            const visible = entries
                .filter((entry) => entry.isIntersecting)
                .sort(
                    (a, b) =>
                        a.boundingClientRect.top - b.boundingClientRect.top,
                );

            if (visible[0]?.target.id) {
                activeSection.value = visible[0].target.id;
            }
        },
        { rootMargin: '-20% 0px -65% 0px', threshold: 0 },
    );

    copy.value.sections.forEach((section) => {
        const el = document.getElementById(section.id);
        if (el) {
            observer?.observe(el);
        }
    });
});

onBeforeUnmount(() => {
    observer?.disconnect();
});
</script>

<template>
    <div class="min-h-svh bg-background text-foreground">
        <header
            class="sticky top-0 z-20 border-b-2 border-brand-border bg-background"
        >
            <div
                class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-3 px-4 sm:h-20 sm:px-8"
            >
                <AitherBrandLink
                    image-class="text-[1.28rem] sm:text-[1.55rem]"
                />
                <div class="flex items-center gap-2 sm:gap-3">
                    <MarketingLanguageSwitcher />
                    <Button
                        as-child
                        variant="outline"
                        class="hidden min-h-11 px-3.5 text-sm font-bold sm:inline-flex"
                    >
                        <Link :href="marketingPricing.url()">{{
                            navCopy.pricing
                        }}</Link>
                    </Button>
                    <Button
                        as-child
                        class="min-h-11 px-3.5 text-sm font-bold sm:px-4"
                        data-testid="docs-start-nav"
                    >
                        <Link :href="appHome.url()">
                            <span class="hidden sm:inline">{{
                                navCopy.start
                            }}</span>
                            <span class="sr-only sm:hidden">{{
                                navCopy.start
                            }}</span>
                            <IconArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                </div>
            </div>
        </header>

        <section class="border-b-2 border-foreground bg-secondary px-4 py-10 sm:px-8 sm:py-12">
            <div class="mx-auto max-w-7xl">
                <h1
                    class="font-display text-4xl leading-[0.98] tracking-[-0.04em] text-foreground sm:text-5xl"
                >
                    {{ copy.title }}
                </h1>
                <p
                    class="mt-4 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg"
                >
                    {{ copy.subtitle }}
                </p>
            </div>
        </section>

        <div
            class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-8 lg:grid-cols-[16rem_minmax(0,1fr)] lg:py-12"
        >
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <p
                    class="mb-3 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    {{ copy.onThisPage }}
                </p>
                <nav
                    class="flex flex-wrap gap-2 lg:flex-col lg:gap-1"
                    :aria-label="copy.navLabel"
                >
                    <button
                        v-for="section in copy.sections"
                        :key="section.id"
                        type="button"
                        class="flex items-center gap-2 rounded-lg border-2 px-3 py-2 text-left text-sm font-semibold transition-colors"
                        :class="
                            activeSection === section.id
                                ? 'border-foreground bg-candy-butter text-foreground shadow-2xs'
                                : 'border-transparent text-muted-foreground hover:border-foreground/30 hover:bg-card hover:text-foreground'
                        "
                        @click="scrollToSection(section.id)"
                    >
                        <component
                            :is="sectionIcons[section.id]"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="truncate">{{ section.label }}</span>
                    </button>
                </nav>
            </aside>

            <main class="space-y-10">
                <section
                    v-for="section in copy.sections"
                    :id="section.id"
                    :key="section.id"
                    class="scroll-mt-24 space-y-4"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl border-2 border-foreground shadow-2xs"
                            :class="section.tone"
                        >
                            <component
                                :is="sectionIcons[section.id]"
                                class="size-5 text-foreground"
                                aria-hidden="true"
                            />
                        </span>
                        <div>
                            <h2
                                class="font-display text-2xl tracking-[-0.03em] text-foreground sm:text-3xl"
                            >
                                {{ section.title }}
                            </h2>
                        </div>
                    </div>
                    <p class="max-w-3xl text-base leading-relaxed text-muted-foreground">
                        {{ section.intro }}
                    </p>

                    <div class="grid gap-4 md:grid-cols-2">
                        <article
                            v-for="cardItem in section.cards"
                            :key="cardItem.title"
                            class="rounded-xl border-2 border-foreground bg-card p-5 shadow-xs"
                        >
                            <h3 class="text-lg font-bold text-foreground">
                                {{ cardItem.title }}
                            </h3>
                            <p
                                class="mt-2 text-sm leading-relaxed text-muted-foreground"
                            >
                                {{ cardItem.body }}
                            </p>
                            <ul
                                v-if="cardItem.bullets?.length"
                                class="mt-3 space-y-2 text-sm text-foreground/85"
                            >
                                <li
                                    v-for="bullet in cardItem.bullets"
                                    :key="bullet"
                                    class="flex items-start gap-2"
                                >
                                    <IconCheck
                                        class="mt-0.5 size-4 shrink-0 text-primary-strong"
                                        aria-hidden="true"
                                    />
                                    <span>{{ bullet }}</span>
                                </li>
                            </ul>
                            <p
                                v-if="cardItem.note"
                                class="mt-3 rounded-lg border border-foreground/25 bg-secondary px-3 py-2 text-xs font-medium text-foreground"
                            >
                                {{ cardItem.note }}
                            </p>
                            <div
                                v-if="section.id === 'mcp-api'"
                                class="mt-4"
                            >
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="mcpSettings.url()">
                                        {{ copy.openMcpSettings }}
                                        <IconChevronRight class="size-4" />
                                    </Link>
                                </Button>
                            </div>
                        </article>
                    </div>
                </section>
            </main>
        </div>

        <footer class="border-t-2 border-foreground px-5 py-7 sm:px-8">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-4 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
            >
                <AitherBrandLink image-class="text-[1.4rem]" />
                <div class="flex flex-wrap gap-5">
                    <Link :href="marketingPricing.url()">{{
                        footerCopy.pricing
                    }}</Link>
                    <a href="/privacy">{{ footerCopy.privacy }}</a>
                    <a href="/terms">{{ footerCopy.terms }}</a>
                    <a href="/cookies">{{ footerCopy.cookies }}</a>
                </div>
            </div>
        </footer>
    </div>
</template>
