<?php
// SMTP Mail Configuration Settings

function get_mail_env_value(string $key, $default = null)
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $default;
    }

    return $value;
}

define('SMTP_HOST', get_mail_env_value('SMTP_HOST', ''));          // e.g. 'smtp.mailtrap.io' or 'smtp.gmail.com'
define('SMTP_PORT', (int) get_mail_env_value('SMTP_PORT', 2525));  // e.g. 2525, 587 or 465
define('SMTP_USER', get_mail_env_value('SMTP_USER', ''));          // SMTP username
define('SMTP_PASS', get_mail_env_value('SMTP_PASS', ''));          // SMTP password
define('SMTP_SECURE', get_mail_env_value('SMTP_SECURE', ''));      // Encryption: '', 'tls', or 'ssl'

define('MAIL_FROM', get_mail_env_value('MAIL_FROM', 'no-reply@criclearn.com'));
define('MAIL_FROM_NAME', get_mail_env_value('MAIL_FROM_NAME', 'CricLearn Support'));

// PROD_MODE toggle:
// - If false: developer debug outputs and helpful validation errors are shown (e.g. "No account found with this email").
// - If true: Generic messages are shown to prevent information exposure.
define('PROD_MODE', false);
