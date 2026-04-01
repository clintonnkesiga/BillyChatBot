<?php

return [
    'command_reference' => [
        [
            'command' => 'deploy production',
            'description' => 'Open a short confirmation window before Billy runs the production deploy script.',
        ],
        [
            'command' => 'confirm deploy',
            'description' => 'Approve the pending production deploy from the same chat within five minutes.',
        ],
        [
            'command' => 'cancel deploy',
            'description' => 'Cancel a pending deploy request before it is executed.',
        ],
        [
            'command' => 'use owner/repo',
            'description' => 'Set the default repository so short references like #01 work in this chat.',
        ],
        [
            'command' => 'prs',
            'description' => 'List the most recently updated open pull requests in the current repository.',
        ],
        [
            'command' => 'check prs',
            'description' => 'Show open pull requests in the current repository.',
        ],
        [
            'command' => 'check prs main',
            'description' => 'Filter open pull requests by base branch, such as main or develop.',
        ],
        [
            'command' => 'check prs owner/repo',
            'description' => 'List open pull requests for a different repository without changing the default one.',
        ],
        [
            'command' => 'checks #01',
            'description' => 'Inspect status checks, mergeability, and CI contexts for a pull request.',
        ],
        [
            'command' => 'approve and merge #01',
            'description' => 'Approve and merge a clean pull request when checks and mergeability are good.',
        ],
        [
            'command' => 'assign #01 alice,bob',
            'description' => 'Request one or more GitHub reviewers on the pull request.',
        ],
        [
            'command' => 'label #01 release,urgent',
            'description' => 'Apply one or more labels to the pull request.',
        ],
        [
            'command' => 'check conflicts #01',
            'description' => 'See whether GitHub reports unresolved merge conflicts on the pull request.',
        ],
        [
            'command' => 'resolve conflicts #01',
            'description' => 'Ask GitHub to update the PR branch from its base branch when possible.',
        ],
        [
            'command' => 'open pr main from develop Promote develop to main',
            'description' => 'Create a release PR from one branch into another with an optional title.',
        ],
        [
            'command' => 'show #01',
            'description' => 'Display pull request details, changed files, and a short summary.',
        ],
        [
            'command' => 'show owner/repo#01',
            'description' => 'Inspect a pull request in another repository using a full reference.',
        ],
        [
            'command' => 'comment #01 Please add a regression test',
            'description' => 'Post an issue comment on the pull request thread.',
        ],
        [
            'command' => 'review #01 approve Looks good',
            'description' => 'Submit an approval or review comment directly from chat.',
        ],
        [
            'command' => 'review #01 request-changes Please cover the null case',
            'description' => 'Request changes and leave review feedback in one command.',
        ],
        [
            'command' => 'merge #01 squash',
            'description' => 'Merge a pull request using squash, merge, or rebase after checks pass.',
        ],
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
