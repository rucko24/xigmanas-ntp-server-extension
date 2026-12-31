<?php
/*
 *	Helpers of the tests. The tests come from those of XigmaNAS for the NTP server (r10931).
 */
define('EXT',dirname(__DIR__));

/*
 *	Runs ntpserver-rc with sh. rc.subr, the configuration and every system command are replaced.
 */
function ntpd_conf(array $config) : array {
	$work = sys_get_temp_dir() . '/ntpserver-' . bin2hex(random_bytes(6));
	mkdir("$work/config",0700,true);
	foreach($config as $xpath => $value):
		file_put_contents("$work/config/" . preg_replace('/[^A-Za-z0-9]/','_',$xpath),$value);
	endforeach;
//	configxml answers from one file for each XPath expression
	file_put_contents("$work/rc.subr",'load_rc_config() { :; }
configxml_file_of() { printf %s "$1" | tr -c \'A-Za-z0-9\' _; }
configxml_isset() { [ -f "$WORK/config/$( configxml_file_of "$1" )" ]; }
configxml_get() { cat "$WORK/config/$( configxml_file_of "$1" )" 2>/dev/null; echo; }
configxml_get_count() { _i=0; while configxml_isset "$1[$(( _i + 1 ))]"; do _i=$(( _i + 1 )); done; echo ${_i}; }
run_rc_command() { eval "\$${1}_cmd"; }
');
	file_put_contents("$work/script",str_replace(
		['. /etc/rc.subr','. /etc/configxml.subr'],
		[". $work/rc.subr",':'],
		file_get_contents(EXT . '/ntpserver-rc')
	));
	$environment = ['PATH' => getenv('PATH'),'WORK' => $work,'ntpd_conffile' => "$work/etc/ntp.conf",'ntpd_dbdir' => "$work/db"];
	$process = proc_open(['/bin/sh',"$work/script",'mkconf'],[1 => ['pipe','w'],2 => ['pipe','w']],$pipes,$work,$environment);
	stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
	proc_close($process);
	$result = is_file("$work/etc/ntp.conf") ? file("$work/etc/ntp.conf",FILE_IGNORE_NEW_LINES) : [];
	exec('rm -rf ' . escapeshellarg($work));
	return $result;
}

//	what ntpdate runs after it has read /etc/rc.conf.d/ntpdate of the extension
function ntpdate_program(bool $ntpd_runs) : string {
	preg_match('/<<- \'EOF\'\n(.*?)\n\t*EOF\n/s',file_get_contents(EXT . '/ntpserver-init'),$match);
	$snippet = str_replace('/bin/pgrep -q -F /var/run/ntpd.pid ntpd',$ntpd_runs ? 'true' : 'false',$match[1]);
	return trim((string)shell_exec('/bin/sh -c ' . escapeshellarg($snippet . "\necho \"\${ntpdate_program:-ntpdate}\"")));
}

/*
 *	Runs ntpserver_info_text. The service check and ntpq are replaced, the commands which would
 *	run are recorded in $GLOBALS['ntp_commands'].
 */
function ntp_info(array $ntpd,bool $running = true,array $peers = []) : string {
	if(!function_exists('ntp_info_test\\ntpserver_info_text')):
		preg_match('/^function ntpserver_info_text\(.*?^}/ms',file_get_contents(EXT . '/gui/ext/ntpserver/inc/status.php'),$function);
		eval('namespace ntp_info_test;
		function gettext($text) { return $text; }
		function mwexec($command) { $GLOBALS["ntp_commands"][] = $command; return $GLOBALS["ntp_running"] ? 0 : 1; }
		function exec($command,&$output) { $GLOBALS["ntp_commands"][] = $command; $output = $GLOBALS["ntp_peers"]; }
		' . $function[0]);
	endif;
	$GLOBALS['config'] = ['ntpd' => $ntpd];
	$GLOBALS['ntp_commands'] = [];
	$GLOBALS['ntp_running'] = $running;
	$GLOBALS['ntp_peers'] = $peers;
	return \ntp_info_test\ntpserver_info_text('/ext');
}

if(!function_exists('gettext')):
	function gettext(string $text) : string { return $text; }
endif;
//	rc.inc of XigmaNAS: a variable of /etc/rc.conf
if(!function_exists('rc_getenv_ex')):
	function rc_getenv_ex(string $name,string $default) : string { return $GLOBALS['ntp_rc'][$name] ?? $default; }
endif;
require_once EXT . '/gui/ext/ntpserver/inc/status.php';
