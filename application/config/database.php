<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| DATABASE CONNECTIVITY SETTINGS (Neon PostgreSQL via .env)
| -------------------------------------------------------------------
*/
$active_group = 'default';
$query_builder = TRUE;

$db_host = getenv('DB_HOST') ?: '';
$db_options = getenv('DB_OPTIONS') ?: '';
if ($db_options !== '')
{
	$db_options = urldecode($db_options);
}
elseif (preg_match('/^([^.]+?)(?:-pooler)?\..+\.neon\.tech$/i', $db_host, $matches))
{
	$db_options = 'endpoint='.$matches[1];
}

$db['default'] = array(
	'dsn'	=> '',
	'hostname' => $db_host,
	'username' => getenv('DB_USER') ?: '',
	'password' => getenv('DB_PASSWORD') ?: '',
	'database' => getenv('DB_NAME') ?: 'neondb',
	'dbdriver' => 'postgre',
	'port' => getenv('DB_PORT') ?: '5432',
	'sslmode' => getenv('DB_SSLMODE') ?: 'require',
	'options' => $db_options,
	'dbprefix' => '',
	'pconnect' => FALSE,
	'db_debug' => (ENVIRONMENT !== 'production'),
	'cache_on' => FALSE,
	'cachedir' => '',
	'char_set' => 'utf8',
	'dbcollat' => '',
	'swap_pre' => '',
	'encrypt' => FALSE,
	'compress' => FALSE,
	'stricton' => FALSE,
	'failover' => array(),
	'save_queries' => TRUE
);
