<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

if (!defined('IS_ADMIN_FLAG') || !IS_ADMIN_FLAG) {
    exit;
}

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        if (!zen_page_key_exists('toolsPrivacyPRO')) {
            zen_register_admin_page('toolsPrivacyPRO', 'BOX_TOOLS_PRIVACY_PRO', 'FILENAME_PRIVACY_PRO', '', 'tools', 'Y');
        }
        $this->addConfigurationKey('PROWEBS_PRIVACY_PRO_SETTINGS', [
            'configuration_title' => 'Privacy PRO settings',
            'configuration_value' => '{}',
            'configuration_description' => 'Managed by Tools > Privacy PRO.',
            'configuration_group_id' => 0,
            'sort_order' => 0,
        ]);
        return parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion = null)
    {
        // Zen Cart adds the settings key only if it is missing.
        return $this->executeInstall();
    }

    protected function executeUninstall()
    {
        $db = $GLOBALS['db'];
        $db->Execute("DELETE FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . " WHERE page_key = 'toolsPrivacyPRO'");
        zen_deregister_admin_pages(['toolsPrivacyPRO']);
        $this->deleteConfigurationKeys(['PROWEBS_PRIVACY_PRO_SETTINGS']);
        return parent::executeUninstall();
    }
}
