<?php
if (!defined('IS_ADMIN_FLAG') || !IS_ADMIN_FLAG) {
    exit;
}

require DIR_WS_INCLUDES . 'application_top.php';
require_once dirname(__DIR__) . '/settings.php';

$settings = privacy_pro_settings();
$fields = privacy_pro_fields();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Require the save route and a matching admin session even on direct POSTs.
    $token = $_POST['securityToken'] ?? null;
    $expected = $_SESSION['securityToken'] ?? null;
    if (($_GET['action'] ?? '') !== 'save' || empty($_SESSION['admin_id'])
        || !is_string($expected) || $expected === '' || !is_string($token)
        || !hash_equals($expected, $token)) {
        http_response_code(403);
        exit;
    }
    foreach (['enabled', 'prompt', 'launcher_auto_hide', 'hide_checkout'] as $flag) {
        if (isset($_POST[$flag]) && !is_string($_POST[$flag])) {
            $errors[] = 'Invalid checkbox value.';
        }
    }
    $settings['enabled'] = isset($_POST['enabled']);
    $settings['prompt'] = isset($_POST['prompt']);
    $settings['launcher_auto_hide'] = isset($_POST['launcher_auto_hide']);
    $settings['hide_checkout'] = isset($_POST['hide_checkout']);
    foreach ($fields as $key => [$label, $default, $limit]) {
        // Read only our declared form fields before Zen Cart's HTML encoding.
        // Validate below and escape when rendering, never when storing.
        $value = filter_input(INPUT_POST, $key, FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR);
        if (!is_string($value) || strlen($value) > $limit) {
            $errors[] = $label . ' must be at most ' . $limit . ' bytes.';
            continue;
        }
        $settings[$key] = trim($value);
        if ($settings[$key] === '' && $default !== '') {
            $errors[] = $label . ' is required.';
        }
    }
    foreach (['policy_url', 'terms_url'] as $key) {
        if ($settings[$key] !== '' && !privacy_pro_safe_url($settings[$key], true)) {
            $errors[] = $fields[$key][0] . ' must be an HTTP(S) URL or a path starting with /.';
        }
    }
    if (!preg_match('/^[0-9]+$/D', $settings['days']) || (int)$settings['days'] < 1 || (int)$settings['days'] > 365) {
        $errors[] = 'Set the choice lifetime to 1-365 days.';
    }
    if (!preg_match('/^[0-9]+$/D', $settings['offset']) || (int)$settings['offset'] > 240) {
        $errors[] = 'Set the bottom offset to 0-240 pixels.';
    }
    if (!in_array($settings['position'], ['left', 'right'], true)) {
        $errors[] = 'Choose left or right for the settings button.';
    }
    foreach (privacy_pro_launcher_options() as $key => $options) {
        if (!isset($options[$settings[$key]])) {
            $errors[] = $fields[$key][0] . ' has an invalid selection.';
        }
    }
    if (!preg_match('/^#[0-9a-f]{6}$/iD', $settings['accent'])) {
        $errors[] = 'Enter an accent color in #RRGGBB format.';
    }
    foreach (['launcher_text', 'launcher_hover', 'launcher_hover_text', 'launcher_border', 'launcher_hover_border'] as $key) {
        if ($settings[$key] !== '' && !preg_match('/^#[0-9a-f]{6}$/iD', $settings[$key])) {
            $errors[] = $fields[$key][0] . ' must be in #RRGGBB format.';
        }
    }
    if (!preg_match('/^[0-8]$/D', $settings['launcher_border_width'])) {
        $errors[] = 'Set the button border width to 0-8 pixels.';
    }
    if (!preg_match('/^[0-9]{1,2}$/D', $settings['launcher_radius'])) {
        $errors[] = 'Set the button corner radius to 0-99 pixels.';
    }
    if (!preg_match('/^[A-Za-z0-9._-]{1,24}$/D', $settings['revision'])) {
        $errors[] = 'Use letters, numbers, periods, underscores, or hyphens for the consent revision.';
    }
    if ($settings['ga4'] !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/D', $settings['ga4'])) {
        $errors[] = 'Enter a GA4 measurement ID starting with G-.';
    }
    if ($settings['merchant_tag'] !== '' && !preg_match('/^GT-[A-Z0-9]{4,20}$/D', $settings['merchant_tag'])) {
        $errors[] = 'Enter a Merchant Center Google tag ID starting with GT-.';
    }
    $scriptCategories = [];
    foreach (privacy_pro_categories() as $key => $label) {
        if ($key === 'essential') {
            continue;
        }
        foreach (privacy_pro_lines($settings[$key . '_scripts']) as $url) {
            if (!privacy_pro_safe_url($url)) {
                $errors[] = $label . ' requires HTTPS script URLs or paths starting with /.';
                break;
            }
            if (isset($scriptCategories[$url])) {
                $errors[] = 'A script URL can belong to only one category.';
            }
            $scriptCategories[$url] = $key;
        }
        foreach (privacy_pro_lines($settings[$key . '_cookies']) as $rule) {
            if (!preg_match('~^[A-Za-z0-9_.-]+(?:\|/[A-Za-z0-9_./%\x7E-]*)?(?:\|\.?[A-Za-z0-9.-]+)?$~D', $rule)) {
                $errors[] = $label . ' cookie rules must use name, name|/path, or name|/path|example.com.';
                break;
            }
        }
    }

    if (!$errors) {
        $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        $sql = "UPDATE " . TABLE_CONFIGURATION . "
                SET configuration_value = :value:, last_modified = NOW()
                WHERE configuration_key = 'PROWEBS_PRIVACY_PRO_SETTINGS'";
        $db->Execute($db->bindVars($sql, ':value:', $json, 'string'));
        $messageStack->add_session('Privacy PRO settings saved.', 'success');
        zen_redirect(zen_href_link(FILENAME_PRIVACY_PRO));
    }
}

$launcherOptions = privacy_pro_launcher_options();
$renderField = static function (string $key) use ($fields, $settings, $launcherOptions): void {
    [$label, $default, $limit] = $fields[$key];
    $value = privacy_pro_escape($settings[$key]);
    echo '<div class="form-group"><label for="pp-' . $key . '">' . privacy_pro_escape($label) . '</label>';
    if ($key === 'position') {
        echo '<select class="form-control" name="position" id="pp-position">';
        foreach (['left' => 'Left', 'right' => 'Right'] as $position => $text) {
            echo '<option value="' . $position . '"' . ($settings['position'] === $position ? ' selected' : '') . '>' . $text . '</option>';
        }
        echo '</select>';
    } elseif (isset($launcherOptions[$key])) {
        echo '<select class="form-control" name="' . $key . '" id="pp-' . $key . '">';
        foreach ($launcherOptions[$key] as $option => $text) {
            echo '<option value="' . $option . '"' . ($settings[$key] === $option ? ' selected' : '') . '>' . $text . '</option>';
        }
        echo '</select>';
    } elseif ($limit >= 1000) {
        echo '<textarea class="form-control" id="pp-' . $key . '" name="' . $key . '" rows="3" maxlength="' . $limit . '">' . $value . '</textarea>';
    } else {
        echo '<input class="form-control" id="pp-' . $key . '" name="' . $key . '" maxlength="' . $limit . '" value="' . $value . '">';
    }
    echo '</div>';
};
?>
<!doctype html>
<html <?= HTML_PARAMS ?>>
<head>
    <?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<main class="container-fluid">
    <h1>Privacy PRO</h1>
    <?php if ($errors) { ?>
        <div class="alert alert-danger" role="alert">
            <ul><?php foreach ($errors as $error) { ?><li><?= privacy_pro_escape($error) ?></li><?php } ?></ul>
        </div>
    <?php } ?>
    <?= zen_draw_form('privacy_pro', FILENAME_PRIVACY_PRO, 'action=save') ?>
        <div class="row">
            <section class="col-md-6">
                <h2>Storefront panel</h2>
                <div class="checkbox"><label><input type="checkbox" name="enabled" <?= $settings['enabled'] ? 'checked' : '' ?>> Enable Privacy PRO</label></div>
                <div class="checkbox"><label><input type="checkbox" name="prompt" <?= $settings['prompt'] ? 'checked' : '' ?>> Open the panel automatically when a choice is needed</label></div>
                <p>Change the revision to ask visitors again. Leave the link URLs blank to use Zen Cart's built-in Privacy Notice and Conditions of Use pages.</p>
                <?php foreach (['title', 'intro', 'launcher', 'accept', 'reject', 'save', 'close', 'required', 'gpc_text', 'policy_label', 'policy_url', 'terms_label', 'terms_url', 'days', 'revision', 'position', 'offset', 'accent'] as $key) {
                    $renderField($key);
                } ?>
                <h3>Privacy button styling</h3>
                <?php foreach (['launcher_style', 'launcher_icon'] as $key) {
                    $renderField($key);
                } ?>
                <p>Keep the Settings button label as plain text. It names the thumbprint button for screen readers.</p>
                <div class="checkbox"><label><input type="checkbox" name="launcher_auto_hide" <?= $settings['launcher_auto_hide'] ? 'checked' : '' ?>> Hide the button while scrolling down</label></div>
                <div class="checkbox"><label><input type="checkbox" name="hide_checkout" <?= $settings['hide_checkout'] ? 'checked' : '' ?>> Hide the privacy button and pop-up on checkout pages</label></div>
                <p>The accent color sets the floating button background. Hover colors also apply to the pop-up buttons. Blank fields use the default colors.</p>
                <?php foreach (['launcher_text', 'launcher_hover', 'launcher_hover_text', 'launcher_border', 'launcher_hover_border', 'launcher_border_width', 'launcher_radius'] as $key) {
                    $renderField($key);
                } ?>
            </section>
            <section class="col-md-6">
                <h2>Categories and tracking</h2>
                <p>Remove existing copies of managed tags from templates and integrations before enabling them here. Add only scripts whose behavior fits the entire category. Global Privacy Control disables targeted advertising.</p>
                <p>Cookie rules use <code>name|/path|example.com</code>. Path defaults to both the store path and <code>/</code>. Omit the domain for host-only cookies. List exact names and never include cart, checkout, or login cookies.</p>
                <?php foreach (privacy_pro_categories() as $key => $label) { ?>
                    <fieldset class="panel panel-default">
                        <legend><?= privacy_pro_escape($label) ?></legend>
                        <div class="panel-body">
                            <?php
                            $renderField($key . '_label');
                            $renderField($key . '_description');
                            if ($key !== 'essential') {
                                $renderField($key . '_scripts');
                                $renderField($key . '_cookies');
                            }
                            if ($key === 'analytics') {
                                $renderField('ga4');
                            }
                            if ($key === 'advertising') {
                                $renderField('merchant_tag');
                                echo '<p>Enter the GT- ID from the existing Merchant Center Google tag. Remove its standalone storefront loader after verifying this setup on a test store.</p>';
                            }
                            ?>
                        </div>
                    </fieldset>
                <?php } ?>
            </section>
        </div>
        <p><button type="submit" class="btn btn-primary">Save settings</button></p>
    </form>
</main>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
