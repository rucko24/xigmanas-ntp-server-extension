<?php
// adds or removes the start task of the extension (System > Advanced > Command Scripts)
require_once 'autoload.php';
require_once 'config.inc';
require_once 'util.inc';

use common\arr;

// php-cgi does not fill argv
$add = getenv('NTP_ACTION') === 'add';
$dir = getenv('NTP_DIR');

$params = &arr::make_branch($config,'rc','param');
$others = array_values(array_filter($params,fn($param) => !str_contains($param['value'] ?? '','/ntpserver-init boot')));
if($add):
	$others[] = [
		'uuid' => uuid(),
		'name' => 'NTP Server Extension',
		'value' => $dir . '/ntpserver-init boot',
		'comment' => 'Start NTP Server',
		'typeid' => '2',
		'enable' => true
	];
endif;
$params = $others;
unset($params);
write_config();
