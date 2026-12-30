<?php

function medbookEnvValues(): array
{
    static $values;
    if (isset($values)) {
        return $values;
    }

    $paths = [];
    $configuredPath = getenv('MEDBOOK_ENV_FILE');
    if ($configuredPath !== false && $configuredPath !== '') {
        $paths[] = $configuredPath;
    }
    $paths[] = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    $paths[] = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'private'
        . DIRECTORY_SEPARATOR . 'medbook' . DIRECTORY_SEPARATOR . '.env';

    $values = [];
    foreach (array_unique($paths) as $path) {
        if (!is_file($path) || !is_readable($path)) {
            continue;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) === 1) {
                $values[$key] = trim($value, "\"'");
            }
        }
        break;
    }

    return $values;
}

function medbookEnv(string $key, string $default = ''): string
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    $values = medbookEnvValues();
    return $values[$key] ?? $default;
}

function medbookAppEnvironment(): string
{
    $environment = strtolower(medbookEnv('APP_ENV', 'local'));
    if (!in_array($environment, ['local', 'hosting'], true)) {
        throw new RuntimeException('APP_ENV must be either local or hosting.');
    }

    return $environment;
}

function medbookAppTimezone(): DateTimeZone
{
    try {
        $timezone = new DateTimeZone(medbookEnv('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'));
        date_default_timezone_set($timezone->getName());
        return $timezone;
    } catch (Exception $exception) {
        throw new RuntimeException('APP_TIMEZONE is invalid.', 0, $exception);
    }
}

if (strtolower(medbookEnv('APP_ENV', 'local')) === 'hosting') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}
