
<?php
/**
 * ============================================================
 * SMERT - EMAIL NOTIFICATIONS
 * ============================================================
 * File: api/email_notifications.php
 *
 * Purpose:
 *   - Send incident assignment emails to active responders.
 *   - Support both old and new email configuration constant names.
 *   - Provide safe, useful error reporting.
 *
 * Requirements:
 *   - config/email.php
 *   - Composer PHPMailer OR a manual PHPMailer installation.
 *   - PDO database connection.
 *
 * IMPORTANT:
 *   Never publish SMTP passwords or Gmail App Passwords.
 * ============================================================
 */

if (!defined('SMERT_EMAIL_NOTIFICATIONS_LOADED')) {
    define('SMERT_EMAIL_NOTIFICATIONS_LOADED', true);

    require_once __DIR__ . '/../config/email.php';

    /**
     * Return a configuration value from the first defined constant.
     */
    if (!function_exists('smertEmailConfigValue')) {
        function smertEmailConfigValue($constantNames, $default = null)
        {
            foreach ($constantNames as $constantName) {
                if (defined($constantName)) {
                    return constant($constantName);
                }
            }

            return $default;
        }
    }

    /**
     * Check whether email sending is enabled.
     */
    if (!function_exists('smertEmailIsEnabled')) {
        function smertEmailIsEnabled()
        {
            /*
             * Prefer SMERT_MAIL_ENABLED when defined.
             * Fall back to the older SMERT_EMAIL_ENABLED name.
             */
            if (defined('SMERT_MAIL_ENABLED')) {
                return SMERT_MAIL_ENABLED === true
                    || SMERT_MAIL_ENABLED === 1
                    || SMERT_MAIL_ENABLED === '1';
            }

            if (defined('SMERT_EMAIL_ENABLED')) {
                return SMERT_EMAIL_ENABLED === true
                    || SMERT_EMAIL_ENABLED === 1
                    || SMERT_EMAIL_ENABLED === '1';
            }

            return false;
        }
    }

    /**
     * Create a configured PHPMailer instance.
     *
     * Supports:
     *   Composer: vendor/autoload.php
     *   Manual:   PHPMailer/src/PHPMailer.php
     */
    if (!function_exists('smertMailerCreate')) {
        function smertMailerCreate()
        {
            if (!smertEmailIsEnabled()) {
                throw new RuntimeException(
                    'Email sending is disabled. Set SMERT_EMAIL_ENABLED or SMERT_MAIL_ENABLED to true in config/email.php.'
                );
            }

            /*
             * Load Composer autoloader if available.
             */
            $autoload = dirname(__DIR__) . '/vendor/autoload.php';

            if (is_file($autoload)) {
                require_once $autoload;
            }

            /*
             * If Composer did not load PHPMailer, try manual installation.
             */
            if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
                $manualPath = smertEmailConfigValue(
                    array('SMERT_PHPMAILER_SRC'),
                    dirname(__DIR__) . '/PHPMailer/src'
                );

                $manualPath = rtrim((string) $manualPath, '/\\');

                $exceptionFile = $manualPath . '/Exception.php';
                $mailerFile = $manualPath . '/PHPMailer.php';
                $smtpFile = $manualPath . '/SMTP.php';

                if (
                    is_file($exceptionFile)
                    && is_file($mailerFile)
                    && is_file($smtpFile)
                ) {
                    require_once $exceptionFile;
                    require_once $smtpFile;
                    require_once $mailerFile;
                }
            }

            if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
                throw new RuntimeException(
                    'PHPMailer was not found. Run composer require phpmailer/phpmailer in the SMERT project root, or configure SMERT_PHPMAILER_SRC for your manual installation.'
                );
            }

            $host = trim((string) smertEmailConfigValue(
                array('SMERT_SMTP_HOST'),
                ''
            ));

            $username = trim((string) smertEmailConfigValue(
                array('SMERT_SMTP_USERNAME'),
                ''
            ));

            $password = (string) smertEmailConfigValue(
                array('SMERT_SMTP_PASSWORD'),
                ''
            );

            $port = (int) smertEmailConfigValue(
                array('SMERT_SMTP_PORT'),
                587
            );

            /*
             * Support both configuration naming conventions.
             */
            $encryption = strtolower(trim((string) smertEmailConfigValue(
                array('SMERT_SMTP_ENCRYPTION', 'SMERT_SMTP_SECURE'),
                ($port === 465 ? 'ssl' : 'tls')
            )));

            $fromAddress = trim((string) smertEmailConfigValue(
                array('SMERT_MAIL_FROM_ADDRESS', 'SMERT_MAIL_FROM'),
                $username
            ));

            $fromName = trim((string) smertEmailConfigValue(
                array('SMERT_MAIL_FROM_NAME'),
                'SMERT Emergency Alerts'
            ));

            if ($host === '') {
                throw new RuntimeException(
                    'SMTP host is missing in config/email.php.'
                );
            }

            if ($username === '' || $password === '') {
                throw new RuntimeException(
                    'SMTP username or password is missing in config/email.php.'
                );
            }

            if (!filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException(
                    'The configured sender email address is invalid.'
                );
            }

            if ($port < 1 || $port > 65535) {
                throw new RuntimeException(
                    'The configured SMTP port is invalid.'
                );
            }

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->Port = $port;

            if ($encryption === 'ssl' || $encryption === 'smtps') {
                $mail->SMTPSecure =
                    \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif (
                $encryption === 'tls'
                || $encryption === 'starttls'
            ) {
                $mail->SMTPSecure =
                    \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === '' || $encryption === 'none') {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            } else {
                throw new RuntimeException(
                    'Unsupported SMTP encryption setting. Use ssl, tls, or none.'
                );
            }

            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);
            $mail->setFrom($fromAddress, $fromName);

            /*
             * Do not enable SMTPDebug on a public production site.
             */
            $mail->SMTPDebug = 0;

            return $mail;
        }
    }

    /**
     * Safely escape values for HTML email.
     */
    if (!function_exists('smertEmailEscape')) {
        function smertEmailEscape($value)
        {
            return htmlspecialchars(
                (string) $value,
                ENT_QUOTES,
                'UTF-8'
            );
        }
    }

    /**
     * Find an incident.
     *
     * Try the full query first. If facebook_post_url is absent in an older
     * database, retry without that optional column.
     */
    if (!function_exists('smertEmailFindIncident')) {
        function smertEmailFindIncident(PDO $pdo, $incidentId)
        {
            $queries = array(
                "SELECT id, title, description, location, category,
                        priority, status, source, facebook_post_url, created_at
                 FROM incidents
                 WHERE id = ?
                 LIMIT 1",

                "SELECT id, title, description, location, category,
                        priority, status, source, created_at
                 FROM incidents
                 WHERE id = ?
                 LIMIT 1"
            );

            $lastException = null;

            foreach ($queries as $index => $sql) {
                try {
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array((int) $incidentId));

                    $incident = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$incident) {
                        return null;
                    }

                    if (!array_key_exists('facebook_post_url', $incident)) {
                        $incident['facebook_post_url'] = '';
                    }

                    return $incident;
                } catch (PDOException $e) {
                    $lastException = $e;

                    /*
                     * Only try the alternate query after the first failure.
                     */
                    if ($index === 1) {
                        throw $lastException;
                    }
                }
            }

            if ($lastException !== null) {
                throw $lastException;
            }

            return null;
        }
    }

    /**
     * Send an assignment email to an active responder.
     *
     * @param PDO   $pdo         Active PDO connection.
     * @param int   $incidentId  Incident ID.
     * @param int   $responderId Responder's users.id.
     *
     * @return array Result suitable for API JSON responses.
     */
    if (!function_exists('smertSendAssignmentEmail')) {
        function smertSendAssignmentEmail(
            PDO $pdo,
            $incidentId,
            $responderId
        ) {
            try {
                $incidentId = (int) $incidentId;
                $responderId = (int) $responderId;

                if ($incidentId <= 0 || $responderId <= 0) {
                    return array(
                        'success' => false,
                        'stage' => 'validation',
                        'message' => 'A valid incident ID and responder ID are required.'
                    );
                }

                /*
                 * 1. Get incident information.
                 */
                $incident = smertEmailFindIncident(
                    $pdo,
                    $incidentId
                );

                if (!$incident) {
                    return array(
                        'success' => false,
                        'stage' => 'lookup',
                        'message' => 'Incident was not found.'
                    );
                }

                /*
                 * 2. Get an active responder account.
                 */
                $userStmt = $pdo->prepare(
                    "SELECT id, name, full_name, username, email, agency
                     FROM users
                     WHERE id = ?
                       AND LOWER(role) = 'responder'
                       AND LOWER(status) = 'active'
                     LIMIT 1"
                );

                $userStmt->execute(array($responderId));

                $responder = $userStmt->fetch(PDO::FETCH_ASSOC);

                if (!$responder) {
                    return array(
                        'success' => false,
                        'stage' => 'lookup',
                        'message' => 'Active responder account was not found.'
                    );
                }

                /*
                 * 3. Validate responder email.
                 */
                $to = trim((string) ($responder['email'] ?? ''));

                if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                    return array(
                        'success' => false,
                        'stage' => 'recipient',
                        'message' => 'The responder has no valid email address. Update users.email first.'
                    );
                }

                /*
                 * 4. Prepare email content.
                 */
                $displayName = trim((string) (
                    $responder['full_name']
                    ?? $responder['name']
                    ?? $responder['username']
                    ?? 'Responder'
                ));

                if ($displayName === '') {
                    $displayName = 'Responder';
                }

                $title = trim((string) (
                    $incident['title'] ?? 'Emergency incident'
                ));

                if ($title === '') {
                    $title = 'Emergency incident';
                }

                $priority = strtoupper((string) (
                    $incident['priority'] ?? 'MEDIUM'
                ));

                $location = trim((string) (
                    $incident['location'] ?? 'Not specified'
                ));

                $category = trim((string) (
                    $incident['category'] ?? 'Not specified'
                ));

                $status = trim((string) (
                    $incident['status'] ?? 'assigned'
                ));

                $description = trim((string) (
                    $incident['description']
                    ?? 'No additional description provided.'
                ));

                $postUrl = trim((string) (
                    $incident['facebook_post_url'] ?? ''
                ));

                $subject = '[SMERT] Incident #'
                    . $incidentId
                    . ' assigned to you - '
                    . $title;

                /*
                 * 5. Create SMTP mailer.
                 */
                $mail = smertMailerCreate();

                $mail->addAddress($to, $displayName);
                $mail->Subject = $subject;

                /*
                 * Include the Facebook source only when it is a valid URL.
                 */
                $postHtml = '';

                if (
                    $postUrl !== ''
                    && filter_var($postUrl, FILTER_VALIDATE_URL)
                ) {
                    $postHtml =
                        '<p><strong>Facebook source:</strong> '
                        . '<a href="' . smertEmailEscape($postUrl) . '">'
                        . 'Open original post</a></p>';
                }

                /*
                 * 6. Build HTML email.
                 */
                $mail->Body =
                    '<div style="font-family:Arial,sans-serif;'
                    . 'max-width:650px;margin:auto;color:#1f2937;">'

                    . '<h2 style="color:#b91c1c;">'
                    . 'SMERT Emergency Assignment'
                    . '</h2>'

                    . '<p>Hello '
                    . smertEmailEscape($displayName)
                    . ',</p>'

                    . '<p>A new emergency incident has been assigned '
                    . 'to your responder account. Please sign in to SMERT '
                    . 'and follow your agency procedures.</p>'

                    . '<table cellpadding="8" cellspacing="0" '
                    . 'style="border-collapse:collapse;width:100%;'
                    . 'border:1px solid #ddd;">'

                    . '<tr><td style="background:#f3f4f6;">'
                    . '<strong>Incident ID</strong></td><td>#'
                    . $incidentId . '</td></tr>'

                    . '<tr><td style="background:#f3f4f6;">'
                    . '<strong>Title</strong></td><td>'
                    . smertEmailEscape($title)
                    . '</td></tr>'

                    . '<tr><td style="background:#f3f4f6;">'
                    . '<strong>Priority</strong></td><td>'
                    . smertEmailEscape($priority)
                    . '</td></tr>'

                    . '<tr><td style="background:#f3f4f6;">'
                    . '<strong>Category</strong></td><td>'
                    . smertEmailEscape($category)
                    . '</td></tr>'

                    . '<tr><td style="background:#f3f4f6;">'
                    . '<strong>Location</strong></td><td>'
                    . smertEmailEscape($location)
                    . '</td></tr>'

                    . '<tr><td style="background:#f3f4f6;">'
                    . '<strong>Status</strong></td><td>'
                    . smertEmailEscape($status)
                    . '</td></tr>'

                    . '<tr><td style="background:#f3f4f6;">'
                    . '<strong>Description</strong></td><td>'
                    . nl2br(smertEmailEscape($description))
                    . '</td></tr>'

                    . '</table>'

                    . $postHtml

                    . '<p style="margin-top:24px;">'
                    . 'This is an automated notification from SMERT. '
                    . 'Do not reply to this message.'
                    . '</p>'

                    . '</div>';

                /*
                 * 7. Build plain-text fallback.
                 */
                $mail->AltBody =
                    "SMERT Emergency Assignment\n\n"
                    . "Hello " . $displayName . ",\n\n"
                    . "A new emergency incident has been assigned to you.\n\n"
                    . "Incident ID: #" . $incidentId . "\n"
                    . "Title: " . $title . "\n"
                    . "Priority: " . $priority . "\n"
                    . "Category: " . $category . "\n"
                    . "Location: " . $location . "\n"
                    . "Status: " . $status . "\n"
                    . "Description: " . $description . "\n"
                    . (
                        $postUrl !== ''
                        && filter_var($postUrl, FILTER_VALIDATE_URL)
                        ? "Facebook post: " . $postUrl . "\n"
                        : ''
                    )
                    . "\nThis is an automated SMERT notification.\n";

                /*
                 * 8. Send the email.
                 */
                $mail->send();

                return array(
                    'success' => true,
                    'stage' => 'smtp_accepted',
                    'message' => 'SMTP accepted the assignment email. Check the recipient inbox and spam folder.',
                    'recipient' => $to,
                    'incident_id' => $incidentId,
                    'responder_id' => $responderId
                );

            } catch (Throwable $e) {
                /*
                 * Keep the detailed exception in the server log.
                 * Avoid exposing SMTP credentials in API responses.
                 */
                error_log(
                    'SMERT assignment email error: '
                    . $e->getMessage()
                );

                return array(
                    'success' => false,
                    'stage' => 'send',
                    'message' => 'Email could not be sent. Check the server PHP error log and SMTP settings.',
                    'detail' => $e->getMessage()
                );
            }
        }
    }
}