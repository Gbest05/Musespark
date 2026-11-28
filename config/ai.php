<?php
// config/ai.php
// Optional file-based fallback configuration for Google Gemini API.
// Settings saved via Admin Panel -> System Settings take priority over these values.

if (!defined('GEMINI_API_ENABLED')) {
    define('GEMINI_API_ENABLED', true);
}

if (!defined('GEMINI_API_KEY')) {
    // Paste your Google AI Studio API key here ONLY if you prefer file config over Admin Settings.
    define('GEMINI_API_KEY', '');
}

if (!defined('GEMINI_DEFAULT_MODEL')) {
    define('GEMINI_DEFAULT_MODEL', 'gemini-3.5-flash-lite');
}
