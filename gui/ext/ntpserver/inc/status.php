<?php
require_once __DIR__ . '/translate.php';
//	what the tabs "Information" and "Log" show

//	the sources of the time as ntpq prints them, or why there are none
function ntpserver_info_text(string $folder): string {
	global $config;

	if(empty($config['ntpd']['enable'])):
		return ntpserver_t('NTP server is disabled.');
	endif;
	if(mwexec('/bin/sh ' . escapeshellarg($folder . '/ntpserver-rc') . ' onestatus') !== 0):
		return ntpserver_t('NTP server is enabled but it is not running.');
	endif;
//	peers of the daemon, the one marked with * sets the clock
	$output = [];
	exec('/usr/bin/ntpq -p 2>&1',$output);
	$updated = sprintf('%s: %s',ntpserver_t('Updated'),date('H:i:s'));
	return $updated . "\n\n" . implode("\n",$output);
}

//	One line which says how the server is, from the text of ntpserver_info_text: ['text' => ..., 'ok' => ...]
function ntpserver_summary(string $information,bool $localclock = false): array {
	$lines = explode("\n",$information);
	if(count($lines) === 1):
		return ['text' => $information,'ok' => false];
	endif;
	foreach($lines as $line):
//		the source which sets the clock is marked with * or, for a pulse signal, with o
		if(!preg_match('/^[*o](\S.*)$/',$line,$match)):
			continue;
		endif;
		$column = preg_split('/\s+/',trim($match[1]));
		if(count($column) < 10):
			continue;
		endif;
		return [
			'text' => sprintf(ntpserver_t('Synchronized with %s (stratum %s), offset %s ms'),$column[0],$column[2],$column[count($column) - 2]),
			'ok' => true
		];
	endforeach;
	$text = ntpserver_t('Not synchronized with any time server yet. After a start it takes a few minutes.');
	if($localclock):
		$text .= ' ' . ntpserver_t('Meanwhile the clients get the time of this host.');
	endif;
	return ['text' => $text,'ok' => false];
}

//	The lines of ntpd in those of the system log, without host and process: "date time  message"
function ntpserver_log_filter(array $lines,int $max = 200): array {
	$found = [];
	foreach($lines as $line):
		if(preg_match('/^(\w{3} +\d+ [\d:]+) .*?(?: ntpd \d+ - -| ntpd\[\d+\]:) (.*)$/',rtrim($line),$match)):
			$found[] = $match[1] . '  ' . $match[2];
		endif;
	endforeach;
	return array_slice($found,-$max);
}

//	the system log, System > Advanced > rc.conf may move the logs with clog_logdir
function ntpserver_log_file(): string {
	return rtrim(rc_getenv_ex('clog_logdir','/var/log'),'/') . '/system.log';
}

function ntpserver_log_text(?string $file = null): string {
	$file ??= ntpserver_log_file();
	$lines = [];
//	the logs of XigmaNAS are circular, clog reads them in the order of their messages
	exec('/usr/sbin/clog ' . escapeshellarg($file) . ' 2>/dev/null | /usr/bin/grep -a ntpd',$lines);
	$found = ntpserver_log_filter($lines);
	return $found === [] ? ntpserver_t('The system log has no message of ntpd.') : implode("\n",$found);
}
