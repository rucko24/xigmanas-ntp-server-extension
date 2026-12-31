<?php
$header = ['     remote           refid      st t when poll reach   delay   offset  jitter','=========='];
$source = '*time.example.co 10.1.1.1         2 u   37   64    1   16.368   +1.122   1.134';
$other = '+time.other.net  10.1.1.2         3 u   36   64    1   14.597   +3.351   0.675';

it('says that the server is disabled and runs nothing',function() {
	expect(ntp_info([]))->toBe('NTP server is disabled.')
		->and($GLOBALS['ntp_commands'])->toBeEmpty();
});

it('says that an enabled server is not running',function() {
	expect(ntp_info(['enable' => true],false))->toBe('NTP server is enabled but it is not running.')
		->and($GLOBALS['ntp_commands'])->toBe(["/bin/sh '/ext/ntpserver-rc' onestatus"]);
});

it('shows the peers as ntpq prints them',function() {
	$peers = ['     remote           refid      st','==========','*ntp.example.com .GPS.          1'];
	expect(ntp_info(['enable' => true],true,$peers))
		->toStartWith('Updated: ')
		->toEndWith("\n\n" . implode("\n",$peers))
		->and($GLOBALS['ntp_commands'][1])->toBe('/usr/bin/ntpq -p 2>&1');
});

it('names the source which sets the clock',function() use ($header,$source,$other) {
	expect(ntpserver_summary(implode("\n",['Updated: 10:00:00','',...$header,$other,$source])))
		->toBe(['text' => 'Synchronized with time.example.co (stratum 2), offset +1.122 ms','ok' => true]);
});

it('says when no source sets the clock yet',function() use ($header,$other) {
	$information = implode("\n",[...$header,$other]);
	expect(ntpserver_summary($information)['ok'])->toBeFalse()
		->and(ntpserver_summary($information)['text'])->toStartWith('Not synchronized')
		->and(ntpserver_summary($information,true)['text'])->toEndWith('the time of this host.');
});

it('repeats why there are no sources',function() {
	expect(ntpserver_summary('NTP server is disabled.'))->toBe(['text' => 'NTP server is disabled.','ok' => false]);
});

it('keeps only the messages of ntpd of the system log',function() {
	$lines = [
		'Dec 30 19:15:40 nas 1 2026-12-30T19:15:40+01:00 nas.local root 9556 - - Upgrade: Remove obsolete file etc/rc.d/ntpd.',
		'Dec 30 19:16:27 nas 1 2026-12-30T19:16:27+01:00 nas.local ntpd 3774 - - ntpd exiting on signal 15 (Terminated)',
		'Dec  1 08:00:00 nas ntpd[77]: leapsecond file expired'
	];
	expect(ntpserver_log_filter($lines))->toBe(['Dec 30 19:16:27  ntpd exiting on signal 15 (Terminated)','Dec  1 08:00:00  leapsecond file expired'])
		->and(ntpserver_log_filter($lines,1))->toBe(['Dec  1 08:00:00  leapsecond file expired']);
});

it('reads the system log where rc.conf puts the logs',function() {
	$GLOBALS['ntp_rc'] = [];
	expect(ntpserver_log_file())->toBe('/var/log/system.log');
	$GLOBALS['ntp_rc'] = ['clog_logdir' => '/mnt/pool/logs/'];
	expect(ntpserver_log_file())->toBe('/mnt/pool/logs/system.log');
	$GLOBALS['ntp_rc'] = [];
});
