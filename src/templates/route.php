<?php
/**
 * ---------------------------------------------------------------------------
 * All in One Accessibility - AJAX router
 * ---------------------------------------------------------------------------
 * The page calls this file with fetch():  POST route.php?action=<name>
 * Every response is JSON.
 *
 *   fetchWidgetSettings  Load settings ({"not_registered": true} for a new website; never registers)
 *   registerDomain       Register the free widget for a new website (once), with no_required_eu
 *   fetchScanDetails     Accessibility Score tab: scan results of a domain (paid plans)
 *
 * One GET action, opened in a new tab by the "Dashboard" button (assets/js/dashboard.js):
 *
 *   openDashboard        GET route.php?action=openDashboard&url=<domain>: redirects (302) to the
 *                        dashboard sign-in link (manage_domain from check-website), or shows a
 *                        short error page. The link is asked for only on the click and never
 *                        reaches the page's JavaScript.
 *
 * Platform integration: this file and index.php belong in the platform's admin
 * panel. Serve them to signed-in admins only (see docs/APP.md, Before going to production).
 */

require_once __DIR__ . '/app/SkynetWidget.php';

header('Content-Type: application/json; charset=utf-8');

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? 'default';

// Platform integration point: stop here (401 / 403) when the request does not come from a signed-in admin

if ($action === 'openDashboard' && $requestMethod === 'GET') {
    $result = SkynetWidget::dashboardRedirect($_GET);
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    if (isset($result['location'])) {
        header('Location: ' . $result['location'], true, 302);
        exit;
    }
    http_response_code($result['status']);
    header('Content-Type: text/html; charset=utf-8');
    echo aioa_dashboard_error_page($result['error']);
    exit;
}

// Every other action: only POST requests are accepted
if ($requestMethod !== 'POST') {
    header('HTTP/1.0 405 Method Not Allowed');
    echo json_encode(['error' => 'Method Not Allowed.']);
    exit;
}

switch ($action) {
    case 'fetchWidgetSettings':
        echo SkynetWidget::fetchWidgetSettings($_POST);
        break;

    case 'registerDomain':
        echo SkynetWidget::registerDomain($_POST);
        break;

    case 'fetchScanDetails':
        echo SkynetWidget::getScanDetails($_POST);
        break;

    // Removed: the Dashboard button opens GET openDashboard. An out-of-date page that still
    // asks for the link gets a clear message instead of "Unknown action".
    case 'getDashboardLink':
        echo json_encode(['error' => 'This page is out of date. Reload it (Ctrl+F5, or Cmd+Shift+R on a Mac), then click Dashboard again.']);
        break;

    default:
        echo json_encode(['error' => 'Unknown action.']);
        break;
}

/**
 * Error page of the "Dashboard" tab, when there is no sign-in link to redirect to.
 */
function aioa_dashboard_error_page(string $message): string
{
    $text = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Could not open the dashboard</title>
<style>
  body { margin: 0; padding: 16px; min-height: 90vh; display: grid; place-items: center; font-family: system-ui, sans-serif; color: #1f1d2b; background: #fff; }
  main { max-width: 32rem; text-align: center; }
  h1 { font-size: 1.25rem; color: #420083; }
  @media (prefers-color-scheme: dark) { body { color: #ece9f5; background: #16141f; } h1 { color: #c9b5ff; } }
</style>
</head>
<body>
<main>
  <h1>Could not open the dashboard</h1>
  <p>{$text}</p>
  <p>Close this tab and click <strong>Dashboard</strong> on the settings page again.</p>
</main>
</body>
</html>
HTML;
}
