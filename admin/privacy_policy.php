<?php
declare(strict_types=1);
/**
 * SMERT Privacy Policy
 * Review and customize the contact/DPO details, retention schedule, and actual data practices before publishing.
 */
$siteName = 'CANTILAN SMERT';
$siteUrl = 'https://smert.site';
$contactEmail = 'capstonecapstone02@gmail.com'; // Replace with the official system/privacy contact if different.
$effectiveDate = 'October 10, 2026';
$pageTitle = 'Privacy Policy';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Privacy Policy for CANTILAN SMERT, the Social Media Emergency Response Tracker.">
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
<h1>Privacy Policy</h1>
<p class="date">Effective date: <?= e($effectiveDate) ?></p>
<p>This Privacy Policy explains how <?= e($siteName) ?> (“SMERT,” “we,” “us,” or “our”) collects, uses, stores, and protects information when you visit or use <a href="<?= e($siteUrl) ?>"><?= e($siteUrl) ?></a>. SMERT is designed to help authorized personnel monitor and coordinate reports of possible emergencies, particularly reports relevant to Cantilan, Surigao del Sur, Philippines.</p>
<div class="notice"><strong>Important:</strong> This page is a publication-ready starting template, not a certification of legal compliance. Confirm that every statement matches the system’s actual behavior and have the responsible organization or privacy officer review it before publishing.</div>

<h2>1. Information We May Process</h2>
<ul>
<li><strong>Account and access data:</strong> information such as your name, username, email address, role, and authentication records if you are given a SMERT account.</li>
<li><strong>Emergency incident information:</strong> incident descriptions, categories, priority, status, timestamps, assigned responders, and location details submitted to or recorded by the system.</li>
<li><strong>Public social media information:</strong> content and associated public information that the system is permitted to access through approved Facebook/Meta APIs or webhooks, such as public post/comment text, public profile or Page name, post URL, time, and relevant location clues. Access depends on Meta permissions and platform rules.</li>
<li><strong>Technical and audit data:</strong> server logs, access times, error records, and actions taken by authorized users, where enabled for security and accountability.</li>
<li><strong>Communications:</strong> details you provide when contacting the system administrator or privacy contact.</li>
</ul>
<p>Do not submit passwords, government identification numbers, or sensitive personal information in an emergency description unless it is strictly necessary and the authorized agency has instructed you to do so.</p>

<h2>2. Why We Use Information</h2>
<p>Information may be used to detect and review possible emergency reports; categorize, prioritize, map, assign, and track incidents; notify authorized responders; maintain system security; prevent misuse; troubleshoot errors; prepare operational reports and statistics; and respond to lawful requests. Automated keyword or classification results are aids for human review and may be inaccurate.</p>

<h2>3. Legal Basis and Fair Processing</h2>
<p>Personal information should be processed only where an applicable lawful basis exists, for a declared and legitimate purpose, and in a manner that is transparent, proportionate, and consistent with applicable Philippine law, including Republic Act No. 10173 (the Data Privacy Act of 2012) and its implementing rules. The responsible organization must determine and document the appropriate legal basis for each processing activity.</p>

<h2>4. Public Social Media and Third-Party Services</h2>
<p>SMERT may use Meta/Facebook developer services to receive or retrieve content when the relevant app, Page, permissions, and platform features allow it. A post being publicly visible does not automatically mean every use of it is permitted. We aim to process only information relevant to emergency monitoring and to follow applicable platform terms and access restrictions.</p>
<p>Facebook/Meta and any SMS, hosting, mapping, or other third-party provider you actually use operate under their own privacy terms. SMERT does not control their independent processing. We do not claim affiliation with or endorsement by Meta.</p>

<h2>5. Sharing and Disclosure</h2>
<p>Access should be limited to authorized administrators, dispatchers, responders, and other personnel with a legitimate operational need. Information may also be disclosed to relevant emergency-response authorities when necessary for response, to service providers acting under appropriate safeguards, or where required or authorized by law. We do not intend to sell personal information.</p>

<h2>6. Retention</h2>
<p>Information should be retained only as long as necessary for emergency coordination, public accountability, security, legal obligations, and the establishment or defense of legal claims. The responsible organization should define and apply a written retention schedule, including secure deletion or anonymization when data is no longer required. Update this section with the actual retention periods before launch.</p>

<h2>7. Security</h2>
<p>We use reasonable administrative, technical, and organizational safeguards appropriate to the system, such as role-based access, password protection, secure configuration, and logging where implemented. No website or transmission method can be guaranteed completely secure. Do not publish API tokens, app secrets, access tokens, database credentials, or other secrets in public code or pages.</p>

<h2>8. Your Rights and Requests</h2>
<p>Subject to applicable law and any lawful exceptions, individuals may have rights to be informed, access their personal information, request correction, object to or restrict certain processing, request erasure or blocking where appropriate, and lodge a complaint with the National Privacy Commission. Requests can be sent to the contact below. We may need to verify identity and assess whether a request can lawfully be fulfilled without compromising an emergency investigation or another person’s rights.</p>

<h2>9. Children</h2>
<p>SMERT is an operational emergency-monitoring tool, not a service designed for children to create accounts. If you believe a child’s personal information has been submitted improperly, contact us so the responsible administrator can review it.</p>

<h2>10. External Links and Changes</h2>
<p>The website may link to third-party services. Their content and privacy practices are their responsibility. We may update this policy when the system or applicable requirements change. The effective date above will be revised when material changes are published.</p>

<h2>11. Contact</h2>
<p>For privacy questions or requests, contact the SMERT system administrator at <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>. Replace this address with the official organizational privacy contact or Data Protection Officer contact if one has been designated.</p>
<p>For the official Philippine legal reference, see the <a href="https://privacy.gov.ph/data-privacy-act-/" target="_blank" rel="noopener noreferrer">National Privacy Commission’s Data Privacy Act of 2012 page</a>.</p>
</article></main>
<footer>&copy; <?= date('Y') ?> <?= e($siteName) ?>. For emergency situations, contact the appropriate local emergency services directly.</footer>
</body></html>
