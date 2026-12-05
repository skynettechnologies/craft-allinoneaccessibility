<?php

namespace skynettechnologies\craftallinoneaccessibility\controllers;

use Craft;
use craft\web\Controller;
use yii\web\Response;

/**
 * Server route of the settings page: the Craft CMS version of the standalone templates/route.php.
 *
 *   POST actions/allinone-accessibility/route/route (aioaAction = <name>, with Craft's CSRF token)
 *     fetchWidgetSettings  Load settings ({"not_registered": true} for a new website; never registers)
 *     registerDomain       Register the free widget for a new website (once), with no_required_eu
 *     fetchScanDetails     Accessibility Score tab: scan results of a domain (paid plans)
 *
 *   GET actions/allinone-accessibility/route/open-dashboard?url=<domain>
 *     Opened in a new tab by the "Dashboard" / "Renew Plan" buttons (resources/js/dashboard.js):
 *     redirects (302) to the dashboard sign-in link (manage_domain from check-website), or shows a
 *     short error page. The link is asked for only on the click and never reaches the page's JavaScript.
 *
 * Signed-in admins only, like the plugin settings page that uses it.
 */
class RouteController extends Controller
{
    protected array|bool|int $allowAnonymous = false;

    /**
     * @inheritdoc
     */
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Same rule as the plugin settings page: admins only (admin changes need not be allowed)
        $this->requireAdmin(false);

        return true;
    }

    public function actionRoute(): Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();

        $action = (string) $request->getBodyParam('aioaAction', '');
        $postData = $request->getBodyParams();

        $error = $this->loadWidget();
        if ($error !== null) {
            return $this->asJson(['error' => $error]);
        }

        try {
            switch ($action) {
                case 'fetchWidgetSettings':
                    $result = \SkynetWidget::fetchWidgetSettings($postData);
                    break;

                case 'registerDomain':
                    $result = \SkynetWidget::registerDomain($postData);
                    break;

                case 'fetchScanDetails':
                    $result = \SkynetWidget::getScanDetails($postData);
                    break;

                // Removed: the Dashboard button opens GET open-dashboard. An out-of-date page that still
                // asks for the link gets a clear message instead of "Invalid AIOA action".
                case 'getDashboardLink':
                    return $this->asJson([
                        'error' => 'This page is out of date. Reload it (Ctrl+F5, or Cmd+Shift+R on a Mac), then click Dashboard again.',
                    ]);

                default:
                    return $this->asJson([
                        'error' => 'Invalid AIOA action: ' . $action,
                    ]);
            }

            $decoded = is_string($result) ? json_decode($result, true) : $result;

            if (!is_array($decoded)) {
                return $this->asJson([
                    'error' => 'Invalid response from SkynetWidget.',
                ]);
            }

            return $this->asJson($decoded);
        } catch (\Throwable $e) {
            Craft::error(
                'AIOA route error: ' . $e->getMessage(),
                __METHOD__
            );

            return $this->asJson([
                'error' => 'Unable to process the request.',
            ]);
        }
    }

    /**
     * "Dashboard" / "Renew Plan": redirect this tab to the dashboard sign-in link of the website.
     */
    public function actionOpenDashboard(): Response
    {
        $response = $this->response;
        $response->getHeaders()
            ->set('Cache-Control', 'no-store')
            ->set('Referrer-Policy', 'no-referrer');

        $error = $this->loadWidget();
        if ($error === null) {
            try {
                $result = \SkynetWidget::dashboardRedirect([
                    'url' => (string) $this->request->getQueryParam('url', ''),
                ]);
            } catch (\Throwable $e) {
                Craft::error('AIOA dashboard error: ' . $e->getMessage(), __METHOD__);
                $result = ['status' => 502, 'error' => 'Unable to load the dashboard link right now.'];
            }
        } else {
            $result = ['status' => 500, 'error' => $error];
        }

        // Only https links without spaces come back from dashboardRedirect()
        if (isset($result['location'])) {
            $response->getHeaders()->set('Location', $result['location']);
            $response->setStatusCode(302);

            return $response;
        }

        $response->setStatusCode((int) ($result['status'] ?? 502));
        $response->format = Response::FORMAT_HTML;
        $response->data = $this->dashboardErrorPage((string) ($result['error'] ?? 'Unable to load the dashboard link right now.'));

        return $response;
    }

    /**
     * Load the API service (templates/app/SkynetWidget.php).
     *
     * @return string|null An error message, or null when it is loaded
     */
    private function loadWidget(): ?string
    {
        $widgetFile = dirname(__DIR__) . '/templates/app/SkynetWidget.php';

        if (!file_exists($widgetFile)) {
            Craft::error('AIOA: SkynetWidget file not found at ' . $widgetFile, __METHOD__);

            return 'SkynetWidget file not found.';
        }

        require_once $widgetFile;

        if (!class_exists('\\SkynetWidget')) {
            return 'SkynetWidget class not found.';
        }

        return null;
    }

    /**
     * Error page of the "Dashboard" tab, when there is no sign-in link to redirect to.
     */
    private function dashboardErrorPage(string $message): string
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
}
