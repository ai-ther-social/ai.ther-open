import { getActiveLanguage } from 'laravel-vue-i18n';

import type { BillingInterval } from '@/types/app/plan';

export interface PlanPriceFields {
    monthly_price_cents: number;
    annual_price_cents: number | null;
    annual_discount_percent?: number;
    annual_available?: boolean;
}

export const formatBrlFromCents = (
    cents: number,
    locale?: string,
): string => {
    const resolvedLocale = (locale ?? getActiveLanguage() ?? 'pt-BR').replace(
        '_',
        '-',
    );

    return new Intl.NumberFormat(resolvedLocale, {
        style: 'currency',
        currency: 'BRL',
        minimumFractionDigits: cents % 100 === 0 ? 0 : 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
};

export const monthlyEquivalentCents = (
    plan: PlanPriceFields,
    interval: BillingInterval,
): number =>
    interval === 'yearly' &&
    plan.annual_available !== false &&
    plan.annual_price_cents !== null &&
    plan.annual_price_cents > 0
        ? Math.round(plan.annual_price_cents / 12)
        : plan.monthly_price_cents;

export const annualSavingsCents = (plan: PlanPriceFields): number => {
    if (
        plan.annual_price_cents === null ||
        plan.annual_price_cents <= 0 ||
        plan.monthly_price_cents <= 0
    ) {
        return 0;
    }

    return Math.max(0, plan.monthly_price_cents * 12 - plan.annual_price_cents);
};

export const annualDiscountPercent = (plan: PlanPriceFields): number => {
    if (
        typeof plan.annual_discount_percent === 'number' &&
        plan.annual_discount_percent > 0
    ) {
        return Math.round(plan.annual_discount_percent);
    }

    if (
        plan.monthly_price_cents <= 0 ||
        plan.annual_price_cents === null ||
        plan.annual_price_cents <= 0
    ) {
        return 0;
    }

    const fullYear = plan.monthly_price_cents * 12;

    return Math.max(
        0,
        Math.round(((fullYear - plan.annual_price_cents) / fullYear) * 100),
    );
};

export const annualMonthsFree = (plan: PlanPriceFields): number => {
    const discountPercent = annualDiscountPercent(plan);

    if (discountPercent > 0) {
        return Math.max(1, Math.round((discountPercent / 100) * 12));
    }

    if (
        plan.monthly_price_cents > 0 &&
        plan.annual_price_cents !== null &&
        plan.annual_price_cents > 0
    ) {
        return Math.max(
            0,
            Math.round(
                (plan.monthly_price_cents * 12 - plan.annual_price_cents) /
                    plan.monthly_price_cents,
            ),
        );
    }

    return 0;
};

export const maxAnnualSavingsCents = (plans: PlanPriceFields[]): number =>
    plans.reduce(
        (max, plan) =>
            plan.annual_available !== false
                ? Math.max(max, annualSavingsCents(plan))
                : max,
        0,
    );

export const maxAnnualMonthsFree = (plans: PlanPriceFields[]): number =>
    plans.reduce(
        (max, plan) =>
            plan.annual_available !== false
                ? Math.max(max, annualMonthsFree(plan))
                : max,
        0,
    );

export const maxAnnualDiscountPercent = (plans: PlanPriceFields[]): number =>
    plans.reduce(
        (max, plan) =>
            plan.annual_available !== false
                ? Math.max(max, annualDiscountPercent(plan))
                : max,
        0,
    );
