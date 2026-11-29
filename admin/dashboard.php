

<?php









if (session_status() === PHP_SESSION_NONE) {

session_start();

}

// Use Philippine Standard Time throughout this dashboard.
date_default_timezone_set('Asia/Manila');









require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/header.php';




echo '<link rel="stylesheet" href="../assets/smert-theme.css?v=20261020">';








if (function_exists('requireAdmin')) {



requireAdmin();



} elseif (function_exists('require_admin')) {



require_admin();



} else {






if (

!isset($_SESSION['user_id']) ||

!isset($_SESSION['role'])

) {



header('Location: ../login.php');

exit;



}



if (

strtolower((string) $_SESSION['role']) !== 'admin'

) {



header('Location: ../login.php');

exit;



}

}








$db = null;

$dbType = null;








if (

isset($pdo) &&

$pdo instanceof PDO

) {



$db = $pdo;

$dbType = 'pdo';



}








elseif (

isset($conn) &&

$conn instanceof mysqli

) {



$db = $conn;

$dbType = 'mysqli';



}

// Keep MySQL TIMESTAMP values aligned with Philippine time.
try {
    if ($dbType === 'pdo' && $db instanceof PDO) {
        $db->exec("SET time_zone = '+08:00'");
    } elseif ($dbType === 'mysqli' && $db instanceof mysqli) {
        $db->query("SET time_zone = '+08:00'");
    }
} catch (Throwable $e) {
    error_log('SMERT Dashboard Timezone Error: ' . $e->getMessage());
}









function dashboardQuery($sql)

{

global $db, $dbType;



if (!$db) {

return false;

}



try {



if ($dbType === 'pdo') {



return $db->query($sql);



}



if ($dbType === 'mysqli') {



return $db->query($sql);



}



} catch (Throwable $e) {






error_log(

'SMERT Dashboard Query Error: ' .

$e->getMessage()

);



return false;



}



return false;

}








function dashboardCount($sql)

{

$result = dashboardQuery($sql);



if (!$result) {

return 0;

}








if ($result instanceof PDOStatement) {



$row = $result->fetch(

PDO::FETCH_ASSOC

);



return isset($row['total'])

? (int) $row['total']

: 0;



}








$row = $result->fetch_assoc();



return isset($row['total'])

? (int) $row['total']

: 0;

}








function dashboardRows($sql)

{

$result = dashboardQuery($sql);



if (!$result) {

return [];

}



$rows = [];








if ($result instanceof PDOStatement) {



while (

$row = $result->fetch(

PDO::FETCH_ASSOC

)

) {



$rows[] = $row;



}



return $rows;



}








while (

$row = $result->fetch_assoc()

) {



$rows[] = $row;



}



return $rows;

}








if (!function_exists('e')) {



function e($value)

{



return htmlspecialchars(

(string) $value,

ENT_QUOTES,

'UTF-8'

);



}



}








function dashboardFormatTime($value)
{
    if (empty($value)) {
        return '';
    }

    try {
        $date = new DateTimeImmutable(
            (string) $value,
            new DateTimeZone('Asia/Manila')
        );
        return $date->setTimezone(
            new DateTimeZone('Asia/Manila')
        )->format('M d, Y h:i A');
    } catch (Throwable $e) {
        error_log('SMERT Dashboard Date Error: ' . $e->getMessage());
        return '';
    }
}

$adminName =

$_SESSION['name']

?? $_SESSION['username']

?? $_SESSION['full_name']

?? 'Administrator';













$totalIncidents = dashboardCount(

"SELECT COUNT(*) AS total

FROM incidents"

);








$pendingIncidents = dashboardCount(

"SELECT COUNT(*) AS total

FROM incidents

WHERE LOWER(status)

IN (

'pending',

'reported',

'new'

)"

);








$activeIncidents = dashboardCount(

"SELECT COUNT(*) AS total

FROM incidents

WHERE LOWER(status)

IN (

'assigned',

'responding',

'in_progress',

'ongoing'

)"

);








$resolvedIncidents = dashboardCount(

"SELECT COUNT(*) AS total

FROM incidents

WHERE LOWER(status)

IN (

'resolved',

'completed',

'closed'

)"

);








$totalResponders = dashboardCount(

"SELECT COUNT(*) AS total

FROM users

WHERE LOWER(role) = 'responder'"

);








$recentIncidents = dashboardRows(

"SELECT

id,

title,

description,

location,

status,

created_at,

source,

facebook_post_url

FROM incidents

ORDER BY created_at DESC

LIMIT 8"

);








$notifications = dashboardRows(

"SELECT *

FROM notifications

ORDER BY created_at DESC

LIMIT 5"

);



?>



<main class="admin-dashboard">










<section class="dashboard-header">



<div class="dashboard-header-content">



<div>



<span class="dashboard-eyebrow">


</span>



<h1>

Admin Dashboard

</h1>



<p>

Welcome back,

<?= e($adminName) ?>.

Monitor emergency incidents and response activities.

</p>



</div>





<div class="dashboard-header-actions">



<a

href="incidents.php"

class="btn btn-primary"

>

View Incidents

</a>





<a

href="users.php"

class="btn btn-secondary"

>

Manage Responders

</a>



</div>



</div>



</section>












<section class="dashboard-stats">








<div class="stat-card stat-total">



<div class="stat-card-icon">

<span>!</span>

</div>



<div class="stat-card-content">



<span class="stat-label">

Total Incidents

</span>



<strong class="stat-value">

<?= e($totalIncidents) ?>

</strong>



</div>



</div>










<div class="stat-card stat-pending">



<div class="stat-card-icon">

<span>!</span>

</div>



<div class="stat-card-content">



<span class="stat-label">

Pending Incidents

</span>



<strong class="stat-value">

<?= e($pendingIncidents) ?>

</strong>



</div>



</div>










<div class="stat-card stat-active">



<div class="stat-card-icon">

<span>↻</span>

</div>



<div class="stat-card-content">



<span class="stat-label">

Active Responses

</span>



<strong class="stat-value">

<?= e($activeIncidents) ?>

</strong>



</div>



</div>










<div class="stat-card stat-resolved">



<div class="stat-card-icon">

<span>✓</span>

</div>



<div class="stat-card-content">



<span class="stat-label">

Resolved

</span>



<strong class="stat-value">

<?= e($resolvedIncidents) ?>

</strong>



</div>



</div>










<div class="stat-card stat-responders">



<div class="stat-card-icon">

<span>👥</span>

</div>



<div class="stat-card-content">



<span class="stat-label">

Responders

</span>



<strong class="stat-value">

<?= e($totalResponders) ?>

</strong>



</div>



</div>





</section>












<section class="dashboard-grid">










<div class="dashboard-panel incidents-panel">



<div class="panel-header">



<div>



<span class="panel-eyebrow">


</span>



<h2>

Recent Incidents

</h2>



</div>





<a

href="incidents.php"

class="panel-link"

>

View All

</a>



</div>







<div class="incident-list">



<?php if (empty($recentIncidents)): ?>



<div class="empty-state">



<div class="empty-state-icon">

✓

</div>



<h3>

No incidents found

</h3>



<p>

There are currently no recorded incidents.

</p>



</div>



<?php else: ?>





<?php foreach (

$recentIncidents

as $incident

): ?>





<?php



$status = strtolower(

trim(

$incident['status']

?? 'pending'

)

);





$statusClass =

'status-default';





if (

in_array(

$status,

[

'pending',

'reported',

'new'

],

true

)

) {



$statusClass =

'status-pending';



}



elseif (

in_array(

$status,

[

'assigned',

'responding',

'in_progress',

'ongoing'

],

true

)

) {



$statusClass =

'status-active';



}



elseif (

in_array(

$status,

[

'resolved',

'completed',

'closed'

],

true

)

) {



$statusClass =

'status-resolved';



}



?>





<a

href="incidents.php?id=<?= e(

$incident['id'] ?? ''

) ?>"

class="incident-item"

>



<div class="incident-item-main">



<div class="incident-item-title">



<?= e(

$incident['title']

?? 'Emergency Incident'

) ?>



</div>





<?php if (

!empty(

$incident['location']

)

): ?>



<div class="incident-item-location">



<?= e(

$incident['location']

) ?>



</div>



<?php endif; ?>





<?php




if (

strtolower(

$incident['source']

?? ''

) === 'facebook'

):

?>



<span class="incident-source facebook-source">

Facebook

</span>



<?php else: ?>



<span class="incident-source">

Manual Report

</span>



<?php endif; ?>





</div>







<div class="incident-item-meta">



<span

class="incident-status <?= e(

$statusClass

) ?>"

>



<?= e(

ucfirst(

str_replace(

'_',

' ',

$status

)

)

) ?>



</span>





<?php if (

!empty(

$incident['created_at']

)

): ?>



<time>



<?= e(

dashboardFormatTime($incident['created_at'])

) ?>



</time>



<?php endif; ?>





</div>



</a>





<?php endforeach; ?>





<?php endif; ?>



</div>



</div>












<aside class="dashboard-panel notifications-panel">



<div class="panel-header">



<div>



<span class="panel-eyebrow">


</span>



<h2>

Notifications

</h2>



</div>





<a

href="incidents.php"

class="panel-link"

>

Incidents

</a>



</div>







<div class="notification-list">



<?php if (

empty($notifications)

): ?>



<div class="empty-state empty-notification">



<div class="empty-state-icon">

✓

</div>



<h3>

All caught up

</h3>



<p>

No new notifications at this time.

</p>



</div>



<?php else: ?>





<?php foreach (

$notifications

as $notification

): ?>





<?php



$notificationTitle =

$notification['title']

?? $notification['message']

?? 'System Notification';





$notificationMessage =

$notification['message']

?? '';





$notificationType =

strtolower(

$notification['type']

?? 'info'

);



?>





<div class="notification-item">



<div class="notification-icon">



<?php



if (

$notificationType === 'danger'

) {



echo '!';



}



elseif (

$notificationType === 'warning'

) {



echo '!';



}



elseif (

$notificationType === 'success'

) {



echo '✓';



}



else {



echo 'i';



}



?>



</div>





<div class="notification-content">



<strong>



<?= e(

$notificationTitle

) ?>



</strong>





<?php if (

$notificationMessage !==

$notificationTitle

): ?>



<p>



<?= e(

$notificationMessage

) ?>



</p>



<?php endif; ?>





<?php if (

!empty(

$notification['created_at']

)

): ?>



<time>



<?= e(

dashboardFormatTime($notification['created_at'])

) ?>



</time>



<?php endif; ?>



</div>



</div>





<?php endforeach; ?>





<?php endif; ?>



</div>



</aside>



</section>












<section class="dashboard-panel quick-actions-panel">





<div class="panel-header">



<div>



<span class="panel-eyebrow">


</span>



<h2>

Quick Actions

</h2>



</div>



</div>












<div class="facebook-fetch-box">



<div class="facebook-fetch-title">



<strong>

Facebook Monitoring

</strong>



<small>

Automatically checks for new Facebook posts

without refreshing this dashboard.

</small>



</div>





<button

type="button"

id="fetchFacebookBtn"

class="btn btn-primary"

>



<span id="fetchFacebookIcon">

↻

</span>



<span id="fetchFacebookText">

Fetch Facebook Posts

</span>



</button>





<div

id="facebookFetchStatus"

class="facebook-fetch-status"

style="display:none;"

></div>



</div>












<div class="quick-actions">





<a

href="incidents.php"

class="quick-action"

>



<span class="quick-action-icon">

!

</span>



<span class="quick-action-content">



<strong>

Manage Incidents

</strong>



<small>

View and manage emergency reports

</small>



</span>



</a>







<a

href="users.php"

class="quick-action"

>



<span class="quick-action-icon">

+

</span>



<span class="quick-action-content">



<strong>

Manage Responders

</strong>



<small>

Create and manage responder accounts

</small>



</span>



</a>







<a

href="reports.php"

class="quick-action"

>



<span class="quick-action-icon">

≡

</span>



<span class="quick-action-content">



<strong>

View Reports

</strong>



<small>

Review emergency response reports

</small>



</span>



</a>







<a

href="settings.php"

class="quick-action"

>



<span class="quick-action-icon">

⚙

</span>



<span class="quick-action-content">



<strong>

System Settings

</strong>



<small>

Configure SMERT system settings

</small>



</span>



</a>





</div>



</section>





</main>












<script>



document.addEventListener(

'DOMContentLoaded',

function () {








const fetchButton =

document.getElementById(

'fetchFacebookBtn'

);





const fetchText =

document.getElementById(

'fetchFacebookText'

);





const fetchIcon =

document.getElementById(

'fetchFacebookIcon'

);





const fetchStatus =

document.getElementById(

'facebookFetchStatus'

);








if (!fetchButton) {

return;

}








const FETCH_INTERVAL =

2000;








let fetchRunning =

false;





let fetchTimer =

null;








async function fetchFacebookPosts()

{








if (fetchRunning) {



return;



}





fetchRunning =

true;








fetchButton.disabled =

true;





if (fetchText) {



fetchText.textContent =

'Fetching...';



}





if (fetchIcon) {



fetchIcon.textContent =

'⟳';



}








if (fetchStatus) {



fetchStatus.style.display =

'block';



fetchStatus.className =

'facebook-fetch-status loading';



fetchStatus.textContent =

'Checking Facebook posts...';



}





try {








const response =

await fetch(

'../api/facebook_fetch.php?_=' +

Date.now(),

{

method: 'GET',



credentials:

'same-origin',



cache:

'no-store',



headers: {



'Accept':

'application/json',



'X-Requested-With':

'XMLHttpRequest'



}



}

);








if (!response.ok) {



throw new Error(

'Server returned HTTP ' +

response.status

);



}








const contentType =

response.headers.get(

'content-type'

) || '';





if (

!contentType

.toLowerCase()

.includes(

'application/json'

)

) {



const responseText =

await response.text();





throw new Error(

'Facebook API did not return JSON. ' +

(

responseText

? responseText.substring(

0,

200

)

: ''

)

);



}








const data =

await response.json();








if (!data.success) {



throw new Error(

data.message ||

data.facebook_error ||

'Facebook fetch failed.'

);



}








const imported =

Number(

data.imported || 0

);





const skipped =

Number(

data.skipped_duplicates || 0

);





const failed =

Number(

data.failed || 0

);





const total =

Number(

data.total_facebook_posts || 0

);








if (fetchStatus) {



fetchStatus.style.display =

'block';





fetchStatus.className =

'facebook-fetch-status success';





fetchStatus.innerHTML =

'<strong>' +

'Fetch completed.' +

'</strong>' +



'<br>' +



'Facebook posts checked: ' +

total +



'<br>' +



'New incidents imported: ' +

imported +



'<br>' +



'Duplicates skipped: ' +

skipped +



'<br>' +



'Failed: ' +

failed +



'<br>' +



'<small>' +

'Next automatic fetch in 2 seconds.' +

'</small>';



}





}





catch (error) {








console.error(

'Automatic Facebook Fetch Error:',

error

);








if (fetchStatus) {



fetchStatus.style.display =

'block';





fetchStatus.className =

'facebook-fetch-status error';





fetchStatus.innerHTML =

'<strong>' +

'Fetch failed.' +

'</strong>' +



'<br>' +



escapeHtml(

error.message ||

'Unable to fetch Facebook posts.'

) +



'<br>' +



'<small>' +

'The system will automatically retry.' +

'</small>';



}



}





finally {








fetchRunning =

false;





fetchButton.disabled =

false;





if (fetchText) {



fetchText.textContent =

'Fetch Facebook Posts';



}





if (fetchIcon) {



fetchIcon.textContent =

'↻';



}








scheduleNextFetch();



}



}








function scheduleNextFetch()

{








if (fetchTimer) {



clearTimeout(

fetchTimer

);



fetchTimer =

null;



}








fetchTimer =

setTimeout(

function () {



fetchFacebookPosts();



},

FETCH_INTERVAL

);



}








fetchButton.addEventListener(

'click',

function () {








if (fetchTimer) {



clearTimeout(

fetchTimer

);



fetchTimer =

null;



}








fetchFacebookPosts();



}

);








setTimeout(

function () {



if (!fetchRunning) {



fetchButton.click();



}



},

500

);








function escapeHtml(value)

{



const div =

document.createElement(

'div'

);





div.textContent =

String(value);





return div.innerHTML;



}





}

);



</script>





<?php






require_once __DIR__ . '/../includes/footer.php';



?>