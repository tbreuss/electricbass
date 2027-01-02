<?php

// https://www.cyon.ch/support/a/e-mail-konto-einrichten-imap-pop3-und-smtp-einstellungen

$encryption = $_ENV['MAILER_ENCRYPTION'] ?? '';
$scheme = ($encryption === 'ssl' || $encryption === 'smtps') ? 'smtps' : 'smtp';

return [
    'class' => \yii\symfonymailer\Mailer::class,
    'viewPath' => '@app/layouts/mail',
    'htmlLayout' => 'html',
    'textLayout' => 'text',
    'useFileTransport' => false,
    'transport' => [
        'scheme' => $scheme,
        'host' => ($_ENV['MAILER_HOST'] ?? ''),
        'username' => ($_ENV['MAILER_USERNAME'] ?? ''),
        'password' => ($_ENV['MAILER_PASSWORD'] ?? ''),
        'port' => (int)($_ENV['MAILER_PORT'] ?? 0),
    ],
];
