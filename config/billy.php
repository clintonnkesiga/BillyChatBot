<?php

return [
    'command_reference' => [
        'deploy production',
        'confirm deploy',
        'cancel deploy',
        'use owner/repo',
        'prs',
        'check prs',
        'check prs main',
        'check prs owner/repo',
        'checks #01',
        'approve and merge #01',
        'assign #01 alice,bob',
        'label #01 release,urgent',
        'check conflicts #01',
        'resolve conflicts #01',
        'open pr main from develop Promote develop to main',
        'show #01',
        'show owner/repo#01',
        'comment #01 Please add a regression test',
        'review #01 approve Looks good',
        'review #01 request-changes Please cover the null case',
        'merge #01 squash',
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
