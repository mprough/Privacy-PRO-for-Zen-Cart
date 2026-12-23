<?php
/* Copyright 2026 PRO-Webs, Inc. | SPDX-License-Identifier: GPL-2.0-only */
if (!defined('IS_ADMIN_FLAG') || !IS_ADMIN_FLAG) {
    exit;
}

require DIR_WS_INCLUDES . 'application_top.php';
require_once dirname(__DIR__) . '/settings.php';

// Keep partial translations intact on releases without language fallback.
foreach (require __DIR__ . '/includes/languages/english/lang.privacy_pro.php' as $name => $english) {
    if (!defined($name)) {
        define($name, $english);
    }
}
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
            $errors[] = PRIVACY_PRO_ERROR_CHECKBOX;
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
        if (!is_string($value) || !privacy_pro_fits_field($value, $limit)) {
            $errors[] = sprintf(PRIVACY_PRO_ERROR_LENGTH, $label, $limit);
            continue;
        }
        $settings[$key] = trim($value);
        if ($settings[$key] === '' && $default !== '') {
            $errors[] = sprintf(PRIVACY_PRO_ERROR_REQUIRED, $label);
        }
    }
    foreach (['policy_url', 'terms_url'] as $key) {
        if ($settings[$key] !== '' && !privacy_pro_safe_url($settings[$key], true)) {
            $errors[] = sprintf(PRIVACY_PRO_ERROR_URL, $fields[$key][0]);
        }
    }
    if (!preg_match('/^[0-9]+$/D', $settings['days']) || (int)$settings['days'] < 1 || (int)$settings['days'] > 365) {
        $errors[] = PRIVACY_PRO_ERROR_LIFETIME;
    }
    if (!preg_match('/^[0-9]+$/D', $settings['offset']) || (int)$settings['offset'] > 240) {
        $errors[] = PRIVACY_PRO_ERROR_OFFSET;
    }
    if (!in_array($settings['position'], ['left', 'right'], true)) {
        $errors[] = PRIVACY_PRO_ERROR_SIDE;
    }
    foreach (privacy_pro_launcher_options() as $key => $options) {
        if (!isset($options[$settings[$key]])) {
            $errors[] = sprintf(PRIVACY_PRO_ERROR_SELECTION, $fields[$key][0]);
        }
    }
    if (!preg_match('/^#[0-9a-f]{6}$/iD', $settings['accent'])) {
        $errors[] = PRIVACY_PRO_ERROR_ACCENT;
    }
    foreach (['launcher_text', 'launcher_hover', 'launcher_hover_text', 'launcher_border', 'launcher_hover_border'] as $key) {
        if ($settings[$key] !== '' && !preg_match('/^#[0-9a-f]{6}$/iD', $settings[$key])) {
            $errors[] = sprintf(PRIVACY_PRO_ERROR_COLOR, $fields[$key][0]);
        }
    }
    if (!preg_match('/^[0-8]$/D', $settings['launcher_border_width'])) {
        $errors[] = PRIVACY_PRO_ERROR_WIDTH;
    }
    if (!preg_match('/^[0-9]{1,2}$/D', $settings['launcher_radius'])) {
        $errors[] = PRIVACY_PRO_ERROR_RADIUS;
    }
    if (!preg_match('/^[A-Za-z0-9._-]{1,24}$/D', $settings['revision'])) {
        $errors[] = PRIVACY_PRO_ERROR_REVISION;
    }
    if ($settings['ga4'] !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/D', $settings['ga4'])) {
        $errors[] = PRIVACY_PRO_ERROR_GA4;
    }
    if ($settings['merchant_tag'] !== '' && !preg_match('/^GT-[A-Z0-9]{4,20}$/D', $settings['merchant_tag'])) {
        $errors[] = PRIVACY_PRO_ERROR_MERCHANT;
    }
    $scriptCategories = [];
    foreach (privacy_pro_categories() as $key => $label) {
        $label = constant('PRIVACY_PRO_CATEGORY_' . strtoupper($key));
        if ($key === 'essential') {
            continue;
        }
        foreach (privacy_pro_lines($settings[$key . '_scripts']) as $url) {
            if (!privacy_pro_safe_url($url)) {
                $errors[] = sprintf(PRIVACY_PRO_ERROR_SCRIPT, $label);
                break;
            }
            if (isset($scriptCategories[$url])) {
                $errors[] = PRIVACY_PRO_ERROR_DUPLICATE;
            }
            $scriptCategories[$url] = $key;
        }
        foreach (privacy_pro_lines($settings[$key . '_cookies']) as $rule) {
            if (!preg_match('~^[A-Za-z0-9_.-]+(?:\|/[A-Za-z0-9_./%\x7E-]*)?(?:\|\.?[A-Za-z0-9.-]+)?$~D', $rule)) {
                $errors[] = sprintf(PRIVACY_PRO_ERROR_COOKIE, $label);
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
        $messageStack->add_session(PRIVACY_PRO_SAVED, 'success');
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
        foreach (['left' => PRIVACY_PRO_LEFT, 'right' => PRIVACY_PRO_RIGHT] as $position => $text) {
            echo '<option value="' . $position . '"' . ($settings['position'] === $position ? ' selected' : '') . '>' . privacy_pro_escape($text) . '</option>';
        }
        echo '</select>';
    } elseif (isset($launcherOptions[$key])) {
        echo '<select class="form-control" name="' . $key . '" id="pp-' . $key . '">';
        foreach ($launcherOptions[$key] as $option => $text) {
            echo '<option value="' . $option . '"' . ($settings[$key] === $option ? ' selected' : '') . '>' . privacy_pro_escape($text) . '</option>';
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
    <h1><?= privacy_pro_escape(PRIVACY_PRO_TITLE) ?></h1>
    <p class="help-block"><?= privacy_pro_escape(PRIVACY_PRO_UPGRADE) ?></p>
    <?php if ($errors) { ?>
        <div class="alert alert-danger" role="alert">
            <ul><?php foreach ($errors as $error) { ?><li><?= privacy_pro_escape($error) ?></li><?php } ?></ul>
        </div>
    <?php } ?>
    <?= zen_draw_form('privacy_pro', FILENAME_PRIVACY_PRO, 'action=save') ?>
        <div class="row">
            <section class="col-md-6">
                <h2><?= privacy_pro_escape(PRIVACY_PRO_PANEL) ?></h2>
                <div class="checkbox"><label><input type="checkbox" name="enabled" <?= $settings['enabled'] ? 'checked' : '' ?>><?= privacy_pro_escape(PRIVACY_PRO_ENABLED) ?></label></div>
                <div class="checkbox"><label><input type="checkbox" name="prompt" <?= $settings['prompt'] ? 'checked' : '' ?>><?= privacy_pro_escape(PRIVACY_PRO_PROMPT) ?></label></div>
                <p><?= privacy_pro_escape(PRIVACY_PRO_REVISION_HELP) ?></p>
                <?php foreach (['title', 'intro', 'launcher', 'accept', 'reject', 'save', 'close', 'required', 'gpc_text', 'policy_label', 'policy_url', 'terms_label', 'terms_url', 'days', 'revision', 'position', 'offset', 'accent'] as $key) {
                    $renderField($key);
                } ?>
                <h3><?= privacy_pro_escape(PRIVACY_PRO_STYLING) ?></h3>
                <?php foreach (['launcher_style', 'launcher_icon'] as $key) {
                    $renderField($key);
                } ?>
                <p><?= privacy_pro_escape(PRIVACY_PRO_BUTTON_HELP) ?></p>
                <div class="checkbox"><label><input type="checkbox" name="launcher_auto_hide" <?= $settings['launcher_auto_hide'] ? 'checked' : '' ?>><?= privacy_pro_escape(PRIVACY_PRO_AUTO_HIDE) ?></label></div>
                <div class="checkbox"><label><input type="checkbox" name="hide_checkout" <?= $settings['hide_checkout'] ? 'checked' : '' ?>><?= privacy_pro_escape(PRIVACY_PRO_CHECKOUT) ?></label></div>
                <p><?= privacy_pro_escape(PRIVACY_PRO_COLOR_HELP) ?></p>
                <?php foreach (['launcher_text', 'launcher_hover', 'launcher_hover_text', 'launcher_border', 'launcher_hover_border', 'launcher_border_width', 'launcher_radius'] as $key) {
                    $renderField($key);
                } ?>
            </section>
            <section class="col-md-6">
                <h2><?= privacy_pro_escape(PRIVACY_PRO_CATEGORIES) ?></h2>
                <p><?= privacy_pro_escape(PRIVACY_PRO_TRACKING_HELP) ?></p>
                <p><?= privacy_pro_escape(PRIVACY_PRO_COOKIE_HELP) ?></p>
                <?php foreach (privacy_pro_categories() as $key => $label) { ?>
                    <fieldset class="panel panel-default">
                        <legend><?= privacy_pro_escape(constant('PRIVACY_PRO_CATEGORY_' . strtoupper($key))) ?></legend>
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
                                echo '<p>' . privacy_pro_escape(PRIVACY_PRO_MERCHANT_HELP) . '</p>';
                            }
                            ?>
                        </div>
                    </fieldset>
                <?php } ?>
            </section>
        </div>
        <p><button type="submit" class="btn btn-primary"><?= privacy_pro_escape(PRIVACY_PRO_SUBMIT) ?></button></p>
    </form>
</main>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
