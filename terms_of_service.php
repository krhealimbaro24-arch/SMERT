<?php
declare(strict_types=1);
/**
 * SMERT Terms of Service
 * Customize this draft to match the operating agency, actual services, and approved policies.
 */
$siteName = 'CANTILAN SMERT';
$siteUrl = 'https://smert.site';
$contactEmail = 'capstonecapstone02@gmail.com'; // Replace with official administrator contact if needed.
$effectiveDate = 'October 10, 2026';
$pageTitle = 'Terms of Service';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Terms of Service for CANTILAN SMERT, the Social Media Emergency Response Tracker.">
<title><?= e($pageTitle) ?> | <?= e($siteName) ?></title>
<link rel="icon" type="image/png" href="/assets/images/smert-icon.png">
<style>
:root{--navy:#071a3b;--navy2:#102c59;--red:#ef233c;--ink:#182235;--muted:#617086;--line:#dce3ec;--bg:#f3f6fb}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.75 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif}
header{background:linear-gradient(120deg,var(--navy),var(--navy2));color:white;padding:22px 18px;border-bottom:4px solid var(--red)}
.nav{max-width:1000px;margin:auto;display:flex;align-items:center;gap:14px}.nav img{width:52px;height:52px;object-fit:cover;border-radius:12px}.brand{font-weight:800;letter-spacing:.4px}.brand small{display:block;font-size:12px;font-weight:500;opacity:.8}
nav{margin-left:auto;display:flex;gap:16px;flex-wrap:wrap}nav a{color:white;text-decoration:none;font-size:14px}nav a:hover{text-decoration:underline}
main{max-width:1000px;margin:34px auto;padding:0 18px 45px}.paper{background:white;border:1px solid var(--line);border-radius:18px;padding:clamp(22px,4vw,46px);box-shadow:0 12px 34px #0b1d3710}
h1{line-height:1.2;color:var(--navy);font-size:clamp(30px,4vw,42px);margin:0 0 8px}h2{color:var(--navy);font-size:21px;margin-top:30px}p,li{color:#334155}.date{color:var(--muted);font-size:14px}.notice{border-left:4px solid var(--red);padding:12px 16px;background:#fff5f5;border-radius:0 10px 10px 0}a{color:#174ea6}footer{text-align:center;color:var(--muted);padding:20px;font-size:13px}
@media(max-width:600px){.nav{align-items:flex-start;flex-wrap:wrap}nav{margin-left:0;width:100%}.paper{padding:22px 18px}}
</style>
</head>
<body>
<header><div class="nav">
<img src="/assets/images/smert-icon.png" alt="SMERT emergency response icon">
<div class="brand"><?= e($siteName) ?><small>Social Media Emergency Response Tracker</small></div>
<nav><a href="/">Home</a><a href="/privacy_policy.php">Privacy Policy</a><a href="/terms_of_service.php">Terms of Service</a></nav>
</div></header>
<main><article class="paper">
<h1>Terms of Service</h1>
<p class="date">Effective date: <?= e($effectiveDate) ?></p>
<p>These Terms of Service (“Terms”) apply to your access to and use of <?= e($siteName) ?> (“SMERT”) at <a href="<?= e($siteUrl) ?>"><?= e($siteUrl) ?></a>. SMERT is intended to support authorized emergency-monitoring and incident-coordination activities, including the review of potentially relevant public social media content.</p>
<div class="notice"><strong>Emergency warning:</strong> SMERT is an information-support tool. It is not an emergency hotline, a guaranteed dispatch service, or a substitute for contacting local emergency responders directly.</div>

<h2>1. Acceptance and Eligibility</h2>
<p>By accessing or using SMERT, you agree to these Terms and the <a href="/privacy_policy.php">Privacy Policy</a>. If you use SMERT on behalf of an agency or organization, you confirm that you are authorized to do so. If you do not agree, do not use the system.</p>

<h2>2. Purpose and Limitations</h2>
<p>SMERT may help authorized personnel review possible incidents, classify reports, view location clues, assign responders, track status, and coordinate follow-up. Detection can rely on keywords, rules, third-party APIs, or automated analysis. Results can be incomplete, delayed, duplicated, incorrectly classified, or based on inaccurate information. A report shown in SMERT is not, by itself, proof that an emergency has occurred.</p>

<h2>3. No Emergency-Service Guarantee</h2>
<p>SMERT does not guarantee uninterrupted availability, real-time delivery, complete coverage of social media posts, successful SMS delivery, accurate geolocation, or that any particular report will be seen or acted upon. If there is immediate danger, contact the appropriate local emergency service or local government emergency office directly. Do not rely solely on SMERT to request urgent assistance.</p>

<h2>4. Accounts and Authorized Access</h2>
<p>Accounts may be provided to approved users and may have different permissions. You must keep credentials confidential, use strong passwords, log out of shared devices, and promptly report suspected account compromise. You may not share accounts, bypass access controls, impersonate another person, or access incident information without authorization. Administrators may suspend or remove access for security, operational, or policy reasons.</p>

<h2>5. Acceptable Use</h2>
<p>You agree not to:</p>
<ul>
<li>Use SMERT for unlawful surveillance, harassment, discrimination, retaliation, or any purpose unrelated to authorized emergency monitoring.</li>
<li>Submit knowingly false incident reports or intentionally manipulate classifications or incident records.</li>
<li>Attempt unauthorized access, interfere with system availability, introduce malware, scrape protected data, or probe security controls without written authorization.</li>
<li>Expose personal information, credentials, access tokens, or confidential incident details to unauthorized people.</li>
<li>Use information obtained through SMERT as the sole basis for punitive or other consequential decisions without appropriate human verification and lawful authority.</li>
<li>Use Facebook/Meta or other connected services in a way that violates their terms, permissions, or applicable law.</li>
</ul>

<h2>6. Social Media Content and Third-Party Services</h2>
<p>SMERT may process public or otherwise authorized social media information through Meta/Facebook APIs, webhooks, or other integrations. Availability and use are subject to the relevant provider’s permissions, technical limits, and policies. SMERT does not own user-generated social media content and does not guarantee its accuracy or continued availability. Third-party services may change or discontinue features without notice.</p>
<p>Facebook and Meta are trademarks of their respective owners. Unless expressly stated otherwise, SMERT is not sponsored, endorsed, administered by, or officially associated with Meta Platforms, Inc.</p>

<h2>7. Incident Data and Confidentiality</h2>
<p>Users must handle incident reports, location information, account details, and operational notes with care. Access and disclosure should be limited to authorized personnel with a legitimate need. Follow your agency’s incident-handling, record-retention, confidentiality, and data-protection procedures. The <a href="/privacy_policy.php">Privacy Policy</a> describes the intended handling of personal information.</p>

<h2>8. Intellectual Property</h2>
<p>Subject to third-party rights, the SMERT website design, software, branding, and original materials are owned by or used with permission by the system operator. These Terms do not transfer ownership to you. Social media posts, logos, maps, and other third-party materials remain subject to their respective owners’ rights.</p>

<h2>9. Availability, Maintenance, and Changes</h2>
<p>SMERT may be updated, suspended, or made unavailable for maintenance, security, operational, or legal reasons. Features and integrations may change. We will update these Terms when material changes are made and revise the effective date above.</p>

<h2>10. Disclaimer</h2>
<p>To the extent permitted by applicable law, SMERT is provided on an “as available” basis without a guarantee that the system will be uninterrupted, error-free, complete, or suitable for every operational situation. Nothing in these Terms excludes a responsibility or right that cannot lawfully be excluded under Philippine law.</p>

<h2>11. Limitation of Liability</h2>
<p>To the extent permitted by applicable law, the system operator is not responsible for losses arising from outages, third-party service changes, delayed or missed alerts, inaccurate source content, or decisions made without proper verification. This section does not limit liability where such limitation is prohibited by law, nor does it replace any applicable government, contractual, or statutory rules.</p>

<h2>12. Privacy and Applicable Law</h2>
<p>Your use of SMERT is also governed by the <a href="/privacy_policy.php">Privacy Policy</a>. These Terms are intended to be interpreted consistently with applicable laws of the Republic of the Philippines. Any dispute should be referred to the responsible system operator for resolution, subject to applicable law and the jurisdiction of competent authorities.</p>

<h2>13. Contact</h2>
<p>For questions about these Terms, contact the SMERT system administrator at <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>. Replace this with the official contact details of the organization operating SMERT before publishing.</p>
</article></main>
<footer>&copy; <?= date('Y') ?> <?= e($siteName) ?>. For emergencies, contact the appropriate local emergency services directly.</footer>
</body></html>
