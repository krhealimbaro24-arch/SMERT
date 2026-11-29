

<?php

/**

 * ============================================================

 * SMERT - AGENCY RESPONSE GROUPS AND CIVILIAN TEAM MEMBERS

 * ============================================================

 * File: responder/responder_groups.php

 *

 * Features:

 * - Responder authentication

 * - Create and manage only groups owned by the logged-in responder

 * - Add civilian/team members

 * - Record member name, age, and address

 * - Remove members

 * - Activate/deactivate groups

 * - PDO and MySQLi database compatibility

 * - CSRF protection

 * - Responsive dark blue interface

 *

 * IMPORTANT:

 * Group members do not need SMERT login accounts.

 * ============================================================

 */



if (session_status() !== PHP_SESSION_ACTIVE) {

    session_start();

}



require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../includes/auth.php';



/*

|--------------------------------------------------------------------------

| RESPONDER AUTHENTICATION

|--------------------------------------------------------------------------

*/



if (function_exists('requireResponder')) {

    requireResponder();

} elseif (function_exists('require_responder')) {

    require_responder();

} else {

    if (

        !isset($_SESSION['user_id'], $_SESSION['role']) ||

        strtolower((string) $_SESSION['role']) !== 'responder'

    ) {

        header('Location: ../login.php');

        exit;

    }

}



/*

|--------------------------------------------------------------------------

| HTML ESCAPING

|--------------------------------------------------------------------------

*/



if (!function_exists('smert_rg_e')) {

    function smert_rg_e($value): string

    {

        return htmlspecialchars(

            (string) $value,

            ENT_QUOTES | ENT_SUBSTITUTE,

            'UTF-8'

        );

    }

}



/*

|--------------------------------------------------------------------------

| DATABASE CONNECTION

|--------------------------------------------------------------------------

*/



$db = null;

$dbType = null;



if (isset($pdo) && $pdo instanceof PDO) {

    $db = $pdo;

    $dbType = 'pdo';

} elseif (isset($conn) && $conn instanceof mysqli) {

    $db = $conn;

    $dbType = 'mysqli';

}



if (!$db) {

    http_response_code(500);

    exit('Database connection is not available.');

}



/*

|--------------------------------------------------------------------------

| DATABASE HELPERS

|--------------------------------------------------------------------------

*/



if (!function_exists('smertRgExec')) {

    function smertRgExec(string $sql, array $params = [])

    {

        global $db, $dbType;



        if ($dbType === 'pdo') {

            $statement = $db->prepare($sql);

            $statement->execute($params);



            return $statement;

        }



        $statement = $db->prepare($sql);



        if (!$statement) {

            throw new RuntimeException(

                'Database query could not be prepared.'

            );

        }



        if (!empty($params)) {

            $types = '';



            foreach ($params as $value) {

                if (is_int($value)) {

                    $types .= 'i';

                } elseif (is_float($value)) {

                    $types .= 'd';

                } else {

                    $types .= 's';

                }

            }



            $statement->bind_param($types, ...$params);

        }



        $statement->execute();



        return $statement;

    }

}



if (!function_exists('smertRgAll')) {

    function smertRgAll(string $sql, array $params = []): array

    {

        global $dbType;



        $statement = smertRgExec($sql, $params);



        if ($dbType === 'pdo') {

            return $statement->fetchAll(PDO::FETCH_ASSOC);

        }



        $result = $statement->get_result();



        if (!$result) {

            return [];

        }



        return $result->fetch_all(MYSQLI_ASSOC);

    }

}



if (!function_exists('smertRgOne')) {

    function smertRgOne(

        string $sql,

        array $params = []

    ): ?array {

        $rows = smertRgAll($sql, $params);



        return $rows[0] ?? null;

    }

}



if (!function_exists('smertRgRedirect')) {

    function smertRgRedirect(): void

    {

        header('Location: responder_groups.php');

        exit;

    }

}



/*

|--------------------------------------------------------------------------

| CSRF TOKEN

|--------------------------------------------------------------------------

*/



if (empty($_SESSION['smert_rg_csrf'])) {

    $_SESSION['smert_rg_csrf'] = bin2hex(random_bytes(32));

}



$csrf = $_SESSION['smert_rg_csrf'];

$error = '';



/*

|--------------------------------------------------------------------------

| PROCESS FORM SUBMISSIONS

|--------------------------------------------------------------------------

*/



if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $submittedToken = (string) ($_POST['csrf_token'] ?? '');



        if (!hash_equals($csrf, $submittedToken)) {

            throw new RuntimeException(

                'Security token expired. Refresh the page and try again.'

            );

        }



        $action = (string) ($_POST['action'] ?? '');



        /*

        |------------------------------------------------------------------

        | CREATE GROUP

        |------------------------------------------------------------------

        */



        if ($action === 'create_group') {

            $name = trim((string) ($_POST['name'] ?? ''));

            $description = trim(

                (string) ($_POST['description'] ?? '')

            );



            if ($name === '') {

                throw new RuntimeException(

                    'Enter a group name.'

                );

            }



            if (mb_strlen($name) > 120) {

                throw new RuntimeException(

                    'Group name must be 120 characters or fewer.'

                );

            }



            if (mb_strlen($description) > 1000) {

                throw new RuntimeException(

                    'Description must be 1000 characters or fewer.'

                );

            }



            // Group names only need to be unique for this responder.

            $existingGroup = smertRgOne(

                'SELECT id

                 FROM responder_groups

                 WHERE name = ?

                   AND created_by = ?

                 LIMIT 1',

                [$name, (int) $_SESSION['user_id']]

            );



            if ($existingGroup) {

                throw new RuntimeException(

                    'A group with that name already exists.'

                );

            }



            smertRgExec(

                'INSERT INTO responder_groups

                    (

                        name,

                        description,

                        is_active,

                        created_by,

                        created_at,

                        updated_at

                    )

                 VALUES (?, ?, 1, ?, NOW(), NOW())',

                [

                    $name,

                    $description !== '' ? $description : null,

                    (int) $_SESSION['user_id']

                ]

            );



            $_SESSION['smert_rg_flash'] =

                'Response group created successfully.';



            smertRgRedirect();

        }



        /*

        |------------------------------------------------------------------

        | ADD GROUP MEMBER

        |------------------------------------------------------------------

        */



        if ($action === 'add_member') {

            $groupId = filter_var(

                $_POST['group_id'] ?? null,

                FILTER_VALIDATE_INT

            );



            $fullName = trim(

                (string) ($_POST['full_name'] ?? '')

            );



            $age = filter_var(

                $_POST['age'] ?? null,

                FILTER_VALIDATE_INT

            );



            $address = trim(

                (string) ($_POST['address'] ?? '')

            );



            if ($groupId === false || $groupId === null || $groupId < 1) {

                throw new RuntimeException(

                    'Select a valid response group.'

                );

            }



            if (

                $fullName === '' ||

                mb_strlen($fullName) > 160

            ) {

                throw new RuntimeException(

                    'Enter the member full name (maximum 160 characters).'

                );

            }



            if (

                $age === false ||

                $age === null ||

                $age < 1 ||

                $age > 120

            ) {

                throw new RuntimeException(

                    'Enter a valid age between 1 and 120.'

                );

            }



            if (

                $address === '' ||

                mb_strlen($address) > 1000

            ) {

                throw new RuntimeException(

                    'Enter the member address (maximum 1000 characters).'

                );

            }



            // Responders may add members only to their own active groups.

            $activeGroup = smertRgOne(

                'SELECT id

                 FROM responder_groups

                 WHERE id = ?

                   AND created_by = ?

                   AND is_active = 1

                 LIMIT 1',

                [(int) $groupId, (int) $_SESSION['user_id']]

            );



            if (!$activeGroup) {

                throw new RuntimeException(

                    'Choose an active response group.'

                );

            }



            smertRgExec(

                'INSERT INTO responder_group_people

                    (

                        group_id,

                        full_name,

                        age,

                        address,

                        added_by,

                        created_at

                    )

                 VALUES (?, ?, ?, ?, ?, NOW())',

                [

                    (int) $groupId,

                    $fullName,

                    (int) $age,

                    $address,

                    (int) $_SESSION['user_id']

                ]

            );



            $_SESSION['smert_rg_flash'] =

                'Member added to the response group successfully.';



            smertRgRedirect();

        }



        /*

        |------------------------------------------------------------------

        | REMOVE GROUP MEMBER

        |------------------------------------------------------------------

        */



        if ($action === 'remove_member') {

            $memberId = filter_var(

                $_POST['member_id'] ?? null,

                FILTER_VALIDATE_INT

            );



            if (

                $memberId === false ||

                $memberId === null ||

                $memberId < 1

            ) {

                throw new RuntimeException(

                    'Invalid member.'

                );

            }



            // A responder can remove only members they added to their own group.

            $existingMember = smertRgOne(

                'SELECT p.id

                 FROM responder_group_people p

                 INNER JOIN responder_groups g ON g.id = p.group_id

                 WHERE p.id = ?

                   AND p.added_by = ?

                   AND g.created_by = ?

                 LIMIT 1',

                [(int) $memberId, (int) $_SESSION['user_id'], (int) $_SESSION['user_id']]

            );



            if (!$existingMember) {

                throw new RuntimeException(

                    'The selected member could not be found.'

                );

            }



            smertRgExec(

                'DELETE p

                 FROM responder_group_people p

                 INNER JOIN responder_groups g ON g.id = p.group_id

                 WHERE p.id = ?

                   AND p.added_by = ?

                   AND g.created_by = ?',

                [(int) $memberId, (int) $_SESSION['user_id'], (int) $_SESSION['user_id']]

            );



            $_SESSION['smert_rg_flash'] =

                'Member removed from the group.';



            smertRgRedirect();

        }



        /*

        |------------------------------------------------------------------

        | ACTIVATE / DEACTIVATE GROUP

        |------------------------------------------------------------------

        */



        if ($action === 'toggle_group') {

            $groupId = filter_var(

                $_POST['group_id'] ?? null,

                FILTER_VALIDATE_INT

            );



            $active = (int) ($_POST['is_active'] ?? 0) === 1

                ? 1

                : 0;



            if (

                $groupId === false ||

                $groupId === null ||

                $groupId < 1

            ) {

                throw new RuntimeException(

                    'Invalid response group.'

                );

            }



            // Prevent changing the status of another responder's group.

            $existingGroup = smertRgOne(

                'SELECT id

                 FROM responder_groups

                 WHERE id = ?

                   AND created_by = ?

                 LIMIT 1',

                [(int) $groupId, (int) $_SESSION['user_id']]

            );



            if (!$existingGroup) {

                throw new RuntimeException(

                    'The selected group could not be found.'

                );

            }



            smertRgExec(

                'UPDATE responder_groups

                 SET is_active = ?,

                     updated_at = NOW()

                 WHERE id = ?',

                [$active, (int) $groupId]

            );



            $_SESSION['smert_rg_flash'] = $active

                ? 'Response group activated.'

                : 'Response group deactivated.';



            smertRgRedirect();

        }



        throw new RuntimeException(

            'Unknown action.'

        );



    } catch (Throwable $exception) {

        error_log(

            'SMERT responder groups error: ' .

            $exception->getMessage()

        );



        $error = $exception instanceof RuntimeException

            ? $exception->getMessage()

            : 'An unexpected error occurred. Please try again.';

    }

}



/*

|--------------------------------------------------------------------------

| FLASH MESSAGE

|--------------------------------------------------------------------------

*/



$success = (string) (

    $_SESSION['smert_rg_flash'] ?? ''

);



unset($_SESSION['smert_rg_flash']);



/*

|--------------------------------------------------------------------------

| LOAD GROUPS

|--------------------------------------------------------------------------

*/



$groups = [];

$people = [];

$peopleByGroup = [];



try {

    $responderId = (int) $_SESSION['user_id'];



    // Show only groups created by the currently logged-in responder.

    // Count only members added by that responder as well.

    $groups = smertRgAll(

        'SELECT

            g.id,

            g.name,

            g.description,

            g.is_active,

            g.created_at,

            COUNT(p.id) AS member_count

         FROM responder_groups g

         LEFT JOIN responder_group_people p

            ON p.group_id = g.id

           AND p.added_by = ?

         WHERE g.created_by = ?

         GROUP BY

            g.id,

            g.name,

            g.description,

            g.is_active,

            g.created_at

         ORDER BY

            g.is_active DESC,

            g.name ASC',

        [$responderId, $responderId]

    );



    // Show only members added by this responder and belonging to their groups.

    $people = smertRgAll(

        'SELECT

            p.id AS member_id,

            p.group_id,

            p.full_name,

            p.age,

            p.address,

            p.created_at,

            g.name AS group_name

         FROM responder_group_people p

         INNER JOIN responder_groups g

            ON g.id = p.group_id

         WHERE p.added_by = ?

           AND g.created_by = ?

         ORDER BY

            g.name ASC,

            p.full_name ASC',

        [$responderId, $responderId]

    );



    foreach ($people as $person) {

        $groupId = (int) $person['group_id'];



        if (!isset($peopleByGroup[$groupId])) {

            $peopleByGroup[$groupId] = [];

        }



        $peopleByGroup[$groupId][] = $person;

    }



} catch (Throwable $exception) {

    error_log(

        'SMERT responder groups loading error: ' .

        $exception->getMessage()

    );



    $error = $error !== ''

        ? $error

        : 'Unable to load response groups. Check the database tables and try again.';

}



/*

|--------------------------------------------------------------------------

| PAGE HEADER

|--------------------------------------------------------------------------

*/



$pageTitle = 'Agency Response Groups';



$header = is_file(__DIR__ . '/header.php')

    ? __DIR__ . '/header.php'

    : __DIR__ . '/../includes/header.php';



if (is_file($header)) {

    require_once $header;

}



$activeGroups = array_values(

    array_filter(

        $groups,

        static fn($group) =>

            (int) $group['is_active'] === 1

    )

);

?>



<style>

/* ============================================================

   SMERT AGENCY RESPONSE GROUPS

   DARK BLUE THEME

   ============================================================ */



.rg-wrap,

.rg-wrap * {

    box-sizing: border-box;

}



.rg-wrap {

    width: 100%;

    max-width: 1280px;

    margin: 28px auto;

    padding: 0 18px 48px;

    color: #1e293b;

}



/* HERO */



.rg-hero {

    position: relative;

    overflow: hidden;

    background: linear-gradient(

        135deg,

        #08172e 0%,

        #102e55 50%,

        #1d4ed8 100%

    );

    color: #ffffff;

    padding: 30px;

    border-radius: 18px;

    margin-bottom: 24px;

    box-shadow: 0 12px 30px rgba(8, 23, 46, 0.18);

}



.rg-hero::after {

    content: "";

    position: absolute;

    width: 220px;

    height: 220px;

    right: -70px;

    top: -100px;

    border: 30px solid rgba(255, 255, 255, 0.07);

    border-radius: 50%;

    pointer-events: none;

}



.rg-hero h1 {

    position: relative;

    z-index: 1;

    margin: 0 0 10px;

    font-size: clamp(25px, 4vw, 34px);

    font-weight: 800;

    letter-spacing: -0.5px;

}



.rg-hero p {

    position: relative;

    z-index: 1;

    max-width: 900px;

    margin: 0;

    color: #e2eaf7;

    font-size: 14px;

    line-height: 1.8;

}



/* LAYOUT */



.rg-grid {

    display: grid;

    grid-template-columns: minmax(280px, 370px) minmax(0, 1fr);

    gap: 22px;

    align-items: start;

}



/* CARDS */



.rg-card {

    min-width: 0;

    padding: 23px;

    margin-bottom: 20px;

    background: #ffffff;

    border: 1px solid #dce5f0;

    border-radius: 16px;

    box-shadow: 0 6px 24px rgba(15, 42, 77, 0.055);

}



.rg-card h2 {

    margin: 0 0 18px;

    color: #102a4c;

    font-size: 20px;

    font-weight: 800;

    line-height: 1.4;

}



.rg-card hr {

    height: 0;

    border: 0;

    border-top: 1px solid #dbe4f0;

    margin: 24px 0;

}



/* FORM FIELDS */



.rg-field {

    margin-bottom: 16px;

}



.rg-field label {

    display: block;

    margin-bottom: 7px;

    color: #263b55;

    font-size: 13px;

    font-weight: 750;

}



.rg-field input,

.rg-field select,

.rg-field textarea {

    display: block;

    width: 100%;

    padding: 12px 13px;

    border: 1px solid #cbd5e1;

    border-radius: 9px;

    background: #ffffff;

    color: #172b45;

    font: inherit;

    font-size: 14px;

    transition:

        border-color 0.2s ease,

        box-shadow 0.2s ease;

}



.rg-field input::placeholder,

.rg-field textarea::placeholder {

    color: #94a3b8;

}



.rg-field input:focus,

.rg-field select:focus,

.rg-field textarea:focus {

    outline: none;

    border-color: #1d4ed8;

    box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.13);

}



.rg-field textarea {

    min-height: 88px;

    resize: vertical;

}



/* BUTTONS */



.rg-btn {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    gap: 7px;

    min-height: 42px;

    padding: 11px 16px;

    border: 1px solid transparent;

    border-radius: 9px;

    background: #123968;

    color: #ffffff;

    font-family: inherit;

    font-size: 13px;

    font-weight: 750;

    text-align: center;

    text-decoration: none;

    cursor: pointer;

    transition:

        *background* 0.2s ease,

        box-shadow 0.2s ease,

        transform 0.2s ease;

}



.rg-btn:hover {

    background: #08172e;

    color: #ffffff;

    box-shadow: 0 5px 13px rgba(8, 23, 46, 0.18);

}



.rg-btn:active {

    transform: translateY(1px);

}



.rg-btn:focus-visible {

    outline: 3px solid #93c5fd;

    outline-offset: 3px;

}



.rg-btn.secondary {

    background: #334155;

    color: #ffffff;

}



.rg-btn.secondary:hover {

    background: #1e293b;

}



.rg-btn.small {

    min-height: 34px;

    padding: 7px 11px;

    font-size: 12px;

}



/* ALERTS */



.rg-alert {

    padding: 13px 16px;

    margin-bottom: 18px;

    border-radius: 10px;

    font-size: 14px;

    line-height: 1.6;

}



.rg-alert.ok {

    background: #eff6ff;

    color: #1e40af;

    border: 1px solid #bfdbfe;

}



.rg-alert.err {

    background: #fef2f2;

    color: #991b1b;

    border: 1px solid #fecaca;

}



/* GROUP LIST */



.rg-list {

    display: grid;

    gap: 16px;

}



.rg-item {

    min-width: 0;

    overflow: hidden;

    background: #ffffff;

    border: 1px solid #dbe4f0;

    border-radius: 13px;

    transition:

        border-color 0.2s ease,

        box-shadow 0.2s ease;

}



.rg-item:hover {

    border-color: #b8cce8;

    box-shadow: 0 7px 20px rgba(15, 42, 77, 0.065);

}



/* GROUP HEADING */



.rg-head {

    display: flex;

    align-items: flex-start;

    justify-content: space-between;

    gap: 14px;

    padding: 18px;

    background: #f1f5fb;

    border-bottom: 1px solid #e2eaf4;

}



.rg-head h3 {

    margin: 0 0 7px;

    color: #102a4c;

    font-size: 17px;

    font-weight: 800;

    overflow-wrap: anywhere;

}



.rg-head > div:first-child {

    min-width: 0;

}



.rg-head > div:last-child {

    flex-shrink: 0;

}



/* MUTED TEXT */



.rg-muted {

    color: #64748b;

    font-size: 13px;

    line-height: 1.65;

    overflow-wrap: anywhere;

}



/* MEMBER COUNT */



.rg-pill {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding: 6px 11px;

    border: 1px solid #bfdbfe;

    border-radius: 50px;

    background: #dbeafe;

    color: #123968;

    font-size: 12px;

    font-weight: 800;

    white-space: nowrap;

}



/* MEMBER SECTION */



.rg-persons {

    padding: 12px 18px;

    background: #ffffff;

}



.rg-person {

    display: flex;

    align-items: flex-start;

    justify-content: space-between;

    gap: 14px;

    padding: 15px 0;

    border-bottom: 1px solid #edf2f7;

}



.rg-person:last-child {

    border-bottom: 0;

}



.rg-person > div {

    min-width: 0;

    flex: 1;

}



.rg-person strong {

    display: block;

    margin-bottom: 5px;

    color: #102a4c;

    font-size: 14px;

    font-weight: 800;

    overflow-wrap: anywhere;

}



.rg-person .rg-muted {

    margin-top: 2px;

}



.rg-person form {

    flex-shrink: 0;

    margin: 0;

}



/* EMPTY STATE */



.rg-empty {

    padding: 24px 18px;

    border: 1px dashed #cbd5e1;

    border-radius: 11px;

    background: #f1f5fb;

    color: #64748b;

    font-size: 14px;

    line-height: 1.7;

    text-align: center;

}



/* RESPONSIVE TABLET */



@media (max-width: 1000px) {

    .rg-grid {

        grid-template-columns: minmax(260px, 320px) minmax(0, 1fr);

        gap: 16px;

    }



    .rg-card {

        padding: 18px;

    }



    .rg-head {

        flex-wrap: wrap;

    }

}



/* RESPONSIVE MOBILE */



@media (max-width: 760px) {

    .rg-wrap {

        margin: 18px auto;

        padding: 0 13px 32px;

    }



    .rg-grid {

        grid-template-columns: minmax(0, 1fr);

    }



    .rg-hero {

        padding: 23px 20px;

        border-radius: 14px;

    }



    .rg-card {

        padding: 18px;

        border-radius: 13px;

    }



    .rg-head {

        flex-direction: column;

        align-items: stretch;

    }



    .rg-head > div:last-child {

        display: flex;

        flex-wrap: wrap;

        align-items: center;

    }



    .rg-person {

        align-items: flex-start;

    }

}



/* SMALL MOBILE */



@media (max-width: 420px) {

    .rg-wrap {

        padding-right: 10px;

        padding-left: 10px;

    }



    .rg-hero {

        padding: 20px 16px;

    }



    .rg-card {

        padding: 15px;

    }



    .rg-head {

        padding: 15px;

    }



    .rg-persons {

        padding: 10px 14px;

    }



    .rg-person {

        flex-direction: column;

    }



    .rg-person form {

        width: 100%;

    }



    .rg-person form .rg-btn {

        width: 100%;

    }

}

</style>



<main class="rg-wrap">



    <!-- PAGE HERO -->

    <section class="rg-hero">

        <h1>Agency Response Groups</h1>



        <p>

            Create agency teams such as BFP Group 1 or BFP Group 2.

            Add each team's full name, age, and address. These are

            personnel and field members, not SMERT responder login

            accounts. Use these groups to organize emergency response

            personnel.

        </p>

    </section>



    <!-- SUCCESS MESSAGE -->

    <?php if ($success !== ''): ?>

        <div class="rg-alert ok" role="status">

            <?= smert_rg_e($success) ?>

        </div>

    <?php endif; ?>



    <!-- ERROR MESSAGE -->

    <?php if ($error !== ''): ?>

        <div class="rg-alert err" role="alert">

            <?= smert_rg_e($error) ?>

        </div>

    <?php endif; ?>



    <div class="rg-grid">



        <!-- LEFT COLUMN -->

        <section class="rg-card">



            <!-- CREATE GROUP -->

            <h2>Create a Group</h2>



            <form method="post" action="">

                <input

                    type="hidden"

                    name="csrf_token"

                    value="<?= smert_rg_e($csrf) ?>"

                >



                <input

                    type="hidden"

                    name="action"

                    value="create_group"

                >



                <div class="rg-field">

                    <label for="rg-name">

                        Agency group name *

                    </label>



                    <input

                        id="rg-name"

                        type="text"

                        name="name"

                        maxlength="120"

                        required

                        placeholder="e.g. BFP Group 1"

                    >

                </div>



                <div class="rg-field">

                    <label for="rg-desc">

                        Description / agency / coverage

                    </label>



                    <textarea

                        id="rg-desc"

                        name="description"

                        maxlength="1000"

                        placeholder="e.g. Bureau of Fire Protection — North area"

                    ></textarea>

                </div>



                <button class="rg-btn" type="submit">

                    + Create Group

                </button>

            </form>



            <hr>



            <!-- ADD MEMBER -->

            <h2>Add a Group Member</h2>



            <?php if (empty($activeGroups)): ?>



                <p class="rg-muted">

                    No active groups are available. Create a group

                    or activate an existing group before adding members.

                </p>



            <?php else: ?>



                <form method="post" action="">

                    <input

                        type="hidden"

                        name="csrf_token"

                        value="<?= smert_rg_e($csrf) ?>"

                    >



                    <input

                        type="hidden"

                        name="action"

                        value="add_member"

                    >



                    <div class="rg-field">

                        <label for="rg-member-group">

                            Response group *

                        </label>



                        <select

                            id="rg-member-group"

                            name="group_id"

                            required

                        >

                            <option value="">

                                Select a response group

                            </option>



                            <?php foreach ($activeGroups as $group): ?>

                                <option

                                    value="<?= (int) $group['id'] ?>"

                                >

                                    <?= smert_rg_e($group['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>



                    <div class="rg-field">

                        <label for="rg-full-name">

                            Member full name *

                        </label>



                        <input

                            id="rg-full-name"

                            type="text"

                            name="full_name"

                            maxlength="160"

                            required

                            placeholder="Enter full name"

                        >

                    </div>



                    <div class="rg-field">

                        <label for="rg-age">

                            Age *

                        </label>



                        <input

                            id="rg-age"

                            type="number"

                            name="age"

                            min="1"

                            max="120"

                            step="1"

                            required

                            placeholder="Age in years"

                        >

                    </div>



                    <div class="rg-field">

                        <label for="rg-address">

                            Address *

                        </label>



                        <textarea

                            id="rg-address"

                            name="address"

                            maxlength="1000"

                            required

                            placeholder="House number, street/barangay, city or municipality"

                        ></textarea>

                    </div>



                    <button class="rg-btn" type="submit">

                        + Add Member

                    </button>

                </form>



            <?php endif; ?>



            <p class="rg-muted" style="margin-top: 17px;">

                There is no fixed number of groups or members.

                One agency responder can manage multiple groups.

                Keep the team information accurate for emergency

                coordination.

            </p>



        </section>



        <!-- RIGHT COLUMN -->

        <section class="rg-card">



            <h2>

                Groups and Members

                <span class="rg-muted">

                    (<?= count($groups) ?> groups)

                </span>

            </h2>



            <?php if (empty($groups)): ?>



                <div class="rg-empty">

                    <strong>No response groups yet.</strong>

                    <br>

                    Create your first agency group using the form

                    on the left.

                </div>



            <?php else: ?>



                <div class="rg-list">



                    <?php foreach ($groups as $group): ?>



                        <?php

                        $groupId = (int) $group['id'];



                        $groupPeople =

                            $peopleByGroup[$groupId] ?? [];



                        $isActive =

                            (int) $group['is_active'] === 1;

                        ?>



                        <article class="rg-item">



                            <!-- GROUP HEADER -->

                            <div class="rg-head">



                                <div>

                                    <h3>

                                        <?= smert_rg_e($group['name']) ?>



                                        <?php if (!$isActive): ?>

                                            <span class="rg-muted">

                                                (Inactive)

                                            </span>

                                        <?php endif; ?>

                                    </h3>



                                    <div class="rg-muted">

                                        <?= smert_rg_e(

                                            $group['description']

                                                ?: 'No description provided.'

                                        ) ?>

                                    </div>



                                    <div

                                        class="rg-muted"

                                        style="margin-top: 7px;"

                                    >

                                        Created:

                                        <?= smert_rg_e(

                                            $group['created_at']

                                        ) ?>

                                    </div>

                                </div>



                                <div

                                    style="

                                        display:flex;

                                        gap:8px;

                                        align-items:center;

                                        flex-wrap:wrap;

                                    "

                                >

                                    <span class="rg-pill">

                                        <?= count($groupPeople) ?>

                                        members

                                    </span>



                                    <form

                                        method="post"

                                        action=""

                                        style="margin:0;"

                                        onsubmit="return confirm(

                                            'Are you sure you want to <?= $isActive ? 'deactivate' : 'activate' ?> this group?'

                                        );"

                                    >

                                        <input

                                            type="hidden"

                                            name="csrf_token"

                                            value="<?= smert_rg_e($csrf) ?>"

                                        >



                                        <input

                                            type="hidden"

                                            name="action"

                                            value="toggle_group"

                                        >



                                        <input

                                            type="hidden"

                                            name="group_id"

                                            value="<?= $groupId ?>"

                                        >



                                        <input

                                            type="hidden"

                                            name="is_active"

                                            value="<?= $isActive ? 0 : 1 ?>"

                                        >



                                        <button

                                            class="rg-btn small secondary"

                                            type="submit"

                                        >

                                            <?= $isActive

                                                ? 'Deactivate'

                                                : 'Activate' ?>

                                        </button>

                                    </form>

                                </div>



                            </div>



                            <!-- GROUP MEMBERS -->

                            <div class="rg-persons">



                                <?php if (empty($groupPeople)): ?>



                                    <div class="rg-muted">

                                        No members have been added

                                        to this group yet.

                                    </div>



                                <?php else: ?>



                                    <?php foreach ($groupPeople as $person): ?>



                                        <div class="rg-person">



                                            <div>

                                                <strong>

                                                    <?= smert_rg_e(

                                                        $person['full_name']

                                                    ) ?>

                                                </strong>



                                                <div class="rg-muted">

                                                    Age:

                                                    <?= (int) $person['age'] ?>

                                                </div>



                                                <div class="rg-muted">

                                                    Address:

                                                    <?= smert_rg_e(

                                                        $person['address']

                                                    ) ?>

                                                </div>



                                                <div class="rg-muted">

                                                    Added:

                                                    <?= smert_rg_e(

                                                        $person['created_at']

                                                    ) ?>

                                                </div>

                                            </div>



                                            <form

                                                method="post"

                                                action=""

                                                onsubmit="return confirm(

                                                    'Remove this member from the group? This action cannot be undone.'

                                                );"

                                            >

                                                <input

                                                    type="hidden"

                                                    name="csrf_token"

                                                    value="<?= smert_rg_e($csrf) ?>"

                                                >



                                                <input

                                                    type="hidden"

                                                    name="action"

                                                    value="remove_member"

                                                >



                                                <input

                                                    type="hidden"

                                                    name="member_id"

                                                    value="<?= (int) $person['member_id'] ?>"

                                                >



                                                <button

                                                    class="rg-btn small secondary"

                                                    type="submit"

                                                >

                                                    Remove

                                                </button>

                                            </form>



                                        </div>



                                    <?php endforeach; ?>



                                <?php endif; ?>



                            </div>



                        </article>



                    <?php endforeach; ?>



                </div>



            <?php endif; ?>



        </section>



    </div>



</main>

<style id="smert-login-inspired-theme">
/* SMERT responder pages: inspired by the supplied login screen */
:root {
  --smert-navy:#103b68;
  --smert-blue:#155a96;
  --smert-red:#df303b;
  --smert-ink:#172b4d;
  --smert-muted:#71819b;
  --smert-border:#e1e8f1;
  --smert-surface:#fff;
}
html { min-height:100%; }
body {
  min-height:100vh;
  background:
    radial-gradient(ellipse at 15% 12%, rgba(255,255,255,.08), transparent 32%),
    linear-gradient(125deg,#142f4d 0%,#0d416e 52%,#293451 100%) !important;
  color:var(--smert-ink);
}
main, .responder-dashboard-page, .responder-incidents-page {
  background:transparent !important;
}
.responder-dashboard-page, .responder-incidents-page, .rg-wrap {
  max-width:1320px;
  margin-left:auto !important;
  margin-right:auto !important;
  padding-left:24px !important;
  padding-right:24px !important;
}
.page-header, .responder-dashboard-header, .responder-incidents-header, .rg-hero {
  color:#fff !important;
  background:linear-gradient(120deg,#103b68,#17609d) !important;
  border:1px solid rgba(255,255,255,.14) !important;
  border-radius:18px !important;
  box-shadow:0 14px 35px rgba(0,0,0,.16) !important;
  overflow:hidden;
}
.page-header h1, .page-header h2, .page-header p,
.page-header .page-eyebrow, .rg-hero h1, .rg-hero p { color:#fff !important; }
.page-eyebrow, .panel-eyebrow, .stat-label {
  letter-spacing:.08em;
  text-transform:uppercase;
  font-weight:800;
}
.stats-grid, .responder-stats-grid, .responder-incident-stats { gap:18px !important; }
.stat-card, .dashboard-panel, .notification-banner,
.incident-filter-panel, .rg-section, .rg-card, .rg-panel {
  background:#fff !important;
  border:1px solid rgba(222,231,242,.95) !important;
  border-radius:16px !important;
  box-shadow:0 10px 28px rgba(4,23,48,.13) !important;
  color:var(--smert-ink);
}
.stat-card { padding:22px !important; }
.stat-value { color:var(--smert-ink) !important; }
.stat-label, .stat-card small, .dashboard-panel p { color:var(--smert-muted); }
.panel-header { border-bottom:1px solid #edf1f6; }
.panel-header h2, .dashboard-panel h2, .dashboard-panel h3,
.rg-section h2, .rg-card h2 { color:var(--smert-ink); }
.btn-primary, .rg-btn.primary, button.btn-primary {
  background:var(--smert-red) !important;
  border-color:var(--smert-red) !important;
  color:#fff !important;
  border-radius:9px !important;
  box-shadow:0 6px 14px rgba(223,48,59,.18);
}
.btn-primary:hover, .rg-btn.primary:hover { filter:brightness(.95); transform:translateY(-1px); }
.btn-secondary, .rg-btn.secondary {
  border-radius:9px !important;
}
.quick-action, .incident-list-item, .rg-group-card {
  border-radius:12px !important;
}
input, select, textarea {
  border-color:#d8e2ef !important;
  border-radius:9px !important;
}
input:focus, select:focus, textarea:focus {
  outline:0;
  border-color:#397fc0 !important;
  box-shadow:0 0 0 3px rgba(57,127,192,.12) !important;
}
.smert-footer, footer.smert-footer {
  margin-top:48px;
  background:#fff !important;
  border-top:4px solid var(--smert-red) !important;
}
@media(max-width:700px) {
  .responder-dashboard-page, .responder-incidents-page, .rg-wrap {
    padding-left:14px !important; padding-right:14px !important;
  }
  .page-header, .rg-hero { border-radius:13px !important; }
}
</style>





<?php

/*

|--------------------------------------------------------------------------

| PAGE FOOTER

|--------------------------------------------------------------------------

*/



$footer = __DIR__ . '/../includes/footer.php';



if (is_file($footer)) {

    require_once $footer;

}

?>
