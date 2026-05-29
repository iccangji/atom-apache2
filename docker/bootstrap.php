<?php

define('_ATOM_DIR', '/var/www/html');
define('_ETC_DIR', '/etc');

function getenv_default($name, $default)
{
    $value = getenv($name);

    return false === $value ? $default : $value;
}

function getenv_or_fail($name)
{
    $value = getenv($name);

    if (false === $value) {
        echo "Environment variable {$name} is not defined!\n";
        exit(1);
    }

    return $value;
}

function get_host_and_port($value, $default_port)
{
    $parts = explode(':', $value);

    if (count($parts) === 1) {
        $parts[1] = $default_port;
    }

    return [
        'host' => $parts[0],
        'port' => $parts[1]
    ];
}

$CONFIG = [
    'atom.development_mode' => filter_var(getenv_default('ATOM_DEVELOPMENT_MODE', false), FILTER_VALIDATE_BOOLEAN),
    'atom.coverage' => filter_var(getenv_default('ATOM_COVERAGE', false), FILTER_VALIDATE_BOOLEAN),

    'atom.elasticsearch_host' => getenv_or_fail('ATOM_ELASTICSEARCH_HOST'),
    'atom.memcached_host' => getenv_or_fail('ATOM_MEMCACHED_HOST'),
    'atom.gearmand_host' => getenv_or_fail('ATOM_GEARMAND_HOST'),

    'atom.mysql_dsn' => getenv_or_fail('ATOM_MYSQL_DSN'),
    'atom.mysql_username' => getenv_or_fail('ATOM_MYSQL_USERNAME'),
    'atom.mysql_password' => getenv_or_fail('ATOM_MYSQL_PASSWORD'),

    'atom.debug_ip' => getenv_default('ATOM_DEBUG_IP', ''),

    'php.max_execution_time' => getenv_default('ATOM_PHP_MAX_EXECUTION_TIME', '120'),
    'php.max_input_time' => getenv_default('ATOM_PHP_MAX_INPUT_TIME', '120'),
    'php.memory_limit' => getenv_default('ATOM_PHP_MEMORY_LIMIT', '512M'),
    'php.post_max_size' => getenv_default('ATOM_PHP_POST_MAX_SIZE', '72M'),
    'php.upload_max_filesize' => getenv_default('ATOM_PHP_UPLOAD_MAX_FILESIZE', '64M'),
    'php.max_file_uploads' => getenv_default('ATOM_PHP_MAX_FILE_UPLOADS', '20'),
    'php.date.timezone' => getenv_default('ATOM_PHP_DATE_TIMEZONE', 'Asia/Jakarta'),
];

//
// settings.yml
//

if (!file_exists(_ATOM_DIR . '/apps/qubit/config/settings.yml')) {
    copy(
        _ATOM_DIR . '/apps/qubit/config/settings.yml.tmpl',
        _ATOM_DIR . '/apps/qubit/config/settings.yml'
    );
}

//
// propel.ini
//

@unlink(_ATOM_DIR . '/config/propel.ini');

copy(
    _ATOM_DIR . '/config/propel.ini.tmpl',
    _ATOM_DIR . '/config/propel.ini'
);

//
// gearman.yml
//

$gearman_yml = <<<YML
all:
  servers:
    default: {$CONFIG['atom.gearmand_host']}
YML;

@unlink(_ATOM_DIR . '/apps/qubit/config/gearman.yml');

file_put_contents(
    _ATOM_DIR . '/apps/qubit/config/gearman.yml',
    $gearman_yml
);

//
// app.yml
//

if (!file_exists(_ATOM_DIR . '/apps/qubit/config/app.yml')) {

    $parts = get_host_and_port(
        $CONFIG['atom.memcached_host'],
        11211
    );

    $app_yml = <<<YML
all:
  upload_limit: -1
  download_timeout: 10

  cache_engine: sfMemcacheCache

  cache_engine_param:
    host: {$parts['host']}
    port: {$parts['port']}
    prefix: atom
    storeCacheInfo: true
    persistent: true

  read_only: false
  htmlpurifier_enabled: false
YML;

    file_put_contents(
        _ATOM_DIR . '/apps/qubit/config/app.yml',
        $app_yml
    );
}

//
// factories.yml
//

if (!file_exists(_ATOM_DIR . '/apps/qubit/config/factories.yml')) {

    $parts = get_host_and_port(
        $CONFIG['atom.memcached_host'],
        11211
    );

    $factories_yml = <<<YML
prod:
  storage:
    class: QubitCacheSessionStorage
    param:
      session_name: symfony
      session_cookie_httponly: true
      session_cookie_secure: false

      cache:
        class: sfMemcacheCache
        param:
          host: {$parts['host']}
          port: {$parts['port']}
          prefix: atom
          storeCacheInfo: true
          persistent: true

dev:
  storage:
    class: QubitCacheSessionStorage
    param:
      session_name: symfony
      session_cookie_httponly: true
      session_cookie_secure: false

      cache:
        class: sfMemcacheCache
        param:
          host: {$parts['host']}
          port: {$parts['port']}
          prefix: atom
          storeCacheInfo: true
          persistent: true
YML;

    file_put_contents(
        _ATOM_DIR . '/apps/qubit/config/factories.yml',
        $factories_yml
    );
}

//
// search.yml
//

$parts = get_host_and_port(
    $CONFIG['atom.elasticsearch_host'],
    9200
);

$search_yml = <<<YML
all:
  server:
    host: {$parts['host']}
    port: {$parts['port']}
YML;

@unlink(_ATOM_DIR . '/config/search.yml');

file_put_contents(
    _ATOM_DIR . '/config/search.yml',
    $search_yml
);

//
// config.php
//

$config_php = <<<PHP
<?php

return [
    'all' => [
        'propel' => [
            'class' => 'sfPropelDatabase',
            'param' => [
                'encoding' => 'utf8mb4',
                'persistent' => true,
                'pooling' => true,
                'dsn' => '{$CONFIG['atom.mysql_dsn']}',
                'username' => '{$CONFIG['atom.mysql_username']}',
                'password' => '{$CONFIG['atom.mysql_password']}',
            ],
        ],
    ],
];
PHP;

@unlink(_ATOM_DIR . '/config/config.php');

file_put_contents(
    _ATOM_DIR . '/config/config.php',
    $config_php
);

//
// Apache PHP override
//

$php_ini = <<<INI
max_execution_time = {$CONFIG['php.max_execution_time']}
max_input_time = {$CONFIG['php.max_input_time']}
memory_limit = {$CONFIG['php.memory_limit']}
post_max_size = {$CONFIG['php.post_max_size']}
upload_max_filesize = {$CONFIG['php.upload_max_filesize']}
max_file_uploads = {$CONFIG['php.max_file_uploads']}
date.timezone = {$CONFIG['php.date.timezone']}
expose_php = Off
display_errors = Off
log_errors = On
default_charset = UTF-8
INI;

$apacheIniPath = '/etc/php/8.2/apache2/conf.d/99-atom.ini';

if (is_dir(dirname($apacheIniPath))) {

    @unlink($apacheIniPath);

    file_put_contents(
        $apacheIniPath,
        $php_ini
    );
}

//
// sf symlink
//

$sfLink = _ATOM_DIR . '/sf';

if (!file_exists($sfLink)) {

    @symlink(
        _ATOM_DIR . '/vendor/symfony/data/web/sf',
        $sfLink
    );
}

echo "AtoM configuration generated successfully.\n";
