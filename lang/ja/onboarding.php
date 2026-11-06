<?php

declare(strict_types=1);

return [
    'title' => 'はじめに',
    'welcome' => 'ai.therへようこそ、:nameさん',
    'description' => '以下のステップでai.therの使い方を確認し、最初の投稿を公開しましょう。',
    'skip_step' => 'このステップをスキップ',
    'continue' => 'ai.therへ進む',
    'status' => [
        'complete' => '完了',
        'todo' => '未完了',
        'skipped' => 'スキップ済み',
    ],
    'mcp' => [
        'title' => 'AIアシスタントを接続',
        'description' => 'ai.therをMCPサーバーとして追加すると、アシスタントがSNS投稿の作成・管理を行えます。',
        'copied' => 'MCP URLをコピーしました。',
        'recommended' => 'Start here if you want to plan and schedule with your AI agent.',
    ],
    'social' => [
        'title' => 'SNSアカウントを接続',
        'description' => 'ai.therが投稿できるネットワークを少なくとも1つ選びます。',
        'connected_elsewhere' => '別のワークスペースでアカウントを接続済みなので、このステップは完了しています。',
        'restricted' => 'Only people who manage this workspace can connect a social account.',
    ],
    'first_post' => [
        'title' => '最初の投稿を作成',
        'description' => '接続したアシスタントでこのスタータープロンプトを試すか、ai.therで直接投稿を作成します。',
        'prompt_label' => 'サンプルプロンプト',
        'sample_prompt' => 'ブランドを紹介する親しみやすいSNS投稿を作成し、接続済みの各ネットワーク向けに最適化してください。',
        'copy_prompt' => 'プロンプトをコピー',
        'copied' => 'サンプルプロンプトをコピーしました。',
        'create_button' => '最初の投稿を作成',
        'or' => 'または',
        'restricted' => 'Your access lets you follow content, but not create posts.',
    ],
    'ready' => [
        'title' => '公開の準備ができました',
        'description' => '設定完了です。ai.therへ進み、コンテンツの計画を始めましょう。',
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
