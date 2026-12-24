<?php
define('IS_ADMIN_FLAG', true);
require dirname(__DIR__) . '/zc_plugins/PrivacyPRO/v1.0.8/settings.php';
foreach ([
    [str_repeat('界', 48), true],
    [str_repeat('é', 49), false],
    [str_repeat('🙂', 24), true],
    [str_repeat('🙂', 24) . '!', false],
    [str_repeat("x\r\n", 24), true],
    ["\xff", false],
] as [$string, $expected]) {
    if (privacy_pro_fits_field($string, 48) !== $expected) {
        throw new RuntimeException('Unexpected field length result');
    }
}
