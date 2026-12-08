<?php

declare(strict_types=1);

return [
    'title' => 'Оплата',

    'past_due_notice' => [
        'title' => 'Просроченный платёж',
        'description' => 'Обновите способ оплаты, чтобы сохранить подписку активной.',
        'cta' => 'Обновить оплату',
    ],

    'subscribe' => [
        'billed_monthly' => 'Ежемесячная оплата',
        'prices' => [
            'socials' => ['monthly' => '$19', 'yearly_per_month' => '$15.83', 'yearly' => '$190'],
            'workspaces' => ['monthly' => '$99', 'yearly_per_month' => '$82.50', 'yearly' => '$990'],
        ],
    ],

    'plans' => [
        'description' => 'Повышайте или понижайте план в любое время.',
        'monthly' => 'Ежемесячно',
        'yearly' => 'Ежегодно',
        'save_two_months' => '2 месяца бесплатно',
        'per_month' => '/месяц',
        'per_year' => '/год',
        'workspaces_one' => 'Один workspace',
        'workspaces_unlimited' => 'Неограниченное число workspace',
        'workspaces_tooltip' => 'Workspace — это один бренд или клиент, отделённый от остальных: свои соцсети, подписи, метки, аналитика, права участников и подключение MCP.',
        'current' => 'Текущий план',
        'switch_to_yearly' => 'Перейти на годовой',
        'switch_to_monthly' => 'Перейти на месячный',
        'select' => 'Выбрать :plan',
        'upgrade' => 'Перейти на :plan',
        'downgrade' => 'Понизить до :plan',
        'billed_yearly_total' => 'Оплата раз в год · :price (2 месяца бесплатно)',
        'socials_tagline' => 'Для авторов и небольших брендов.',
        'workspaces_tagline' => 'Для агентств и крупного бизнеса.',
        'everything_included' => 'Всё включено',
        'features' => [
            'networks_all' => 'Все соцсети включены',
            'networks_all_tooltip' => 'Публикуйте во всех из одного места.',
            'accounts_unlimited' => 'Неограниченное число аккаунтов',
            'accounts_unlimited_tooltip' => 'Подключайте сколько угодно аккаунтов, даже несколько из одной соцсети. Например, три Instagram.',
            'calendar' => 'Контент-календарь',
            'ideas' => 'Планирование контента',
            'ideas_tooltip' => 'Записывайте идеи, держите их в одном месте и превращайте лучшие в контент, когда захотите.',
            'calendar_tooltip' => 'Все запланированные и опубликованные посты в одном месте — по месяцам или неделям.',
            'ai' => 'ИИ-помощник для текстов',
            'ai_tooltip' => 'Пишите и переписывайте посты с ИИ, меняйте тон — на своём языке.',
            'mcp' => 'ai.ther прямо в Claude или ChatGPT',
            'mcp_tooltip' => 'Подключите Claude, ChatGPT или другой ИИ. Просите создавать и планировать посты, заполнять очередь, упорядочивать идеи и показывать рост.',
            'repurpose' => 'Автоматическая републикация видео',
            'repurpose_tooltip' => 'Опубликовали видео в Instagram? ai.ther автоматически републикует его в TikTok, YouTube, Facebook и других ваших соцсетях.',
            'analytics' => 'Расширенная аналитика',
            'analytics_tooltip' => 'Смотрите все соцсети вместе, например общее число подписчиков, или фильтруйте по сети и посту. Просмотры, охват, лайки, комментарии и другое — чтобы знать, что работает.',
            'team' => 'Неограниченная команда',
            'team_tooltip' => 'Приглашайте в команду сколько угодно людей без доплаты. Настройте, что может делать каждый, и утверждайте посты перед публикацией.',
        ],
    ],

    'current_plan' => [
        'statuses' => [
            'active' => 'Активен',
            'trial' => 'Пробный период',
            'cancelling' => 'Отменён',
            'past_due' => 'Просрочен',
        ],
        'change' => 'Сменить план',
        'subscribe' => 'Оформить подписку',
        'trial_until' => 'Пробный период до :date',
        'cancelled' => 'Отменён, действует до :date',
        'discount_until' => 'Скидка :discount до :date',
        'discount_forever' => 'Скидка :discount на каждый платёж',
        'discount_once' => 'Скидка :discount на следующий платёж',
    ],

    'subscription' => [
        'title' => 'Способы оплаты',
        'default' => 'Основная',
        'description' => 'Обновите карту или платёжные данные в Stripe.',
        'no_payment_method' => 'Способ оплаты пока не добавлен.',
        'expires_on' => 'Истекает :date',
        'manage_stripe' => 'Управлять в Stripe',
    ],

    'tabs' => [
        'plan' => 'План',
        'invoices' => 'Счета',
    ],

    'invoices' => [
        'columns' => [
            'date' => 'Дата',
            'amount' => 'Сумма',
            'status' => 'Статус',
        ],
        'empty_title' => 'Счетов пока нет',
        'empty_description' => 'Счета появятся здесь после первой оплаты.',
        'paid' => 'Оплачено',
        'download' => 'Скачать счёт',
    ],

    'flash' => [
        'plan_changed' => 'Вы перешли на тариф :plan.',
        'cannot_manage' => 'Управлять оплатой может только владелец аккаунта.',
        'too_many_workspaces' => 'У вас :count workspace. Этот план включает :limit — удалите лишние перед сменой.',
        'subscription_required' => 'Для использования функций ИИ требуется активная подписка.',
    ],

    'processing' => [
        'page_title' => 'Обработка...',
        'title' => 'Обрабатываем вашу подписку',
        'description' => 'Подождите, пока мы настраиваем ваш аккаунт. Это займёт всего мгновение.',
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
