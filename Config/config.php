<?php

declare(strict_types=1);

return [
    'name'        => 'Bulko SMTP',
    'description' => 'Adds the Bulko SMTP relay (smtp.bulko.io) as a mailer transport. Use the DSN scheme bulko+smtps (or bulko+smtp) in Configuration > Email Settings. Optional: receives signed Bulko webhooks and marks bounced, complaining and unsubscribed contacts as do-not-contact.',
    'version'     => '1.1.0',
    'author'      => 'Bulko (BuildTM LLC)',
    'routes'      => [
        'public' => [
            'mautic_bulko_webhook' => [
                'path'       => '/bulko/webhook',
                'controller' => 'MauticPlugin\\MauticBulkoBundle\\Controller\\WebhookController::receiveAction',
                'method'     => 'POST',
            ],
        ],
    ],
];
