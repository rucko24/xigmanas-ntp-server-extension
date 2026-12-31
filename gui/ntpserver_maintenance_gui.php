<?php
//	up to 1.1.0 the maintenance tab was a page: a page of then still asks here while it updates
require_once 'autoload.php';
require_once 'auth.inc';
require_once 'guiconfig.inc';
require_once __DIR__ . '/ext/ntpserver/inc/tabs.php';

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maintenance'])):
	ntpserver_maintenance_post(dirname(realpath(__FILE__),2));
endif;
header('Location: ntpserver_gui.php#maintenance');
