<?php
/* Copyright 2026 PRO-Webs, Inc. | SPDX-License-Identifier: GPL-2.0-only */
if (!defined('IS_ADMIN_FLAG')) {
    exit;
}

// Admin captions are unused when building the shopper's saved settings.
function privacy_pro_label(string $name): string
{
    return defined($name) ? constant($name) : '';
}

function privacy_pro_fits_field(string $value, int $limit): bool
{
    // HTML maxlength counts UTF-16 units. Normalize submitted textarea line breaks.
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $units = preg_replace('/[\x{10000}-\x{10FFFF}]/u', 'xx', $value);
    return $units !== null && preg_match_all('/./us', $units) <= $limit;
}

function privacy_pro_categories(): array
{
    return [
        'essential' => 'Essential services',
        'preferences' => 'Preferences',
        'analytics' => 'Analytics',
        'advertising' => 'Targeted advertising',
    ];
}

function privacy_pro_launcher_options(): array
{
    return [
        'launcher_style' => ['button' => privacy_pro_label('PRIVACY_PRO_OPTION_BUTTON'), 'tab' => privacy_pro_label('PRIVACY_PRO_OPTION_TAB')],
        'launcher_icon' => ['text' => privacy_pro_label('PRIVACY_PRO_OPTION_TEXT'), 'thumbprint' => privacy_pro_label('PRIVACY_PRO_OPTION_THUMBPRINT')],
    ];
}

function privacy_pro_fields(): array
{
    $fields = [
        'title' => [privacy_pro_label('PRIVACY_PRO_FIELD_TITLE'), 'Your privacy choices', 120],
        'intro' => [privacy_pro_label('PRIVACY_PRO_FIELD_INTRO'), 'Choose which optional services this store may use. You can change your choices anytime using Privacy settings.', 1000],
        'launcher_style' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_STYLE'), 'button', 6],
        'launcher_icon' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_ICON'), 'text', 10],
        'launcher' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER'), 'Privacy settings', 48],
        'accept' => [privacy_pro_label('PRIVACY_PRO_FIELD_ACCEPT'), 'Accept all', 48],
        'reject' => [privacy_pro_label('PRIVACY_PRO_FIELD_REJECT'), 'Reject optional', 48],
        'save' => [privacy_pro_label('PRIVACY_PRO_FIELD_SAVE'), 'Save choices', 48],
        'close' => [privacy_pro_label('PRIVACY_PRO_FIELD_CLOSE'), 'Close', 48],
        'required' => [privacy_pro_label('PRIVACY_PRO_FIELD_REQUIRED'), 'Always on', 48],
        'gpc_text' => [privacy_pro_label('PRIVACY_PRO_FIELD_GPC_TEXT'), 'Global Privacy Control is on. Targeted advertising is disabled.', 240],
        'policy_label' => [privacy_pro_label('PRIVACY_PRO_FIELD_POLICY_LABEL'), 'Privacy policy', 80],
        'policy_url' => [privacy_pro_label('PRIVACY_PRO_FIELD_POLICY_URL'), '', 500],
        'terms_label' => [privacy_pro_label('PRIVACY_PRO_FIELD_TERMS_LABEL'), 'Terms of use', 80],
        'terms_url' => [privacy_pro_label('PRIVACY_PRO_FIELD_TERMS_URL'), '', 500],
        'days' => [privacy_pro_label('PRIVACY_PRO_FIELD_DAYS'), '180', 3],
        'revision' => [privacy_pro_label('PRIVACY_PRO_FIELD_REVISION'), '1', 24],
        'position' => [privacy_pro_label('PRIVACY_PRO_FIELD_POSITION'), 'right', 5],
        'offset' => [privacy_pro_label('PRIVACY_PRO_FIELD_OFFSET'), '20', 3],
        'accent' => [privacy_pro_label('PRIVACY_PRO_FIELD_ACCENT'), '#18544C', 7],
        'launcher_text' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_TEXT'), '', 7],
        'launcher_hover' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_HOVER'), '', 7],
        'launcher_hover_text' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_HOVER_TEXT'), '', 7],
        'launcher_border' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_BORDER'), '', 7],
        'launcher_hover_border' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_HOVER_BORDER'), '', 7],
        'launcher_border_width' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_BORDER_WIDTH'), '1', 1],
        'launcher_radius' => [privacy_pro_label('PRIVACY_PRO_FIELD_LAUNCHER_RADIUS'), '99', 2],
        'merchant_tag' => [privacy_pro_label('PRIVACY_PRO_FIELD_MERCHANT_TAG'), '', 25],
        'ga4' => [privacy_pro_label('PRIVACY_PRO_FIELD_GA4'), '', 25],
    ];
    $descriptions = [
        'essential' => 'Keeps sign-in, the shopping cart, checkout, and privacy choices working.',
        'preferences' => 'Remembers optional settings and enables optional features.',
        'analytics' => 'Helps us understand how visitors use the store.',
        'advertising' => 'Supports ad measurement and personalized advertising.',
    ];
    foreach (privacy_pro_categories() as $key => $label) {
        $fields[$key . '_label'] = [privacy_pro_label('PRIVACY_PRO_FIELD_LABEL'), $label, 60];
        $fields[$key . '_description'] = [privacy_pro_label('PRIVACY_PRO_FIELD_DESCRIPTION'), $descriptions[$key], 1500];
        if ($key !== 'essential') {
            $fields[$key . '_scripts'] = [privacy_pro_label('PRIVACY_PRO_FIELD_SCRIPTS'), '', 2500];
            $fields[$key . '_cookies'] = [privacy_pro_label('PRIVACY_PRO_FIELD_COOKIES'), '', 1500];
        }
    }
    return $fields;
}

function privacy_pro_settings(): array
{
    $stored = json_decode(defined('PROWEBS_PRIVACY_PRO_SETTINGS') ? PROWEBS_PRIVACY_PRO_SETTINGS : '{}', true);
    $settings = ['enabled' => ($stored['enabled'] ?? false) === true, 'prompt' => ($stored['prompt'] ?? true) === true];
    $settings['launcher_auto_hide'] = ($stored['launcher_auto_hide'] ?? false) === true;
    $settings['hide_checkout'] = ($stored['hide_checkout'] ?? false) === true;
    foreach (privacy_pro_fields() as $key => $field) {
        $settings[$key] = is_string($stored[$key] ?? null) ? $stored[$key] : $field[1];
    }
    return $settings;
}

function privacy_pro_lines(string $value): array
{
    return array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $value)), 'strlen')));
}

function privacy_pro_safe_url(string $value, bool $allowHttp = false): bool
{
    if (preg_match('/[\x00-\x20\x7F\\\\]/', $value)) {
        return false;
    }
    if (str_starts_with($value, '/')) {
        return !str_starts_with($value, '//');
    }
    $url = parse_url($value);
    $schemes = $allowHttp ? ['http', 'https'] : ['https'];
    return filter_var($value, FILTER_VALIDATE_URL) !== false && is_array($url)
        && isset($url['host'], $url['scheme']) && in_array(strtolower($url['scheme']), $schemes, true)
        && !isset($url['user']) && !isset($url['pass']);
}

function privacy_pro_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
