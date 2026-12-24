<?php
/* Copyright 2026 PRO-Webs, Inc. | SPDX-License-Identifier: GPL-2.0-only */
if (!defined('IS_ADMIN_FLAG') || !IS_ADMIN_FLAG) {
    exit;
}

require_once dirname(__DIR__, 4) . '/translations.php';
return privacy_pro_translate_admin(
    require dirname(__DIR__, 4) . '/translation-templates/extra_definitions/lang.privacy_pro.php',
    true
);
