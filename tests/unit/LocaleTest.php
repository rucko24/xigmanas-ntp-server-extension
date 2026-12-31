<?php
//	the texts of the pages and their Spanish translation

$texts = function() : array {
	$found = [];
	foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(EXT . '/gui')) as $file):
		if(preg_match('/\.(php|inc)$/',$file->getFilename()) && preg_match_all("/ntpserver_t\('((?:[^'\\\\]|\\\\.)*)'\)/",file_get_contents($file->getPathname()),$match)):
			$found = array_merge($found,$match[1]);
		endif;
	endforeach;
	return array_values(array_unique($found));
};

it('has every text in Spanish, with the same placeholders, also in the compiled file',function() use ($texts) {
	$mo = file_get_contents(EXT . '/gui/ext/ntpserver/locale/es/LC_MESSAGES/ntpserver.mo');
	[,$count,$originals,$translations] = array_values(unpack('V4',substr($mo,4,16)));
	$at = fn(int $table,int $i) : string => substr($mo,...array_reverse(array_values(unpack('V2',substr($mo,$table + 8 * $i,8)))));
	$spanish = [];
	for($i = 0; $i < $count; $i++):
		$spanish[$at($originals,$i)] = $at($translations,$i);
	endfor;
	expect($texts())->not->toBeEmpty();
	foreach($texts() as $text):
		expect($spanish)->toHaveKey($text)
			->and(substr_count($spanish[$text],'%s'))->toBe(substr_count($text,'%s'));
	endforeach;
});
