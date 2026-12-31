<?php
$client = ['//system/ntp/enable' => '1','//system/ntp/timeservers' => 'pool.ntp.org time.example.com'];

//	ntpserver-rc
it('takes the upstream servers from System > General',function() use ($client) {
	expect(ntpd_conf($client))
		->toContain('pool pool.ntp.org iburst')
		->toContain('server time.example.com iburst');
});

it('has no upstream server while NTP is disabled in System > General',function() {
	$config = ntpd_conf(['//system/ntp/timeservers' => 'pool.ntp.org']);
	expect(preg_grep('/^(pool|server) /',$config))->toBeEmpty();
});

it('prefers its own time servers, with or without NTP in System > General',function() use ($client) {
	$own = ['//ntpd/timeservers' => 'de.pool.ntp.org 192.0.2.7'];
	foreach([$own,$own + $client] as $config):
		expect(array_values(preg_grep('/^(pool|server) /',ntpd_conf($config))))
			->toBe(['pool de.pool.ntp.org iburst','server 192.0.2.7 iburst']);
	endforeach;
});

it('lets every client ask for the time but not query or change the server',function() {
	expect(ntpd_conf([]))->toContain('restrict default limited kod nomodify notrap nopeer noquery');
});

it('ignores clients outside the allowed networks',function() {
	expect(ntpd_conf(['//ntpd/allow' => '192.168.1.0/24 10.1.2.3 172.16.0.0/12 fd00::/64 fd00::1']))
		->toContain('restrict default ignore')
		->toContain('restrict source nomodify notrap noquery')
		->toContain('restrict 192.168.1.0 mask 255.255.255.0 nomodify notrap nopeer noquery')
		->toContain('restrict 10.1.2.3 mask 255.255.255.255 nomodify notrap nopeer noquery')
		->toContain('restrict 172.16.0.0 mask 255.240.0.0 nomodify notrap nopeer noquery')
		->toContain('restrict fd00:: mask ffff:ffff:ffff:ffff:0:0:0:0 nomodify notrap nopeer noquery')
		->toContain('restrict fd00::1 mask ffff:ffff:ffff:ffff:ffff:ffff:ffff:ffff nomodify notrap nopeer noquery');
});

it('serves the system clock without upstream only on request',function() {
	expect(ntpd_conf([]))->not->toContain('tos orphan 10')
		->and(ntpd_conf(['//ntpd/localclock' => '1']))->toContain('tos orphan 10');
});

it('appends the additional parameters line by line',function() {
	$config = ntpd_conf(['//ntpd/auxparam[1]' => 'leapfile /etc/leap','//ntpd/auxparam[2]' => 'broadcast 192.168.1.255']);
	expect(array_slice($config,-2))->toBe(['leapfile /etc/leap','broadcast 192.168.1.255']);
});

//	/etc/rc.conf.d/ntpdate
it('lets ntpdate set the date only while the NTP server is not running',function() {
	expect(ntpdate_program(false))->toBe('ntpdate')
		->and(ntpdate_program(true))->toBe('/usr/bin/true');
});
