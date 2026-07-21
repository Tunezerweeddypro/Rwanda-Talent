<?php
// AI / API config: prefers secrets from config/secrets.local.php or environment
$secrets = __DIR__ . '/secrets.local.php';
if (file_exists($secrets)) require_once $secrets;

if (!function_exists('_cfg')) {
    function _cfg($name, $default = null) {
        if (defined($name)) return constant($name);
        $env = getenv($name);
        if ($env !== false) return $env;
        return $default;
    }
}

defined('OPENAI_API_KEY') || define('OPENAI_API_KEY',  _cfg('OPENAI_API_KEY', ''));
defined('OPENAI_MODEL')   || define('OPENAI_MODEL',    _cfg('OPENAI_MODEL', 'gpt-4o-mini'));
defined('OPENAI_MODERATION_MODEL') || define('OPENAI_MODERATION_MODEL', _cfg('OPENAI_MODERATION_MODEL', 'omni-moderation-latest'));
defined('AI_MODERATION_THRESHOLD') || define('AI_MODERATION_THRESHOLD', (float)_cfg('AI_MODERATION_THRESHOLD', 0.80));
defined('AI_RECOMMEND_LIMIT') || define('AI_RECOMMEND_LIMIT', (int)_cfg('AI_RECOMMEND_LIMIT', 10));
defined('TRANSLATE_API_URL') || define('TRANSLATE_API_URL', _cfg('TRANSLATE_API_URL', 'https://libretranslate.com/translate'));
defined('TRANSLATE_API_KEY') || define('TRANSLATE_API_KEY', _cfg('TRANSLATE_API_KEY', ''));
?>
