<?php

declare(strict_types=1);

return [
    'title' => 'ワークスペース',
    'select_title' => 'あなたのワークスペース',
    'select_description' => '続けるワークスペースを選択してください',
    'current' => '現在',
    'connections' => ':count 件の接続',
    'posts' => ':count 件の投稿',
    'create' => [
        'page_title' => 'ワークスペースを作成',
        'title' => 'ワークスペースを設定',
        'description' => 'ワークスペースに名前を付けてください。後から変更できます。',
        'name' => 'ワークスペース名',
        'name_placeholder' => '例: Acme Inc',
        'submit' => 'ワークスペースを作成',
        'success' => 'ワークスペースを作成しました。ソーシャルアカウントを接続して投稿を始めましょう。',
        'limit_reached' => 'Your plan includes up to :limit workspace(s). Upgrade to create another.',
        'website' => 'ウェブサイト',
        'website_placeholder' => 'https://yourbrand.com',
        'autofill' => 'ウェブサイトから自動入力',
        'autofill_missing_url' => 'まず URL を入力してください。',
        'autofill_success' => 'ブランド情報を読み込みました。',
        'autofill_error' => '自動入力できませんでした。手動でフィールドを入力できます。',
        'autofill_errors' => [
            'unreachable' => 'そのウェブサイトに接続できませんでした（:reason）。',
            'http_status' => 'ウェブサイトが予期しないステータスを返しました（:status）。',
            'invalid_scheme' => 'http と https の URL のみサポートされています。',
            'missing_host' => 'URL にホストがありません。',
            'unresolvable_host' => 'ホストを解決できませんでした（:host）。',
            'private_network' => 'プライベートネットワークを指す URL は許可されていません。',
        ],
        'logo_captured' => 'ウェブサイトからロゴを取得しました。',
        'brand_description' => 'ブランドの説明',
        'brand_description_placeholder' => 'あなたのブランドは何をしていますか？',
        'content_language' => 'コンテンツの言語',
        'content_language_description' => 'AI が生成するキャプションはこの言語で書かれます。',
        'brand_color' => 'ブランドカラー',
        'background_color' => '背景色',
        'text_color' => 'テキストの色',
    ],
    'cannot_delete_last' => '唯一のワークスペースは削除できません。アカウントを閉じるには、お支払い設定でサブスクリプションを解約してください。',
    'flash' => [
        'deleted' => 'ワークスペースを正常に削除しました。',
    ],
    'subscription_required' => 'ワークスペースを追加するにはサブスクリプションが必要です。',
    'limit_reached' => 'このプランにはワークスペースが1つ含まれます。追加するにはアップグレードしてください。',
    'upgrade_dialog' => [
        'title' => 'ワークスペースを追加するにはアップグレード',
        'description' => '現在のプランにはワークスペースが1つ含まれます。ブランドやクライアントごとに1つ、無制限のワークスペースを使える Workspaces にアップグレードしましょう。',
    ],
];
