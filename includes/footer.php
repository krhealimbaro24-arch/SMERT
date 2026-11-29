<?php
declare(strict_types=1);
?>
<footer class="smert-footer">
  <div class="footer-top">
    <div class="footer-brand">
      <a href="../index.php" class="footer-logo"><span class="footer-logo-icon">🚨</span><span>SMERT</span></a>
      <p>Social Media Emergency Response Tracker</p>
      <p class="footer-description">A centralized platform for monitoring social media emergency reports and coordinating response operations.</p>
    </div>
    <div class="footer-column">
      <h3>Quick Links</h3>
      <a href="../index.php">Home</a>
      <a href="../index.php#features">Features</a>
      <a href="../index.php#how-it-works">How It Works</a>
      <a href="../login.php">Login</a>
    </div>
    <div class="footer-column">
      <h3>Emergency Response</h3>
      <a href="incidents.php">My Incidents</a>
      <a href="incidents.php?view=available">Available Incidents</a>
      <a href="incidents.php">Incident Tracking</a>
      <a href="responder_groups.php">Response Groups</a>
    </div>
    <div class="footer-column">
      <h3>SMERT System</h3>
      <div class="footer-status"><span class="status-dot"></span><span>System Portal</span></div>
      <p class="footer-location">📍 Cantilan, Surigao del Sur</p>
      <p class="footer-emergency"><span>🚨</span> Emergency Response Tracker</p>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="copyright">© <?= date('Y') ?> <strong>SMERT</strong>. All rights reserved.</div>
    <div class="footer-bottom-links"><a href="../privacy.php">Privacy Policy</a><span>•</span><a href="../terms.php">Terms of Service</a></div>
    <div class="footer-tagline">Emergency Response Tracker</div>
  </div>
</footer>
<style>
.smert-footer{position:relative;margin-top:60px;background:#fff;border-top:4px solid #df303b;box-shadow:0 -8px 30px rgba(0,0,0,.08);overflow:hidden;color:#172b4d}
.smert-footer *{box-sizing:border-box}.footer-top{position:relative;z-index:1;max-width:1200px;margin:auto;padding:48px 28px 38px;display:grid;grid-template-columns:1.5fr 1fr 1.2fr 1.2fr;gap:36px}
.footer-logo{display:inline-flex;align-items:center;gap:10px;text-decoration:none;font-size:28px;font-weight:800;color:#155a96;letter-spacing:-.5px}
.footer-logo-icon{width:42px;height:42px;display:flex;align-items:center;justify-content:center;background:#155a96;color:#fff;border-radius:12px;font-size:21px}
.footer-brand>p:first-of-type{margin:13px 0 9px;font-size:14px;font-weight:700;color:#334155}.footer-description{max-width:330px;margin:0;font-size:13px;line-height:1.8;color:#71819b}
.footer-column{display:flex;flex-direction:column}.footer-column h3{margin:4px 0 20px;font-size:15px;font-weight:800;color:#172b4d}.footer-column h3:after{content:"";display:block;width:34px;height:3px;margin-top:8px;background:#df303b;border-radius:10px}
.footer-column>a{width:fit-content;margin-bottom:11px;text-decoration:none;font-size:13px;color:#71819b;transition:color .2s,transform .2s}.footer-column>a:hover{color:#155a96;transform:translateX(4px)}
.footer-status{display:inline-flex;align-items:center;gap:9px;width:fit-content;padding:8px 12px;margin-bottom:15px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:30px;font-size:12px;font-weight:700;color:#166534}
.status-dot{width:8px;height:8px;background:#16a34a;border-radius:50%;box-shadow:0 0 0 4px rgba(22,163,74,.12)}
.footer-location{margin:0 0 13px;font-size:13px;color:#71819b}.footer-emergency{display:flex;align-items:center;gap:8px;margin:0;font-size:12px;font-weight:700;color:#155a96}
.footer-bottom{position:relative;z-index:1;max-width:1200px;margin:auto;padding:18px 28px;border-top:1px solid #e5eaf1;display:flex;align-items:center;justify-content:space-between;gap:16px;font-size:12px;color:#71819b}
.copyright strong{color:#155a96}.footer-bottom-links{display:flex;align-items:center;gap:10px}.footer-bottom-links a{color:#71819b;text-decoration:none}.footer-bottom-links a:hover{color:#155a96}.footer-bottom-links span{color:#cbd5e1}.footer-tagline{font-weight:600;color:#94a3b8}
@media(max-width:900px){.footer-top{grid-template-columns:1fr 1fr;gap:32px;padding:38px 24px}.footer-brand{grid-column:span 2}.footer-bottom{flex-wrap:wrap;justify-content:center;text-align:center}}
@media(max-width:600px){.footer-top{grid-template-columns:1fr;gap:28px;padding:34px 20px}.footer-brand{grid-column:auto}.footer-bottom{flex-direction:column;gap:10px;padding:20px 16px}.footer-bottom-links{order:2}.footer-tagline{order:3}}
</style>
