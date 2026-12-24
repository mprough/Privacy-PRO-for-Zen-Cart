<?php
define('IS_ADMIN_FLAG', true);
$work = sys_get_temp_dir() . '/privacy-' . bin2hex(random_bytes(8));
$dir = $work . '/languages/fr_CA';
mkdir($dir . '/extra_definitions', 0700, true);
mkdir($work . '/v9/admin', 0700, true);
$admin = dirname(__DIR__) . '/zc_plugins/PrivacyPRO/v1.0.8/admin';
copy($admin . '/translations.php', $work . '/v9/admin/translations.php');
require $work . '/v9/admin/translations.php';
$en = require $admin . '/translation-templates/lang.privacy_pro.php';
$menu = require $admin . '/translation-templates/extra_definitions/lang.privacy_pro.php';
$file = $dir . '/lang.privacy_pro.php';
$extra = $dir . '/extra_definitions/lang.privacy_pro.php';
function expectLabels($expected, $actual) {
    if ($expected !== $actual) throw new RuntimeException('Unexpected translation or fallback');
}
try {
    $_SESSION['language'] = 'fr_CA';
    expectLabels($en, privacy_pro_translate_admin($en));
    $valid = ['PRIVACY_PRO_TITLE' => 'Confidentialité', 'PRIVACY_PRO_ERROR_LENGTH' => 'Maximum %2$d pour %1$s'];
    $invalid = ['UNKNOWN' => 'ignored', 'PRIVACY_PRO_ERROR_REQUIRED' => '%2$s', 'PRIVACY_PRO_SUBMIT' => [], 'PRIVACY_PRO_LEFT' => ' '];
    file_put_contents($file, '<?php return ' . var_export($valid + $invalid, true) . ';');
    file_put_contents($extra, "<?php return ['BOX_TOOLS_PRIVACY_PRO'=>'Privé'];");
    expectLabels(array_replace($en, $valid), privacy_pro_translate_admin($en));
    expectLabels(['BOX_TOOLS_PRIVACY_PRO'=>'Privé'], privacy_pro_translate_admin($menu, true));
    foreach (['english', '../fr_CA', [], ''] as $lang) {
        $_SESSION['language'] = $lang;
        expectLabels($en, privacy_pro_translate_admin($en));
    }
    $_SESSION['language'] = 'fr_CA';
    foreach (['<?php return false;', '<?php return ['] as $bad) {
        file_put_contents($file, $bad);
        expectLabels($en, privacy_pro_translate_admin($en));
    }
} finally {
    foreach ([$extra, $file, $work . '/v9/admin/translations.php'] as $path) unlink($path);
    foreach (['/v9/admin', '/v9', '/languages/fr_CA/extra_definitions', '/languages/fr_CA', '/languages', ''] as $path) rmdir($work . $path);
}
