<?php

return [
    'command_reference' => [
        'deploy production',
        'use owner/repo',
        'prs',
        'check prs',
        'check prs main',
        'check prs owner/repo',
        'check conflicts #42',
        'resolve conflicts #42',
        'open pr main from develop Promote develop to main',
        'show #42',
        'show owner/repo#42',
        'comment #42 Please add a regression test',
        'review #42 approve Looks good',
        'review #42 request-changes Please cover the null case',
        'merge #42 squash',
    ],
    'deploy' => [
        'script' => env('BILLY_DEPLOY_SCRIPT', base_path('scripts/deploy-production.sh')),
        'timeout' => (int) env('BILLY_DEPLOY_TIMEOUT', 600),
        'allowed_chats' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('BILLY_DEPLOY_ALLOWED_CHATS', ''))
        ))),
    ],
];
