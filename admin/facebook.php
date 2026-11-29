
<?php
/**
 * SMERT - Facebook Integration
 *
 * File:
 * /admin/facebook.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| LOAD FILES
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/facebook.php';
require_once __DIR__ . '/../api/facebook.php';


/*
|--------------------------------------------------------------------------
| ADMIN ACCESS
|--------------------------------------------------------------------------
|
| Your existing SMERT system uses role-based authentication.
| We check the session directly here to avoid depending on
| a specific helper function name.
|
*/

if (
    !isset($_SESSION['user_id']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| PAGE SETTINGS
|--------------------------------------------------------------------------
*/

$pageTitle = 'Facebook Integration - SMERT';


/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
|
| Avoid declaring e() because your existing auth.php already
| contains helper functions and you previously encountered
| "Cannot redeclare e()" errors.
|
*/

if (!function_exists('facebookPageEscape')) {

    function facebookPageEscape($value)
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}


/*
|--------------------------------------------------------------------------
| VARIABLES
|--------------------------------------------------------------------------
*/

$pageInfo = null;

$pageError = '';

$pageSuccess = '';

$posts = [];

$importedCount = 0;

$skippedCount = 0;

$connectionStatus = false;


/*
|--------------------------------------------------------------------------
| CHECK FACEBOOK PAGE
|--------------------------------------------------------------------------
*/

$pageResult = facebookGetPage();


if (
    isset($pageResult['success']) &&
    $pageResult['success'] === true
) {

    $connectionStatus = true;

    $pageInfo =
        $pageResult['data']
        ?? null;

} else {

    $pageError =
        $pageResult['error']
        ?? 'Unable to connect to Facebook.';
}


/*
|--------------------------------------------------------------------------
| HANDLE ACTION
|--------------------------------------------------------------------------
*/

$action =
    $_GET['action']
    ?? '';


/*
|--------------------------------------------------------------------------
| TEST CONNECTION
|--------------------------------------------------------------------------
*/

if ($action === 'test') {

    $pageResult =
        facebookGetPage();


    if (
        isset($pageResult['success']) &&
        $pageResult['success'] === true
    ) {

        $connectionStatus = true;

        $pageInfo =
            $pageResult['data']
            ?? null;

        $pageSuccess =
            'Facebook connection is working successfully.';

    } else {

        $connectionStatus = false;

        $pageError =
            $pageResult['error']
            ?? 'Facebook connection failed.';

    }
}


/*
|--------------------------------------------------------------------------
| FETCH FACEBOOK POSTS
|--------------------------------------------------------------------------
*/

if ($action === 'fetch') {

    $postResult =
        facebookGetPosts(25);


    if (
        isset($postResult['success']) &&
        $postResult['success'] === true
    ) {

        $posts =
            $postResult['data']['data']
            ?? [];


        $pageSuccess =
            count($posts)
            . ' Facebook post(s) retrieved successfully.';

    } else {

        $pageError =
            $postResult['error']
            ?? 'Unable to retrieve Facebook posts.';

    }
}


/*
|--------------------------------------------------------------------------
| IMPORT FACEBOOK POSTS
|--------------------------------------------------------------------------
*/

if ($action === 'import') {

    $postResult =
        facebookGetPosts(25);


    if (
        isset($postResult['success']) &&
        $postResult['success'] === true
    ) {

        $posts =
            $postResult['data']['data']
            ?? [];


        foreach ($posts as $post) {

            $facebookPostId =
                trim(
                    $post['id']
                    ?? ''
                );


            if ($facebookPostId === '') {
                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | CHECK DUPLICATE
            |--------------------------------------------------------------------------
            */

            $check =
                $conn->prepare(
                    "SELECT id
                     FROM incidents
                     WHERE facebook_post_id = ?
                     LIMIT 1"
                );


            if (!$check) {
                continue;
            }


            $check->bind_param(
                's',
                $facebookPostId
            );


            $check->execute();


            $existing =
                $check
                    ->get_result()
                    ->fetch_assoc();


            $check->close();


            if ($existing) {

                $skippedCount++;

                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | MESSAGE
            |--------------------------------------------------------------------------
            */

            $message =
                trim(
                    $post['message']
                    ?? ''
                );


            /*
            |--------------------------------------------------------------------------
            | TITLE
            |--------------------------------------------------------------------------
            */

            if ($message !== '') {

                $cleanTitle =
                    preg_replace(
                        '/\s+/',
                        ' ',
                        $message
                    );


                $title =
                    mb_substr(
                        $cleanTitle,
                        0,
                        100
                    );

            } else {

                $title =
                    'Facebook Emergency Report';

            }


            /*
            |--------------------------------------------------------------------------
            | DESCRIPTION
            |--------------------------------------------------------------------------
            */

            $description =
                $message !== ''
                    ? $message
                    : 'Facebook post imported into SMERT.';


            /*
            |--------------------------------------------------------------------------
            | LOCATION
            |--------------------------------------------------------------------------
            */

            $location =
                'Facebook';


            /*
            |--------------------------------------------------------------------------
            | PRIORITY
            |--------------------------------------------------------------------------
            */

            $priority =
                'medium';


            /*
            |--------------------------------------------------------------------------
            | STATUS
            |--------------------------------------------------------------------------
            */

            $status =
                'pending';


            /*
            |--------------------------------------------------------------------------
            | FACEBOOK URL
            |--------------------------------------------------------------------------
            */

            $facebookUrl =
                $post['permalink_url']
                ?? '';


            /*
            |--------------------------------------------------------------------------
            | CREATED DATE
            |--------------------------------------------------------------------------
            */

            $createdAt =
                date(
                    'Y-m-d H:i:s'
                );


            if (
                !empty(
                    $post['created_time']
                    ?? ''
                )
            ) {

                $timestamp =
                    strtotime(
                        $post['created_time']
                    );


                if ($timestamp !== false) {

                    $createdAt =
                        date(
                            'Y-m-d H:i:s',
                            $timestamp
                        );

                }
            }


            /*
            |--------------------------------------------------------------------------
            | INSERT INCIDENT
            |--------------------------------------------------------------------------
            */

            $stmt =
                $conn->prepare(
                    "INSERT INTO incidents
                    (
                        title,
                        description,
                        location,
                        priority,
                        status,
                        facebook_post_id,
                        facebook_post_url,
                        source,
                        created_at
                    )
                    VALUES
                    (?, ?, ?, ?, ?, ?, ?, 'facebook', ?)"
                );


            if (!$stmt) {
                continue;
            }


            $stmt->bind_param(
                'ssssssss',
                $title,
                $description,
                $location,
                $priority,
                $status,
                $facebookPostId,
                $facebookUrl,
                $createdAt
            );


            if ($stmt->execute()) {

                $importedCount++;

            }


            $stmt->close();
        }


        $pageSuccess =
            $importedCount
            . ' Facebook post(s) imported as incidents. '
            . $skippedCount
            . ' duplicate post(s) skipped.';


        /*
        |--------------------------------------------------------------------------
        | REFRESH POSTS
        |--------------------------------------------------------------------------
        */

        $posts =
            $postResult['data']['data']
            ?? [];

    } else {

        $pageError =
            $postResult['error']
            ?? 'Unable to retrieve Facebook posts.';

    }
}


/*
|--------------------------------------------------------------------------
| INCLUDE HEADER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../includes/header.php';

?>

<style>

.facebook-page {
    padding: 30px;
    max-width: 1400px;
    margin: 0 auto;
}

.facebook-header {
    margin-bottom: 25px;
}

.facebook-header h1 {
    margin: 0;
    font-size: 32px;
    font-weight: 700;
}

.facebook-header p {
    margin-top: 8px;
    color: #6b7280;
}


/* STATUS */

.facebook-status-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;

    padding: 25px;

    background: #ffffff;

    border: 1px solid #e5e7eb;

    border-radius: 14px;

    margin-bottom: 25px;
}

.facebook-status-left {
    display: flex;
    align-items: center;
    gap: 18px;
}

.facebook-icon {
    width: 55px;
    height: 55px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 50%;

    background: #1877f2;

    color: #ffffff;

    font-size: 30px;

    font-weight: 700;
}

.facebook-status-title {
    font-size: 18px;
    font-weight: 700;
}

.facebook-status-text {
    margin-top: 4px;
    color: #6b7280;
}

.status-connected {
    color: #16a34a;
    font-weight: 700;
}

.status-disconnected {
    color: #dc2626;
    font-weight: 700;
}


/* BUTTONS */

.facebook-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.fb-button {
    display: inline-flex;

    align-items: center;
    justify-content: center;

    padding: 11px 18px;

    border-radius: 8px;

    text-decoration: none;

    font-weight: 600;

    border: none;

    cursor: pointer;
}

.fb-button-primary {
    background: #1877f2;
    color: white;
}

.fb-button-primary:hover {
    background: #0d65d9;
    color: white;
}

.fb-button-secondary {
    background: #f3f4f6;
    color: #111827;
}

.fb-button-secondary:hover {
    background: #e5e7eb;
    color: #111827;
}


/* ALERTS */

.fb-alert {
    padding: 15px 18px;

    border-radius: 10px;

    margin-bottom: 20px;

    font-weight: 500;
}

.fb-alert-success {
    background: #dcfce7;
    color: #166534;

    border: 1px solid #bbf7d0;
}

.fb-alert-error {
    background: #fee2e2;
    color: #991b1b;

    border: 1px solid #fecaca;
}


/* PAGE INFO */

.facebook-grid {
    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(300px, 1fr));

    gap: 20px;

    margin-bottom: 25px;
}

.facebook-card {
    background: #ffffff;

    border: 1px solid #e5e7eb;

    border-radius: 14px;

    padding: 25px;
}

.facebook-card h2 {
    margin-top: 0;

    font-size: 19px;
}

.info-row {
    display: flex;

    justify-content: space-between;

    gap: 20px;

    padding: 12px 0;

    border-bottom: 1px solid #f1f5f9;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    color: #6b7280;
}

.info-value {
    font-weight: 600;

    text-align: right;

    word-break: break-word;
}


/* POSTS */

.facebook-posts {
    margin-top: 25px;
}

.facebook-post {
    padding: 20px;

    border: 1px solid #e5e7eb;

    border-radius: 12px;

    background: #ffffff;

    margin-bottom: 15px;
}

.facebook-post-header {
    display: flex;

    justify-content: space-between;

    gap: 15px;

    margin-bottom: 12px;
}

.facebook-post-date {
    color: #6b7280;

    font-size: 13px;
}

.facebook-post-id {
    color: #6b7280;

    font-size: 12px;
}

.facebook-post-message {
    white-space: pre-wrap;

    line-height: 1.6;

    color: #1f2937;

    margin-bottom: 15px;
}

.facebook-post-empty {
    color: #6b7280;

    padding: 20px 0;
}


/* RESPONSIVE */

@media (max-width: 768px) {

    .facebook-page {
        padding: 20px 15px;
    }

    .facebook-status-card {
        align-items: flex-start;

        flex-direction: column;
    }

    .facebook-header h1 {
        font-size: 26px;
    }

}

</style>


<main class="facebook-page">

    <!-- =========================================================
         PAGE HEADER
    ========================================================== -->

    <section class="facebook-header">

        <h1>
            Facebook Integration
        </h1>

        <p>
            Connect and monitor your Facebook Page through SMERT.
        </p>

    </section>


    <!-- =========================================================
         ALERTS
    ========================================================== -->

    <?php if ($pageSuccess !== ''): ?>

        <div class="fb-alert fb-alert-success">

            ✓
            <?= facebookPageEscape($pageSuccess) ?>

        </div>

    <?php endif; ?>


    <?php if ($pageError !== ''): ?>

        <div class="fb-alert fb-alert-error">

            ✕
            <?= facebookPageEscape($pageError) ?>

        </div>

    <?php endif; ?>


    <!-- =========================================================
         CONNECTION STATUS
    ========================================================== -->

    <section class="facebook-status-card">

        <div class="facebook-status-left">

            <div class="facebook-icon">
                f
            </div>


            <div>

                <div class="facebook-status-title">
                    Facebook Page Connection
                </div>


                <?php if ($connectionStatus): ?>

                    <div class="facebook-status-text">

                        <span class="status-connected">
                            ● Connected
                        </span>

                        <?php if ($pageInfo): ?>

                            —
                            <?= facebookPageEscape(
                                $pageInfo['name']
                                ?? 'Facebook Page'
                            ) ?>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="facebook-status-text">

                        <span class="status-disconnected">
                            ● Not Connected
                        </span>

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <div class="facebook-actions">

            <a
                href="facebook.php?action=test"
                class="fb-button fb-button-secondary"
            >
                Test Connection
            </a>


            <?php if ($connectionStatus): ?>

                <a
                    href="facebook.php?action=fetch"
                    class="fb-button fb-button-primary"
                >
                    Fetch Posts
                </a>


                <a
                    href="facebook.php?action=import"
                    class="fb-button fb-button-primary"
                    onclick="
                        return confirm(
                            'Import recent Facebook posts into SMERT incidents?'
                        );
                    "
                >
                    Import as Incidents
                </a>

            <?php endif; ?>

        </div>

    </section>


    <!-- =========================================================
         FACEBOOK PAGE INFORMATION
    ========================================================== -->

    <section class="facebook-grid">

        <div class="facebook-card">

            <h2>
                Facebook Page
            </h2>


            <?php if ($pageInfo): ?>

                <div class="info-row">

                    <span class="info-label">
                        Page Name
                    </span>

                    <span class="info-value">

                        <?= facebookPageEscape(
                            $pageInfo['name']
                            ?? 'Unknown'
                        ) ?>

                    </span>

                </div>


                <div class="info-row">

                    <span class="info-label">
                        Page ID
                    </span>

                    <span class="info-value">

                        <?= facebookPageEscape(
                            $pageInfo['id']
                            ?? FB_PAGE_ID
                        ) ?>

                    </span>

                </div>


                <div class="info-row">

                    <span class="info-label">
                        API Version
                    </span>

                    <span class="info-value">

                        <?= facebookPageEscape(
                            FB_GRAPH_VERSION
                        ) ?>

                    </span>

                </div>


                <?php if (!empty($pageInfo['link'])): ?>

                    <div
                        style="
                            margin-top: 15px;
                        "
                    >

                        <a
                            href="<?= facebookPageEscape(
                                $pageInfo['link']
                            ) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="fb-button fb-button-secondary"
                        >
                            Open Facebook Page
                        </a>

                    </div>

                <?php endif; ?>

            <?php else: ?>

                <p class="facebook-post-empty">
                    Facebook Page information is not available.
                </p>

            <?php endif; ?>

        </div>


        <!-- =====================================================
             SMERT INFORMATION
        ====================================================== -->

        <div class="facebook-card">

            <h2>
                SMERT Integration
            </h2>


            <div class="info-row">

                <span class="info-label">
                    System
                </span>

                <span class="info-value">
                    SMERT
                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Source
                </span>

                <span class="info-value">
                    Facebook
                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Default Status
                </span>

                <span class="info-value">
                    Pending
                </span>

            </div>


            <div class="info-row">

                <span class="info-label">
                    Default Priority
                </span>

                <span class="info-value">
                    Medium
                </span>

            </div>


            <div
                style="
                    margin-top: 18px;
                    color: #6b7280;
                    line-height: 1.6;
                "
            >
                Facebook posts imported into SMERT are marked
                as <strong>Facebook</strong> incidents so administrators
                can review and verify them before assigning responders.
            </div>

        </div>

    </section>


    <!-- =========================================================
         FACEBOOK POSTS
    ========================================================== -->

    <?php if (!empty($posts)): ?>

        <section class="facebook-card facebook-posts">

            <div
                style="
                    display:flex;
                    justify-content:space-between;
                    align-items:center;
                    gap:15px;
                    margin-bottom:20px;
                "
            >

                <div>

                    <h2 style="margin-bottom:5px;">
                        Recent Facebook Posts
                    </h2>

                    <div
                        style="
                            color:#6b7280;
                            font-size:14px;
                        "
                    >
                        <?= count($posts) ?>
                        post(s) retrieved
                    </div>

                </div>


                <a
                    href="facebook.php?action=import"
                    class="fb-button fb-button-primary"
                    onclick="
                        return confirm(
                            'Import these Facebook posts into SMERT?'
                        );
                    "
                >
                    Import Posts
                </a>

            </div>


            <?php foreach ($posts as $post): ?>

                <article class="facebook-post">

                    <div class="facebook-post-header">

                        <div class="facebook-post-id">

                            Post ID:
                            <?= facebookPageEscape(
                                $post['id']
                                ?? ''
                            ) ?>

                        </div>


                        <?php if (
                            !empty(
                                $post['created_time']
                                ?? ''
                            )
                        ): ?>

                            <div class="facebook-post-date">

                                <?= facebookPageEscape(
                                    date(
                                        'M d, Y h:i A',
                                        strtotime(
                                            $post['created_time']
                                        )
                                    )
                                ) ?>

                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="facebook-post-message">

                        <?php if (
                            !empty(
                                $post['message']
                                ?? ''
                            )
                        ): ?>

                            <?= facebookPageEscape(
                                $post['message']
                            ) ?>

                        <?php else: ?>

                            <em>
                                This Facebook post has no text message.
                            </em>

                        <?php endif; ?>

                    </div>


                    <?php if (
                        !empty(
                            $post['permalink_url']
                            ?? ''
                        )
                    ): ?>

                        <a
                            href="<?= facebookPageEscape(
                                $post['permalink_url']
                            ) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="fb-button fb-button-secondary"
                        >
                            View Facebook Post
                        </a>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </section>

    <?php elseif ($action === 'fetch'): ?>

        <section class="facebook-card facebook-posts">

            <h2>
                Recent Facebook Posts
            </h2>

            <p class="facebook-post-empty">

                No Facebook posts were returned.

                Check your Page Access Token,
                Page permissions, and Page ID.

            </p>

        </section>

    <?php else: ?>

        <section class="facebook-card facebook-posts">

            <h2>
                Recent Facebook Posts
            </h2>

            <p class="facebook-post-empty">

                Click <strong>Fetch Posts</strong> to retrieve
                the latest posts from your Facebook Page.

            </p>

        </section>

    <?php endif; ?>


</main>


<?php

/*
|--------------------------------------------------------------------------
| FOOTER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../includes/footer.php';

?>

