<?php
/**
 * Generate a printable PDF manual for the RandM Loans System using Dompdf.
 *
 * Run: php scripts/generate_manual_pdf.php
 */

require __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;

$html = <<<'HTML'
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>RandM Loans System - User Manual</title>
  <style>
    body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #111; line-height:1.4; }
    header { text-align:center; margin-bottom:20px; }
    h1 { font-size:22px; margin:0 0 6px 0; }
    h2 { font-size:16px; margin:14px 0 6px 0; }
    p { margin:6px 0; }
    .section { margin-bottom:12px; }
    code { background:#f3f4f6; padding:2px 4px; border-radius:3px; font-family: monospace; }
    pre { background:#f8fafc; padding:8px; border-radius:4px; overflow:auto; }
    ul { margin:6px 0 6px 18px; }
    .muted { color:#666; font-size:12px }
    footer { position: fixed; bottom: 0; font-size:10px; width:100%; text-align:center; }
    .two-col { display:flex; gap:24px }
    .col { flex:1 }
  </style>
</head>
<body>
<header>
  <h1>RandM Loans System — User & Deployment Manual</h1>
  <div class="muted">Generated for internal use</div>
</header>

<div class="section">
  <h2>Overview</h2>
  <p>This manual covers installation, configuration, running, building the native app, administration, and troubleshooting for the RandM Loans System.</p>
</div>

<div class="section">
  <h2>System Requirements</h2>
  <ul>
    <li>Windows 10/11 (for native packaging); PHP 8.2+</li>
    <li>Composer (for PHP dependencies)</li>
    <li>Node.js & npm (for frontend and native builds)</li>
    <li>Optional: Windows SDK / signtool for signed builds</li>
  </ul>
</div>

<div class="section">
  <h2>Quick Install (Development)</h2>
  <pre><code>git clone &lt;repo-url&gt; C:\Users\felic\RandMLoans
cd C:\Users\felic\RandMLoans
composer install --prefer-dist
npm install
npm run build
copy .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php scripts/ensure_admins.php
php artisan serve
# Visit http://127.0.0.1:8000
  </code></pre>
</div>

<div class="section">
  <h2>Environment & Configuration</h2>
  <p>Edit <code>.env</code> to configure the application, especially:</p>
  <ul>
    <li><code>APP_URL</code> — base URL</li>
    <li><code>DB_CONNECTION</code> — default is <code>sqlite</code></li>
    <li><code>ADMIN_DEFAULT_PASSWORD</code> — recommended to set a secure password for seeded admins</li>
  </ul>
</div>

<div class="section">
  <h2>Database Notes</h2>
  <p>The app uses two SQLite DB files by default:</p>
  <ul>
    <li><code>database/database.sqlite</code> — main app DB</li>
    <li><code>database/nativephp.sqlite</code> — native/desktop DB</li>
  </ul>
  <p>Helper scripts and migrations ensure admin users exist in both DBs.</p>
</div>

<div class="section">
  <h2>Admin Accounts</h2>
  <p>Seeded admin emails:</p>
  <ul>
    <li>felicia@admin.com</li>
    <li>michele@admin.com</li>
  </ul>
  <p>Default seeded password (unless <code>ADMIN_DEFAULT_PASSWORD</code> is set) is <code>password123</code>. Change it immediately in production.</p>
</div>

<div class="section">
  <h2>Running Native App (Dev)</h2>
  <pre><code>npm run native:dev
// or
php artisan native:run
  </code></pre>
</div>

<div class="section">
  <h2>Building Native Installer</h2>
  <pre><code>php artisan native:build
// follow prompts (select OS/arch)
// output installer found in: nativephp\electron\dist\</code></pre>
</div>

<div class="section">
  <h2>Troubleshooting</h2>
  <ul>
    <li><strong>Composer autoload missing:</strong> run <code>composer install</code>.</li>
    <li><strong>Permission denied during native build:</strong> close editors/Explorer, remove stale build dir, re-run <code>php artisan native:build</code>.</li>
    <li><strong>NPM audit:</strong> run <code>npm audit fix</code>.</li>
  </ul>
</div>

<div class="section">
  <h2>Logs</h2>
  <ul>
    <li>Laravel logs: <code>storage/logs/laravel.log</code></li>
    <li>Native build logs: console output during <code>php artisan native:build</code></li>
  </ul>
</div>

<footer>RandM Loans System — Internal Manual</footer>
</body>
</html>
HTML;

$dompdf = new Dompdf();
$dompdf->setPaper('A4', 'portrait');
$dompdf->loadHtml($html);
$dompdf->render();

$out = __DIR__ . '/../RandM_Loans_Manual.pdf';
file_put_contents($out, $dompdf->output());

echo "PDF generated: $out\n";
