<?php
//	the extension has its own catalogue, the one of XigmaNAS stays as it is. It is inside gui/ so that
//	the Update of any installed version brings it
bindtextdomain('ntpserver',dirname(__DIR__) . '/locale');
bind_textdomain_codeset('ntpserver','UTF-8');

//	Translation of a text of the extension, the one of XigmaNAS if the extension has none.
function ntpserver_t(string $text): string {
	$own = dgettext('ntpserver',$text);
	return $own === $text ? gettext($text) : $own;
}
