<?php
if (!defined('IS_ADMIN_FLAG')) {
    exit;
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
        'launcher_style' => ['button' => 'Floating button', 'tab' => 'Compact edge tab'],
        'launcher_icon' => ['text' => 'Text label', 'thumbprint' => 'Thumbprint icon'],
    ];
}

function privacy_pro_fields(): array
{
    $fields = [
        'title' => ['Panel title', 'Your privacy choices', 120],
        'intro' => ['Introduction', 'Choose which optional services this store may use. You can change your choices anytime using Privacy settings.', 1000],
        'launcher_style' => ['Settings button style', 'button', 6],
        'launcher_icon' => ['Settings button icon', 'text', 10],
        'launcher' => ['Settings button', 'Privacy settings', 48],
        'accept' => ['Accept all button', 'Accept all', 48],
        'reject' => ['Reject optional button', 'Reject optional', 48],
        'save' => ['Save choices button', 'Save choices', 48],
        'close' => ['Close button', 'Close', 48],
        'required' => ['Essential status', 'Always on', 48],
        'gpc_text' => ['Global Privacy Control message', 'Global Privacy Control is on. Targeted advertising is disabled.', 240],
        'policy_label' => ['Privacy policy link label', 'Privacy policy', 80],
        'policy_url' => ['Privacy policy URL', '', 500],
        'terms_label' => ['Terms link label', 'Terms of use', 80],
        'terms_url' => ['Terms URL', '', 500],
        'days' => ['Choice lifetime in days (1-365)', '180', 3],
        'revision' => ['Consent revision', '1', 24],
        'position' => ['Settings button position', 'right', 5],
        'offset' => ['Bottom offset in pixels (0-240)', '20', 3],
        'accent' => ['Accent color (#RRGGBB)', '#18544C', 7],
        'launcher_text' => ['Button text color (#RRGGBB)', '', 7],
        'launcher_hover' => ['Button hover background (#RRGGBB)', '', 7],
        'launcher_hover_text' => ['Button hover text color (#RRGGBB)', '', 7],
        'launcher_border' => ['Button border color (#RRGGBB)', '', 7],
        'launcher_hover_border' => ['Button hover border color (#RRGGBB)', '', 7],
        'launcher_border_width' => ['Button border width in pixels (0-8)', '1', 1],
        'launcher_radius' => ['Button corner radius in pixels (0-99)', '99', 2],
        'merchant_tag' => ['Merchant Center Google tag ID', '', 25],
        'ga4' => ['Google Analytics 4 measurement ID', '', 25],
    ];
    $descriptions = [
        'essential' => 'Keeps sign-in, the shopping cart, checkout, and privacy choices working.',
        'preferences' => 'Remembers optional settings and enables optional features.',
        'analytics' => 'Helps us understand how visitors use the store.',
        'advertising' => 'Supports ad measurement and personalized advertising.',
    ];
    foreach (privacy_pro_categories() as $key => $label) {
        $fields[$key . '_label'] = ['Category name', $label, 60];
        $fields[$key . '_description'] = ['Description and services', $descriptions[$key], 1500];
        if ($key !== 'essential') {
            $fields[$key . '_scripts'] = ['Script URLs, one per line', '', 2500];
            $fields[$key . '_cookies'] = ['Cookies to expire, one rule per line', '', 1500];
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
