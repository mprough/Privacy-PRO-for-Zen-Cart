<?php
namespace Zencart\PluginSupport {
    class ScriptedInstaller {
        public array $settings = [];
        protected function executeUpgrade() { return true; }
        protected function executeInstall() { return true; }
        protected function executeUninstall() { return true; }
        protected function addConfigurationKey($name, $data) { $this->settings[$name] ??= $data['configuration_value']; }
        protected function deleteConfigurationKeys($keys) { foreach ($keys as $key) unset($this->settings[$key]); }
    }
}
namespace {
    define('IS_ADMIN_FLAG', true);
    $_SESSION['admin_id'] = 1;
    $root = dirname(__DIR__) . '/zc_plugins/PrivacyPRO/v1.0.7';
    $manifest = require $root . '/manifest.php';
    $pages = [];
    function check($ok) { if (!$ok) throw new RuntimeException('Failed at ' . debug_backtrace()[0]['line']); }
    function zen_page_key_exists($key) { return isset($GLOBALS['pages'][$key]); }
    function zen_register_admin_page($key, ...$args) { $GLOBALS['pages'][$key] = $args; }
    function zen_deregister_admin_pages($keys) { foreach ($keys as $key) unset($GLOBALS['pages'][$key]); }
    check($manifest['pluginVersion'] === basename($root) && $manifest['pluginId'] === 3037);
    require $root . '/Installer/ScriptedInstaller.php';
    $installer = new class extends ScriptedInstaller {
        public function run($method) { return $this->$method('v1.0.4'); }
    };
    $key = 'PROWEBS_PRIVACY_PRO_SETTINGS';
    check($installer->run('executeInstall') && $installer->settings[$key] === '{}');
    $installer->settings[$key] = '{"enabled":true,"revision":"7"}';
    define($key, $installer->settings[$key]);
    $pages['toolsPrivacyPRO'][] = 'preserved';
    check($installer->run('executeUpgrade') && end($pages['toolsPrivacyPRO']) === 'preserved');
    check($installer->settings[$key] === constant($key));
    $pages = [];
    require $root . '/admin/includes/extra_datafiles/privacy_pro_filenames.php';
    check(!file_exists($root . '/admin/includes/functions/extra_functions/privacy_pro_menu.php'));
    require $root . '/admin/includes/auto_loaders/config.privacy_pro.php';
    require $root . '/admin/includes/init_includes/' . $autoLoadConfig[165][0]['loadFile'];
    define('TABLE_ADMIN_PAGES_TO_PROFILES', 'qa_admin_pages_to_profiles');
    $db = new class {
        public bool $removed = false;
        public function Execute($query) {
            $this->removed = $query === "DELETE FROM qa_admin_pages_to_profiles WHERE page_key = 'toolsPrivacyPRO'";
        }
    };
    check(count($pages) === 1 && constant($pages['toolsPrivacyPRO'][1]) === 'privacy_pro');
    check($installer->run('executeUninstall') && $db->removed && !$pages && !$installer->settings);
}
