
<?php
/**
 * ============================================================
 * SMERT
 * Social Media Emergency Response Tracker
 * ============================================================
 *
 * File:
 * index.php
 *
 * Purpose:
 * - Public landing page
 * - Live emergency monitoring
 * - Live incident statistics
 * - Incident analytics
 * - Priority monitoring
 * - Recent incidents
 * - Social media monitoring summary
 * - Auto-refresh monitoring
 *
 * Compatible with:
 * PHP 7.x / PHP 8.x
 * MySQL / MariaDB
 * XAMPP
 * ============================================================
 */



if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| DB CONNECTION
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/config/database.php';

$db = get_db();

/*
|--------------------------------------------------------------------------
| SAFE QUERY HELPER
|--------------------------------------------------------------------------
*/

function smert_query_count(PDO $db, string $sql): int
{
    try {
        return (int) $db->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function smert_query_rows(PDO $db, string $sql): array
{
    try {
        $stmt = $db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

/*
|--------------------------------------------------------------------------
| LIVE COUNTERS
|--------------------------------------------------------------------------
*/

/*
 * Active Incidents
 *
 * Excludes:
 * resolved
 * completed
 * closed
 * cancelled
 */
$activeIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status NOT IN (
        'resolved',
        'completed',
        'closed',
        'cancelled'
    )
    "
);

/*
 * Active Responders
 */
$totalResponders = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM users
    WHERE role = 'responder'
      AND status = 'active'
    "
);

/*
 * Social Media Reports
 *
 * Use facebook_posts when available.
 */
$totalReports = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM facebook_posts
    "
);

/*
 * Detected Emergency Reports
 */
$detectedReports = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM facebook_posts
    WHERE detected = 1
    "
);

/*
 * Critical Incidents
 */
$criticalIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE priority = 'critical'
      AND status NOT IN (
          'resolved',
          'completed',
          'closed',
          'cancelled'
      )
    "
);

/*
 * High Priority Incidents
 */
$highIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE priority = 'high'
      AND status NOT IN (
          'resolved',
          'completed',
          'closed',
          'cancelled'
      )
    "
);

/*
 * Medium Priority Incidents
 */
$mediumIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE priority = 'medium'
      AND status NOT IN (
          'resolved',
          'completed',
          'closed',
          'cancelled'
      )
    "
);

/*
 * Low Priority Incidents
 */
$lowIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE priority = 'low'
      AND status NOT IN (
          'resolved',
          'completed',
          'closed',
          'cancelled'
      )
    "
);

/*
|--------------------------------------------------------------------------
| INCIDENT STATUS COUNTS
|--------------------------------------------------------------------------
*/

$newIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'new'
    "
);

$reportedIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'reported'
    "
);

$pendingIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'pending'
    "
);

$assignedIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'assigned'
    "
);

$respondingIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'responding'
    "
);

$onSceneIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'on_scene'
    "
);

$inProgressIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'in_progress'
    "
);

$resolvedIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE status = 'resolved'
    "
);

/*
|--------------------------------------------------------------------------
| TODAY'S STATISTICS
|--------------------------------------------------------------------------
*/

$todayIncidents = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM incidents
    WHERE DATE(created_at) = CURDATE()
    "
);

$todayReports = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM facebook_posts
    WHERE DATE(created_at) = CURDATE()
    "
);

$todayDetected = smert_query_count(
    $db,
    "
    SELECT COUNT(*)
    FROM facebook_posts
    WHERE detected = 1
      AND DATE(created_at) = CURDATE()
    "
);

/*
|--------------------------------------------------------------------------
| RECENT INCIDENTS
|--------------------------------------------------------------------------
*/

$latestIncidents = smert_query_rows(
    $db,
    "
    SELECT
        id,
        title,
        description,
        location,
        category,
        priority,
        status,
        source,
        created_at
    FROM incidents
    ORDER BY created_at DESC
    LIMIT 8
    "
);

/*
|--------------------------------------------------------------------------
| RECENT FACEBOOK REPORTS
|--------------------------------------------------------------------------
*/

$recentFacebookReports = smert_query_rows(
    $db,
    "
    SELECT
        id,
        page_name,
        author_name,
        message,
        detected,
        confidence,
        category,
        priority,
        created_time,
        created_at
    FROM facebook_posts
    ORDER BY created_at DESC
    LIMIT 6
    "
);

/*
|--------------------------------------------------------------------------
| INCIDENT CATEGORY DATA
|--------------------------------------------------------------------------
*/

$categoryRows = smert_query_rows(
    $db,
    "
    SELECT
        COALESCE(NULLIF(category, ''), 'Other') AS category,
        COUNT(*) AS total
    FROM incidents
    GROUP BY category
    ORDER BY total DESC
    LIMIT 8
    "
);

$categoryLabels = [];
$categoryValues = [];

foreach ($categoryRows as $row) {
    $categoryLabels[] = $row['category'];
    $categoryValues[] = (int) $row['total'];
}

/*
|--------------------------------------------------------------------------
| LAST 7 DAYS INCIDENT DATA
|--------------------------------------------------------------------------
*/

$dailyRows = smert_query_rows(
    $db,
    "
    SELECT
        DATE(created_at) AS incident_date,
        COUNT(*) AS total
    FROM incidents
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY incident_date ASC
    "
);

$dailyLabels = [];
$dailyValues = [];

$dailyMap = [];

foreach ($dailyRows as $row) {
    $dailyMap[$row['incident_date']] = (int) $row['total'];
}

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));

    $dailyLabels[] = date('M d', strtotime($date));
    $dailyValues[] = $dailyMap[$date] ?? 0;
}

/*
|--------------------------------------------------------------------------
| INCIDENT SOURCE DATA
|--------------------------------------------------------------------------
*/

$sourceRows = smert_query_rows(
    $db,
    "
    SELECT
        source,
        COUNT(*) AS total
    FROM incidents
    GROUP BY source
    ORDER BY total DESC
    "
);

$sourceLabels = [];
$sourceValues = [];

foreach ($sourceRows as $row) {
    $sourceLabels[] = ucfirst((string) $row['source']);
    $sourceValues[] = (int) $row['total'];
}

/*
|--------------------------------------------------------------------------
| PAGE INFORMATION
|--------------------------------------------------------------------------
*/

$pageTitle = 'SMERT - Social Media Emergency Response Tracker';

/*
|--------------------------------------------------------------------------
| INCLUDE HEADER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     SMERT HOME PAGE
========================================================= -->

<main class="smert-home">

    <!-- =====================================================
         HERO SECTION
    ====================================================== -->

    <section class="hero-section">

        <div class="container hero-container">

            <div class="hero-content">

                <div class="hero-badge">
                    <span class="status-dot"></span>
                    Emergency Response Monitoring System
                </div>

                <h1>
                    Social Media Emergency
                    <span>Response Tracker</span>
                </h1>

                <p class="hero-description">
                    SMERT helps emergency response teams monitor social media
                    reports, detect incidents, coordinate responders, and track
                    emergency situations in real time.
                </p>

                <div class="hero-actions">

                    <a href="login.php" class="btn btn-primary">
                        <span>Access SMERT</span>
                        <span class="btn-icon">→</span>
                    </a>

                    <a href="#how-it-works" class="btn btn-secondary">
                        How It Works
                    </a>

                </div>

            </div>


            <!-- =================================================
                 LIVE MONITORING CARD
            ================================================== -->

            <div class="hero-visual">

                <div class="monitor-card">

                    <div class="monitor-header">

                        <div class="monitor-title">
                            <span class="monitor-indicator"></span>
                            SMERT Monitoring
                        </div>

                        <div class="monitor-status">
                            LIVE
                        </div>

                    </div>


                    <div class="monitor-body">

                        <!-- ACTIVE INCIDENTS -->

                        <div class="monitor-stat">

                            <div class="stat-icon incident-icon">
                                !
                            </div>

                            <div class="stat-content">

                                <span class="stat-label">
                                    Active Incidents
                                </span>

                                <strong
                                    class="stat-number"
                                    id="activeIncidents"
                                >
                                    <?= htmlspecialchars((string) $activeIncidents) ?>
                                </strong>

                            </div>

                        </div>


                        <!-- RESPONDERS -->

                        <div class="monitor-stat">

                            <div class="stat-icon response-icon">
                                ✓
                            </div>

                            <div class="stat-content">

                                <span class="stat-label">
                                    Responders
                                </span>

                                <strong
                                    class="stat-number"
                                    id="totalResponders"
                                >
                                    <?= htmlspecialchars((string) $totalResponders) ?>
                                </strong>

                            </div>

                        </div>


                        <!-- SOCIAL REPORTS -->

                        <div class="monitor-stat">

                            <div class="stat-icon alert-icon">
                                !
                            </div>

                            <div class="stat-content">

                                <span class="stat-label">
                                    Social Reports
                                </span>

                                <strong
                                    class="stat-number"
                                    id="totalReports"
                                >
                                    <?= htmlspecialchars((string) $totalReports) ?>
                                </strong>

                            </div>

                        </div>


                        <!-- DETECTED REPORTS -->

                        <div class="monitor-stat">

                            <div class="stat-icon detection-icon">
                                ◉
                            </div>

                            <div class="stat-content">

                                <span class="stat-label">
                                    Detected Emergencies
                                </span>

                                <strong
                                    class="stat-number"
                                    id="detectedReports"
                                >
                                    <?= htmlspecialchars((string) $detectedReports) ?>
                                </strong>

                            </div>

                        </div>

                    </div>


                    <div class="monitor-footer">

                        <div class="activity-line">
                            <span></span>
                            Monitoring social media feeds
                        </div>

                        <div class="activity-line">
                            <span></span>
                            Incident detection active
                        </div>

                        <div class="activity-line">
                            <span></span>
                            Response coordination active
                        </div>

                        <div class="activity-line">
                            <span></span>
                            Live database synchronization
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         LIVE STATISTICS SECTION
    ====================================================== -->

    <section class="live-dashboard-section">

        <div class="container">

            <div class="section-heading">

                <span class="section-label">
                    LIVE MONITORING
                </span>

                <h2>
                    Emergency situation
                    <span>overview.</span>
                </h2>

                <p>
                    Real-time statistics from the SMERT emergency response
                    database.
                </p>

            </div>


            <div class="live-stat-grid">

                <!-- ACTIVE -->

                <div class="live-stat-card">

                    <div class="live-stat-top">
                        <span class="live-stat-icon">!</span>
                        <span class="live-stat-live">LIVE</span>
                    </div>

                    <div
                        class="live-stat-value"
                        id="dashboardActiveIncidents"
                    >
                        <?= $activeIncidents ?>
                    </div>

                    <div class="live-stat-label">
                        Active Incidents
                    </div>

                </div>


                <!-- CRITICAL -->

                <div class="live-stat-card critical-card">

                    <div class="live-stat-top">
                        <span class="live-stat-icon">⚠</span>
                    </div>

                    <div
                        class="live-stat-value"
                        id="criticalIncidents"
                    >
                        <?= $criticalIncidents ?>
                    </div>

                    <div class="live-stat-label">
                        Critical Incidents
                    </div>

                </div>


                <!-- RESPONDERS -->

                <div class="live-stat-card">

                    <div class="live-stat-top">
                        <span class="live-stat-icon">✓</span>
                    </div>

                    <div
                        class="live-stat-value"
                        id="dashboardResponders"
                    >
                        <?= $totalResponders ?>
                    </div>

                    <div class="live-stat-label">
                        Active Responders
                    </div>

                </div>


                <!-- DETECTED -->

                <div class="live-stat-card">

                    <div class="live-stat-top">
                        <span class="live-stat-icon">◉</span>
                    </div>

                    <div
                        class="live-stat-value"
                        id="dashboardDetected"
                    >
                        <?= $detectedReports ?>
                    </div>

                    <div class="live-stat-label">
                        Detected Reports
                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         ANALYTICS / GRAPHS
    ====================================================== -->

    <section class="analytics-section">

        <div class="container">

            <div class="section-heading">

                <span class="section-label">
                    EMERGENCY ANALYTICS
                </span>

                <h2>
                    Monitor trends
                    <span>at a glance.</span>
                </h2>

                <p>
                    Visualize incidents, priorities, categories, and reporting
                    sources.
                </p>

            </div>


            <div class="analytics-grid">

                <!-- 7 DAY TREND -->

                <div class="analytics-card analytics-wide">

                    <div class="analytics-card-header">

                        <div>
                            <h3>Incident Activity</h3>
                            <p>Incidents recorded during the last 7 days</p>
                        </div>

                        <span class="chart-badge">
                            7 DAYS
                        </span>

                    </div>

                    <div class="chart-container">
                        <canvas id="incidentTrendChart"></canvas>
                    </div>

                </div>


                <!-- PRIORITY -->

                <div class="analytics-card">

                    <div class="analytics-card-header">

                        <div>
                            <h3>Priority Level</h3>
                            <p>Current incident priority distribution</p>
                        </div>

                    </div>

                    <div class="chart-container chart-small">
                        <canvas id="priorityChart"></canvas>
                    </div>

                </div>


                <!-- CATEGORY -->

                <div class="analytics-card">

                    <div class="analytics-card-header">

                        <div>
                            <h3>Incident Categories</h3>
                            <p>Emergency categories detected</p>
                        </div>

                    </div>

                    <div class="chart-container chart-small">
                        <canvas id="categoryChart"></canvas>
                    </div>

                </div>


                <!-- SOURCE -->

                <div class="analytics-card analytics-wide">

                    <div class="analytics-card-header">

                        <div>
                            <h3>Incident Sources</h3>
                            <p>Where emergency reports originate</p>
                        </div>

                    </div>

                    <div class="chart-container">
                        <canvas id="sourceChart"></canvas>
                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         PRIORITY MONITOR
    ====================================================== -->

    <section class="priority-section">

        <div class="container">

            <div class="section-heading">

                <span class="section-label">
                    PRIORITY MONITOR
                </span>

                <h2>
                    Current emergency
                    <span>severity.</span>
                </h2>

            </div>


            <div class="priority-grid">

                <div class="priority-card priority-critical">

                    <div class="priority-card-icon">
                        !
                    </div>

                    <div>

                        <strong id="priorityCritical">
                            <?= $criticalIncidents ?>
                        </strong>

                        <span>
                            Critical
                        </span>

                    </div>

                </div>


                <div class="priority-card priority-high">

                    <div class="priority-card-icon">
                        ▲
                    </div>

                    <div>

                        <strong id="priorityHigh">
                            <?= $highIncidents ?>
                        </strong>

                        <span>
                            High
                        </span>

                    </div>

                </div>


                <div class="priority-card priority-medium">

                    <div class="priority-card-icon">
                        ●
                    </div>

                    <div>

                        <strong id="priorityMedium">
                            <?= $mediumIncidents ?>
                        </strong>

                        <span>
                            Medium
                        </span>

                    </div>

                </div>


                <div class="priority-card priority-low">

                    <div class="priority-card-icon">
                        ↓
                    </div>

                    <div>

                        <strong id="priorityLow">
                            <?= $lowIncidents ?>
                        </strong>

                        <span>
                            Low
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         RECENT INCIDENTS
    ====================================================== -->

    <section class="recent-incidents-section">

        <div class="container">

            <div class="section-heading">

                <span class="section-label">
                    RECENT ACTIVITY
                </span>

                <h2>
                    Latest emergency
                    <span>incidents.</span>
                </h2>

                <p>
                    The most recently recorded emergency incidents.
                </p>

            </div>


            <div
                class="incident-table-wrapper"
                id="recentIncidentsContainer"
            >

                <?php if (!empty($latestIncidents)): ?>

                    <div class="incident-list">

                        <?php foreach ($latestIncidents as $incident): ?>

                            <?php
                            $priority = strtolower(
                                (string) ($incident['priority'] ?? 'medium')
                            );

                            $status = strtolower(
                                (string) ($incident['status'] ?? 'pending')
                            );

                            $title = (string) (
                                $incident['title'] ?? 'Untitled Incident'
                            );

                            $location = (string) (
                                $incident['location'] ?? 'Location unavailable'
                            );

                            $category = (string) (
                                $incident['category'] ?? 'General'
                            );

                            $source = (string) (
                                $incident['source'] ?? 'manual'
                            );

                            $createdAt = $incident['created_at'] ?? null;
                            ?>

                            <div class="incident-row">

                                <div class="incident-main">

                                    <div class="incident-priority priority-<?= htmlspecialchars($priority) ?>">
                                        <?= htmlspecialchars(strtoupper($priority)) ?>
                                    </div>

                                    <div class="incident-information">

                                        <h3>
                                            <?= htmlspecialchars($title) ?>
                                        </h3>

                                        <div class="incident-meta">

                                            <span>
                                                📍
                                                <?= htmlspecialchars($location) ?>
                                            </span>

                                            <span>
                                                ◉
                                                <?= htmlspecialchars($category) ?>
                                            </span>

                                            <span>
                                                Source:
                                                <?= htmlspecialchars(ucfirst($source)) ?>
                                            </span>

                                        </div>

                                    </div>

                                </div>


                                <div class="incident-status">

                                    <span class="status-badge status-<?= htmlspecialchars($status) ?>">
                                        <?= htmlspecialchars(
                                            ucwords(str_replace('_', ' ', $status))
                                        ) ?>
                                    </span>

                                    <small>
                                        <?= $createdAt
                                            ? htmlspecialchars(
                                                date(
                                                    'M d, Y h:i A',
                                                    strtotime((string) $createdAt)
                                                )
                                            )
                                            : 'Unknown time'
                                        ?>
                                    </small>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-monitor-state">

                        <div class="empty-icon">
                            ✓
                        </div>

                        <h3>
                            No incidents recorded
                        </h3>

                        <p>
                            There are currently no emergency incidents
                            available for monitoring.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- =====================================================
         SOCIAL MEDIA MONITORING
    ====================================================== -->

    <section class="social-monitor-section">

        <div class="container">

            <div class="section-heading">

                <span class="section-label">
                    SOCIAL MEDIA MONITORING
                </span>

                <h2>
                    Social reports
                    <span>detected.</span>
                </h2>

                <p>
                    Facebook reports processed by the SMERT monitoring system.
                </p>

            </div>


            <div class="social-summary-grid">

                <div class="social-summary-card">

                    <span class="social-summary-label">
                        Total Reports
                    </span>

                    <strong id="socialTotalReports">
                        <?= $totalReports ?>
                    </strong>

                </div>


                <div class="social-summary-card">

                    <span class="social-summary-label">
                        Detected Emergencies
                    </span>

                    <strong id="socialDetectedReports">
                        <?= $detectedReports ?>
                    </strong>

                </div>


                <div class="social-summary-card">

                    <span class="social-summary-label">
                        Today's Reports
                    </span>

                    <strong>
                        <?= $todayReports ?>
                    </strong>

                </div>


                <div class="social-summary-card">

                    <span class="social-summary-label">
                        Today's Detected
                    </span>

                    <strong>
                        <?= $todayDetected ?>
                    </strong>

                </div>

            </div>


            <?php if (!empty($recentFacebookReports)): ?>

                <div class="social-report-list">

                    <?php foreach ($recentFacebookReports as $report): ?>

                        <div class="social-report-card">

                            <div class="social-report-header">

                                <div>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $report['page_name']
                                                ?: 'Facebook Report'
                                        ) ?>
                                    </strong>

                                    <?php if (!empty($report['author_name'])): ?>

                                        <small>
                                            by
                                            <?= htmlspecialchars(
                                                $report['author_name']
                                            ) ?>
                                        </small>

                                    <?php endif; ?>

                                </div>


                                <?php if ((int) $report['detected'] === 1): ?>

                                    <span class="detected-badge">
                                        DETECTED
                                    </span>

                                <?php else: ?>

                                    <span class="normal-badge">
                                        MONITORED
                                    </span>

                                <?php endif; ?>

                            </div>


                            <p class="social-report-message">

                                <?= htmlspecialchars(
                                    mb_strimwidth(
                                        (string) (
                                            $report['message']
                                                ?? 'No message available.'
                                        ),
                                        0,
                                        220,
                                        '...'
                                    )
                                ) ?>

                            </p>


                            <div class="social-report-footer">

                                <?php if (!empty($report['category'])): ?>

                                    <span>
                                        Category:
                                        <?= htmlspecialchars(
                                            $report['category']
                                        ) ?>
                                    </span>

                                <?php endif; ?>


                                <?php if (!empty($report['priority'])): ?>

                                    <span>
                                        Priority:
                                        <?= htmlspecialchars(
                                            ucfirst(
                                                (string) $report['priority']
                                            )
                                        ) ?>
                                    </span>

                                <?php endif; ?>


                                <?php if (!empty($report['confidence'])): ?>

                                    <span>
                                        Confidence:
                                        <?= htmlspecialchars(
                                            number_format(
                                                ((float) $report['confidence']) * 100,
                                                1
                                            )
                                        ) ?>%
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-monitor-state">

                    <div class="empty-icon">
                        ◉
                    </div>

                    <h3>
                        No social media reports yet
                    </h3>

                    <p>
                        Facebook monitoring data will appear here when
                        reports are synchronized.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- =====================================================
         SYSTEM STATUS
    ====================================================== -->

    <section class="system-status-section">

        <div class="container">

            <div class="system-status-card">

                <div class="system-status-header">

                    <div>

                        <span class="section-label">
                            SYSTEM STATUS
                        </span>

                        <h2>
                            SMERT services
                            <span>operational.</span>
                        </h2>

                    </div>

                    <div class="system-online">
                        <span></span>
                        ONLINE
                    </div>

                </div>


                <div class="system-services">

                    <div class="system-service">

                        <div class="service-icon">
                            ◉
                        </div>

                        <div>

                            <strong>
                                Social Media Monitoring
                            </strong>

                            <span>
                                Monitoring active
                            </span>

                        </div>

                        <b>
                            ACTIVE
                        </b>

                    </div>


                    <div class="system-service">

                        <div class="service-icon">
                            !
                        </div>

                        <div>

                            <strong>
                                Incident Detection
                            </strong>

                            <span>
                                Detection service active
                            </span>

                        </div>

                        <b>
                            ACTIVE
                        </b>

                    </div>


                    <div class="system-service">

                        <div class="service-icon">
                            ✓
                        </div>

                        <div>

                            <strong>
                                Responder Coordination
                            </strong>

                            <span>
                                Response coordination available
                            </span>

                        </div>

                        <b>
                            ACTIVE
                        </b>

                    </div>


                    <div class="system-service">

                        <div class="service-icon">
                            ↻
                        </div>

                        <div>

                            <strong>
                                Live Database
                            </strong>

                            <span>
                                Auto-refresh every 5 seconds
                            </span>

                        </div>

                        <b>
                            CONNECTED
                        </b>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         FEATURES SECTION
    ====================================================== -->

    <section class="features-section" id="features">

        <div class="container">

            <div class="section-heading">

                <span class="section-label">
                    CORE FEATURES
                </span>

                <h2>
                    Emergency response,
                    <span>connected.</span>
                </h2>

                <p>
                    SMERT brings social media monitoring, incident management,
                    responder coordination, and reporting into one centralized platform.
                </p>

            </div>


            <div class="features-grid">

                <article class="feature-card">

                    <div class="feature-icon">
                        <span>◉</span>
                    </div>

                    <h3>
                        Social Media Monitoring
                    </h3>

                    <p>
                        Monitor Facebook posts and identify emergency-related reports.
                    </p>

                </article>


                <article class="feature-card">

                    <div class="feature-icon">
                        <span>!</span>
                    </div>

                    <h3>
                        Incident Detection
                    </h3>

                    <p>
                        Detect and organize emergencies into incidents.
                    </p>

                </article>


                <article class="feature-card">

                    <div class="feature-icon">
                        <span>⌁</span>
                    </div>

                    <h3>
                        Responder Coordination
                    </h3>

                    <p>
                        Assign incidents to responders in real time.
                    </p>

                </article>


                <article class="feature-card">

                    <div class="feature-icon">
                        <span>◷</span>
                    </div>

                    <h3>
                        Real-Time Notifications
                    </h3>

                    <p>
                        Get updates about new incidents instantly.
                    </p>

                </article>


                <article class="feature-card">

                    <div class="feature-icon">
                        <span>▣</span>
                    </div>

                    <h3>
                        Incident Reports
                    </h3>

                    <p>
                        Generate reports for emergency analysis.
                    </p>

                </article>


                <article class="feature-card">

                    <div class="feature-icon">
                        <span>⚙</span>
                    </div>

                    <h3>
                        Centralized Management
                    </h3>

                    <p>
                        Manage everything in one dashboard.
                    </p>

                </article>

            </div>

        </div>

    </section>


    <!-- =====================================================
         HOW IT WORKS
    ====================================================== -->

    <section class="workflow-section" id="how-it-works">

        <div class="container">

            <div class="section-heading">

                <span class="section-label">
                    RESPONSE WORKFLOW
                </span>

                <h2>
                    From social report
                    <span>to response.</span>
                </h2>

            </div>


            <div class="workflow">

                <div class="workflow-step">

                    <div class="workflow-number">
                        01
                    </div>

                    <h3>
                        Social Media Post
                    </h3>

                </div>


                <div class="workflow-step">

                    <div class="workflow-number">
                        02
                    </div>

                    <h3>
                        Incident Detection
                    </h3>

                </div>


                <div class="workflow-step">

                    <div class="workflow-number">
                        03
                    </div>

                    <h3>
                        Assignment
                    </h3>

                </div>


                <div class="workflow-step">

                    <div class="workflow-number">
                        04
                    </div>

                    <h3>
                        Response
                    </h3>

                </div>


                <div class="workflow-step">

                    <div class="workflow-number">
                        05
                    </div>

                    <h3>
                        Report
                    </h3>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         CTA
    ====================================================== -->

    <section class="cta-section">

        <div class="container">

            <div class="cta-card">

                <h2>
                    Ready to monitor emergency incidents?
                </h2>

                <p>
                    Access the SMERT control panel to manage incidents,
                    responders, notifications, and reports.
                </p>

                <a
                    href="login.php"
                    class="btn btn-primary btn-large"
                >
                    Login to SMERT →
                </a>

            </div>

        </div>

    </section>

</main>


<!-- =========================================================
     CHART.JS
========================================================= -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<!-- =========================================================
     INDEX PAGE STYLES
     
     Included directly in index.php so the page remains
     visually complete even if external CSS is unavailable.
========================================================= -->

<style>

.live-dashboard-section,
.analytics-section,
.priority-section,
.recent-incidents-section,
.social-monitor-section,
.system-status-section {
    padding: 90px 0;
}

.live-dashboard-section {
    background: #f8fafc;
}

.analytics-section {
    background: #ffffff;
}

.priority-section {
    background: #f8fafc;
}

.recent-incidents-section {
    background: #ffffff;
}

.social-monitor-section {
    background: #f8fafc;
}

.system-status-section {
    background: #ffffff;
}

.live-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.live-stat-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, .06);
}

.live-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.live-stat-icon {
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #eef2ff;
    font-weight: 800;
    font-size: 20px;
}

.live-stat-live {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
}

.live-stat-value {
    margin-top: 22px;
    font-size: 38px;
    font-weight: 800;
    line-height: 1;
}

.live-stat-label {
    margin-top: 10px;
    color: #64748b;
    font-size: 14px;
}

.analytics-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 22px;
}

.analytics-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
}

.analytics-wide {
    grid-column: span 2;
}

.analytics-card-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
}

.analytics-card-header h3 {
    margin: 0;
    font-size: 18px;
}

.analytics-card-header p {
    margin: 6px 0 0;
    color: #64748b;
    font-size: 13px;
}

.chart-badge {
    padding: 7px 10px;
    border-radius: 8px;
    background: #f1f5f9;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.chart-container {
    position: relative;
    height: 300px;
    margin-top: 25px;
}

.chart-small {
    height: 270px;
}

.priority-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.priority-card {
    display: flex;
    align-items: center;
    gap: 18px;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 10px 25px rgba(15, 23, 42, .05);
}

.priority-card-icon {
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    font-weight: 800;
    font-size: 20px;
}

.priority-card strong {
    display: block;
    font-size: 30px;
    line-height: 1;
}

.priority-card span {
    display: block;
    margin-top: 7px;
    color: #64748b;
    font-size: 13px;
}

.priority-critical .priority-card-icon {
    background: #fee2e2;
}

.priority-high .priority-card-icon {
    background: #ffedd5;
}

.priority-medium .priority-card-icon {
    background: #fef3c7;
}

.priority-low .priority-card-icon {
    background: #dcfce7;
}

.incident-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.incident-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 22px;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    background: #ffffff;
    transition: transform .2s ease, box-shadow .2s ease;
}

.incident-row:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(15, 23, 42, .07);
}

.incident-main {
    display: flex;
    align-items: flex-start;
    gap: 18px;
    min-width: 0;
}

.incident-priority {
    flex-shrink: 0;
    padding: 7px 9px;
    border-radius: 7px;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: .6px;
}

.priority-critical {
    background: #fee2e2;
}

.priority-high {
    background: #ffedd5;
}

.priority-medium {
    background: #fef3c7;
}

.priority-low {
    background: #dcfce7;
}

.incident-information h3 {
    margin: 0;
    font-size: 16px;
}

.incident-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 8px;
    color: #64748b;
    font-size: 12px;
}

.incident-status {
    flex-shrink: 0;
    text-align: right;
}

.status-badge {
    display: inline-block;
    padding: 7px 10px;
    border-radius: 7px;
    background: #f1f5f9;
    font-size: 10px;
    font-weight: 800;
}

.incident-status small {
    display: block;
    margin-top: 8px;
    color: #94a3b8;
    font-size: 11px;
}

.status-new,
.status-reported {
    background: #dbeafe;
}

.status-pending {
    background: #fef3c7;
}

.status-assigned {
    background: #ede9fe;
}

.status-responding,
.status-on_scene,
.status-in_progress {
    background: #ffedd5;
}

.status-resolved,
.status-completed,
.status-closed {
    background: #dcfce7;
}

.status-cancelled {
    background: #fee2e2;
}

.social-summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.social-summary-card {
    padding: 25px;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #e5e7eb;
}

.social-summary-label {
    display: block;
    color: #64748b;
    font-size: 13px;
}

.social-summary-card strong {
    display: block;
    margin-top: 12px;
    font-size: 34px;
}

.social-report-list {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
    margin-top: 25px;
}

.social-report-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    padding: 22px;
}

.social-report-header {
    display: flex;
    justify-content: space-between;
    gap: 15px;
}

.social-report-header strong {
    display: block;
}

.social-report-header small {
    color: #64748b;
}

.detected-badge,
.normal-badge {
    height: fit-content;
    padding: 6px 9px;
    border-radius: 7px;
    font-size: 9px;
    font-weight: 800;
}

.detected-badge {
    background: #fee2e2;
}

.normal-badge {
    background: #dcfce7;
}

.social-report-message {
    margin: 18px 0;
    color: #475569;
    line-height: 1.6;
    font-size: 13px;
}

.social-report-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    color: #64748b;
    font-size: 11px;
}

.system-status-card {
    border: 1px solid #e5e7eb;
    border-radius: 22px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
}

.system-status-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
}

.system-status-header h2 {
    margin-top: 8px;
}

.system-online {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 8px;
    background: #dcfce7;
    font-size: 11px;
    font-weight: 800;
}

.system-online span {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #22c55e;
    animation: smertPulse 1.5s infinite;
}

.system-services {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-top: 25px;
}

.system-service {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px;
    border-radius: 14px;
    background: #f8fafc;
}

.service-icon {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
    background: #ffffff;
    font-weight: 800;
}

.system-service div:nth-child(2) {
    flex: 1;
}

.system-service strong {
    display: block;
    font-size: 13px;
}

.system-service span {
    display: block;
    margin-top: 4px;
    color: #64748b;
    font-size: 11px;
}

.system-service b {
    font-size: 9px;
    letter-spacing: .8px;
}

.empty-monitor-state {
    text-align: center;
    padding: 60px 20px;
    border: 1px dashed #cbd5e1;
    border-radius: 18px;
    background: #f8fafc;
}

.empty-icon {
    width: 55px;
    height: 55px;
    margin: 0 auto 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #dcfce7;
    font-size: 22px;
    font-weight: 800;
}

.empty-monitor-state h3 {
    margin: 0;
}

.empty-monitor-state p {
    margin-top: 8px;
    color: #64748b;
}

.cta-card p {
    margin: 10px auto 20px;
    max-width: 650px;
    opacity: .85;
}

@keyframes smertPulse {

    0% {
        opacity: 1;
        transform: scale(1);
    }

    50% {
        opacity: .4;
        transform: scale(.8);
    }

    100% {
        opacity: 1;
        transform: scale(1);
    }

}

@media (max-width: 1000px) {

    .live-stat-grid,
    .priority-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .analytics-grid {
        grid-template-columns: 1fr;
    }

    .analytics-wide {
        grid-column: span 1;
    }

    .social-summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .social-report-list,
    .system-services {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 700px) {

    .live-dashboard-section,
    .analytics-section,
    .priority-section,
    .recent-incidents-section,
    .social-monitor-section,
    .system-status-section {
        padding: 60px 0;
    }

    .live-stat-grid,
    .priority-grid,
    .social-summary-grid {
        grid-template-columns: 1fr;
    }

    .incident-row {
        flex-direction: column;
        align-items: flex-start;
    }

    .incident-status {
        text-align: left;
    }

    .incident-main {
        width: 100%;
    }

    .system-status-header {
        flex-direction: column;
    }

}



/* ============================================================
   SMERT HOMEPAGE DESIGN UPGRADE
   Blue gradient, floating glow bubbles, glass panels, and cards
   ============================================================ */
:root {
    --smert-navy: #0b2d50;
    --smert-blue: #13558b;
    --smert-bright: #2f80ed;
    --smert-pale: #eef5ff;
    --smert-ink: #142b4d;
}
html { scroll-behavior: smooth; }
body {
    margin: 0;
    color: var(--smert-ink);
    background: linear-gradient(135deg, #0c3155 0%, #174e79 48%, #0a2948 100%) !important;
    background-attachment: fixed !important;
}
.smert-home {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    background: transparent !important;
}
.smert-home::before,
.smert-home::after {
    content: "";
    position: absolute;
    z-index: -1;
    border-radius: 50%;
    pointer-events: none;
    background: radial-gradient(circle at 32% 28%, rgba(255,255,255,.68), rgba(176,211,241,.25) 38%, rgba(255,255,255,.04) 72%);
    box-shadow: inset -10px -14px 28px rgba(10,39,73,.18), 0 14px 50px rgba(0,0,0,.08);
}
.smert-home::before { width: 170px; height: 170px; right: 3%; top: 190px; }
.smert-home::after { width: 92px; height: 92px; left: 3%; top: 690px; }
.smert-home .hero-section {
    position: relative;
    overflow: hidden;
    padding: clamp(64px, 8vw, 112px) 0;
    color: #fff;
    background: linear-gradient(118deg, rgba(12,47,82,.98), rgba(23,91,143,.96) 58%, rgba(33,111,170,.94)) !important;
}
.smert-home .hero-section::after {
    content: "";
    position: absolute;
    width: 440px; height: 440px;
    right: -110px; bottom: -240px;
    border: 1px solid rgba(255,255,255,.16);
    border-radius: 50%;
    box-shadow: 0 0 0 35px rgba(255,255,255,.035), 0 0 0 75px rgba(255,255,255,.025);
    pointer-events: none;
}
.smert-home .hero-container { position: relative; z-index: 1; gap: clamp(32px, 5vw, 70px); }
.smert-home .hero-content { color: #fff; }
.smert-home .hero-badge {
    display: inline-flex; align-items: center; gap: 9px;
    padding: 9px 14px; border: 1px solid rgba(255,255,255,.24);
    border-radius: 999px; color: #eef7ff; background: rgba(255,255,255,.09);
    backdrop-filter: blur(10px); font-weight: 800; letter-spacing: .04em;
}
.smert-home .status-dot { box-shadow: 0 0 0 5px rgba(65,133,255,.18); }
.smert-home .hero-content h1 { color: #fff !important; letter-spacing: -.045em; line-height: 1.08; text-wrap: balance; }
.smert-home .hero-content h1 span { color: #9bd4ff !important; }
.smert-home .hero-description { max-width: 620px; color: rgba(239,247,255,.86) !important; line-height: 1.8; }
.smert-home .btn { border-radius: 12px; padding: 14px 20px; font-weight: 800; transition: transform .2s ease, box-shadow .2s ease; }
.smert-home .btn:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(0,0,0,.2); }
.smert-home .btn-primary { background: #ef3340 !important; border-color: #ef3340 !important; color: #fff !important; box-shadow: 0 10px 24px rgba(239,51,64,.25); }
.smert-home .btn-secondary { color: #fff !important; border: 1px solid rgba(255,255,255,.34) !important; background: rgba(255,255,255,.09) !important; }
.smert-home .monitor-card {
    border: 1px solid rgba(255,255,255,.38) !important;
    border-radius: 24px !important;
    background: rgba(255,255,255,.96) !important;
    box-shadow: 0 28px 80px rgba(3,22,45,.32) !important;
    overflow: hidden;
}
.smert-home .monitor-header { background: #f7faff; border-bottom: 1px solid #e6edf7; }
.smert-home .monitor-stat { border-radius: 14px; transition: transform .2s ease, box-shadow .2s ease; }
.smert-home .monitor-stat:hover { transform: translateY(-3px); box-shadow: 0 12px 26px rgba(20,50,90,.09); }
.smert-home .live-dashboard-section,
.smert-home .priority-section,
.smert-home .social-monitor-section { background: #edf4fc !important; }
.smert-home .analytics-section,
.smert-home .recent-incidents-section,
.smert-home .system-status-section { background: #fff !important; }
.smert-home .features-section { background: linear-gradient(135deg, #f4f8ff, #e9f2ff) !important; }
.smert-home .section-heading h2,
.smert-home .panel-heading h2 { color: #142f55; letter-spacing: -.035em; }
.smert-home .section-heading > p { color: #64748b; }
.smert-home .section-label { color: #2169d8 !important; letter-spacing: .12em; }
.smert-home .live-stat-card,
.smert-home .analytics-card,
.smert-home .priority-card,
.smert-home .incident-row,
.smert-home .feature-card,
.smert-home .system-status-card,
.smert-home .monitor-card {
    border-radius: 20px !important;
    box-shadow: 0 12px 34px rgba(18,48,86,.08) !important;
}
.smert-home .live-stat-card,
.smert-home .analytics-card,
.smert-home .priority-card,
.smert-home .feature-card,
.smert-home .system-status-card { border: 1px solid #e2eaf5 !important; }
.smert-home .live-stat-card:hover,
.smert-home .analytics-card:hover,
.smert-home .feature-card:hover { transform: translateY(-4px); box-shadow: 0 18px 42px rgba(18,48,86,.13) !important; }
.smert-home .live-stat-card,
.smert-home .analytics-card,
.smert-home .feature-card { transition: transform .22s ease, box-shadow .22s ease; }
.smert-home .priority-card { overflow: hidden; }
.smert-home .incident-row { background: #fff; border: 1px solid #e5edf7; }
.smert-home .system-status-card { background: linear-gradient(135deg, #fff, #f4f8ff) !important; }
.smert-home .container { width: min(1180px, calc(100% - 40px)); }
.smert-home a:focus-visible, .smert-home button:focus-visible { outline: 3px solid #83c5ff; outline-offset: 3px; }
@media (max-width: 800px) {
    .smert-home::before { width: 110px; height: 110px; right: -25px; top: 320px; }
    .smert-home::after { width: 65px; height: 65px; left: -18px; top: 850px; }
    .smert-home .hero-section { padding: 58px 0 68px; }
    .smert-home .container { width: min(100% - 28px, 1180px); }
}
@media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto; }
    .smert-home *, .smert-home *::before, .smert-home *::after { transition: none !important; animation: none !important; }
}

</style>


<!-- =========================================================
     LIVE MONITORING JAVASCRIPT
========================================================= -->

<script>

(function () {

    'use strict';

    /*
    |--------------------------------------------------------------------------
    | Initial Chart Data
    |--------------------------------------------------------------------------
    */

    const dailyLabels = <?= json_encode(
        $dailyLabels,
        JSON_UNESCAPED_SLASHES
    ) ?>;

    const dailyValues = <?= json_encode(
        $dailyValues,
        JSON_UNESCAPED_SLASHES
    ) ?>;

    const categoryLabels = <?= json_encode(
        $categoryLabels,
        JSON_UNESCAPED_SLASHES
    ) ?>;

    const categoryValues = <?= json_encode(
        $categoryValues,
        JSON_UNESCAPED_SLASHES
    ) ?>;

    const sourceLabels = <?= json_encode(
        $sourceLabels,
        JSON_UNESCAPED_SLASHES
    ) ?>;

    const sourceValues = <?= json_encode(
        $sourceValues,
        JSON_UNESCAPED_SLASHES
    ) ?>;


    /*
    |--------------------------------------------------------------------------
    | Chart.js Default Configuration
    |--------------------------------------------------------------------------
    */

    if (typeof Chart !== 'undefined') {

        Chart.defaults.font.family =
            'Arial, Helvetica, sans-serif';

        Chart.defaults.plugins.legend.labels.usePointStyle = true;

    }


    /*
    |--------------------------------------------------------------------------
    | Incident Trend Chart
    |--------------------------------------------------------------------------
    */

    const trendCanvas =
        document.getElementById('incidentTrendChart');

    if (trendCanvas && typeof Chart !== 'undefined') {

        new Chart(trendCanvas, {

            type: 'line',

            data: {

                labels: dailyLabels,

                datasets: [{
                    label: 'Incidents',
                    data: dailyValues,

                    tension: 0.35,

                    fill: true,

                    pointRadius: 4,

                    pointHoverRadius: 6
                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {
                    intersect: false,
                    mode: 'index'
                },

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                }

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Priority Chart
    |--------------------------------------------------------------------------
    */

    const priorityCanvas =
        document.getElementById('priorityChart');

    if (priorityCanvas && typeof Chart !== 'undefined') {

        new Chart(priorityCanvas, {

            type: 'doughnut',

            data: {

                labels: [
                    'Critical',
                    'High',
                    'Medium',
                    'Low'
                ],

                datasets: [{

                    data: [
                        <?= (int) $criticalIncidents ?>,
                        <?= (int) $highIncidents ?>,
                        <?= (int) $mediumIncidents ?>,
                        <?= (int) $lowIncidents ?>
                    ],

                    borderWidth: 0

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '65%',

                plugins: {

                    legend: {
                        position: 'bottom'
                    }

                }

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Category Chart
    |--------------------------------------------------------------------------
    */

    const categoryCanvas =
        document.getElementById('categoryChart');

    if (
        categoryCanvas &&
        typeof Chart !== 'undefined'
    ) {

        new Chart(categoryCanvas, {

            type: 'bar',

            data: {

                labels: categoryLabels,

                datasets: [{

                    label: 'Incidents',

                    data: categoryValues,

                    borderRadius: 8

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                }

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Source Chart
    |--------------------------------------------------------------------------
    */

    const sourceCanvas =
        document.getElementById('sourceChart');

    if (
        sourceCanvas &&
        typeof Chart !== 'undefined'
    ) {

        new Chart(sourceCanvas, {

            type: 'bar',

            data: {

                labels: sourceLabels,

                datasets: [{

                    label: 'Reports',

                    data: sourceValues,

                    borderRadius: 8

                }]

            },

            options: {

                indexAxis: 'y',

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                }

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Update Number Helper
    |--------------------------------------------------------------------------
    */

    function updateNumber(id, value) {

        const element =
            document.getElementById(id);

        if (!element) {
            return;
        }

        element.innerText =
            Number(value || 0).toLocaleString();

    }


    /*
    |--------------------------------------------------------------------------
    | Live Statistics
    |--------------------------------------------------------------------------
    */

    function refreshSMERTStats() {

        fetch(
            'ajax/live_stats.php?_=' + Date.now(),
            {
                method: 'GET',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json'
                }
            }
        )

        .then(function (response) {

            if (!response.ok) {
                throw new Error(
                    'HTTP ' + response.status
                );
            }

            return response.json();

        })

        .then(function (data) {

            /*
             * Support the old endpoint format.
             */

            if (
                typeof data.activeIncidents !== 'undefined'
            ) {

                updateNumber(
                    'activeIncidents',
                    data.activeIncidents
                );

                updateNumber(
                    'dashboardActiveIncidents',
                    data.activeIncidents
                );

            }

            if (
                typeof data.totalResponders !== 'undefined'
            ) {

                updateNumber(
                    'totalResponders',
                    data.totalResponders
                );

                updateNumber(
                    'dashboardResponders',
                    data.totalResponders
                );

            }

            if (
                typeof data.totalReports !== 'undefined'
            ) {

                updateNumber(
                    'totalReports',
                    data.totalReports
                );

                updateNumber(
                    'socialTotalReports',
                    data.totalReports
                );

            }


            /*
             * New detected reports field.
             */

            if (
                typeof data.detectedReports !== 'undefined'
            ) {

                updateNumber(
                    'detectedReports',
                    data.detectedReports
                );

                updateNumber(
                    'dashboardDetected',
                    data.detectedReports
                );

                updateNumber(
                    'socialDetectedReports',
                    data.detectedReports
                );

            }


            /*
             * Priority statistics.
             */

            if (data.priority) {

                updateNumber(
                    'criticalIncidents',
                    data.priority.critical
                );

                updateNumber(
                    'priorityCritical',
                    data.priority.critical
                );

                updateNumber(
                    'priorityHigh',
                    data.priority.high
                );

                updateNumber(
                    'priorityMedium',
                    data.priority.medium
                );

                updateNumber(
                    'priorityLow',
                    data.priority.low
                );

            }


            /*
             * Add live indicator.
             */

            document.body.classList.add(
                'smert-live-connected'
            );

        })

        .catch(function (error) {

            console.log(
                'SMERT live update error:',
                error
            );

            document.body.classList.remove(
                'smert-live-connected'
            );

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Initial Refresh
    |--------------------------------------------------------------------------
    */

    refreshSMERTStats();


    /*
    |--------------------------------------------------------------------------
    | Refresh Every 5 Seconds
    |--------------------------------------------------------------------------
    */

    setInterval(
        refreshSMERTStats,
        5000
    );


})();

</script>


<?php

/*
|--------------------------------------------------------------------------
| FOOTER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/includes/footer.php';

?>
