<?php
/**
 * SMERT SMTP SETTINGS
 *
 * Keep this file private and NEVER commit real credentials to a public repo.
 * Use a Gmail App Password (not your normal Gmail password) when using Gmail.
 */
if (!defined('SMERT_MAIL_ENABLED')) define('SMERT_MAIL_ENABLED', true);
if (!defined('SMERT_SMTP_HOST')) define('SMERT_SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMERT_SMTP_PORT')) define('SMERT_SMTP_PORT', 587);
if (!defined('SMERT_SMTP_ENCRYPTION')) define('SMERT_SMTP_ENCRYPTION', 'tls'); // tls or ssl
if (!defined('SMERT_SMTP_USERNAME')) define('SMERT_SMTP_USERNAME', 'krhealimbaro24@gmail.com');
if (!defined('SMERT_SMTP_PASSWORD')) define('SMERT_SMTP_PASSWORD', 'mzutnaacqxahtjuk');
if (!defined('SMERT_MAIL_FROM_ADDRESS')) define('SMERT_MAIL_FROM_ADDRESS', 'krhealimbaro24@gmail.com');
if (!defined('SMERT_MAIL_FROM_NAME')) define('SMERT_MAIL_FROM_NAME', 'SMERT Emergency Alert');
