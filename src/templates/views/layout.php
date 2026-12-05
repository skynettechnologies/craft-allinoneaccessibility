<?php
/**
 * ---------------------------------------------------------------------------
 * Page layout (Craft CMS)
 * ---------------------------------------------------------------------------
 * The page sections (views/partials) and the boot data for the scripts, rendered
 * inside the Craft control panel's plugin settings page.
 *
 * Craft CMS differences from the standalone PHP version:
 *   - No <html>, <head> or <body>: the control panel supplies them. The stylesheets
 *     and scripts are loaded by assetbundles/AdminSettingsAsset.php, in the same order.
 *   - Craft namespaces this HTML with "settings": id="foo" becomes id="settings-foo" and
 *     name="foo" becomes name="settings[foo]". assets/js/core.js reads "namespace" below
 *     and finds the elements under their namespaced ids and names.
 *   - The server route is RouteController (POST, with Craft's CSRF token) instead of route.php,
 *     and the Dashboard button opens its open-dashboard action instead of route.php?action=openDashboard.
 *
 * @var array  $page         Set by templates/setting.php: domain, name, email, theme
 * @var string $assetBaseUrl Published URL of src/resources (AdminSettingsAsset)
 */

// Widget icons, published with the asset bundle; used by the partials and the JavaScript
$iconBase = rtrim($assetBaseUrl, '/') . '/images/icons/';

// Data handed to the JavaScript; read by assets/js/core.js
$bootData = [
    'domain'       => $page['domain'] ?? '',
    'name'         => $page['name'] ?? '',
    'email'        => $page['email'] ?? '',
    'iconBase'     => $iconBase,
    'defaultColor' => AIOA_DEFAULT_COLOR,

    // Server route (fetchWidgetSettings, registerDomain, fetchScanDetails): POST with aioaAction
    'routeUrl'     => \craft\helpers\UrlHelper::actionUrl('allinone-accessibility/route/route'),

    // "Dashboard" / "Renew Plan" buttons: GET <dashboardUrl>&url=<domain> redirects to the dashboard sign-in link
    'dashboardUrl' => \craft\helpers\UrlHelper::actionUrl('allinone-accessibility/route/open-dashboard'),

    // Craft's CSRF token, sent with every POST to the server route
    'csrfTokenName'  => \Craft::$app->getConfig()->getGeneral()->csrfTokenName,
    'csrfTokenValue' => \Craft::$app->getRequest()->getCsrfToken(),

    // Namespace Craft applies to this HTML ("settings"): ids "settings-<id>", names "settings[<name>]"
    'namespace'    => (string) \Craft::$app->getView()->getNamespace(),

    'apiUpdateUrl' => AIOA_API_BASE . 'widget-setting-update-platform',
    'geoApiUrl'    => AIOA_GEO_API,
];
?>
<style>
  /* The settings are saved by "Save Changes" (assets/js/save.js), so Craft's own Save button is hidden */
  #action-buttons { display: none !important; }
</style>

<div class="aioa-page">

  <?php require __DIR__ . '/partials/header.php'; ?>

  <main>
    <?php require __DIR__ . '/partials/status.php'; ?>

    <!-- Settings (shown once loading has finished) -->
    <div id="settings_block" hidden>
      <?php require __DIR__ . '/partials/upgrade-banner.php'; ?>
      <?php require __DIR__ . '/partials/paid-banner.php'; ?>
      <?php require __DIR__ . '/partials/site-strip.php'; ?>
      <?php require __DIR__ . '/partials/settings-form.php'; ?>
    </div>
  </main>
</div>

<!-- Toast notifications (assets/js/ui.js) -->
<div class="aioa-toasts" id="toasts" aria-live="polite"></div>

<!-- Boot data for the scripts -->
<script id="aioa-boot" type="application/json"><?php echo json_encode($bootData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES); ?></script>
