<?php

declare(strict_types=1);

return [
    'title' => 'Початок роботи',
    'welcome' => 'Ласкаво просимо до ai.ther, :name',
    'description' => 'Виконайте кроки нижче, щоб зрозуміти, як працює ai.ther, і опублікувати свій перший пост.',
    'skip_step' => 'Пропустити цей крок',
    'continue' => 'Продовжити до ai.ther',
    'status' => [
        'complete' => 'Готово',
        'todo' => 'До виконання',
        'skipped' => 'Пропущено',
    ],
    'mcp' => [
        'title' => 'Підключіть свого AI-асистента',
        'description' => 'Додайте ai.ther як MCP-сервер, щоб асистент міг створювати й керувати соцмережевими постами за вас.',
        'copied' => 'MCP URL скопійовано.',
        'recommended' => 'Start here if you want to plan and schedule with your AI agent.',
    ],
    'social' => [
        'title' => 'Підключіть соціальний акаунт',
        'description' => 'Оберіть принаймні одну мережу, у якій ai.ther зможе публікувати ваш контент.',
        'connected_elsewhere' => 'Ви вже підключили акаунт в іншому робочому просторі, тож цей крок виконано.',
        'restricted' => 'Only people who manage this workspace can connect a social account.',
    ],
    'first_post' => [
        'title' => 'Створіть свій перший пост',
        'description' => 'Спробуйте цей стартовий промпт із підключеним асистентом або створіть пост безпосередньо в ai.ther.',
        'prompt_label' => 'Приклад промпту',
        'sample_prompt' => 'Створи дружній пост, що представляє мій бренд, і адаптуй його для кожної підключеної мережі.',
        'copy_prompt' => 'Скопіювати промпт',
        'copied' => 'Приклад промпту скопійовано.',
        'create_button' => 'Створити перший пост',
        'or' => 'або',
        'restricted' => 'Your access lets you follow content, but not create posts.',
    ],
    'ready' => [
        'title' => 'Ви готові публікувати',
        'description' => 'Усе налаштовано. Продовжуйте в ai.ther і починайте планувати контент.',
        'action' => 'Open my calendar',
    ],
    'welcome_emphasis' => 'your first post.',
    'messenger_alt' => 'The ai.ther angel carrying a social post',
    'progress' => ':completed of :total steps ready',
    'progress_label' => 'Setup progress',
    'steps_label' => 'Setup steps',
    'journey_label' => 'Your first delivery route',
    'saved_progress' => 'Progress saved automatically',
    'step_counter' => 'Step :current of :total',
];
