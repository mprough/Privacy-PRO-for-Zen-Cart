<?php
/* Copyright 2026 PRO-Webs, Inc. | SPDX-License-Identifier: GPL-2.0-only */
if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG) {
    exit;
}

class zcObserverPrivacyPRO extends base
{
    public function __construct()
    {
        global $zco_notifier;
        $zco_notifier->attach($this, ['NOTIFY_HTML_HEAD_END']);
    }

    public function updateNotifyHtmlHeadEnd(&$callingClass, $notifier, $params): void
    {
        static $rendered = false;
        if ($rendered) {
            return;
        }
        $versionRoot = dirname(__DIR__, 4);
        require_once $versionRoot . '/settings.php';
        $settings = privacy_pro_settings();
        if (!$settings['enabled']) {
            return;
        }

        $rendered = true;
        $config = $settings;
        $checkoutPage = is_string($params) && ($params === 'checkout' || str_starts_with($params, 'checkout_'));
        $config['hideUi'] = $settings['hide_checkout'] && $checkoutPage;
        unset($config['enabled'], $config['hide_checkout']);
        if (in_array($params, [FILENAME_PRIVACY, FILENAME_CONDITIONS], true)) {
            $config['prompt'] = false;
        }
        $storePath = rtrim(DIR_WS_CATALOG, '/') . '/';
        $config['storageKey'] = 'privacy_pro_' . substr(hash('sha256', $storePath), 0, 16);
        $config['storePath'] = $storePath;
        $config['policy_url'] = $settings['policy_url'] ?: zen_href_link(FILENAME_PRIVACY, '', 'SSL', false);
        $config['terms_url'] = $settings['terms_url'] ?: zen_href_link(FILENAME_CONDITIONS, '', 'SSL', false);
        $config['categories'] = [];
        foreach (privacy_pro_categories() as $key => $label) {
            $config['categories'][$key] = [
                'label' => $config[$key . '_label'],
                'description' => $config[$key . '_description'],
                'scripts' => array_values(array_filter(privacy_pro_lines($config[$key . '_scripts'] ?? ''), 'privacy_pro_safe_url')),
                'cookies' => privacy_pro_lines($config[$key . '_cookies'] ?? ''),
            ];
            unset($config[$key . '_label'], $config[$key . '_description'], $config[$key . '_scripts'], $config[$key . '_cookies']);
        }
        $assets = privacy_pro_escape($storePath . 'zc_plugins/PrivacyPRO/' . basename($versionRoot) . '/catalog/assets/');
        $json = json_encode($config, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        echo '<link rel="stylesheet" href="' . $assets . 'privacy-pro.css">' . PHP_EOL;
        echo '<script defer id="privacy-pro-script" src="' . $assets . 'privacy-pro.js" data-config="' . privacy_pro_escape($json) . '"></script>' . PHP_EOL;
    }
}
