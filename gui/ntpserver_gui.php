<?php
/*
	ntpserver_gui.php

	Part of XigmaNAS® (https://www.xigmanas.com).
	Copyright © 2018-2026 XigmaNAS® <info@xigmanas.com>.
	All rights reserved.

	Redistribution and use in source and binary forms, with or without
	modification, are permitted provided that the following conditions are met:

	1. Redistributions of source code must retain the above copyright notice, this
	   list of conditions and the following disclaimer.

	2. Redistributions in binary form must reproduce the above copyright notice,
	   this list of conditions and the following disclaimer in the documentation
	   and/or other materials provided with the distribution.

	THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
	ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
	WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE
	DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR
	ANY DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES
	(INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES;
	LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND
	ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
	(INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS
	SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.

	The views and conclusions contained in the software and documentation are those
	of the authors and should not be interpreted as representing official policies
	of XigmaNAS®, either expressed or implied.
*/

require_once 'autoload.php';
require_once 'auth.inc';
require_once 'guiconfig.inc';
require_once __DIR__ . '/ext/ntpserver/inc/grid_properties.php';
require_once __DIR__ . '/ext/ntpserver/inc/setting_properties.php';
require_once __DIR__ . '/ext/ntpserver/inc/shared_toolbox.php';
require_once __DIR__ . '/ext/ntpserver/inc/setting_toolbox.php';
require_once __DIR__ . '/ext/ntpserver/inc/tabs.php';

use ntpserver\setting_toolbox as toolbox;
use ntpserver\shared_toolbox;

$folder = dirname(realpath(__FILE__),2);
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maintenance'])):
	ntpserver_maintenance_post($folder);
endif;
if(is_ajax()):
	$status['area_refresh'] = ntpserver_info_text($folder);
	$status['summary'] = ntpserver_summary($status['area_refresh'],!empty($config['ntpd']['localclock']));
	$status['log'] = ntpserver_log_text();
	render_ajax($status);
endif;
//	starts, restarts or stops the server as the settings say
$apply = fn() : int => mwexec('/bin/sh ' . escapeshellarg(dirname(realpath(__FILE__),2) . '/ntpserver-init') . ' apply');
//	init indicators
$input_errors = [];
//	preset $savemsg when a reboot is pending
if(file_exists($d_sysrebootreqd_path)):
	$savemsg = get_std_save_message(0);
endif;
//	init properties, sphere and rmo
$cop = toolbox::init_properties();
$sphere = toolbox::init_sphere();
$rmo = toolbox::init_rmo($cop,$sphere);
$cops = [
	$cop->get_allow(),
	$cop->get_auxparam(),
	$cop->get_enable(),
	$cop->get_localclock(),
	$cop->get_timeservers()
];
//	the time servers of the extension, without them those of System > General
$general = isset($config['system']['ntp']['enable']) && !empty($config['system']['ntp']['enable']) ? trim($config['system']['ntp']['timeservers'] ?? '') : '';
$own = trim($config['ntpd']['timeservers'] ?? '');
$upstream = $own !== '' ? $own : $general;
$pending_changes = updatenotify_exists($sphere->get_notifier());
[$page_method,$page_action,$page_mode] = $rmo->validate();
switch($page_method):
	case 'SESSION':
		switch($page_action):
			case $sphere->get_script()->get_basename():
				$retval = filter_var($_SESSION[$sphere->get_script()->get_basename()],FILTER_VALIDATE_INT,['options' => ['default' => 0]]);
				unset($_SESSION['submit'],$_SESSION[$sphere->get_script()->get_basename()]);
				$savemsg = get_std_save_message($retval);
				if($retval !== 0):
					$page_action = 'edit';
					$page_mode = PAGE_MODE_EDIT;
				else:
					$page_action = 'view';
					$page_mode = PAGE_MODE_VIEW;
				endif;
				break;
		endswitch;
		break;
	case 'POST':
		switch($page_action):
			case 'apply':
				$retval = 0;
				$retval |= updatenotify_process($sphere->get_notifier(),$sphere->get_notifier_processor());
				config_lock();
				$retval |= $apply();
				config_unlock();
				$_SESSION['submit'] = $sphere->get_script()->get_basename();
				$_SESSION[$sphere->get_script()->get_basename()] = $retval;
				header($sphere->get_script()->get_location());
				exit;
				break;
			case 'restart':
				$retval = 0;
				$name = $cop->get_enable()->get_name();
				$sphere->grid[$name] ??= false;
				if($sphere->grid[$name] && !$pending_changes):
					config_lock();
					$retval |= $apply();
					config_unlock();
					$_SESSION['submit'] = $sphere->get_script()->get_basename();
					$_SESSION[$sphere->get_script()->get_basename()] = $retval;
					header($sphere->get_script()->get_location());
					exit;
				else:
					$page_action = 'view';
					$page_mode = PAGE_MODE_VIEW;
				endif;
				break;
			case 'disable':
				$retval = 0;
				$name = $cop->get_enable()->get_name();
				$sphere->grid[$name] ??= false;
				if($sphere->grid[$name]):
					$sphere->grid[$name] = false;
					write_config();
					config_lock();
					$retval |= $apply();
					config_unlock();
					$_SESSION['submit'] = $sphere->get_script()->get_basename();
					$_SESSION[$sphere->get_script()->get_basename()] = $retval;
					header($sphere->get_script()->get_location());
					exit;
				else:
					$page_action = 'view';
					$page_mode = PAGE_MODE_VIEW;
				endif;
				break;
			case 'enable':
				$retval = 0;
				$name = $cop->get_enable()->get_name();
				$sphere->grid[$name] ??= false;
				$sphere->grid['localclock'] ??= false;
				if($sphere->grid[$name] || $pending_changes || (($upstream === '') && !$sphere->grid['localclock'])):
					$page_action = 'view';
					$page_mode = PAGE_MODE_VIEW;
				else:
					$sphere->grid[$name] = true;
					write_config();
					config_lock();
					$retval |= $apply();
					config_unlock();
					$_SESSION['submit'] = $sphere->get_script()->get_basename();
					$_SESSION[$sphere->get_script()->get_basename()] = $retval;
					header($sphere->get_script()->get_location());
					exit;
				endif;
				break;
		endswitch;
		break;
endswitch;
//	validate
switch($page_action):
	case 'edit':
	case 'view':
		$source = $sphere->grid;
		foreach($cops as $cops_element):
			$name = $cops_element->get_name();
			switch($cops_element->get_input_type()):
				case $cops_element::INPUT_TYPE_TEXTAREA:
					if(array_key_exists($name,$source) && is_array($source[$name])):
						$source[$name] = implode("\n",$source[$name]);
					endif;
					break;
			endswitch;
			$sphere->row[$name] = $cops_element->validate_array_element($source);
			if(is_null($sphere->row[$name])):
				if(array_key_exists($name,$source) && is_scalar($source[$name])):
					$sphere->row[$name] = $source[$name];
				else:
					$sphere->row[$name] = $cops_element->get_defaultvalue();
				endif;
			endif;
		endforeach;
		break;
	case 'save':
		$source = $_POST;
		foreach($cops as $cops_element):
			$name = $cops_element->get_name();
			$sphere->row[$name] = $cops_element->validate_input();
			if(is_null($sphere->row[$name])):
				$input_errors[] = $cops_element->get_message_error();
				if(array_key_exists($name,$source) && is_scalar($source[$name])):
					$sphere->row[$name] = $source[$name];
				else:
					$sphere->row[$name] = $cops_element->get_defaultvalue();
				endif;
			endif;
		endforeach;
		if($sphere->row['enable'] && (trim((string)$sphere->row['timeservers']) === '') && ($general === '') && !$sphere->row['localclock']):
			$input_errors[] = ntpserver_t('Enter a time server or serve the system clock, otherwise there is no time to serve.');
		endif;
		if(empty($input_errors)):
			foreach($cops as $cops_element):
				$name = $cops_element->get_name();
				switch($cops_element->get_input_type()):
					case $cops_element::INPUT_TYPE_TEXTAREA:
						$sphere->row[$name] = array_map(fn($element) => trim($element,"\n\r\t"),explode("\n",$sphere->row[$name]));
						break;
				endswitch;
				$sphere->grid[$name] = $sphere->row[$name];
			endforeach;
			write_config();
			updatenotify_set($sphere->get_notifier(),UPDATENOTIFY_MODE_MODIFIED,'SERVICE',$sphere->get_notifier_processor());
			header($sphere->get_script()->get_location());
			exit;
		else:
			$page_mode = PAGE_MODE_EDIT;
		endif;
		break;
endswitch;
//	determine final page mode and calculate readonly flag
[$page_mode,$is_readonly] = calc_skipviewmode($page_mode);
$is_enabled = $sphere->row[$cop->get_enable()->get_name()];
$is_running = (mwexec('/bin/sh ' . escapeshellarg(dirname(realpath(__FILE__),2) . '/ntpserver-rc') . ' onestatus') === 0);
$is_running_message = $is_running ? ntpserver_t('Yes') : ntpserver_t('No');
$input_errors_found = count($input_errors) > 0;
$document = new_page($sphere->get_page_title(),$sphere->get_script()->get_scriptname());
//	add tab navigation
shared_toolbox::add_tabnav($document);
//	get areas
$body = $document->getElementById('main');
$pagecontent = $document->getElementById('pagecontent');
//	create data area
$content = $pagecontent->add_area_data();
//	the settings are one tab, the others follow them
$settings = $content->addDIV(['data-ntpserver-tab' => 'global']);
//	display information, warnings and errors
$settings->
	ins_input_errors($input_errors)->
	ins_info_box($savemsg)->
	ins_error_box($errormsg);
if($pending_changes && !$input_errors_found):
	$settings->ins_config_has_changed_box();
endif;
//	add content
$tds = $settings->add_table_data_settings();
$tds->ins_colgroup_data_settings();
$thead = $tds->addTHEAD();
$title = ntpserver_t('Network Time Protocol Server');
switch($page_mode):
	case PAGE_MODE_VIEW:
		$thead->c2_titleline($title);
		break;
	case PAGE_MODE_EDIT:
		$thead->c2($cop->get_enable(),$sphere,false,$is_readonly,$title);
		break;
endswitch;
$rows = $tds->addTBODY();
$rows->c2_textinfo('running',ntpserver_t('Service Active'),$is_running_message);
//	which servers are asked, with the way to the page where those of XigmaNAS are written
$used = match(true) {
	$upstream === '' => ntpserver_t('None, see'),
	$own === '' => sprintf(ntpserver_t('%s, from'),$upstream),
	default => sprintf(ntpserver_t('%s, instead of those of'),$upstream)
};
$cell = $rows->addTR()->insTDwC('celltag',ntpserver_t('Time Servers in use'))->addTDwC('celldata');
$cell->addElement('span',['id' => 'upstream'],$used . ' ');
$cell->addElement('a',['href' => 'system.php'],ntpserver_t('System > General'));
$rows->
	c2($cop->get_timeservers(),$sphere,false,$is_readonly)->
	c2($cop->get_localclock(),$sphere,false,$is_readonly)->
	c2($cop->get_allow(),$sphere,false,$is_readonly)->
	c2($cop->get_auxparam(),$sphere,false,$is_readonly);
//	where the extension comes from
$repository = 'https://github.com/rucko24/xigmanas-ntp-server-extension';
$remark = $settings->add_area_remarks();
$remark->addDIV(['id' => 'remark_note'])->addElement('strong',['class' => 'red'],ntpserver_t('Note') . ':');
$remark->addDIV([],ntpserver_t('For general information visit the following link(s):'));
$remark->addDIV(['id' => 'enumeration'])->addElement('ul')->addElement('li')->
	addElement('a',['href' => $repository,'target' => '_blank','rel' => 'noopener noreferrer'],ntpserver_t('NTP Server extension on GitHub: source code, releases and problems.'));
//	add buttons
$buttons = $document->add_area_buttons();
switch($page_mode):
	case PAGE_MODE_VIEW:
		$buttons->ins_button_edit();
		if($pending_changes && $is_enabled):
			$buttons->ins_button_enadis(!$is_enabled);
		elseif(!$pending_changes):
			$buttons->ins_button_enadis(!$is_enabled);
			$buttons->ins_button_restart($is_enabled);
		endif;
		break;
	case PAGE_MODE_EDIT:
		$buttons->ins_button_save();
		$buttons->ins_button_cancel();
		break;
endswitch;
//	the tab "Information"
$text = ntpserver_info_text($folder);
$summary = ntpserver_summary($text,!empty($config['ntpd']['localclock']));
$information = $content->addDIV(['data-ntpserver-tab' => 'information','hidden' => 'hidden']);
$rows = $information->
	add_table_data_settings()->
		push()->
		ins_colgroup_data_settings()->
		addTHEAD()->
			c2_titleline(ntpserver_t('NTP Server Status'))->
		pop()->
		addTBODY();
$rows->
	addTR()->
		insTDwC('celltag',ntpserver_t('State'))->
		addTDwC('celldata')->
			addElement('span',['id' => 'ntpserver_summary','style' => 'font-weight: bold; color: ' . ($summary['ok'] ? '#007000' : '#c00000')],htmlspecialchars($summary['text'],ENT_NOQUOTES));
$rows->
	addTR()->
		insTDwC('celltag',ntpserver_t('Information'))->
		addTDwC('celldata')->
			addElement('pre',['class' => 'cmdoutput'])->
				addElement('span',['id' => 'area_refresh'],htmlspecialchars($text,ENT_NOQUOTES));
//	the tab "Log"
$content->
	addDIV(['data-ntpserver-tab' => 'log','hidden' => 'hidden'])->
		add_table_data_settings()->
			push()->
			ins_colgroup_data_settings()->
			addTHEAD()->
				c2_titleline(ntpserver_t('Messages of ntpd in the system log'))->
			pop()->
			addTBODY()->
				addTR()->
					insTDwC('celltag',ntpserver_t('Log'))->
					addTDwC('celldata')->
						addElement('pre',['class' => 'cmdoutput','id' => 'ntpserver_log_box'])->
							addElement('span',['id' => 'ntpserver_log'],htmlspecialchars(ntpserver_log_text(),ENT_NOQUOTES));
//	the tab "Maintenance" is written as text, it takes the place of this element
$content->addDIV(['id' => 'ntpserver_maintenance']);
$body->add_js_document_ready('var backToTopText = ' . json_encode(ntpserver_t('Back to top'),JSON_HEX_TAG) . ";\n" . <<<'EOJ'
	var gui = new GUI;
	gui.recall(5000,5000,'ntpserver_gui.php',null,function(data) {
		$('#area_refresh').text(data.area_refresh);
		$('#ntpserver_summary').text(data.summary.text).css('color',data.summary.ok ? '#007000' : '#c00000');
		if($('#ntpserver_log').text() !== data.log) {
			$('#ntpserver_log').text(data.log);
		}
	});
//	back to the first line of the log, as in the Bastille extension
	var backToTop = $('<button type="button" id="back-to-top"><svg class="back-to-top-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>')
		.attr({ title: backToTopText, 'aria-label': backToTopText })
		.appendTo('body');
	var box = $('#ntpserver_log_box');
	var arrow = function() {
		backToTop.toggleClass('visible',box.is(':visible') && box.scrollTop() > 300);
	};
	box.on('scroll',arrow);
//	what surrounds the log is not the same in every browser: measure it, so that only the log scrolls
	var fit = function() {
		if(!box.is(':visible')) {
			return;
		}
		var pre = box[0], frame = box.closest('#area_data_frame')[0], position = pre.scrollTop;
		frame.scrollTop = 0;
//		first too tall, then what is after it can be told from the empty space
		pre.style.setProperty('--ntpserver-log-height',frame.clientHeight + 'px');
		var above = pre.getBoundingClientRect().top - frame.getBoundingClientRect().top;
		var after = frame.scrollHeight - above - pre.offsetHeight;
		pre.style.setProperty('--ntpserver-log-height',Math.floor(frame.clientHeight - above - after) - 1 + 'px');
		pre.scrollTop = position;
	};
//	the window changes its size, and so does the frame when something else takes room
	if(window.ResizeObserver && box.length) {
		new ResizeObserver(fit).observe(box.closest('#area_data_frame')[0]);
	}
	backToTop.on('click',function() {
		box[0].scrollTo({ top: 0, behavior: 'smooth' });
	});
	var show = function(name) {
		if($('div[data-ntpserver-tab="' + name + '"]').length === 0) {
			name = 'global';
		}
		$('div[data-ntpserver-tab]').each(function() {
			$(this).prop('hidden',$(this).attr('data-ntpserver-tab') !== name);
		});
//		the buttons below the page belong to the settings
		$('#submit.outer-frame-trbl').toggle(name === 'global');
		$('#tabnav a').each(function() {
			var mine = $(this).attr('href') === '#' + name;
			$(this).parent().toggleClass('tabact',mine).toggleClass('tabinact',!mine);
		});
		fit();
		arrow();
	};
	$('#tabnav a').on('click',function(event) {
		event.preventDefault();
//		XigmaNAS shows its spinner on a click in a tab bar, it waits for a new page
		event.stopPropagation();
		history.replaceState(null,'',$(this).attr('href'));
		show($(this).attr('href').substring(1));
	});
	show(window.location.hash.substring(1));
EOJ
);
ob_start();
$document->render();
$css = '/ext/ntpserver/css/ntpserver.css';
$link = sprintf('<link href="%s?v=%d" rel="stylesheet" type="text/css">',$css,(int)@filemtime(__DIR__ . $css));
echo preg_replace_callback('#<div id="ntpserver_maintenance">\s*</div>#',fn() => ntpserver_maintenance_tab($folder),str_replace('</head>',$link . '</head>',ob_get_clean()),1);
