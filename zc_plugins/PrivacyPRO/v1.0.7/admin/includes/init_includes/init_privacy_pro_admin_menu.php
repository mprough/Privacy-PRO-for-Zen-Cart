<?php
/* Copyright 2026 PRO-Webs, Inc. | SPDX-License-Identifier: GPL-2.0-only */
if (!defined('IS_ADMIN_FLAG') || !IS_ADMIN_FLAG) {
    exit;
}

if (!defined('BOX_TOOLS_PRIVACY_PRO')) {
    define('BOX_TOOLS_PRIVACY_PRO', 'Privacy PRO');
}

if (!defined('FILENAME_PRIVACY_PRO')) {
    define('FILENAME_PRIVACY_PRO', 'privacy_pro');
}

if (!empty($_SESSION['admin_id']) && defined('PROWEBS_PRIVACY_PRO_SETTINGS')
    && function_exists('zen_page_key_exists') && function_exists('zen_register_admin_page')
    && !zen_page_key_exists('toolsPrivacyPRO')) {
    zen_register_admin_page('toolsPrivacyPRO', 'BOX_TOOLS_PRIVACY_PRO', 'FILENAME_PRIVACY_PRO', '', 'tools', 'Y');
}
