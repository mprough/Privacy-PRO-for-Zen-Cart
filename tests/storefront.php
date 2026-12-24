<?php
define('IS_ADMIN_FLAG', false);
define('FILENAME_PRIVACY', 'privacy');
define('FILENAME_CONDITIONS', 'conditions');
define('DIR_WS_CATALOG', '/shop/');
define('PROWEBS_PRIVACY_PRO_SETTINGS', '{"enabled":true,"hide_checkout":true,"revision":"7"}');
function zen_href_link($page, ...$args) { return '/shop/' . $page; }
class base {}
$zco_notifier = new class {
    public function attach($object, $events) { if ($events !== ['NOTIFY_HTML_HEAD_END']) throw new Exception('Hook'); }
};
require dirname(__DIR__) . '/zc_plugins/PrivacyPRO/v1.0.8/catalog/includes/classes/observers/auto.privacyPRO.php';
$observer = new zcObserverPrivacyPRO();
$page = $argv[1];
ob_start();
for ($i=0; $i<2; $i++) $observer->updateNotifyHtmlHeadEnd($zco_notifier, 'NOTIFY_HTML_HEAD_END', $page);
$html = ob_get_clean();
if (substr_count($html, 'v1.0.8/catalog/assets/privacy-pro.js') !== 1 || !preg_match('/data-config="([^"]+)"/', $html, $matches)) throw new Exception('Assets');
$config = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);
if ($config['revision'] !== '7' || $config['hideUi'] !== str_starts_with($page, 'checkout')
    || $config['prompt'] === in_array($page, ['privacy', 'conditions'], true)
    || $config['storageKey'] !== 'privacy_pro_' . substr(hash('sha256', '/shop/'), 0, 16)) throw new Exception($page);

if ($page === 'browser_fixture') {
    echo json_encode($config, JSON_THROW_ON_ERROR);
}
