<?php
if (!defined('IS_ADMIN_FLAG') || !IS_ADMIN_FLAG) {
    exit;
}

$autoLoadConfig[165][] = [
    'autoType' => 'init_script',
    'loadFile' => 'init_privacy_pro_admin_menu.php',
];
