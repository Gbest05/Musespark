<?php
// config/ai.php
// Optional environment-variable and file-based fallback configuration for Google Gemini API.
// Settings saved via Admin Panel -> System Settings take priority over these values.

if (!defined('GEMINI_API_ENABLED')) {
    $env_enabled = getenv('GEMINI_API_ENABLED');
    $enabled = ($env_enabled !== false && $env_enabled !== '')
        ? in_array(strtolower($env_enabled), ['1', 'true', 'yes', 'on'], true)
        : true;
    define('GEMINI_API_ENABLED', $enabled);
}

if (!defined('GEMINI_API_KEY')) {
    // Prefer setting GEMINI_API_KEY in Render Environment Variables or Admin Panel -> System Settings.
    $env_key = getenv('GEMINI_API_KEY');
    define('GEMINI_API_KEY', ($env_key !== false && $env_key !== '') ? trim($env_key) : '');
}

if (!defined('GEMINI_DEFAULT_MODEL')) {
    $env_model = getenv('GEMINI_DEFAULT_MODEL');
    define('GEMINI_DEFAULT_MODEL', ($env_model !== false && $env_model !== '') ? trim($env_model) : 'gemini-3.5-flash-lite');
}
