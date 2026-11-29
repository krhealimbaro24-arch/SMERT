<?php
/**
 * SMERT - Shared Header
 *
 * File:
 * /includes/header.php
 *
 * This file contains:
 * - HTML document head
 * - Meta tags
 * - Main navigation
 * - Logged-in user information
 * - Navigation links based on user role
 *
 * IMPORTANT:
 * - Do not put page-specific content here.
 * - Do not put CSS here.
 * - All CSS belongs in /assets/css/style.css
 * - All JavaScript belongs in /assets/js/app.js
 */

// ----------------------------------------------------
// Start session if it has not already been started
// ----------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ----------------------------------------------------
// Page title
// ----------------------------------------------------
if (!isset($pageTitle) || empty($pageTitle)) {
    $pageTitle = 'SMERT - Social Media Emergency Response Tracker';
}

// ----------------------------------------------------
// Determine project root path
//
// This allows the header to work from:
//
// /index.php
// /login.php
// /admin/dashboard.php
// /responder/dashboard.php
// ----------------------------------------------------
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

if (
    strpos($scriptPath, '/admin/') !== false ||
    strpos($scriptPath, '/responder/') !== false
) {
    $rootPath = '../';
} else {
    $rootPath = './';
}

// ----------------------------------------------------
// Current user information
// ----------------------------------------------------
$isLoggedIn = isset($_SESSION['user_id']);

$userId = $_SESSION['user_id'] ?? null;

$username = $_SESSION['username'] ?? '';

$userRole = $_SESSION['role'] ?? '';

// ----------------------------------------------------
// Escape output safely
// ----------------------------------------------------
$safeUsername = htmlspecialchars(
    $username,
    ENT_QUOTES,
    'UTF-8'
);

$safeRole = htmlspecialchars(
    ucfirst($userRole),
    ENT_QUOTES,
    'UTF-8'
);

// ----------------------------------------------------
// Current page
// ----------------------------------------------------
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="SMERT - Social Media Emergency Response Tracker"
    >

    <meta
        name="author"
        content="SMERT"
    >

    <meta
        name="theme-color"
        content="#0f172a"
    >

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>
    </title>

    <!-- ==================================================
         FAVICON
         ================================================== -->
    <link
        rel="icon"
        type="image/png"
        href="<?= $rootPath; ?>assets/images/favicon.png"
    >

    <!-- ==================================================
         MAIN CSS
         ================================================== -->
  
<style>
    /* ============================================================
   SMERT
   Social Media Emergency Response Tracker
   ============================================================

   MAIN DESIGN
   ------------------------------------------------------------
   Primary Color : Dark Blue
   Background    : White
   Style         : Modern / Emergency / Professional
   Responsive    : Desktop / Tablet / Mobile
   ============================================================ */


/* ============================================================
   1. ROOT VARIABLES
   ============================================================ */

:root {

    --red: #1e3a8a;
    --red-dark: #172554;
    --red-darker: #0f172a;
    --red-light: #dbeafe;
    --red-soft: #eff6ff;
    --red-border: #bfdbfe;

    --white: #ffffff;

    --black: #111827;
    --dark: #1f2937;
    --gray-900: #111827;
    --gray-800: #1f2937;
    --gray-700: #374151;
    --gray-600: #4b5563;
    --gray-500: #6b7280;
    --gray-400: #9ca3af;
    --gray-300: #d1d5db;
    --gray-200: #e5e7eb;
    --gray-100: #f3f4f6;
    --gray-50: #f9fafb;

    --green: #16a34a;
    --green-light: #dcfce7;

    --orange: #f97316;
    --orange-light: #ffedd5;

    --yellow: #eab308;
    --yellow-light: #fef9c3;

    --blue: #2563eb;
    --blue-dark: #1e3a8a;
    --blue-darker: #172554;
    --blue-light: #dbeafe;

    --purple: #7c3aed;
    --purple-light: #ede9fe;

    --shadow-sm:
        0 2px 8px rgba(15, 23, 42, 0.06);

    --shadow:
        0 8px 25px rgba(15, 23, 42, 0.08);

    --shadow-lg:
        0 18px 45px rgba(15, 23, 42, 0.12);

    --shadow-red:
        0 12px 30px rgba(30, 58, 138, 0.22);

    --radius-sm: 8px;
    --radius: 14px;
    --radius-lg: 20px;
    --radius-xl: 28px;

    --container-width: 1200px;

    --header-height: 78px;

    --transition:
        0.25s ease;

    --font:
        Inter,
        "Segoe UI",
        Roboto,
        Helvetica,
        Arial,
        sans-serif;
}


/* ============================================================
   2. RESET
   ============================================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: var(--font);
    background: var(--white);
    color: var(--gray-800);
    line-height: 1.6;
    min-height: 100vh;
    overflow-x: hidden;
}

body,
button,
input,
textarea,
select {
    font-family: var(--font);
}

button,
input,
textarea,
select {
    font-size: inherit;
}

button {
    cursor: pointer;
}

a {
    color: inherit;
    text-decoration: none;
}

img {
    max-width: 100%;
    display: block;
}

ul,
ol {
    list-style: none;
}


/* ============================================================
   3. GLOBAL CONTAINER
   ============================================================ */

.container {
    width: min(
        calc(100% - 40px),
        var(--container-width)
    );

    margin-left: auto;
    margin-right: auto;
}

.smert-app {
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}


/* ============================================================
   4. GLOBAL BUBBLE BACKGROUND
   ============================================================ */

.smert-body::before,
.smert-body::after {

    content: "";

    position: fixed;

    width: 420px;
    height: 420px;

    border-radius: 50%;

    pointer-events: none;

    z-index: -1;

    filter: blur(5px);

    opacity: 0.35;
}

.smert-body::before {

    top: -180px;
    left: -180px;

    background:
        radial-gradient(
            circle,
            rgba(30, 58, 138, 0.15),
            transparent 70%
        );

    animation: bubbleFloatOne 12s ease-in-out infinite;
}

.smert-body::after {

    right: -180px;
    bottom: -180px;

    background:
        radial-gradient(
            circle,
            rgba(37, 99, 235, 0.12),
            transparent 70%
        );

    animation: bubbleFloatTwo 15s ease-in-out infinite;
}

@keyframes bubbleFloatOne {

    0%,
    100% {
        transform: translate(0, 0);
    }

    50% {
        transform: translate(40px, 30px);
    }
}

@keyframes bubbleFloatTwo {

    0%,
    100% {
        transform: translate(0, 0);
    }

    50% {
        transform: translate(-40px, -30px);
    }
}


/* ============================================================
   5. DECORATIVE BUBBLES
   ============================================================ */

.hero-section,
.login-section,
.live-dashboard-section,
.analytics-section,
.features-section,
.priority-section,
.recent-incidents-section,
.social-monitor-section,
.system-status-section {

    position: relative;
}

.hero-section::before,
.login-section::before,
.features-section::before {

    content: "";

    position: absolute;

    width: 180px;
    height: 180px;

    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(30, 58, 138, 0.10),
            transparent 70%
        );

    top: 40px;
    right: 3%;

    pointer-events: none;

    animation: bubbleMove 10s ease-in-out infinite;
}

.hero-section::after,
.login-section::after {

    content: "";

    position: absolute;

    width: 100px;
    height: 100px;

    border-radius: 50%;

    border: 2px solid rgba(30, 58, 138, 0.08);

    left: 4%;
    bottom: 40px;

    pointer-events: none;

    animation: bubblePulse 6s ease-in-out infinite;
}

@keyframes bubbleMove {

    0%,
    100% {
        transform: translateY(0) scale(1);
    }

    50% {
        transform: translateY(-25px) scale(1.08);
    }
}

@keyframes bubblePulse {

    0%,
    100% {
        transform: scale(1);
        opacity: .5;
    }

    50% {
        transform: scale(1.25);
        opacity: .2;
    }
}


/* ============================================================
   6. HEADER
   ============================================================ */

.site-header {

    position: sticky;
    top: 0;

    z-index: 1000;

    width: 100%;

    background: rgba(255, 255, 255, 0.94);

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);

    border-bottom:
        1px solid rgba(30, 58, 138, 0.10);

    box-shadow:
        0 4px 20px rgba(15, 23, 42, 0.05);
}

.header-container {

    width: min(
        calc(100% - 40px),
        1350px
    );

    min-height: var(--header-height);

    margin: auto;

    display: flex;

    align-items: center;

    gap: 25px;

    position: relative;
}


/* ============================================================
   7. LOGO
   ============================================================ */

.site-logo {

    display: flex;

    align-items: center;

    gap: 12px;

    flex-shrink: 0;

    transition:
        transform var(--transition);
}

.site-logo:hover {
    transform: translateY(-1px);
}

.logo-mark {

    width: 46px;
    height: 46px;

    display: grid;
    place-items: center;

    border-radius: 13px;

    background:
        linear-gradient(
            145deg,
            var(--red),
            var(--red-dark)
        );

    color: white;

    font-size: 23px;

    font-weight: 900;

    box-shadow:
        0 8px 18px rgba(220, 38, 38, 0.25);

    position: relative;

    overflow: hidden;
}

.logo-mark::after {

    content: "";

    position: absolute;

    width: 30px;
    height: 30px;

    border-radius: 50%;

    background: rgba(255,255,255,.12);

    top: -10px;
    right: -10px;
}

.logo-text {

    display: flex;

    flex-direction: column;

    line-height: 1.1;
}

.logo-text strong {

    color: var(--gray-900);

    font-size: 18px;

    font-weight: 900;

    letter-spacing: .5px;
}

.logo-text small {

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 600;

    margin-top: 4px;
}


/* ============================================================
   8. NAVIGATION
   ============================================================ */

.main-navigation,
.public-navigation {

    display: flex;

    align-items: center;

    gap: 5px;
}

.main-navigation {

    flex: 1;

    justify-content: center;
}

.nav-link {

    position: relative;

    display: inline-flex;

    align-items: center;

    gap: 7px;

    padding: 10px 13px;

    border-radius: 9px;

    color: var(--gray-600);

    font-size: 13px;

    font-weight: 700;

    transition:
        background var(--transition),
        color var(--transition),
        transform var(--transition);
}

.nav-link:hover {

    background: var(--red-soft);

    color: var(--red);

    transform: translateY(-1px);
}

.nav-link.active {

    background: var(--red-light);

    color: var(--red-dark);
}

.nav-icon {

    font-size: 16px;

    line-height: 1;

    color: currentColor;
}

.notification-badge {

    min-width: 19px;
    height: 19px;

    padding: 0 5px;

    display: inline-flex;

    align-items: center;
    justify-content: center;

    border-radius: 999px;

    background: var(--red);

    color: white;

    font-size: 10px;

    font-weight: 800;

    box-shadow:
        0 3px 8px rgba(220, 38, 38, .25);
}


/* ============================================================
   9. HEADER USER
   ============================================================ */

.header-user {

    display: flex;

    align-items: center;

    gap: 10px;

    margin-left: auto;
}


/* Notification button */

.header-notification {

    width: 42px;
    height: 42px;

    border: 1px solid var(--gray-200);

    background: white;

    border-radius: 11px;

    display: grid;
    place-items: center;

    position: relative;

    color: var(--gray-700);

    transition: var(--transition);
}

.header-notification:hover {

    border-color: var(--red-border);

    background: var(--red-soft);

    color: var(--red);

    transform: translateY(-2px);
}

.notification-icon {

    font-size: 17px;
}

.notification-count {

    position: absolute;

    top: -5px;
    right: -5px;

    min-width: 18px;
    height: 18px;

    padding: 0 4px;

    border-radius: 999px;

    display: grid;
    place-items: center;

    background: var(--red);

    color: white;

    border: 2px solid white;

    font-size: 9px;

    font-weight: 800;
}


/* ============================================================
   10. USER MENU
   ============================================================ */

.user-menu {
    position: relative;
}

.user-menu-toggle {

    display: flex;

    align-items: center;

    gap: 9px;

    background: transparent;

    border: 0;

    padding: 5px 7px;

    border-radius: 12px;

    transition: var(--transition);
}

.user-menu-toggle:hover {
    background: var(--gray-100);
}

.user-avatar {

    width: 39px;
    height: 39px;

    display: grid;
    place-items: center;

    border-radius: 50%;

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red),
            var(--red-dark)
        );

    font-size: 14px;

    font-weight: 900;

    box-shadow:
        0 5px 14px rgba(30, 58, 138, .20);
}

.user-avatar-large {

    width: 48px;
    height: 48px;

    font-size: 17px;
}

.user-details {

    display: flex;

    flex-direction: column;

    text-align: left;

    line-height: 1.15;
}

.user-details strong {

    font-size: 12px;

    color: var(--gray-900);
}

.user-details small {

    margin-top: 4px;

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 600;
}

.user-menu-arrow {

    color: var(--gray-400);

    font-size: 13px;

    transition: transform var(--transition);
}

.user-menu-toggle[aria-expanded="true"]
.user-menu-arrow {

    transform: rotate(180deg);
}


/* ============================================================
   11. USER DROPDOWN
   ============================================================ */

.user-dropdown {

    position: absolute;

    top: calc(100% + 12px);

    right: 0;

    width: 280px;

    padding: 10px;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 16px;

    box-shadow:
        var(--shadow-lg);

    z-index: 1100;

    animation: dropdownIn .2s ease;
}

@keyframes dropdownIn {

    from {
        opacity: 0;
        transform: translateY(-7px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.user-dropdown-header {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 10px;

    background: var(--gray-50);

    border-radius: 12px;
}

.user-dropdown-header strong {

    display: block;

    color: var(--gray-900);

    font-size: 13px;
}

.user-dropdown-header small {

    display: block;

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 11px;
}

.user-dropdown-divider {

    height: 1px;

    background: var(--gray-200);

    margin: 8px 0;
}

.dropdown-link {

    width: 100%;

    display: flex;

    align-items: center;

    gap: 10px;

    padding: 11px 12px;

    border-radius: 9px;

    color: var(--gray-700);

    font-size: 13px;

    font-weight: 600;

    transition: var(--transition);
}

.dropdown-link:hover {

    background: var(--red-soft);

    color: var(--red);
}

.dropdown-logout:hover {

    background: #eff6ff;

    color: var(--red-dark);
}


/* ============================================================
   12. MOBILE MENU
   ============================================================ */

.mobile-menu-toggle {

    display: none;

    width: 42px;
    height: 42px;

    border: 1px solid var(--gray-200);

    border-radius: 10px;

    background: white;

    padding: 9px;

    flex-direction: column;

    justify-content: center;

    gap: 5px;
}

.mobile-menu-toggle span {

    width: 100%;
    height: 2px;

    background: var(--gray-700);

    border-radius: 3px;

    transition: var(--transition);
}

.mobile-menu-toggle:hover {

    border-color: var(--red-border);

    background: var(--red-soft);
}

.mobile-menu-toggle:hover span {
    background: var(--red);
}


/* ============================================================
   13. BUTTONS
   ============================================================ */

.btn {

    display: inline-flex;

    align-items: center;
    justify-content: center;

    gap: 9px;

    min-height: 44px;

    padding: 0 20px;

    border: 0;

    border-radius: 10px;

    font-size: 13px;

    font-weight: 800;

    transition:
        transform var(--transition),
        box-shadow var(--transition),
        background var(--transition);
}

.btn:hover {

    transform: translateY(-2px);
}

.btn-primary {

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red),
            var(--red-dark)
        );

    box-shadow:
        0 8px 20px rgba(30, 58, 138, .20);
}

.btn-primary:hover {

    background:
        linear-gradient(
            135deg,
            var(--red-dark),
            var(--red-darker)
        );

    box-shadow:
        var(--shadow-red);
}

.btn-secondary {

    color: var(--gray-800);

    background: white;

    border:
        1px solid var(--gray-200);

    box-shadow:
        var(--shadow-sm);
}

.btn-secondary:hover {

    border-color: var(--red-border);

    color: var(--red);

    background: var(--red-soft);
}

.btn-icon {
    font-size: 17px;
}


/* ============================================================
   14. PUBLIC HEADER
   ============================================================ */

.public-header .public-navigation {

    margin-left: auto;
}

.public-header .header-login-button {

    min-height: 40px;

    padding: 0 18px;
}


/* ============================================================
   15. LOGIN PAGE
   ============================================================ */

.smert-auth-page {

    min-height:
        calc(100vh - var(--header-height));

    position: relative;

    display: flex;

    align-items: center;

    padding: 65px 0;

    background:

        radial-gradient(
            circle at 10% 20%,
            rgba(30, 58, 138, .07),
            transparent 30%
        ),

        radial-gradient(
            circle at 90% 80%,
            rgba(30, 58, 138, .06),
            transparent 30%
        ),

        #ffffff;
}

.login-section {
    width: 100%;
}

.login-wrapper {

    width: min(
        100%,
        1100px
    );

    margin: auto;

    display: grid;

    grid-template-columns:
        1fr
        1fr;

    gap: 60px;

    align-items: center;
}


/* ============================================================
   16. LOGIN INTRO
   ============================================================ */

.login-intro {

    position: relative;

    z-index: 1;
}

.login-brand {

    display: flex;

    align-items: center;

    gap: 13px;

    margin-bottom: 40px;
}

.login-brand-icon {

    width: 52px;
    height: 52px;

    border-radius: 15px;

    background:
        linear-gradient(
            135deg,
            var(--red),
            var(--red-dark)
        );

    box-shadow:
        var(--shadow-red);

    position: relative;
}

.login-brand-icon::before {

    content: "S";

    position: absolute;

    inset: 0;

    display: grid;

    place-items: center;

    color: white;

    font-size: 24px;

    font-weight: 900;
}

.login-brand-name {

    display: block;

    color: var(--gray-900);

    font-size: 19px;

    font-weight: 900;
}

.login-brand-subtitle {

    display: block;

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 11px;

    font-weight: 600;
}

.section-label {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    color: var(--red);

    font-size: 11px;

    font-weight: 900;

    letter-spacing: 1.5px;

    text-transform: uppercase;
}

.section-label::before {

    content: "";

    width: 22px;
    height: 2px;

    background: var(--red);

    border-radius: 3px;
}

.login-intro-content h1 {

    margin-top: 13px;

    color: var(--gray-900);

    font-size:
        clamp(34px, 4vw, 54px);

    line-height: 1.05;

    letter-spacing: -1.8px;

    font-weight: 900;
}

.login-intro-content h1 span {

    color: var(--red);
}

.login-intro-content p {

    max-width: 540px;

    margin-top: 20px;

    color: var(--gray-600);

    font-size: 15px;

    line-height: 1.8;
}


/* ============================================================
   17. SYSTEM STATUS LOGIN
   ============================================================ */

.login-system-status {

    display: flex;

    align-items: center;

    gap: 12px;

    margin-top: 35px;

    padding: 14px 17px;

    width: fit-content;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 13px;

    box-shadow: var(--shadow-sm);
}

.status-dot {

    width: 9px;
    height: 9px;

    flex-shrink: 0;

    border-radius: 50%;

    background: var(--green);

    box-shadow:
        0 0 0 5px rgba(22, 163, 74, .10);

    animation: statusPulse 2s infinite;
}

@keyframes statusPulse {

    0%,
    100% {
        box-shadow:
            0 0 0 4px rgba(22, 163, 74, .10);
    }

    50% {
        box-shadow:
            0 0 0 8px rgba(22, 163, 74, .03);
    }
}

.login-system-status strong {

    display: block;

    color: var(--gray-800);

    font-size: 12px;
}

.login-system-status span:not(.status-dot) {

    display: block;

    margin-top: 2px;

    color: var(--gray-500);

    font-size: 10px;
}


/* ============================================================
   18. LOGIN CARD
   ============================================================ */

.login-card {

    position: relative;

    background: white;

    border:
        1px solid rgba(30, 58, 138, .12);

    border-radius: 22px;

    padding: 34px;

    box-shadow:
        0 25px 70px rgba(15, 23, 42, .11);

    overflow: hidden;

    z-index: 2;
}

.login-card::before {

    content: "";

    position: absolute;

    top: 0;
    left: 0;
    right: 0;

    height: 4px;

    background:
        linear-gradient(
            90deg,
            var(--red-dark),
            var(--red),
            #ef4444
        );
}

.login-card::after {

    content: "";

    position: absolute;

    width: 170px;
    height: 170px;

    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(30, 58, 138, .07),
            transparent 70%
        );

    right: -80px;
    bottom: -80px;

    pointer-events: none;
}

.login-card-header {

    display: flex;

    align-items: center;

    gap: 13px;

    margin-bottom: 25px;
}

.login-icon {

    width: 48px;
    height: 48px;

    display: grid;

    place-items: center;

    background: var(--red-light);

    border-radius: 13px;

    font-size: 21px;
}

.login-card-header h2 {

    color: var(--gray-900);

    font-size: 23px;

    font-weight: 900;
}

.login-card-header p {

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 11px;
}


/* ============================================================
   19. LOGIN FORM
   ============================================================ */

.login-form {

    position: relative;

    z-index: 3;
}

.form-group {

    margin-bottom: 20px;
}

.form-group label {

    display: block;

    margin-bottom: 8px;

    color: var(--gray-800);

    font-size: 12px;

    font-weight: 800;
}

.form-label-row {

    display: flex;

    align-items: center;

    justify-content: space-between;
}

.input-wrapper {

    position: relative;
}

.input-icon {

    position: absolute;

    left: 14px;
    top: 50%;

    transform: translateY(-50%);

    font-size: 15px;

    opacity: .7;

    pointer-events: none;

    z-index: 2;
}

.input-wrapper input {

    width: 100%;

    height: 50px;

    padding:
        0 45px;

    border:
        1px solid var(--gray-200);

    border-radius: 11px;

    outline: none;

    background: var(--gray-50);

    color: var(--gray-900);

    font-size: 13px;

    transition:
        border var(--transition),
        box-shadow var(--transition),
        background var(--transition);
}

.input-wrapper input::placeholder {

    color: var(--gray-400);
}

.input-wrapper input:hover {

    border-color: var(--gray-300);

    background: white;
}

.input-wrapper input:focus {

    border-color: var(--red);

    background: white;

    box-shadow:
        0 0 0 4px rgba(30, 58, 138, .09);
}

.password-toggle {

    position: absolute;

    right: 7px;
    top: 50%;

    transform: translateY(-50%);

    width: 37px;
    height: 37px;

    border: 0;

    background: transparent;

    border-radius: 8px;

    font-size: 15px;

    opacity: .7;

    transition: var(--transition);
}

.password-toggle:hover {

    background: var(--red-soft);

    opacity: 1;
}


/* ============================================================
   20. LOGIN SECURITY
   ============================================================ */

.login-security {

    display: flex;

    align-items: center;

    gap: 8px;

    padding: 11px 13px;

    margin: 5px 0 20px;

    border-radius: 9px;

    background: #f8fafc;

    border:
        1px solid var(--gray-200);

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 600;
}

.security-icon {

    font-size: 14px;

    color: var(--green);
}


/* ============================================================
   21. LOGIN BUTTON
   ============================================================ */

.btn-login {

    width: 100%;

    height: 52px;

    position: relative;

    z-index: 4;
}

.btn-login:disabled {

    cursor: not-allowed;

    opacity: .7;

    transform: none;

    box-shadow: none;
}


/* ============================================================
   22. LOGIN FOOTER / ROLES
   ============================================================ */

.login-card-footer {

    margin-top: 25px;

    padding-top: 20px;

    border-top:
        1px solid var(--gray-200);
}

.login-role-info {

    display: grid;

    grid-template-columns:
        1fr
        1fr;

    gap: 10px;
}

.role-item {

    display: flex;

    align-items: center;

    gap: 9px;

    padding: 10px;

    background: var(--gray-50);

    border-radius: 10px;
}

.role-icon {

    width: 30px;
    height: 30px;

    flex-shrink: 0;

    display: grid;

    place-items: center;

    border-radius: 8px;

    color: var(--red);

    background: var(--red-light);

    font-size: 11px;

    font-weight: 900;
}

.role-item strong {

    display: block;

    color: var(--gray-800);

    font-size: 10px;
}

.role-item span {

    display: block;

    margin-top: 2px;

    color: var(--gray-500);

    font-size: 8px;

    line-height: 1.3;
}


/* ============================================================
   23. ALERTS
   ============================================================ */

.alert {

    display: flex;

    align-items: flex-start;

    gap: 10px;

    padding: 12px;

    margin-bottom: 18px;

    border-radius: 10px;

    font-size: 11px;
}

.alert-icon {

    width: 25px;
    height: 25px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 50%;

    font-weight: 900;
}

.alert-content {

    display: flex;

    flex-direction: column;

    gap: 2px;
}

.alert-content strong {
    font-size: 11px;
}

.alert-content span {
    font-size: 10px;
}

.alert-error {

    background: #eff6ff;

    border:
        1px solid #bfdbfe;

    color: #172554;
}

.alert-error .alert-icon {

    background: #dbeafe;

    color: #1e3a8a;
}

.alert-success {

    background: #f0fdf4;

    border:
        1px solid #bbf7d0;

    color: #166534;
}

.alert-success .alert-icon {

    background: #dcfce7;

    color: #16a34a;
}


/* ============================================================
   24. NOTIFICATION PANEL
   ============================================================ */

.notification-overlay {

    position: fixed;

    inset: 0;

    background: rgba(15, 23, 42, .35);

    backdrop-filter: blur(2px);

    z-index: 1200;
}

.notification-panel {

    position: fixed;

    top: 0;
    right: 0;

    width: min(
        390px,
        100%
    );

    height: 100vh;

    background: white;

    box-shadow:
        -15px 0 50px rgba(15, 23, 42, .15);

    z-index: 1300;

    display: flex;

    flex-direction: column;

    transform: translateX(100%);

    transition:
        transform .3s ease;
}

.notification-panel[aria-hidden="false"] {

    transform: translateX(0);
}

.notification-panel-header {

    min-height: 78px;

    padding: 18px 20px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    border-bottom:
        1px solid var(--gray-200);
}

.notification-panel-label {

    color: var(--red);

    font-size: 9px;

    font-weight: 900;

    letter-spacing: 1.3px;
}

.notification-panel-header h2 {

    margin-top: 3px;

    color: var(--gray-900);

    font-size: 21px;

    font-weight: 900;
}

.notification-panel-close {

    width: 36px;
    height: 36px;

    border: 0;

    border-radius: 9px;

    background: var(--gray-100);

    color: var(--gray-600);

    font-size: 22px;

    transition: var(--transition);
}

.notification-panel-close:hover {

    background: var(--red-light);

    color: var(--red);
}

.notification-list {

    flex: 1;

    padding: 15px;

    overflow-y: auto;
}

.notification-empty {

    min-height: 250px;

    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: center;

    text-align: center;

    color: var(--gray-500);
}

.notification-empty-icon {

    width: 58px;
    height: 58px;

    display: grid;

    place-items: center;

    border-radius: 50%;

    background: var(--red-light);

    margin-bottom: 12px;

    font-size: 23px;
}

.notification-empty p {

    font-size: 12px;
}

.notification-panel-footer {

    padding: 15px 20px;

    border-top:
        1px solid var(--gray-200);
}

.mark-notifications-read {

    width: 100%;

    padding: 10px;

    border: 1px solid var(--red-border);

    border-radius: 9px;

    background: var(--red-soft);

    color: var(--red);

    font-size: 11px;

    font-weight: 800;

    transition: var(--transition);
}

.mark-notifications-read:hover {

    background: var(--red);

    color: white;
}


/* ============================================================
   25. HERO
   ============================================================ */

.hero-section {

    padding:
        90px 0
        85px;

    background:

        radial-gradient(
            circle at 85% 30%,
            rgba(30, 58, 138, .09),
            transparent 30%
        ),

        linear-gradient(
            180deg,
            #ffffff,
            #f8fafc
        );
}

.hero-container {

    display: grid;

    grid-template-columns:
        1.05fr
        .95fr;

    gap: 70px;

    align-items: center;
}

.hero-badge {

    width: fit-content;

    display: inline-flex;

    align-items: center;

    gap: 8px;

    padding: 7px 11px;

    border:
        1px solid var(--red-border);

    border-radius: 999px;

    background: var(--red-soft);

    color: var(--red-dark);

    font-size: 10px;

    font-weight: 800;
}

.hero-badge .status-dot {

    width: 7px;
    height: 7px;
}

.hero-content h1 {

    margin-top: 22px;

    max-width: 720px;

    color: var(--gray-900);

    font-size:
        clamp(40px, 5vw, 68px);

    line-height: 1.02;

    letter-spacing: -3px;

    font-weight: 950;
}

.hero-content h1 span {

    color: var(--red);
}

.hero-description {

    max-width: 620px;

    margin-top: 22px;

    color: var(--gray-600);

    font-size: 16px;

    line-height: 1.8;
}

.hero-actions {

    display: flex;

    flex-wrap: wrap;

    gap: 12px;

    margin-top: 30px;
}


/* ============================================================
   26. MONITOR CARD
   ============================================================ */

.hero-visual {

    position: relative;
}

.monitor-card {

    position: relative;

    background: white;

    border:
        1px solid rgba(30, 58, 138, .12);

    border-radius: 23px;

    box-shadow:
        0 25px 70px rgba(15, 23, 42, .11);

    overflow: hidden;

    transform:
        perspective(1000px)
        rotateY(-2deg);

    transition:
        transform .4s ease;
}

.monitor-card:hover {

    transform:
        perspective(1000px)
        rotateY(0deg)
        translateY(-5px);
}

.monitor-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 18px 20px;

    border-bottom:
        1px solid var(--gray-200);
}

.monitor-title {

    display: flex;

    align-items: center;

    gap: 8px;

    color: var(--gray-800);

    font-size: 12px;

    font-weight: 900;
}

.monitor-indicator {

    width: 8px;
    height: 8px;

    border-radius: 50%;

    background: var(--green);

    box-shadow:
        0 0 0 4px rgba(22, 163, 74, .10);
}

.monitor-status {

    padding: 4px 8px;

    border-radius: 999px;

    background: var(--green-light);

    color: var(--green);

    font-size: 8px;

    font-weight: 900;
}

.monitor-body {

    display: grid;

    grid-template-columns:
        1fr
        1fr;

    gap: 12px;

    padding: 18px;
}

.monitor-stat {

    display: flex;

    align-items: center;

    gap: 10px;

    padding: 14px;

    border:
        1px solid var(--gray-200);

    border-radius: 13px;

    background: var(--gray-50);

    transition: var(--transition);
}

.monitor-stat:hover {

    transform: translateY(-2px);

    border-color: var(--red-border);

    background: white;

    box-shadow: var(--shadow-sm);
}

.stat-icon {

    width: 36px;
    height: 36px;

    display: grid;

    place-items: center;

    border-radius: 10px;

    font-size: 14px;

    font-weight: 900;
}

.incident-icon {

    color: var(--red);

    background: var(--red-light);
}

.response-icon {

    color: var(--green);

    background: var(--green-light);
}

.alert-icon {

    color: var(--orange);

    background: var(--orange-light);
}

.detection-icon {

    color: var(--blue);

    background: var(--blue-light);
}

.stat-content {

    min-width: 0;
}

.stat-label {

    display: block;

    color: var(--gray-500);

    font-size: 9px;

    font-weight: 700;
}

.stat-number {

    display: block;

    margin-top: 2px;

    color: var(--gray-900);

    font-size: 20px;

    line-height: 1;

    font-weight: 900;
}

.monitor-footer {

    padding: 16px 20px;

    border-top:
        1px solid var(--gray-200);

    background: #f8fafc;
}

.activity-line {

    display: flex;

    align-items: center;

    gap: 8px;

    color: var(--gray-500);

    font-size: 9px;

    margin: 6px 0;
}

.activity-line span {

    width: 6px;
    height: 6px;

    border-radius: 50%;

    background: var(--green);
}


/* ============================================================
   27. SECTION COMMON
   ============================================================ */

.live-dashboard-section,
.analytics-section,
.priority-section,
.recent-incidents-section,
.social-monitor-section,
.features-section,
.system-status-section {

    padding: 85px 0;
}

.section-heading {

    max-width: 700px;

    margin-bottom: 35px;
}

.section-heading h2 {

    margin-top: 10px;

    color: var(--gray-900);

    font-size:
        clamp(28px, 4vw, 42px);

    line-height: 1.1;

    letter-spacing: -1.5px;

    font-weight: 900;
}

.section-heading h2 span {

    color: var(--red);
}

.section-heading p {

    margin-top: 12px;

    color: var(--gray-500);

    font-size: 13px;
}


/* ============================================================
   28. LIVE STATISTICS
   ============================================================ */

.live-dashboard-section {

    background: var(--gray-50);
}

.live-stat-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 16px;
}

.live-stat-card {

    position: relative;

    padding: 21px;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 16px;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);

    overflow: hidden;
}

.live-stat-card::after {

    content: "";

    position: absolute;

    width: 90px;
    height: 90px;

    border-radius: 50%;

    background: rgba(30, 58, 138, .05);

    right: -35px;
    bottom: -35px;
}

.live-stat-card:hover {

    transform: translateY(-5px);

    border-color: var(--red-border);

    box-shadow: var(--shadow);
}

.live-stat-top {

    display: flex;

    align-items: center;

    justify-content: space-between;
}

.live-stat-icon {

    width: 35px;
    height: 35px;

    display: grid;

    place-items: center;

    border-radius: 9px;

    color: var(--red);

    background: var(--red-light);

    font-weight: 900;
}

.live-stat-live {

    padding: 4px 7px;

    border-radius: 999px;

    color: var(--green);

    background: var(--green-light);

    font-size: 8px;

    font-weight: 900;
}

.live-stat-value {

    margin-top: 20px;

    color: var(--gray-900);

    font-size: 34px;

    line-height: 1;

    font-weight: 950;
}

.live-stat-label {

    margin-top: 7px;

    color: var(--gray-500);

    font-size: 11px;

    font-weight: 700;
}

.critical-card .live-stat-icon {

    color: var(--red);

    background: var(--red-light);
}


/* ============================================================
   29. ANALYTICS
   ============================================================ */

.analytics-section {

    background: white;
}

.analytics-grid {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 18px;
}

.analytics-card {

    min-width: 0;

    padding: 22px;

    border:
        1px solid var(--gray-200);

    border-radius: 17px;

    background: white;

    box-shadow: var(--shadow-sm);
}

.analytics-wide {
    grid-column: span 1;
}

.analytics-card-header {

    display: flex;

    align-items: flex-start;

    justify-content: space-between;

    gap: 15px;

    margin-bottom: 20px;
}

.analytics-card-header h3 {

    color: var(--gray-900);

    font-size: 14px;

    font-weight: 900;
}

.analytics-card-header p {

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 10px;
}

.chart-badge {

    padding: 5px 8px;

    border-radius: 999px;

    color: var(--red);

    background: var(--red-soft);

    font-size: 8px;

    font-weight: 900;
}

.chart-container {

    width: 100%;

    height: 270px;

    position: relative;
}

.chart-small {
    height: 240px;
}


/* ============================================================
   30. PRIORITY
   ============================================================ */

.priority-section {

    background:
        linear-gradient(
            180deg,
            #f8fafc,
            #ffffff
        );
}

.priority-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;
}

.priority-card {

    display: flex;

    align-items: center;

    gap: 13px;

    padding: 18px;

    border-radius: 15px;

    border:
        1px solid var(--gray-200);

    background: white;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);
}

.priority-card:hover {

    transform: translateY(-4px);

    box-shadow: var(--shadow);
}

.priority-card-icon {

    width: 43px;
    height: 43px;

    display: grid;

    place-items: center;

    border-radius: 11px;

    font-weight: 900;
}

.priority-card strong {

    display: block;

    color: var(--gray-900);

    font-size: 22px;

    line-height: 1;
}

.priority-card span {

    display: block;

    margin-top: 4px;

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 700;
}

.priority-critical .priority-card-icon {

    background: var(--red-light);

    color: var(--red);
}

.priority-high .priority-card-icon {

    background: var(--orange-light);

    color: var(--orange);
}

.priority-medium .priority-card-icon {

    background: var(--yellow-light);

    color: #a16207;
}

.priority-low .priority-card-icon {

    background: var(--green-light);

    color: var(--green);
}


/* ============================================================
   31. INCIDENT LIST
   ============================================================ */

.recent-incidents-section {

    background: var(--gray-50);
}

.incident-table-wrapper {

    border:
        1px solid var(--gray-200);

    border-radius: 17px;

    background: white;

    overflow: hidden;

    box-shadow: var(--shadow-sm);
}

.incident-list {

    width: 100%;
}

.incident-row {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding: 18px 20px;

    border-bottom:
        1px solid var(--gray-200);

    transition: var(--transition);
}

.incident-row:last-child {
    border-bottom: 0;
}

.incident-row:hover {

    background: #f8fafc;
}

.incident-main {

    display: flex;

    align-items: flex-start;

    gap: 14px;

    min-width: 0;
}

.incident-priority {

    flex-shrink: 0;

    padding: 5px 7px;

    border-radius: 6px;

    font-size: 8px;

    font-weight: 900;
}

.priority-critical {

    background: var(--red-light);

    color: var(--red-dark);
}

.priority-high {

    background: var(--orange-light);

    color: #c2410c;
}

.priority-medium {

    background: var(--yellow-light);

    color: #854d0e;
}

.priority-low {

    background: var(--green-light);

    color: #166534;
}

.incident-information {

    min-width: 0;
}

.incident-information h3 {

    color: var(--gray-900);

    font-size: 13px;

    font-weight: 800;

    overflow: hidden;

    text-overflow: ellipsis;

    white-space: nowrap;
}

.incident-meta {

    display: flex;

    flex-wrap: wrap;

    gap: 10px;

    margin-top: 5px;

    color: var(--gray-500);

    font-size: 9px;
}

.incident-status {

    flex-shrink: 0;

    text-align: right;
}

.status-badge {

    display: inline-flex;

    padding: 5px 8px;

    border-radius: 999px;

    font-size: 8px;

    font-weight: 800;
}

.status-new,
.status-reported,
.status-pending {

    color: #92400e;

    background: #fef3c7;
}

.status-assigned,
.status-responding,
.status-on_scene,
.status-in_progress {

    color: #1d4ed8;

    background: var(--blue-light);
}

.status-resolved,
.status-completed,
.status-closed {

    color: #166534;

    background: var(--green-light);
}

.status-cancelled {

    color: #172554;

    background: var(--red-light);
}

.incident-status small {

    display: block;

    margin-top: 5px;

    color: var(--gray-400);

    font-size: 8px;
}


/* ============================================================
   32. EMPTY STATES
   ============================================================ */

.empty-monitor-state {

    padding: 65px 25px;

    text-align: center;
}

.empty-icon {

    width: 55px;
    height: 55px;

    display: grid;

    place-items: center;

    margin: auto;

    border-radius: 50%;

    color: var(--green);

    background: var(--green-light);

    font-weight: 900;

    font-size: 20px;
}

.empty-monitor-state h3 {

    margin-top: 15px;

    color: var(--gray-800);

    font-size: 15px;
}

.empty-monitor-state p {

    margin-top: 5px;

    color: var(--gray-500);

    font-size: 11px;
}


/* ============================================================
   33. SOCIAL MONITOR
   ============================================================ */

.social-monitor-section {

    background: white;
}

.social-summary-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 14px;

    margin-bottom: 20px;
}

.social-summary-card {

    padding: 18px;

    background: var(--gray-50);

    border:
        1px solid var(--gray-200);

    border-radius: 14px;
}

.social-summary-label {

    display: block;

    color: var(--gray-500);

    font-size: 9px;

    font-weight: 800;
}

.social-summary-card strong {

    display: block;

    margin-top: 8px;

    color: var(--gray-900);

    font-size: 27px;

    line-height: 1;

    font-weight: 950;
}

.social-report-list {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 15px;
}

.social-report-card {

    padding: 18px;

    border:
        1px solid var(--gray-200);

    border-radius: 15px;

    background: white;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);
}

.social-report-card:hover {

    transform: translateY(-3px);

    border-color: var(--red-border);

    box-shadow: var(--shadow);
}

.social-report-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 10px;
}

.social-report-header strong {

    color: var(--gray-800);

    font-size: 12px;
}

.social-report-header small {

    display: block;

    margin-top: 2px;

    color: var(--gray-400);

    font-size: 9px;
}

.detected-badge,
.normal-badge {

    padding: 5px 8px;

    border-radius: 999px;

    font-size: 8px;

    font-weight: 900;
}

.detected-badge {

    color: var(--red);

    background: var(--red-light);
}

.normal-badge {

    color: var(--gray-600);

    background: var(--gray-100);
}

.social-report-message {

    margin-top: 15px;

    color: var(--gray-600);

    font-size: 11px;

    line-height: 1.7;
}

.social-report-footer {

    display: flex;

    flex-wrap: wrap;

    gap: 10px;

    margin-top: 15px;

    padding-top: 12px;

    border-top:
        1px solid var(--gray-200);

    color: var(--gray-400);

    font-size: 9px;
}


/* ============================================================
   34. SYSTEM STATUS
   ============================================================ */

.system-status-section {

    background: var(--gray-50);
}

.system-status-card {

    padding: 25px;

    border:
        1px solid var(--gray-200);

    border-radius: 18px;

    background: white;

    box-shadow: var(--shadow-sm);
}

.system-status-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding-bottom: 20px;

    border-bottom:
        1px solid var(--gray-200);
}

.system-status-header h2 {

    margin-top: 7px;

    color: var(--gray-900);

    font-size: 25px;

    font-weight: 900;
}

.system-status-header h2 span {

    color: var(--red);
}

.system-online {

    display: flex;

    align-items: center;

    gap: 7px;

    color: var(--green);

    font-size: 9px;

    font-weight: 900;
}

.system-online span {

    width: 8px;
    height: 8px;

    border-radius: 50%;

    background: var(--green);

    box-shadow:
        0 0 0 5px rgba(22, 163, 74, .10);
}

.system-services {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 10px;

    margin-top: 20px;
}

.system-service {

    display: flex;

    align-items: center;

    gap: 11px;

    padding: 13px;

    background: var(--gray-50);

    border-radius: 11px;
}

.service-icon {

    width: 35px;
    height: 35px;

    display: grid;

    place-items: center;

    border-radius: 9px;

    color: var(--red);

    background: var(--red-light);

    font-weight: 900;
}

.system-service strong {

    display: block;

    color: var(--gray-800);

    font-size: 10px;
}

.system-service span {

    display: block;

    margin-top: 2px;

    color: var(--gray-500);

    font-size: 8px;
}

.system-service b {

    margin-left: auto;

    color: var(--green);

    font-size: 8px;
}


/* ============================================================
   35. FEATURES
   ============================================================ */

.features-section {

    background: white;
}

.features-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 18px;
}

.feature-card {

    padding: 25px;

    border:
        1px solid var(--gray-200);

    border-radius: 17px;

    background: white;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);
}

.feature-card:hover {

    transform: translateY(-6px);

    border-color: var(--red-border);

    box-shadow: var(--shadow);
}

.feature-icon {

    width: 48px;
    height: 48px;

    display: grid;

    place-items: center;

    border-radius: 13px;

    background: var(--red-light);

    color: var(--red);

    font-size: 20px;

    margin-bottom: 17px;
}

.feature-card h3 {

    color: var(--gray-900);

    font-size: 15px;

    font-weight: 900;
}

.feature-card p {

    margin-top: 8px;

    color: var(--gray-500);

    font-size: 11px;

    line-height: 1.7;
}


/* ============================================================
   36. TABLES
   ============================================================ */

.table-wrapper {

    width: 100%;

    overflow-x: auto;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 15px;

    box-shadow: var(--shadow-sm);
}

table {

    width: 100%;

    border-collapse: collapse;

    min-width: 700px;
}

thead {

    background: var(--gray-50);
}

th {

    padding: 13px 15px;

    color: var(--gray-600);

    font-size: 10px;

    font-weight: 900;

    text-align: left;

    white-space: nowrap;

    border-bottom:
        1px solid var(--gray-200);
}

td {

    padding: 14px 15px;

    color: var(--gray-700);

    font-size: 11px;

    border-bottom:
        1px solid var(--gray-100);
}

tbody tr {

    transition: var(--transition);
}

tbody tr:hover {

    background: #f8fafc;
}


/* ============================================================
   37. FORM CONTROLS
   ============================================================ */

.form-control,
.form-group input,
.form-group textarea,
.form-group select {

    max-width: 100%;
}

input:not([type="checkbox"]):not([type="radio"]),
textarea,
select {

    outline: none;
}

textarea {

    resize: vertical;

    min-height: 100px;
}


/* ============================================================
   38. SCROLLBAR
   ============================================================ */

::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f8fafc;
}

::-webkit-scrollbar-thumb {

    background: #d1d5db;

    border-radius: 999px;
}

::-webkit-scrollbar-thumb:hover {

    background: var(--red);
}


/* ============================================================
   39. SELECTION
   ============================================================ */

::selection {

    color: white;

    background: var(--red);
}


/* ============================================================
   40. FOCUS ACCESSIBILITY
   ============================================================ */

button:focus-visible,
a:focus-visible,
input:focus-visible,
textarea:focus-visible,
select:focus-visible {

    outline:
        3px solid rgba(220, 38, 38, .25);

    outline-offset: 2px;
}


/* ============================================================
   41. RESPONSIVE - LARGE TABLETS
   ============================================================ */

@media (max-width: 1100px) {

    .main-navigation {
        gap: 0;
    }

    .nav-link {
        padding: 9px 9px;
        font-size: 12px;
    }

    .user-details {
        display: none;
    }

    .hero-container {

        grid-template-columns:
            1fr
            1fr;

        gap: 40px;
    }

    .live-stat-grid,
    .priority-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .features-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .social-summary-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }
}


/* ============================================================
   42. RESPONSIVE - TABLET
   ============================================================ */

@media (max-width: 900px) {

    :root {
        --header-height: 70px;
    }

    .header-container {

        width:
            calc(100% - 30px);
    }

    .mobile-menu-toggle {

        display: flex;

        margin-left: auto;

        order: 3;
    }

    .header-user {

        margin-left: 0;

        order: 2;
    }

    .main-navigation {

        position: absolute;

        top: calc(100% + 1px);

        left: 0;
        right: 0;

        width: 100%;

        padding: 12px;

        display: none;

        flex-direction: column;

        align-items: stretch;

        background: white;

        border-bottom:
            1px solid var(--gray-200);

        box-shadow:
            0 15px 30px rgba(15, 23, 42, .08);
    }

    .main-navigation.open {

        display: flex;
    }

    .main-navigation .nav-link {

        width: 100%;

        padding: 12px 13px;
    }

    .main-navigation .nav-link:hover {

        transform: none;
    }

    .public-navigation {

        display: none;
    }

    .header-container > .public-navigation {

        margin-left: auto;
    }

    .hero-container {

        grid-template-columns: 1fr;

    }

    .hero-content {

        text-align: center;
    }

    .hero-badge {

        margin: auto;
    }

    .hero-description {

        margin-left: auto;
        margin-right: auto;
    }

    .hero-actions {

        justify-content: center;
    }

    .monitor-card {

        max-width: 650px;

        margin: auto;

        transform: none;
    }

    .login-wrapper {

        grid-template-columns: 1fr;

        max-width: 650px;

        gap: 40px;
    }

    .login-intro {

        text-align: center;
    }

    .login-brand {

        justify-content: center;
    }

    .login-system-status {

        margin-left: auto;
        margin-right: auto;
    }

    .login-intro-content p {

        margin-left: auto;
        margin-right: auto;
    }

    .analytics-grid {

        grid-template-columns: 1fr;
    }

    .analytics-wide {

        grid-column: auto;
    }

    .system-services {

        grid-template-columns: 1fr;
    }
}


/* ============================================================
   43. RESPONSIVE - MOBILE
   ============================================================ */

@media (max-width: 600px) {

    .container {

        width:
            calc(100% - 28px);
    }

    .header-container {

        width:
            calc(100% - 24px);

        min-height: 65px;
    }

    .logo-mark {

        width: 40px;
        height: 40px;

        border-radius: 11px;

        font-size: 19px;
    }

    .logo-text strong {

        font-size: 16px;
    }

    .logo-text small {

        display: none;
    }

    .header-notification {

        width: 39px;
        height: 39px;
    }

    .user-menu-toggle {

        padding: 2px;
    }

    .user-avatar {

        width: 37px;
        height: 37px;
    }

    .user-menu-arrow {

        display: none;
    }

    .user-dropdown {

        position: fixed;

        top: 70px;

        right: 12px;

        width:
            calc(100vw - 24px);
    }

    .hero-section {

        padding:
            65px 0
            60px;
    }

    .hero-content h1 {

        font-size: 40px;

        letter-spacing: -2px;
    }

    .hero-description {

        font-size: 13px;
    }

    .hero-actions {

        flex-direction: column;

        width: 100%;
    }

    .hero-actions .btn {

        width: 100%;
    }

    .monitor-body {

        grid-template-columns: 1fr;
    }

    .monitor-card {

        border-radius: 17px;
    }

    .live-dashboard-section,
    .analytics-section,
    .priority-section,
    .recent-incidents-section,
    .social-monitor-section,
    .features-section,
    .system-status-section {

        padding: 60px 0;
    }

    .section-heading h2 {

        font-size: 30px;
    }

    .live-stat-grid {

        grid-template-columns: 1fr 1fr;

        gap: 10px;
    }

    .live-stat-card {

        padding: 15px;
    }

    .live-stat-value {

        font-size: 27px;
    }

    .priority-grid {

        grid-template-columns: 1fr 1fr;

        gap: 10px;
    }

    .priority-card {

        padding: 14px;

        gap: 9px;
    }

    .priority-card-icon {

        width: 36px;
        height: 36px;
    }

    .priority-card strong {

        font-size: 18px;
    }

    .social-summary-grid {

        grid-template-columns: 1fr 1fr;

        gap: 10px;
    }

    .social-report-list {

        grid-template-columns: 1fr;
    }

    .features-grid {

        grid-template-columns: 1fr;
    }

    .incident-row {

        align-items: flex-start;

        flex-direction: column;

        gap: 12px;
    }

    .incident-status {

        text-align: left;

        width: 100%;
    }

    .incident-information h3 {

        white-space: normal;
    }

    .system-status-card {

        padding: 18px;
    }

    .system-status-header {

        align-items: flex-start;

        flex-direction: column;
    }

    .login-card {

        padding: 23px 18px;

        border-radius: 18px;
    }

    .login-intro-content h1 {

        font-size: 36px;

        letter-spacing: -1.5px;
    }

    .login-intro-content p {

        font-size: 12px;
    }

    .login-role-info {

        grid-template-columns: 1fr;
    }

    .smert-auth-page {

        padding:
            45px 0;
    }

    .notification-panel {

        width: 100%;
    }
}


/* ============================================================
   44. VERY SMALL MOBILE
   ============================================================ */

@media (max-width: 380px) {

    .container {

        width:
            calc(100% - 20px);
    }

    .logo-text {

        display: none;
    }

    .live-stat-grid,
    .priority-grid,
    .social-summary-grid {

        grid-template-columns: 1fr;
    }

    .hero-content h1 {

        font-size: 34px;
    }

    .login-card-header h2 {

        font-size: 20px;
    }
}


/* ============================================================
   45. REDUCED MOTION
   ============================================================ */

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {

        scroll-behavior: auto !important;

        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;

        transition-duration: .01ms !important;
    }
}  /* ============================================================
   SMERT
   Social Media Emergency Response Tracker
   ============================================================

   MAIN DESIGN
   ------------------------------------------------------------
   Primary Color : Dark Blue
   Background    : White
   Style         : Modern / Emergency / Professional
   Responsive    : Desktop / Tablet / Mobile
   ============================================================ */


/* ============================================================
   1. ROOT VARIABLES
   ============================================================ */

:root {

    --red: #1e3a8a;
    --red-dark: #172554;
    --red-darker: #0f172a;
    --red-light: #dbeafe;
    --red-soft: #eff6ff;
    --red-border: #bfdbfe;

    --white: #ffffff;

    --black: #111827;
    --dark: #1f2937;
    --gray-900: #111827;
    --gray-800: #1f2937;
    --gray-700: #374151;
    --gray-600: #4b5563;
    --gray-500: #6b7280;
    --gray-400: #9ca3af;
    --gray-300: #d1d5db;
    --gray-200: #e5e7eb;
    --gray-100: #f3f4f6;
    --gray-50: #f9fafb;

    --green: #16a34a;
    --green-light: #dcfce7;

    --orange: #f97316;
    --orange-light: #ffedd5;

    --yellow: #eab308;
    --yellow-light: #fef9c3;

    --blue: #2563eb;
    --blue-dark: #1e3a8a;
    --blue-darker: #172554;
    --blue-light: #dbeafe;

    --purple: #7c3aed;
    --purple-light: #ede9fe;

    --shadow-sm:
        0 2px 8px rgba(15, 23, 42, 0.06);

    --shadow:
        0 8px 25px rgba(15, 23, 42, 0.08);

    --shadow-lg:
        0 18px 45px rgba(15, 23, 42, 0.12);

    --shadow-red:
        0 12px 30px rgba(30, 58, 138, 0.22);

    --radius-sm: 8px;
    --radius: 14px;
    --radius-lg: 20px;
    --radius-xl: 28px;

    --container-width: 1200px;

    --header-height: 78px;

    --transition:
        0.25s ease;

    --font:
        Inter,
        "Segoe UI",
        Roboto,
        Helvetica,
        Arial,
        sans-serif;
}


/* ============================================================
   2. RESET
   ============================================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: var(--font);
    background: var(--white);
    color: var(--gray-800);
    line-height: 1.6;
    min-height: 100vh;
    overflow-x: hidden;
}

body,
button,
input,
textarea,
select {
    font-family: var(--font);
}

button,
input,
textarea,
select {
    font-size: inherit;
}

button {
    cursor: pointer;
}

a {
    color: inherit;
    text-decoration: none;
}

img {
    max-width: 100%;
    display: block;
}

ul,
ol {
    list-style: none;
}


/* ============================================================
   3. GLOBAL CONTAINER
   ============================================================ */

.container {
    width: min(
        calc(100% - 40px),
        var(--container-width)
    );

    margin-left: auto;
    margin-right: auto;
}

.smert-app {
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}


/* ============================================================
   4. GLOBAL BUBBLE BACKGROUND
   ============================================================ */

.smert-body::before,
.smert-body::after {

    content: "";

    position: fixed;

    width: 420px;
    height: 420px;

    border-radius: 50%;

    pointer-events: none;

    z-index: -1;

    filter: blur(5px);

    opacity: 0.35;
}

.smert-body::before {

    top: -180px;
    left: -180px;

    background:
        radial-gradient(
            circle,
            rgba(30, 58, 138, 0.15),
            transparent 70%
        );

    animation: bubbleFloatOne 12s ease-in-out infinite;
}

.smert-body::after {

    right: -180px;
    bottom: -180px;

    background:
        radial-gradient(
            circle,
            rgba(37, 99, 235, 0.12),
            transparent 70%
        );

    animation: bubbleFloatTwo 15s ease-in-out infinite;
}

@keyframes bubbleFloatOne {

    0%,
    100% {
        transform: translate(0, 0);
    }

    50% {
        transform: translate(40px, 30px);
    }
}

@keyframes bubbleFloatTwo {

    0%,
    100% {
        transform: translate(0, 0);
    }

    50% {
        transform: translate(-40px, -30px);
    }
}


/* ============================================================
   5. DECORATIVE BUBBLES
   ============================================================ */

.hero-section,
.login-section,
.live-dashboard-section,
.analytics-section,
.features-section,
.priority-section,
.recent-incidents-section,
.social-monitor-section,
.system-status-section {

    position: relative;
}

.hero-section::before,
.login-section::before,
.features-section::before {

    content: "";

    position: absolute;

    width: 180px;
    height: 180px;

    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(30, 58, 138, 0.10),
            transparent 70%
        );

    top: 40px;
    right: 3%;

    pointer-events: none;

    animation: bubbleMove 10s ease-in-out infinite;
}

.hero-section::after,
.login-section::after {

    content: "";

    position: absolute;

    width: 100px;
    height: 100px;

    border-radius: 50%;

    border: 2px solid rgba(30, 58, 138, 0.08);

    left: 4%;
    bottom: 40px;

    pointer-events: none;

    animation: bubblePulse 6s ease-in-out infinite;
}

@keyframes bubbleMove {

    0%,
    100% {
        transform: translateY(0) scale(1);
    }

    50% {
        transform: translateY(-25px) scale(1.08);
    }
}

@keyframes bubblePulse {

    0%,
    100% {
        transform: scale(1);
        opacity: .5;
    }

    50% {
        transform: scale(1.25);
        opacity: .2;
    }
}


/* ============================================================
   6. HEADER
   ============================================================ */

.site-header {

    position: sticky;
    top: 0;

    z-index: 1000;

    width: 100%;

    background: rgba(255, 255, 255, 0.94);

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);

    border-bottom:
        1px solid rgba(30, 58, 138, 0.10);

    box-shadow:
        0 4px 20px rgba(15, 23, 42, 0.05);
}

.header-container {

    width: min(
        calc(100% - 40px),
        1350px
    );

    min-height: var(--header-height);

    margin: auto;

    display: flex;

    align-items: center;

    gap: 25px;

    position: relative;
}


/* ============================================================
   7. LOGO
   ============================================================ */

.site-logo {

    display: flex;

    align-items: center;

    gap: 12px;

    flex-shrink: 0;

    transition:
        transform var(--transition);
}

.site-logo:hover {
    transform: translateY(-1px);
}

.logo-mark {

    width: 46px;
    height: 46px;

    display: grid;
    place-items: center;

    border-radius: 13px;

    background:
        linear-gradient(
            145deg,
            var(--red),
            var(--red-dark)
        );

    color: white;

    font-size: 23px;

    font-weight: 900;

    box-shadow:
        0 8px 18px rgba(220, 38, 38, 0.25);

    position: relative;

    overflow: hidden;
}

.logo-mark::after {

    content: "";

    position: absolute;

    width: 30px;
    height: 30px;

    border-radius: 50%;

    background: rgba(255,255,255,.12);

    top: -10px;
    right: -10px;
}

.logo-text {

    display: flex;

    flex-direction: column;

    line-height: 1.1;
}

.logo-text strong {

    color: var(--gray-900);

    font-size: 18px;

    font-weight: 900;

    letter-spacing: .5px;
}

.logo-text small {

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 600;

    margin-top: 4px;
}


/* ============================================================
   8. NAVIGATION
   ============================================================ */

.main-navigation,
.public-navigation {

    display: flex;

    align-items: center;

    gap: 5px;
}

.main-navigation {

    flex: 1;

    justify-content: center;
}

.nav-link {

    position: relative;

    display: inline-flex;

    align-items: center;

    gap: 7px;

    padding: 10px 13px;

    border-radius: 9px;

    color: var(--gray-600);

    font-size: 13px;

    font-weight: 700;

    transition:
        background var(--transition),
        color var(--transition),
        transform var(--transition);
}

.nav-link:hover {

    background: var(--red-soft);

    color: var(--red);

    transform: translateY(-1px);
}

.nav-link.active {

    background: var(--red-light);

    color: var(--red-dark);
}

.nav-icon {

    font-size: 16px;

    line-height: 1;

    color: currentColor;
}

.notification-badge {

    min-width: 19px;
    height: 19px;

    padding: 0 5px;

    display: inline-flex;

    align-items: center;
    justify-content: center;

    border-radius: 999px;

    background: var(--red);

    color: white;

    font-size: 10px;

    font-weight: 800;

    box-shadow:
        0 3px 8px rgba(220, 38, 38, .25);
}


/* ============================================================
   9. HEADER USER
   ============================================================ */

.header-user {

    display: flex;

    align-items: center;

    gap: 10px;

    margin-left: auto;
}


/* Notification button */

.header-notification {

    width: 42px;
    height: 42px;

    border: 1px solid var(--gray-200);

    background: white;

    border-radius: 11px;

    display: grid;
    place-items: center;

    position: relative;

    color: var(--gray-700);

    transition: var(--transition);
}

.header-notification:hover {

    border-color: var(--red-border);

    background: var(--red-soft);

    color: var(--red);

    transform: translateY(-2px);
}

.notification-icon {

    font-size: 17px;
}

.notification-count {

    position: absolute;

    top: -5px;
    right: -5px;

    min-width: 18px;
    height: 18px;

    padding: 0 4px;

    border-radius: 999px;

    display: grid;
    place-items: center;

    background: var(--red);

    color: white;

    border: 2px solid white;

    font-size: 9px;

    font-weight: 800;
}


/* ============================================================
   10. USER MENU
   ============================================================ */

.user-menu {
    position: relative;
}

.user-menu-toggle {

    display: flex;

    align-items: center;

    gap: 9px;

    background: transparent;

    border: 0;

    padding: 5px 7px;

    border-radius: 12px;

    transition: var(--transition);
}

.user-menu-toggle:hover {
    background: var(--gray-100);
}

.user-avatar {

    width: 39px;
    height: 39px;

    display: grid;
    place-items: center;

    border-radius: 50%;

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red),
            var(--red-dark)
        );

    font-size: 14px;

    font-weight: 900;

    box-shadow:
        0 5px 14px rgba(30, 58, 138, .20);
}

.user-avatar-large {

    width: 48px;
    height: 48px;

    font-size: 17px;
}

.user-details {

    display: flex;

    flex-direction: column;

    text-align: left;

    line-height: 1.15;
}

.user-details strong {

    font-size: 12px;

    color: var(--gray-900);
}

.user-details small {

    margin-top: 4px;

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 600;
}

.user-menu-arrow {

    color: var(--gray-400);

    font-size: 13px;

    transition: transform var(--transition);
}

.user-menu-toggle[aria-expanded="true"]
.user-menu-arrow {

    transform: rotate(180deg);
}


/* ============================================================
   11. USER DROPDOWN
   ============================================================ */

.user-dropdown {

    position: absolute;

    top: calc(100% + 12px);

    right: 0;

    width: 280px;

    padding: 10px;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 16px;

    box-shadow:
        var(--shadow-lg);

    z-index: 1100;

    animation: dropdownIn .2s ease;
}

@keyframes dropdownIn {

    from {
        opacity: 0;
        transform: translateY(-7px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.user-dropdown-header {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 10px;

    background: var(--gray-50);

    border-radius: 12px;
}

.user-dropdown-header strong {

    display: block;

    color: var(--gray-900);

    font-size: 13px;
}

.user-dropdown-header small {

    display: block;

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 11px;
}

.user-dropdown-divider {

    height: 1px;

    background: var(--gray-200);

    margin: 8px 0;
}

.dropdown-link {

    width: 100%;

    display: flex;

    align-items: center;

    gap: 10px;

    padding: 11px 12px;

    border-radius: 9px;

    color: var(--gray-700);

    font-size: 13px;

    font-weight: 600;

    transition: var(--transition);
}

.dropdown-link:hover {

    background: var(--red-soft);

    color: var(--red);
}

.dropdown-logout:hover {

    background: #eff6ff;

    color: var(--red-dark);
}


/* ============================================================
   12. MOBILE MENU
   ============================================================ */

.mobile-menu-toggle {

    display: none;

    width: 42px;
    height: 42px;

    border: 1px solid var(--gray-200);

    border-radius: 10px;

    background: white;

    padding: 9px;

    flex-direction: column;

    justify-content: center;

    gap: 5px;
}

.mobile-menu-toggle span {

    width: 100%;
    height: 2px;

    background: var(--gray-700);

    border-radius: 3px;

    transition: var(--transition);
}

.mobile-menu-toggle:hover {

    border-color: var(--red-border);

    background: var(--red-soft);
}

.mobile-menu-toggle:hover span {
    background: var(--red);
}


/* ============================================================
   13. BUTTONS
   ============================================================ */

.btn {

    display: inline-flex;

    align-items: center;
    justify-content: center;

    gap: 9px;

    min-height: 44px;

    padding: 0 20px;

    border: 0;

    border-radius: 10px;

    font-size: 13px;

    font-weight: 800;

    transition:
        transform var(--transition),
        box-shadow var(--transition),
        background var(--transition);
}

.btn:hover {

    transform: translateY(-2px);
}

.btn-primary {

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--red),
            var(--red-dark)
        );

    box-shadow:
        0 8px 20px rgba(30, 58, 138, .20);
}

.btn-primary:hover {

    background:
        linear-gradient(
            135deg,
            var(--red-dark),
            var(--red-darker)
        );

    box-shadow:
        var(--shadow-red);
}

.btn-secondary {

    color: var(--gray-800);

    background: white;

    border:
        1px solid var(--gray-200);

    box-shadow:
        var(--shadow-sm);
}

.btn-secondary:hover {

    border-color: var(--red-border);

    color: var(--red);

    background: var(--red-soft);
}

.btn-icon {
    font-size: 17px;
}


/* ============================================================
   14. PUBLIC HEADER
   ============================================================ */

.public-header .public-navigation {

    margin-left: auto;
}

.public-header .header-login-button {

    min-height: 40px;

    padding: 0 18px;
}


/* ============================================================
   15. LOGIN PAGE
   ============================================================ */

.smert-auth-page {

    min-height:
        calc(100vh - var(--header-height));

    position: relative;

    display: flex;

    align-items: center;

    padding: 65px 0;

    background:

        radial-gradient(
            circle at 10% 20%,
            rgba(30, 58, 138, .07),
            transparent 30%
        ),

        radial-gradient(
            circle at 90% 80%,
            rgba(30, 58, 138, .06),
            transparent 30%
        ),

        #ffffff;
}

.login-section {
    width: 100%;
}

.login-wrapper {

    width: min(
        100%,
        1100px
    );

    margin: auto;

    display: grid;

    grid-template-columns:
        1fr
        1fr;

    gap: 60px;

    align-items: center;
}


/* ============================================================
   16. LOGIN INTRO
   ============================================================ */

.login-intro {

    position: relative;

    z-index: 1;
}

.login-brand {

    display: flex;

    align-items: center;

    gap: 13px;

    margin-bottom: 40px;
}

.login-brand-icon {

    width: 52px;
    height: 52px;

    border-radius: 15px;

    background:
        linear-gradient(
            135deg,
            var(--red),
            var(--red-dark)
        );

    box-shadow:
        var(--shadow-red);

    position: relative;
}

.login-brand-icon::before {

    content: "S";

    position: absolute;

    inset: 0;

    display: grid;

    place-items: center;

    color: white;

    font-size: 24px;

    font-weight: 900;
}

.login-brand-name {

    display: block;

    color: var(--gray-900);

    font-size: 19px;

    font-weight: 900;
}

.login-brand-subtitle {

    display: block;

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 11px;

    font-weight: 600;
}

.section-label {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    color: var(--red);

    font-size: 11px;

    font-weight: 900;

    letter-spacing: 1.5px;

    text-transform: uppercase;
}

.section-label::before {

    content: "";

    width: 22px;
    height: 2px;

    background: var(--red);

    border-radius: 3px;
}

.login-intro-content h1 {

    margin-top: 13px;

    color: var(--gray-900);

    font-size:
        clamp(34px, 4vw, 54px);

    line-height: 1.05;

    letter-spacing: -1.8px;

    font-weight: 900;
}

.login-intro-content h1 span {

    color: var(--red);
}

.login-intro-content p {

    max-width: 540px;

    margin-top: 20px;

    color: var(--gray-600);

    font-size: 15px;

    line-height: 1.8;
}


/* ============================================================
   17. SYSTEM STATUS LOGIN
   ============================================================ */

.login-system-status {

    display: flex;

    align-items: center;

    gap: 12px;

    margin-top: 35px;

    padding: 14px 17px;

    width: fit-content;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 13px;

    box-shadow: var(--shadow-sm);
}

.status-dot {

    width: 9px;
    height: 9px;

    flex-shrink: 0;

    border-radius: 50%;

    background: var(--green);

    box-shadow:
        0 0 0 5px rgba(22, 163, 74, .10);

    animation: statusPulse 2s infinite;
}

@keyframes statusPulse {

    0%,
    100% {
        box-shadow:
            0 0 0 4px rgba(22, 163, 74, .10);
    }

    50% {
        box-shadow:
            0 0 0 8px rgba(22, 163, 74, .03);
    }
}

.login-system-status strong {

    display: block;

    color: var(--gray-800);

    font-size: 12px;
}

.login-system-status span:not(.status-dot) {

    display: block;

    margin-top: 2px;

    color: var(--gray-500);

    font-size: 10px;
}


/* ============================================================
   18. LOGIN CARD
   ============================================================ */

.login-card {

    position: relative;

    background: white;

    border:
        1px solid rgba(30, 58, 138, .12);

    border-radius: 22px;

    padding: 34px;

    box-shadow:
        0 25px 70px rgba(15, 23, 42, .11);

    overflow: hidden;

    z-index: 2;
}

.login-card::before {

    content: "";

    position: absolute;

    top: 0;
    left: 0;
    right: 0;

    height: 4px;

    background:
        linear-gradient(
            90deg,
            var(--red-dark),
            var(--red),
            #ef4444
        );
}

.login-card::after {

    content: "";

    position: absolute;

    width: 170px;
    height: 170px;

    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(30, 58, 138, .07),
            transparent 70%
        );

    right: -80px;
    bottom: -80px;

    pointer-events: none;
}

.login-card-header {

    display: flex;

    align-items: center;

    gap: 13px;

    margin-bottom: 25px;
}

.login-icon {

    width: 48px;
    height: 48px;

    display: grid;

    place-items: center;

    background: var(--red-light);

    border-radius: 13px;

    font-size: 21px;
}

.login-card-header h2 {

    color: var(--gray-900);

    font-size: 23px;

    font-weight: 900;
}

.login-card-header p {

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 11px;
}


/* ============================================================
   19. LOGIN FORM
   ============================================================ */

.login-form {

    position: relative;

    z-index: 3;
}

.form-group {

    margin-bottom: 20px;
}

.form-group label {

    display: block;

    margin-bottom: 8px;

    color: var(--gray-800);

    font-size: 12px;

    font-weight: 800;
}

.form-label-row {

    display: flex;

    align-items: center;

    justify-content: space-between;
}

.input-wrapper {

    position: relative;
}

.input-icon {

    position: absolute;

    left: 14px;
    top: 50%;

    transform: translateY(-50%);

    font-size: 15px;

    opacity: .7;

    pointer-events: none;

    z-index: 2;
}

.input-wrapper input {

    width: 100%;

    height: 50px;

    padding:
        0 45px;

    border:
        1px solid var(--gray-200);

    border-radius: 11px;

    outline: none;

    background: var(--gray-50);

    color: var(--gray-900);

    font-size: 13px;

    transition:
        border var(--transition),
        box-shadow var(--transition),
        background var(--transition);
}

.input-wrapper input::placeholder {

    color: var(--gray-400);
}

.input-wrapper input:hover {

    border-color: var(--gray-300);

    background: white;
}

.input-wrapper input:focus {

    border-color: var(--red);

    background: white;

    box-shadow:
        0 0 0 4px rgba(30, 58, 138, .09);
}

.password-toggle {

    position: absolute;

    right: 7px;
    top: 50%;

    transform: translateY(-50%);

    width: 37px;
    height: 37px;

    border: 0;

    background: transparent;

    border-radius: 8px;

    font-size: 15px;

    opacity: .7;

    transition: var(--transition);
}

.password-toggle:hover {

    background: var(--red-soft);

    opacity: 1;
}


/* ============================================================
   20. LOGIN SECURITY
   ============================================================ */

.login-security {

    display: flex;

    align-items: center;

    gap: 8px;

    padding: 11px 13px;

    margin: 5px 0 20px;

    border-radius: 9px;

    background: #f8fafc;

    border:
        1px solid var(--gray-200);

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 600;
}

.security-icon {

    font-size: 14px;

    color: var(--green);
}


/* ============================================================
   21. LOGIN BUTTON
   ============================================================ */

.btn-login {

    width: 100%;

    height: 52px;

    position: relative;

    z-index: 4;
}

.btn-login:disabled {

    cursor: not-allowed;

    opacity: .7;

    transform: none;

    box-shadow: none;
}


/* ============================================================
   22. LOGIN FOOTER / ROLES
   ============================================================ */

.login-card-footer {

    margin-top: 25px;

    padding-top: 20px;

    border-top:
        1px solid var(--gray-200);
}

.login-role-info {

    display: grid;

    grid-template-columns:
        1fr
        1fr;

    gap: 10px;
}

.role-item {

    display: flex;

    align-items: center;

    gap: 9px;

    padding: 10px;

    background: var(--gray-50);

    border-radius: 10px;
}

.role-icon {

    width: 30px;
    height: 30px;

    flex-shrink: 0;

    display: grid;

    place-items: center;

    border-radius: 8px;

    color: var(--red);

    background: var(--red-light);

    font-size: 11px;

    font-weight: 900;
}

.role-item strong {

    display: block;

    color: var(--gray-800);

    font-size: 10px;
}

.role-item span {

    display: block;

    margin-top: 2px;

    color: var(--gray-500);

    font-size: 8px;

    line-height: 1.3;
}


/* ============================================================
   23. ALERTS
   ============================================================ */

.alert {

    display: flex;

    align-items: flex-start;

    gap: 10px;

    padding: 12px;

    margin-bottom: 18px;

    border-radius: 10px;

    font-size: 11px;
}

.alert-icon {

    width: 25px;
    height: 25px;

    flex-shrink: 0;

    display: grid;
    place-items: center;

    border-radius: 50%;

    font-weight: 900;
}

.alert-content {

    display: flex;

    flex-direction: column;

    gap: 2px;
}

.alert-content strong {
    font-size: 11px;
}

.alert-content span {
    font-size: 10px;
}

.alert-error {

    background: #eff6ff;

    border:
        1px solid #bfdbfe;

    color: #172554;
}

.alert-error .alert-icon {

    background: #dbeafe;

    color: #1e3a8a;
}

.alert-success {

    background: #f0fdf4;

    border:
        1px solid #bbf7d0;

    color: #166534;
}

.alert-success .alert-icon {

    background: #dcfce7;

    color: #16a34a;
}


/* ============================================================
   24. NOTIFICATION PANEL
   ============================================================ */

.notification-overlay {

    position: fixed;

    inset: 0;

    background: rgba(15, 23, 42, .35);

    backdrop-filter: blur(2px);

    z-index: 1200;
}

.notification-panel {

    position: fixed;

    top: 0;
    right: 0;

    width: min(
        390px,
        100%
    );

    height: 100vh;

    background: white;

    box-shadow:
        -15px 0 50px rgba(15, 23, 42, .15);

    z-index: 1300;

    display: flex;

    flex-direction: column;

    transform: translateX(100%);

    transition:
        transform .3s ease;
}

.notification-panel[aria-hidden="false"] {

    transform: translateX(0);
}

.notification-panel-header {

    min-height: 78px;

    padding: 18px 20px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    border-bottom:
        1px solid var(--gray-200);
}

.notification-panel-label {

    color: var(--red);

    font-size: 9px;

    font-weight: 900;

    letter-spacing: 1.3px;
}

.notification-panel-header h2 {

    margin-top: 3px;

    color: var(--gray-900);

    font-size: 21px;

    font-weight: 900;
}

.notification-panel-close {

    width: 36px;
    height: 36px;

    border: 0;

    border-radius: 9px;

    background: var(--gray-100);

    color: var(--gray-600);

    font-size: 22px;

    transition: var(--transition);
}

.notification-panel-close:hover {

    background: var(--red-light);

    color: var(--red);
}

.notification-list {

    flex: 1;

    padding: 15px;

    overflow-y: auto;
}

.notification-empty {

    min-height: 250px;

    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: center;

    text-align: center;

    color: var(--gray-500);
}

.notification-empty-icon {

    width: 58px;
    height: 58px;

    display: grid;

    place-items: center;

    border-radius: 50%;

    background: var(--red-light);

    margin-bottom: 12px;

    font-size: 23px;
}

.notification-empty p {

    font-size: 12px;
}

.notification-panel-footer {

    padding: 15px 20px;

    border-top:
        1px solid var(--gray-200);
}

.mark-notifications-read {

    width: 100%;

    padding: 10px;

    border: 1px solid var(--red-border);

    border-radius: 9px;

    background: var(--red-soft);

    color: var(--red);

    font-size: 11px;

    font-weight: 800;

    transition: var(--transition);
}

.mark-notifications-read:hover {

    background: var(--red);

    color: white;
}


/* ============================================================
   25. HERO
   ============================================================ */

.hero-section {

    padding:
        90px 0
        85px;

    background:

        radial-gradient(
            circle at 85% 30%,
            rgba(30, 58, 138, .09),
            transparent 30%
        ),

        linear-gradient(
            180deg,
            #ffffff,
            #f8fafc
        );
}

.hero-container {

    display: grid;

    grid-template-columns:
        1.05fr
        .95fr;

    gap: 70px;

    align-items: center;
}

.hero-badge {

    width: fit-content;

    display: inline-flex;

    align-items: center;

    gap: 8px;

    padding: 7px 11px;

    border:
        1px solid var(--red-border);

    border-radius: 999px;

    background: var(--red-soft);

    color: var(--red-dark);

    font-size: 10px;

    font-weight: 800;
}

.hero-badge .status-dot {

    width: 7px;
    height: 7px;
}

.hero-content h1 {

    margin-top: 22px;

    max-width: 720px;

    color: var(--gray-900);

    font-size:
        clamp(40px, 5vw, 68px);

    line-height: 1.02;

    letter-spacing: -3px;

    font-weight: 950;
}

.hero-content h1 span {

    color: var(--red);
}

.hero-description {

    max-width: 620px;

    margin-top: 22px;

    color: var(--gray-600);

    font-size: 16px;

    line-height: 1.8;
}

.hero-actions {

    display: flex;

    flex-wrap: wrap;

    gap: 12px;

    margin-top: 30px;
}


/* ============================================================
   26. MONITOR CARD
   ============================================================ */

.hero-visual {

    position: relative;
}

.monitor-card {

    position: relative;

    background: white;

    border:
        1px solid rgba(30, 58, 138, .12);

    border-radius: 23px;

    box-shadow:
        0 25px 70px rgba(15, 23, 42, .11);

    overflow: hidden;

    transform:
        perspective(1000px)
        rotateY(-2deg);

    transition:
        transform .4s ease;
}

.monitor-card:hover {

    transform:
        perspective(1000px)
        rotateY(0deg)
        translateY(-5px);
}

.monitor-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 18px 20px;

    border-bottom:
        1px solid var(--gray-200);
}

.monitor-title {

    display: flex;

    align-items: center;

    gap: 8px;

    color: var(--gray-800);

    font-size: 12px;

    font-weight: 900;
}

.monitor-indicator {

    width: 8px;
    height: 8px;

    border-radius: 50%;

    background: var(--green);

    box-shadow:
        0 0 0 4px rgba(22, 163, 74, .10);
}

.monitor-status {

    padding: 4px 8px;

    border-radius: 999px;

    background: var(--green-light);

    color: var(--green);

    font-size: 8px;

    font-weight: 900;
}

.monitor-body {

    display: grid;

    grid-template-columns:
        1fr
        1fr;

    gap: 12px;

    padding: 18px;
}

.monitor-stat {

    display: flex;

    align-items: center;

    gap: 10px;

    padding: 14px;

    border:
        1px solid var(--gray-200);

    border-radius: 13px;

    background: var(--gray-50);

    transition: var(--transition);
}

.monitor-stat:hover {

    transform: translateY(-2px);

    border-color: var(--red-border);

    background: white;

    box-shadow: var(--shadow-sm);
}

.stat-icon {

    width: 36px;
    height: 36px;

    display: grid;

    place-items: center;

    border-radius: 10px;

    font-size: 14px;

    font-weight: 900;
}

.incident-icon {

    color: var(--red);

    background: var(--red-light);
}

.response-icon {

    color: var(--green);

    background: var(--green-light);
}

.alert-icon {

    color: var(--orange);

    background: var(--orange-light);
}

.detection-icon {

    color: var(--blue);

    background: var(--blue-light);
}

.stat-content {

    min-width: 0;
}

.stat-label {

    display: block;

    color: var(--gray-500);

    font-size: 9px;

    font-weight: 700;
}

.stat-number {

    display: block;

    margin-top: 2px;

    color: var(--gray-900);

    font-size: 20px;

    line-height: 1;

    font-weight: 900;
}

.monitor-footer {

    padding: 16px 20px;

    border-top:
        1px solid var(--gray-200);

    background: #f8fafc;
}

.activity-line {

    display: flex;

    align-items: center;

    gap: 8px;

    color: var(--gray-500);

    font-size: 9px;

    margin: 6px 0;
}

.activity-line span {

    width: 6px;
    height: 6px;

    border-radius: 50%;

    background: var(--green);
}


/* ============================================================
   27. SECTION COMMON
   ============================================================ */

.live-dashboard-section,
.analytics-section,
.priority-section,
.recent-incidents-section,
.social-monitor-section,
.features-section,
.system-status-section {

    padding: 85px 0;
}

.section-heading {

    max-width: 700px;

    margin-bottom: 35px;
}

.section-heading h2 {

    margin-top: 10px;

    color: var(--gray-900);

    font-size:
        clamp(28px, 4vw, 42px);

    line-height: 1.1;

    letter-spacing: -1.5px;

    font-weight: 900;
}

.section-heading h2 span {

    color: var(--red);
}

.section-heading p {

    margin-top: 12px;

    color: var(--gray-500);

    font-size: 13px;
}


/* ============================================================
   28. LIVE STATISTICS
   ============================================================ */

.live-dashboard-section {

    background: var(--gray-50);
}

.live-stat-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 16px;
}

.live-stat-card {

    position: relative;

    padding: 21px;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 16px;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);

    overflow: hidden;
}

.live-stat-card::after {

    content: "";

    position: absolute;

    width: 90px;
    height: 90px;

    border-radius: 50%;

    background: rgba(30, 58, 138, .05);

    right: -35px;
    bottom: -35px;
}

.live-stat-card:hover {

    transform: translateY(-5px);

    border-color: var(--red-border);

    box-shadow: var(--shadow);
}

.live-stat-top {

    display: flex;

    align-items: center;

    justify-content: space-between;
}

.live-stat-icon {

    width: 35px;
    height: 35px;

    display: grid;

    place-items: center;

    border-radius: 9px;

    color: var(--red);

    background: var(--red-light);

    font-weight: 900;
}

.live-stat-live {

    padding: 4px 7px;

    border-radius: 999px;

    color: var(--green);

    background: var(--green-light);

    font-size: 8px;

    font-weight: 900;
}

.live-stat-value {

    margin-top: 20px;

    color: var(--gray-900);

    font-size: 34px;

    line-height: 1;

    font-weight: 950;
}

.live-stat-label {

    margin-top: 7px;

    color: var(--gray-500);

    font-size: 11px;

    font-weight: 700;
}

.critical-card .live-stat-icon {

    color: var(--red);

    background: var(--red-light);
}


/* ============================================================
   29. ANALYTICS
   ============================================================ */

.analytics-section {

    background: white;
}

.analytics-grid {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 18px;
}

.analytics-card {

    min-width: 0;

    padding: 22px;

    border:
        1px solid var(--gray-200);

    border-radius: 17px;

    background: white;

    box-shadow: var(--shadow-sm);
}

.analytics-wide {
    grid-column: span 1;
}

.analytics-card-header {

    display: flex;

    align-items: flex-start;

    justify-content: space-between;

    gap: 15px;

    margin-bottom: 20px;
}

.analytics-card-header h3 {

    color: var(--gray-900);

    font-size: 14px;

    font-weight: 900;
}

.analytics-card-header p {

    margin-top: 3px;

    color: var(--gray-500);

    font-size: 10px;
}

.chart-badge {

    padding: 5px 8px;

    border-radius: 999px;

    color: var(--red);

    background: var(--red-soft);

    font-size: 8px;

    font-weight: 900;
}

.chart-container {

    width: 100%;

    height: 270px;

    position: relative;
}

.chart-small {
    height: 240px;
}


/* ============================================================
   30. PRIORITY
   ============================================================ */

.priority-section {

    background:
        linear-gradient(
            180deg,
            #f8fafc,
            #ffffff
        );
}

.priority-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;
}

.priority-card {

    display: flex;

    align-items: center;

    gap: 13px;

    padding: 18px;

    border-radius: 15px;

    border:
        1px solid var(--gray-200);

    background: white;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);
}

.priority-card:hover {

    transform: translateY(-4px);

    box-shadow: var(--shadow);
}

.priority-card-icon {

    width: 43px;
    height: 43px;

    display: grid;

    place-items: center;

    border-radius: 11px;

    font-weight: 900;
}

.priority-card strong {

    display: block;

    color: var(--gray-900);

    font-size: 22px;

    line-height: 1;
}

.priority-card span {

    display: block;

    margin-top: 4px;

    color: var(--gray-500);

    font-size: 10px;

    font-weight: 700;
}

.priority-critical .priority-card-icon {

    background: var(--red-light);

    color: var(--red);
}

.priority-high .priority-card-icon {

    background: var(--orange-light);

    color: var(--orange);
}

.priority-medium .priority-card-icon {

    background: var(--yellow-light);

    color: #a16207;
}

.priority-low .priority-card-icon {

    background: var(--green-light);

    color: var(--green);
}


/* ============================================================
   31. INCIDENT LIST
   ============================================================ */

.recent-incidents-section {

    background: var(--gray-50);
}

.incident-table-wrapper {

    border:
        1px solid var(--gray-200);

    border-radius: 17px;

    background: white;

    overflow: hidden;

    box-shadow: var(--shadow-sm);
}

.incident-list {

    width: 100%;
}

.incident-row {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding: 18px 20px;

    border-bottom:
        1px solid var(--gray-200);

    transition: var(--transition);
}

.incident-row:last-child {
    border-bottom: 0;
}

.incident-row:hover {

    background: #f8fafc;
}

.incident-main {

    display: flex;

    align-items: flex-start;

    gap: 14px;

    min-width: 0;
}

.incident-priority {

    flex-shrink: 0;

    padding: 5px 7px;

    border-radius: 6px;

    font-size: 8px;

    font-weight: 900;
}

.priority-critical {

    background: var(--red-light);

    color: var(--red-dark);
}

.priority-high {

    background: var(--orange-light);

    color: #c2410c;
}

.priority-medium {

    background: var(--yellow-light);

    color: #854d0e;
}

.priority-low {

    background: var(--green-light);

    color: #166534;
}

.incident-information {

    min-width: 0;
}

.incident-information h3 {

    color: var(--gray-900);

    font-size: 13px;

    font-weight: 800;

    overflow: hidden;

    text-overflow: ellipsis;

    white-space: nowrap;
}

.incident-meta {

    display: flex;

    flex-wrap: wrap;

    gap: 10px;

    margin-top: 5px;

    color: var(--gray-500);

    font-size: 9px;
}

.incident-status {

    flex-shrink: 0;

    text-align: right;
}

.status-badge {

    display: inline-flex;

    padding: 5px 8px;

    border-radius: 999px;

    font-size: 8px;

    font-weight: 800;
}

.status-new,
.status-reported,
.status-pending {

    color: #92400e;

    background: #fef3c7;
}

.status-assigned,
.status-responding,
.status-on_scene,
.status-in_progress {

    color: #1d4ed8;

    background: var(--blue-light);
}

.status-resolved,
.status-completed,
.status-closed {

    color: #166534;

    background: var(--green-light);
}

.status-cancelled {

    color: #172554;

    background: var(--red-light);
}

.incident-status small {

    display: block;

    margin-top: 5px;

    color: var(--gray-400);

    font-size: 8px;
}


/* ============================================================
   32. EMPTY STATES
   ============================================================ */

.empty-monitor-state {

    padding: 65px 25px;

    text-align: center;
}

.empty-icon {

    width: 55px;
    height: 55px;

    display: grid;

    place-items: center;

    margin: auto;

    border-radius: 50%;

    color: var(--green);

    background: var(--green-light);

    font-weight: 900;

    font-size: 20px;
}

.empty-monitor-state h3 {

    margin-top: 15px;

    color: var(--gray-800);

    font-size: 15px;
}

.empty-monitor-state p {

    margin-top: 5px;

    color: var(--gray-500);

    font-size: 11px;
}


/* ============================================================
   33. SOCIAL MONITOR
   ============================================================ */

.social-monitor-section {

    background: white;
}

.social-summary-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 14px;

    margin-bottom: 20px;
}

.social-summary-card {

    padding: 18px;

    background: var(--gray-50);

    border:
        1px solid var(--gray-200);

    border-radius: 14px;
}

.social-summary-label {

    display: block;

    color: var(--gray-500);

    font-size: 9px;

    font-weight: 800;
}

.social-summary-card strong {

    display: block;

    margin-top: 8px;

    color: var(--gray-900);

    font-size: 27px;

    line-height: 1;

    font-weight: 950;
}

.social-report-list {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 15px;
}

.social-report-card {

    padding: 18px;

    border:
        1px solid var(--gray-200);

    border-radius: 15px;

    background: white;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);
}

.social-report-card:hover {

    transform: translateY(-3px);

    border-color: var(--red-border);

    box-shadow: var(--shadow);
}

.social-report-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 10px;
}

.social-report-header strong {

    color: var(--gray-800);

    font-size: 12px;
}

.social-report-header small {

    display: block;

    margin-top: 2px;

    color: var(--gray-400);

    font-size: 9px;
}

.detected-badge,
.normal-badge {

    padding: 5px 8px;

    border-radius: 999px;

    font-size: 8px;

    font-weight: 900;
}

.detected-badge {

    color: var(--red);

    background: var(--red-light);
}

.normal-badge {

    color: var(--gray-600);

    background: var(--gray-100);
}

.social-report-message {

    margin-top: 15px;

    color: var(--gray-600);

    font-size: 11px;

    line-height: 1.7;
}

.social-report-footer {

    display: flex;

    flex-wrap: wrap;

    gap: 10px;

    margin-top: 15px;

    padding-top: 12px;

    border-top:
        1px solid var(--gray-200);

    color: var(--gray-400);

    font-size: 9px;
}


/* ============================================================
   34. SYSTEM STATUS
   ============================================================ */

.system-status-section {

    background: var(--gray-50);
}

.system-status-card {

    padding: 25px;

    border:
        1px solid var(--gray-200);

    border-radius: 18px;

    background: white;

    box-shadow: var(--shadow-sm);
}

.system-status-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding-bottom: 20px;

    border-bottom:
        1px solid var(--gray-200);
}

.system-status-header h2 {

    margin-top: 7px;

    color: var(--gray-900);

    font-size: 25px;

    font-weight: 900;
}

.system-status-header h2 span {

    color: var(--red);
}

.system-online {

    display: flex;

    align-items: center;

    gap: 7px;

    color: var(--green);

    font-size: 9px;

    font-weight: 900;
}

.system-online span {

    width: 8px;
    height: 8px;

    border-radius: 50%;

    background: var(--green);

    box-shadow:
        0 0 0 5px rgba(22, 163, 74, .10);
}

.system-services {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 10px;

    margin-top: 20px;
}

.system-service {

    display: flex;

    align-items: center;

    gap: 11px;

    padding: 13px;

    background: var(--gray-50);

    border-radius: 11px;
}

.service-icon {

    width: 35px;
    height: 35px;

    display: grid;

    place-items: center;

    border-radius: 9px;

    color: var(--red);

    background: var(--red-light);

    font-weight: 900;
}

.system-service strong {

    display: block;

    color: var(--gray-800);

    font-size: 10px;
}

.system-service span {

    display: block;

    margin-top: 2px;

    color: var(--gray-500);

    font-size: 8px;
}

.system-service b {

    margin-left: auto;

    color: var(--green);

    font-size: 8px;
}


/* ============================================================
   35. FEATURES
   ============================================================ */

.features-section {

    background: white;
}

.features-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 18px;
}

.feature-card {

    padding: 25px;

    border:
        1px solid var(--gray-200);

    border-radius: 17px;

    background: white;

    box-shadow: var(--shadow-sm);

    transition: var(--transition);
}

.feature-card:hover {

    transform: translateY(-6px);

    border-color: var(--red-border);

    box-shadow: var(--shadow);
}

.feature-icon {

    width: 48px;
    height: 48px;

    display: grid;

    place-items: center;

    border-radius: 13px;

    background: var(--red-light);

    color: var(--red);

    font-size: 20px;

    margin-bottom: 17px;
}

.feature-card h3 {

    color: var(--gray-900);

    font-size: 15px;

    font-weight: 900;
}

.feature-card p {

    margin-top: 8px;

    color: var(--gray-500);

    font-size: 11px;

    line-height: 1.7;
}


/* ============================================================
   36. TABLES
   ============================================================ */

.table-wrapper {

    width: 100%;

    overflow-x: auto;

    background: white;

    border:
        1px solid var(--gray-200);

    border-radius: 15px;

    box-shadow: var(--shadow-sm);
}

table {

    width: 100%;

    border-collapse: collapse;

    min-width: 700px;
}

thead {

    background: var(--gray-50);
}

th {

    padding: 13px 15px;

    color: var(--gray-600);

    font-size: 10px;

    font-weight: 900;

    text-align: left;

    white-space: nowrap;

    border-bottom:
        1px solid var(--gray-200);
}

td {

    padding: 14px 15px;

    color: var(--gray-700);

    font-size: 11px;

    border-bottom:
        1px solid var(--gray-100);
}

tbody tr {

    transition: var(--transition);
}

tbody tr:hover {

    background: #f8fafc;
}


/* ============================================================
   37. FORM CONTROLS
   ============================================================ */

.form-control,
.form-group input,
.form-group textarea,
.form-group select {

    max-width: 100%;
}

input:not([type="checkbox"]):not([type="radio"]),
textarea,
select {

    outline: none;
}

textarea {

    resize: vertical;

    min-height: 100px;
}


/* ============================================================
   38. SCROLLBAR
   ============================================================ */

::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f8fafc;
}

::-webkit-scrollbar-thumb {

    background: #d1d5db;

    border-radius: 999px;
}

::-webkit-scrollbar-thumb:hover {

    background: var(--red);
}


/* ============================================================
   39. SELECTION
   ============================================================ */

::selection {

    color: white;

    background: var(--red);
}


/* ============================================================
   40. FOCUS ACCESSIBILITY
   ============================================================ */

button:focus-visible,
a:focus-visible,
input:focus-visible,
textarea:focus-visible,
select:focus-visible {

    outline:
        3px solid rgba(220, 38, 38, .25);

    outline-offset: 2px;
}


/* ============================================================
   41. RESPONSIVE - LARGE TABLETS
   ============================================================ */

@media (max-width: 1100px) {

    .main-navigation {
        gap: 0;
    }

    .nav-link {
        padding: 9px 9px;
        font-size: 12px;
    }

    .user-details {
        display: none;
    }

    .hero-container {

        grid-template-columns:
            1fr
            1fr;

        gap: 40px;
    }

    .live-stat-grid,
    .priority-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .features-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .social-summary-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }
}


/* ============================================================
   42. RESPONSIVE - TABLET
   ============================================================ */

@media (max-width: 900px) {

    :root {
        --header-height: 70px;
    }

    .header-container {

        width:
            calc(100% - 30px);
    }

    .mobile-menu-toggle {

        display: flex;

        margin-left: auto;

        order: 3;
    }

    .header-user {

        margin-left: 0;

        order: 2;
    }

    .main-navigation {

        position: absolute;

        top: calc(100% + 1px);

        left: 0;
        right: 0;

        width: 100%;

        padding: 12px;

        display: none;

        flex-direction: column;

        align-items: stretch;

        background: white;

        border-bottom:
            1px solid var(--gray-200);

        box-shadow:
            0 15px 30px rgba(15, 23, 42, .08);
    }

    .main-navigation.open {

        display: flex;
    }

    .main-navigation .nav-link {

        width: 100%;

        padding: 12px 13px;
    }

    .main-navigation .nav-link:hover {

        transform: none;
    }

    .public-navigation {

        display: none;
    }

    .header-container > .public-navigation {

        margin-left: auto;
    }

    .hero-container {

        grid-template-columns: 1fr;

    }

    .hero-content {

        text-align: center;
    }

    .hero-badge {

        margin: auto;
    }

    .hero-description {

        margin-left: auto;
        margin-right: auto;
    }

    .hero-actions {

        justify-content: center;
    }

    .monitor-card {

        max-width: 650px;

        margin: auto;

        transform: none;
    }

    .login-wrapper {

        grid-template-columns: 1fr;

        max-width: 650px;

        gap: 40px;
    }

    .login-intro {

        text-align: center;
    }

    .login-brand {

        justify-content: center;
    }

    .login-system-status {

        margin-left: auto;
        margin-right: auto;
    }

    .login-intro-content p {

        margin-left: auto;
        margin-right: auto;
    }

    .analytics-grid {

        grid-template-columns: 1fr;
    }

    .analytics-wide {

        grid-column: auto;
    }

    .system-services {

        grid-template-columns: 1fr;
    }
}


/* ============================================================
   43. RESPONSIVE - MOBILE
   ============================================================ */

@media (max-width: 600px) {

    .container {

        width:
            calc(100% - 28px);
    }

    .header-container {

        width:
            calc(100% - 24px);

        min-height: 65px;
    }

    .logo-mark {

        width: 40px;
        height: 40px;

        border-radius: 11px;

        font-size: 19px;
    }

    .logo-text strong {

        font-size: 16px;
    }

    .logo-text small {

        display: none;
    }

    .header-notification {

        width: 39px;
        height: 39px;
    }

    .user-menu-toggle {

        padding: 2px;
    }

    .user-avatar {

        width: 37px;
        height: 37px;
    }

    .user-menu-arrow {

        display: none;
    }

    .user-dropdown {

        position: fixed;

        top: 70px;

        right: 12px;

        width:
            calc(100vw - 24px);
    }

    .hero-section {

        padding:
            65px 0
            60px;
    }

    .hero-content h1 {

        font-size: 40px;

        letter-spacing: -2px;
    }

    .hero-description {

        font-size: 13px;
    }

    .hero-actions {

        flex-direction: column;

        width: 100%;
    }

    .hero-actions .btn {

        width: 100%;
    }

    .monitor-body {

        grid-template-columns: 1fr;
    }

    .monitor-card {

        border-radius: 17px;
    }

    .live-dashboard-section,
    .analytics-section,
    .priority-section,
    .recent-incidents-section,
    .social-monitor-section,
    .features-section,
    .system-status-section {

        padding: 60px 0;
    }

    .section-heading h2 {

        font-size: 30px;
    }

    .live-stat-grid {

        grid-template-columns: 1fr 1fr;

        gap: 10px;
    }

    .live-stat-card {

        padding: 15px;
    }

    .live-stat-value {

        font-size: 27px;
    }

    .priority-grid {

        grid-template-columns: 1fr 1fr;

        gap: 10px;
    }

    .priority-card {

        padding: 14px;

        gap: 9px;
    }

    .priority-card-icon {

        width: 36px;
        height: 36px;
    }

    .priority-card strong {

        font-size: 18px;
    }

    .social-summary-grid {

        grid-template-columns: 1fr 1fr;

        gap: 10px;
    }

    .social-report-list {

        grid-template-columns: 1fr;
    }

    .features-grid {

        grid-template-columns: 1fr;
    }

    .incident-row {

        align-items: flex-start;

        flex-direction: column;

        gap: 12px;
    }

    .incident-status {

        text-align: left;

        width: 100%;
    }

    .incident-information h3 {

        white-space: normal;
    }

    .system-status-card {

        padding: 18px;
    }

    .system-status-header {

        align-items: flex-start;

        flex-direction: column;
    }

    .login-card {

        padding: 23px 18px;

        border-radius: 18px;
    }

    .login-intro-content h1 {

        font-size: 36px;

        letter-spacing: -1.5px;
    }

    .login-intro-content p {

        font-size: 12px;
    }

    .login-role-info {

        grid-template-columns: 1fr;
    }

    .smert-auth-page {

        padding:
            45px 0;
    }

    .notification-panel {

        width: 100%;
    }
}


/* ============================================================
   44. VERY SMALL MOBILE
   ============================================================ */

@media (max-width: 380px) {

    .container {

        width:
            calc(100% - 20px);
    }

    .logo-text {

        display: none;
    }

    .live-stat-grid,
    .priority-grid,
    .social-summary-grid {

        grid-template-columns: 1fr;
    }

    .hero-content h1 {

        font-size: 34px;
    }

    .login-card-header h2 {

        font-size: 20px;
    }
}


/* ============================================================
   45. REDUCED MOTION
   ============================================================ */

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {

        scroll-behavior: auto !important;

        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;

        transition-duration: .01ms !important;
    }
}
</style>
</head>


<body class="smert-body">

<!-- =====================================================
     PAGE WRAPPER
     ===================================================== -->
<div class="smert-app">


<?php if ($isLoggedIn): ?>

    <!-- =================================================
         AUTHENTICATED NAVIGATION
         ================================================= -->
    <header class="site-header">

        <div class="header-container">

            <!-- ==========================================
                 LOGO
                 ========================================== -->
            <a
                href="<?= $rootPath; ?>index.php"
                class="site-logo"
                aria-label="SMERT Home"
            >

                <span class="logo-mark">
                    S
                </span>

                <span class="logo-text">

                    <strong>
                        SMERT
                    </strong>

                    <small>
                        Emergency Response Tracker
                    </small>

                </span>

            </a>


            <!-- ==========================================
                 MOBILE MENU BUTTON
                 ========================================== -->
            <button
                type="button"
                class="mobile-menu-toggle"
                id="mobileMenuToggle"
                aria-label="Open navigation menu"
                aria-expanded="false"
            >

                <span></span>
                <span></span>
                <span></span>

            </button>


            <!-- ==========================================
                 MAIN NAVIGATION
                 ========================================== -->
            <nav
                class="main-navigation"
                id="mainNavigation"
                aria-label="Main navigation"
            >

                <?php if ($userRole === 'admin'): ?>

                    <!-- ================================
                         ADMIN NAVIGATION
                         ================================ -->

                    <a
                        href="<?= $rootPath; ?>admin/dashboard.php"
                        class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⌂</span>
                        <span>Dashboard</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/incidents.php"
                        class="nav-link <?= $currentPage === 'incidents.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">!</span>
                        <span>Incidents</span>

                        <span
                            class="notification-badge"
                            id="incidentNotificationBadge"
                            hidden
                        >
                            0
                        </span>

                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/users.php"
                        class="nav-link <?= $currentPage === 'users.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">♙</span>
                        <span>Responders</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/reports.php"
                        class="nav-link <?= $currentPage === 'reports.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">▤</span>
                        <span>Reports</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>admin/settings.php"
                        class="nav-link <?= $currentPage === 'settings.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⚙</span>
                        <span>Settings</span>
                    </a>


                <?php elseif ($userRole === 'responder'): ?>

                    <!-- ================================
                         RESPONDER NAVIGATION
                         ================================ -->

                    <a
                        href="<?= $rootPath; ?>responder/dashboard.php"
                        class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">⌂</span>
                        <span>Dashboard</span>
                    </a>


                    <a
                        href="<?= $rootPath; ?>responder/incidents.php"
                        class="nav-link <?= $currentPage === 'incidents.php' ? 'active' : ''; ?>"
                    >
                        <span class="nav-icon">!</span>
                        <span>My Incidents</span>

                        <span
                            class="notification-badge"
                            id="incidentNotificationBadge"
                            hidden
                        >
                            0
                        </span>

                    </a>

                <?php endif; ?>

            </nav>


            <!-- ==========================================
                 USER AREA
                 ========================================== -->
            <div class="header-user">

                <!-- Notification -->
                <button
                    type="button"
                    class="header-notification"
                    id="notificationButton"
                    aria-label="Notifications"
                    aria-expanded="false"
                >

                    <span class="notification-icon">
                        🔔
                    </span>

                    <span
                        class="notification-count"
                        id="notificationCount"
                        hidden
                    >
                        0
                    </span>

                </button>


                <!-- User dropdown -->
                <div class="user-menu">

                    <button
                        type="button"
                        class="user-menu-toggle"
                        id="userMenuToggle"
                        aria-expanded="false"
                    >

                        <span class="user-avatar">
                            <?= strtoupper(substr($username, 0, 1)); ?>
                        </span>

                        <span class="user-details">

                            <strong>
                                <?= $safeUsername; ?>
                            </strong>

                            <small>
                                <?= $safeRole; ?>
                            </small>

                        </span>

                        <span class="user-menu-arrow">
                            ▾
                        </span>

                    </button>


                    <!-- User dropdown content -->
                    <div
                        class="user-dropdown"
                        id="userDropdown"
                        hidden
                    >

                        <div class="user-dropdown-header">

                            <span class="user-avatar user-avatar-large">
                                <?= strtoupper(substr($username, 0, 1)); ?>
                            </span>

                            <div>

                                <strong>
                                    <?= $safeUsername; ?>
                                </strong>

                                <small>
                                    <?= $safeRole; ?>
                                </small>

                            </div>

                        </div>


                        <div class="user-dropdown-divider"></div>


                        <?php if ($userRole === 'admin'): ?>

                            <a
                                href="<?= $rootPath; ?>admin/settings.php"
                                class="dropdown-link"
                            >
                                <span>⚙</span>
                                Account / Settings
                            </a>

                        <?php endif; ?>


                        <a
                            href="<?= $rootPath; ?>logout.php"
                            class="dropdown-link dropdown-logout"
                        >
                            <span>↪</span>
                            Logout
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </header>


    <!-- =================================================
         NOTIFICATION PANEL
         ================================================= -->
    <aside
        class="notification-panel"
        id="notificationPanel"
        aria-hidden="true"
    >

        <div class="notification-panel-header">

            <div>

                <span class="notification-panel-label">
                    SMERT
                </span>

                <h2>
                    Notifications
                </h2>

            </div>

            <button
                type="button"
                class="notification-panel-close"
                id="notificationPanelClose"
                aria-label="Close notifications"
            >
                ×
            </button>

        </div>


        <div
            class="notification-list"
            id="notificationList"
        >

            <div class="notification-empty">

                <span class="notification-empty-icon">
                    🔔
                </span>

                <p>
                    No new notifications.
                </p>

            </div>

        </div>


        <div class="notification-panel-footer">

            <button
                type="button"
                class="mark-notifications-read"
                id="markNotificationsRead"
            >
                Mark all as read
            </button>

        </div>

    </aside>


    <!-- =================================================
         NOTIFICATION OVERLAY
         ================================================= -->
    <div
        class="notification-overlay"
        id="notificationOverlay"
        hidden
    ></div>


<?php else: ?>

    <!-- =================================================
         PUBLIC HEADER
         Used by index.php / login.php
         ================================================= -->
    <header class="site-header public-header">

        <div class="header-container">

            <!-- Logo -->
            <a
                href="<?= $rootPath; ?>index.php"
                class="site-logo"
                aria-label="SMERT Home"
            >

                <span class="logo-mark">
                    S
                </span>

                <span class="logo-text">

                    <strong>
                        SMERT
                    </strong>

                    <small>
                        Emergency Response Tracker
                    </small>

                </span>

            </a>


            <!-- Public navigation -->
            <nav
                class="public-navigation"
                aria-label="Public navigation"
            >

                <a
                    href="<?= $rootPath; ?>index.php#features"
                    class="nav-link"
                >
                    Features
                </a>

                <a
                    href="<?= $rootPath; ?>index.php#how-it-works"
                    class="nav-link"
                >
                    How It Works
                </a>

                <a
                    href="<?= $rootPath; ?>login.php"
                    class="btn btn-primary header-login-button"
                >
                    Login
                </a>

            </nav>

        </div>

    </header>

<?php endif; ?>


<!-- =====================================================
     MAIN CONTENT STARTS AFTER THIS FILE
     
     Example:
     
     require_once __DIR__ . '/includes/header.php';

     <main>
         Your page content
     </main>

     require_once __DIR__ . '/includes/footer.php';
     ===================================================== -->