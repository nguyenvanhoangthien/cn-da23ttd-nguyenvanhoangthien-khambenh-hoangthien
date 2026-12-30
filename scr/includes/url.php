<?php

function medbookBasePath(): string
{
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    return preg_match('~^/CN(?:/|$)~', $scriptName) === 1 ? '/CN' : '';
}

if (!defined('BASE_URL')) {
    define('BASE_URL', medbookBasePath());
}

function medbookUrl(string $path): string
{
    $path = '/' . ltrim($path, '/');
    return BASE_URL . $path;
}

function medbookNormalizeInternalUrl(string $url): string
{
    if (preg_match('~^/CN(?=/|[?#]|$)~', $url) === 1) {
        return medbookBasePath() . substr($url, 3);
    }
    return $url;
}

function medbookRewriteRenderedUrls(string $html): string
{
    return str_replace('/CN/', BASE_URL . '/', $html);
}
