<?php
/**
 * Loader sederhana untuk file .env
 * Environment variable dari server/hosting selalu menang atas isi file .env.
 */
if (!function_exists('env')) {
    function env($key, $default = null)
    {
        static $loaded = false;
        static $vars = [];

        if (!$loaded) {
            $loaded = true;
            $file = __DIR__ . '/../.env';
            if (is_readable($file)) {
                foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                        continue;
                    }
                    [$k, $v] = explode('=', $line, 2);
                    $k = trim($k);
                    $v = trim($v);
                    if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
                        $v = substr($v, 1, -1);
                    }
                    $vars[$k] = $v;
                }
            }
        }

        $fromServer = getenv($key);
        if ($fromServer !== false && $fromServer !== '') {
            return $fromServer;
        }
        foreach ([$_ENV, $_SERVER] as $sumber) {
            if (isset($sumber[$key]) && is_string($sumber[$key]) && $sumber[$key] !== '') {
                return $sumber[$key];
            }
        }
        return array_key_exists($key, $vars) ? $vars[$key] : $default;
    }
}
