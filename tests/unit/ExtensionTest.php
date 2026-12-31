<?php
$read = fn(string $file) : string => file_get_contents(EXT . '/' . $file);

it('has the version of the newest entry of the changelog',function() use ($read) {
	expect($read('CHANGELOG'))->toStartWith(trim($read('version')) . '.');
});

it('can delete everything which GitHub puts in its folder',function() use ($read) {
	preg_match('/case "\$\{_entry##\*\/\}" in\n\t*(.*?)\) ;;/',$read('ntpserver-init'),$match);
	$allowed = explode('|',$match[1]);
	exec('git -C ' . escapeshellarg(EXT) . ' ls-files',$files);
	foreach($files as $file):
		$entry = explode('/',$file)[0];
		expect(array_filter($allowed,fn($pattern) => fnmatch($pattern,$entry)))->not->toBeEmpty("$entry would keep the folder");
	endforeach;
});

it('accepts addresses and networks and nothing else',function() {
	$core = getenv('XIGMANAS_SRC');
	if(!is_string($core) || !is_dir("$core/etc/inc/common/properties")):
		$this->markTestSkipped('XIGMANAS_SRC has to point to the sources of XigmaNAS');
	endif;
	spl_autoload_register(function(string $class) use ($core) {
		$file = "$core/etc/inc/" . str_replace('\\','/',$class) . '.php';
		if(str_starts_with($class,'common\\') && is_file($file)) require_once $file;
	});
	require_once EXT . '/gui/ext/ntpserver/inc/grid_properties.php';
	require_once EXT . '/gui/ext/ntpserver/inc/setting_properties.php';
	$allow = (new ntpserver\setting_properties())->get_allow();
	expect($allow->validate_value('  192.168.1.0/24   10.0.0.1 fd00::/64 '))->toBe('192.168.1.0/24 10.0.0.1 fd00::/64')
		->and($allow->validate_value(''))->toBe('');
	foreach(['host.example.com','192.168.1.0/33','fd00::/129','192.168.1.0/','10.0.0.1;reboot','300.0.0.1'] as $value):
		expect($allow->validate_value($value))->toBeNull();
	endforeach;
});

it('accepts host names and addresses as time servers',function() {
	$core = getenv('XIGMANAS_SRC');
	if(!is_string($core) || !is_dir("$core/etc/inc/common/properties")):
		$this->markTestSkipped('XIGMANAS_SRC has to point to the sources of XigmaNAS');
	endif;
	spl_autoload_register(function(string $class) use ($core) {
		$file = "$core/etc/inc/" . str_replace('\\','/',$class) . '.php';
		if(str_starts_with($class,'common\\') && is_file($file)) require_once $file;
	});
	require_once EXT . '/gui/ext/ntpserver/inc/grid_properties.php';
	require_once EXT . '/gui/ext/ntpserver/inc/setting_properties.php';
	$servers = (new ntpserver\setting_properties())->get_timeservers();
	expect($servers->validate_value('  DE.pool.ntp.org   192.0.2.7 2001:db8::1 ntp1 '))->toBe('de.pool.ntp.org 192.0.2.7 2001:db8::1 ntp1')
		->and($servers->validate_value(''))->toBe('');
	foreach(['300.0.0.1','a.example.com,b.example.com','host;reboot','*.example.com','-x.example.com'] as $value):
		expect($servers->validate_value($value))->toBeNull();
	endforeach;
});

it('downloads with fetch when curl fails and keeps what was wrong',function() use ($read) {
	preg_match('/^download\(\) \{.*?^\}/ms',$read('ntpserver-init'),$function);
	$work = sys_get_temp_dir() . '/ntpserver-' . bin2hex(random_bytes(6));
	mkdir($work,0700);
	$run = function(string $fetch) use ($work,$function) : array {
		file_put_contents("$work/curl","#!/bin/sh\necho 'curl: no route' >&2\nexit 7\n");
		file_put_contents("$work/fetch","#!/bin/sh\n$fetch\n");
		file_put_contents("$work/sleep","#!/bin/sh\n");
		foreach(['curl','fetch','sleep'] as $name) chmod("$work/$name",0700);
		@unlink("$work/out");
		exec('PATH=' . escapeshellarg($work) . ':$PATH /bin/sh -c ' . escapeshellarg($function[0] . "\ndownload http://example.invalid 0 '$work/out'"),$output,$code);
		return [$code,trim((string)@file_get_contents("$work/out")),trim((string)@file_get_contents("$work/out.error"))];
	};
//	fetch -q -r -T 30 -o FILE URL
	expect($run('echo package > "$6"'))->toBe([0,'package','']);
	[$code,,$error] = $run("echo 'fetch: refused' >&2; exit 1");
	expect($code)->toBe(1)->and($error)->toBe('fetch: refused');
	exec('rm -rf ' . escapeshellarg($work));
});
