<?php

declare(strict_types=1);

return [
    'title' => 'Оплата',

    'past_due_notice' => [
        'title' => 'Прострочений платіж',
        'description' => 'Оновіть спосіб оплати, щоб зберегти активну підписку.',
        'cta' => 'Оновити оплату',
    ],

    'subscribe' => [
        'billed_monthly' => 'Щомісячна оплата',
        'prices' => [
            'socials' => ['monthly' => '$19', 'yearly_per_month' => '$15.83', 'yearly' => '$190'],
            'workspaces' => ['monthly' => '$99', 'yearly_per_month' => '$82.50', 'yearly' => '$990'],
        ],
    ],

    'plans' => [
        'description' => 'Підвищуйте або знижуйте план будь-коли.',
        'monthly' => 'Щомісяця',
        'yearly' => 'Щороку',
        'save_two_months' => '2 місяці безкоштовно',
        'per_month' => '/місяць',
        'per_year' => '/рік',
        'workspaces_one' => 'Один workspace',
        'workspaces_unlimited' => 'Необмежена кількість workspace',
        'workspaces_tooltip' => 'Workspace — це один бренд або клієнт, відокремлений від інших: власні соцмережі, підписи, мітки, аналітика, права учасників і підключення MCP.',
        'current' => 'Поточний план',
        'switch_to_yearly' => 'Перейти на річний',
        'switch_to_monthly' => 'Перейти на місячний',
        'select' => 'Обрати :plan',
        'upgrade' => 'Перейти на :plan',
        'downgrade' => 'Понизити до :plan',
        'billed_yearly_total' => 'Оплата раз на рік · :price (2 місяці безкоштовно)',
        'socials_tagline' => 'Для авторів і невеликих брендів.',
        'workspaces_tagline' => 'Для агентств і великого бізнесу.',
        'everything_included' => 'Усе включено',
        'features' => [
            'networks_all' => 'Усі соцмережі включено',
            'networks_all_tooltip' => 'Публікуйте в усіх з одного місця.',
            'accounts_unlimited' => 'Необмежена кількість акаунтів',
            'accounts_unlimited_tooltip' => 'Підключайте скільки завгодно акаунтів, навіть кілька з однієї соцмережі. Наприклад, три Instagram.',
            'calendar' => 'Контент-календар',
            'ideas' => 'Планування контенту',
            'ideas_tooltip' => 'Записуйте ідеї, тримайте їх в одному місці й перетворюйте найкращі на контент, коли захочете.',
            'calendar_tooltip' => 'Усі заплановані й опубліковані дописи в одному місці — за місяцями чи тижнями.',
            'ai' => 'ШІ-помічник для текстів',
            'ai_tooltip' => 'Пишіть і переписуйте дописи з ШІ, змінюйте тон — своєю мовою.',
            'mcp' => 'ai.ther просто в Claude або ChatGPT',
            'mcp_tooltip' => 'Підключіть Claude, ChatGPT або інший ШІ. Просіть створювати й планувати дописи, заповнювати чергу, впорядковувати ідеї та показувати зростання.',
            'repurpose' => 'Автоматична повторна публікація відео',
            'repurpose_tooltip' => 'Опублікували відео в Instagram? ai.ther автоматично повторно опублікує його в TikTok, YouTube, Facebook та інших ваших соцмережах.',
            'analytics' => 'Розширена аналітика',
            'analytics_tooltip' => 'Дивіться всі соцмережі разом, наприклад загальну кількість підписників, або фільтруйте за мережею й дописом. Перегляди, охоплення, вподобання, коментарі та інше — щоб знати, що працює.',
            'team' => 'Необмежена команда',
            'team_tooltip' => 'Запрошуйте в команду скільки завгодно людей без доплати. Налаштуйте, що може робити кожен, і затверджуйте пости перед публікацією.',
        ],
    ],

    'current_plan' => [
        'statuses' => [
            'active' => 'Активний',
            'trial' => 'Пробний період',
            'cancelling' => 'Скасовано',
            'past_due' => 'Прострочено',
        ],
        'change' => 'Змінити план',
        'subscribe' => 'Оформити підписку',
        'trial_until' => 'Пробний період до :date',
        'cancelled' => 'Скасовано, діє до :date',
        'discount_until' => 'Знижка :discount до :date',
        'discount_forever' => 'Знижка :discount на кожен платіж',
        'discount_once' => 'Знижка :discount на наступний платіж',
    ],

    'subscription' => [
        'title' => 'Способи оплати',
        'default' => 'Основна',
        'description' => 'Оновіть картку або платіжні дані в Stripe.',
        'no_payment_method' => 'Спосіб оплати ще не додано.',
        'expires_on' => 'Діє до :date',
        'manage_stripe' => 'Керувати в Stripe',
    ],

    'tabs' => [
        'plan' => 'План',
        'invoices' => 'Рахунки',
    ],

    'invoices' => [
        'columns' => [
            'date' => 'Дата',
            'amount' => 'Сума',
            'status' => 'Статус',
        ],
        'empty_title' => 'Рахунків поки немає',
        'empty_description' => 'Рахунки з’являться тут після першої оплати.',
        'paid' => 'Оплачено',
        'download' => 'Завантажити рахунок',
    ],

    'flash' => [
        'plan_changed' => 'Ви перейшли на план :plan.',
        'cannot_manage' => 'Лише власник облікового запису може керувати оплатою.',
        'too_many_workspaces' => 'У вас :count workspace. Цей план включає :limit — видаліть зайві перед зміною.',
        'subscription_required' => 'Для використання AI-функцій потрібна активна підписка.',
    ],

    'processing' => [
        'page_title' => 'Обробка...',
        'title' => 'Обробка вашої підписки',
        'description' => 'Зачекайте, поки ми налаштуємо ваш обліковий запис. Це займе лише мить.',
    ],
    'refunds' => [
        'request_cta' => 'Request refund',
        'submitted_flash' => 'Refund request :protocol received. Check your email for confirmation.',
        'no_eligible_trial' => 'Your subscription is currently in a free trial, so no charge has been billed yet.',
        'no_eligible_zero_invoice' => 'Your latest invoice had no amount charged (covered by a 100% discount or trial), so there is no paid charge available to refund yet.',
        'no_eligible_default' => 'There are no paid charges currently available for a new refund request.',
        'mail' => [
            'confirmation_subject' => 'Refund request received (:protocol)',
            'confirmation_title' => 'We received your refund request',
            'confirmation_preview' => 'Your refund request :protocol has been recorded for review.',
            'confirmation_body' => 'Our billing team has recorded your refund request. Keep the protocol below for reference while we review your charge.',
            'confirmation_footer' => 'You will receive another email as soon as your request is updated. Refunding an invoice does not automatically cancel an active recurring subscription unless requested.',
            'updated_subject' => 'Refund request :protocol: :status',
            'updated_title' => 'Refund request :status',
            'updated_preview' => 'Your refund request :protocol status is now :status.',
            'updated_body' => 'Your refund request :protocol has been updated to :status.',
            'updated_footer' => 'If a refund was issued to your original card or Pix account, bank settlement timing depends on your financial institution.',
            'protocol_label' => 'Protocol',
            'status_label' => 'Status',
            'amount_label' => 'Amount',
            'refund_reference_label' => 'Stripe refund ID',
            'notes_label' => 'Review notes',
        ],
    ],
];
