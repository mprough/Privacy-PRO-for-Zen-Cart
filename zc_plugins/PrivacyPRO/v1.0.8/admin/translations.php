<?php
/* Copyright 2026 PRO-Webs, Inc. | SPDX-License-Identifier: GPL-2.0-only */
if (!defined('IS_ADMIN_FLAG') || !IS_ADMIN_FLAG) {
    exit;
}

// Keep site translations outside removable version directories. Never write PHP files.
function privacy_pro_translate_admin(array $defaults, bool $menu = false): array
{
    $language = $_SESSION['language'] ?? '';
    if (!is_string($language) || !preg_match('/^[a-zA-Z0-9_-]+$/D', $language)) {
        return $defaults;
    }
    $file = dirname(__DIR__, 2) . '/languages/' . $language
        . ($menu ? '/extra_definitions/' : '/') . 'lang.privacy_pro.php';
    if (!is_file($file) || !is_readable($file)) {
        return $defaults;
    }
    try {
        $labels = (static function ($path) { return require $path; })($file);
    } catch (Throwable $error) {
        return $defaults;
    }
    if (!is_array($labels)) {
        return $defaults;
    }
    foreach ($defaults as $key => $english) {
        $value = $labels[$key] ?? null;
        if (!is_string($value) || trim($value) === '') {
            continue;
        }
        // Preserve sprintf arguments, allowing numbered placeholders to change order.
        if (str_contains($english, '%')) {
            $pattern = '/%(?:[1-9][0-9]*\$)?[sd]|%/';
            preg_match_all($pattern, $english, $expected);
            preg_match_all($pattern, str_replace('%%', '', $value), $actual);
            sort($expected[0]);
            sort($actual[0]);
            if ($actual[0] !== $expected[0]) {
                continue;
            }
        }
        $defaults[$key] = $value;
    }
    return $defaults;
}
