<?php
//	the tabs "Information" and "Maintenance": they are part of ntpserver_gui.php, the page changes
//	between them without loading again

use common\session;

require_once __DIR__ . '/status.php';

//	answers a button of the maintenance tab and ends, auth.inc has checked the request
function ntpserver_maintenance_post(string $folder): void {
	$script = $folder . '/ntpserver-init';
//	the folder where "ntpserver-init upgrade" tells how far it is
	$upgrade = '/var/run/ntpserver-ext-upgrade';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if(!session::is_admin()):
	http_response_code(403);
	exit;
endif;
//	run it on its own, after the answer has been sent
$detach = function(string $arguments) use ($script) : void {
	$command = sprintf('sleep 1; /bin/sh %s %s',escapeshellarg($script),$arguments);
	exec(sprintf('/usr/sbin/daemon -f /bin/sh -c %s < /dev/null > /dev/null 2>&1',escapeshellarg($command)));
};
$reply = [];
switch($_POST['maintenance']):
	case 'uninstall':
		$detach(isset($_POST['delete_folder']) ? 'remove --delete-folder' : 'remove');
		break;
	case 'upgrade':
		if(trim((string)@file_get_contents($upgrade . '/state')) !== 'running' || time() - (int)@filemtime($upgrade . '/log') > 120):
			@unlink($upgrade . '/state');
			@unlink($upgrade . '/log');
			$detach('upgrade');
		endif;
		break;
	case 'version':
		$part = explode(' ',(string)exec('/bin/sh ' . escapeshellarg($script) . ' version'));
		$reply = ['used' => $part[0] ?? '-','offered' => $part[1] ?? '-'];
		break;
	case 'status':
//		the WebGUI keeps compiled pages for a minute: the new ones have to show at once
		if(trim((string)@file_get_contents($upgrade . '/state')) === 'done' && function_exists('opcache_reset')):
			opcache_reset();
		endif;
		$reply = [
			'state' => trim((string)@file_get_contents($upgrade . '/state')),
			'log' => (string)@file_get_contents($upgrade . '/log')
		];
		break;
endswitch;
echo json_encode($reply,JSON_INVALID_UTF8_SUBSTITUTE);
exit;
}

//	HTML and script of the tab "Maintenance"
function ntpserver_maintenance_tab(string $folder): string {
	$h = fn(string $text) : string => htmlspecialchars($text,ENT_QUOTES);
	$running = mwexec('/bin/sh ' . escapeshellarg($folder . '/ntpserver-rc') . ' onestatus') === 0;
	$texts = [
		'checking' => ntpserver_t('Checking...'),
		'unknown' => ntpserver_t('%s, could not ask GitHub for the newest one'),
		'current' => ntpserver_t('%s, up to date'),
		'newer' => ntpserver_t('%s, version %s is available: use Update'),
		'starting' => ntpserver_t('Starting...'),
		'silent' => ntpserver_t('No answer from the server, load the page again.'),
		'confirm' => ntpserver_t('Uninstall NTP Server?'),
		'removing' => ntpserver_t('NTP Server is being removed. In a few seconds the start page opens.')
	];
//	ntpd comes with XigmaNAS, it says "ntpd 4.2.8p18-a (1)"
	$ntpd = preg_match('/^ntpd (\S+)/',(string)exec('/usr/sbin/ntpd --version 2>&1'),$match) ? $match[1] : '-';
	ob_start();
?>
<div data-ntpserver-tab="maintenance" hidden="hidden">
		<table role="presentation" class="area_data_settings">
			<colgroup><col class="area_data_settings_col_tag"><col class="area_data_settings_col_data"></colgroup>
			<thead><?php html_titleline2(ntpserver_t('NTP Server'),2);?></thead>
			<tbody>
				<tr><td class="celltag"><?=$h(ntpserver_t('Version'));?></td><td class="celldata" id="ntpserver_version"><?=$h($texts['checking']);?></td></tr>
				<tr><td class="celltag">ntpd</td><td class="celldata"><?=$h($ntpd === '-' ? '-' : sprintf(ntpserver_t('%s, part of XigmaNAS'),$ntpd));?></td></tr>
				<tr><td class="celltag"><?=$h(ntpserver_t('Folder'));?></td><td class="celldata"><?=$h($folder);?></td></tr>
				<tr><td class="celltag"><?=$h(ntpserver_t('Service Active'));?></td><td class="celldata"><?=$h($running ? ntpserver_t('Yes') : ntpserver_t('No'));?></td></tr>
				<tr><td class="celltag"></td><td class="celldata"><button type="submit" class="formbtn" data-ntpserver-action="refresh"><?=$h(ntpserver_t('Refresh'));?></button></td></tr>
				<?php html_separator();?>
			</tbody>
		</table>
		<table role="presentation" class="area_data_settings">
			<colgroup><col class="area_data_settings_col_tag"><col class="area_data_settings_col_data"></colgroup>
			<thead><?php html_titleline2(ntpserver_t('Update'),2);?></thead>
			<tbody>
				<tr><td class="celltag"><?=$h(ntpserver_t('Update'));?></td><td class="celldata">
					<?=$h(ntpserver_t('Gets the last release published on GitHub. An interrupted download goes on where it stopped. The settings are kept.'));?>
					<pre id="ntpserver_progress" hidden="hidden"></pre>
				</td></tr>
				<?php html_separator();?>
			</tbody>
		</table>
		<table role="presentation" class="area_data_settings">
			<colgroup><col class="area_data_settings_col_tag"><col class="area_data_settings_col_data"></colgroup>
			<thead><?php html_titleline2(ntpserver_t('Uninstall'),2);?></thead>
			<tbody>
				<tr><td class="celltag"><?=$h(ntpserver_t('Uninstall'));?></td><td class="celldata">
					<?=$h(ntpserver_t('Stops the server, removes the menu and the start task. The settings are kept.'));?><br>
					<label><input type="checkbox" name="delete_folder" value="yes"> <?=$h(ntpserver_t('Also delete the folder of the extension'));?></label>
				</td></tr>
			</tbody>
		</table>
		<div id="submit">
			<button type="submit" class="formbtn" data-ntpserver-action="upgrade"><?=$h(ntpserver_t('Update'));?></button>
			<button type="submit" class="formbtn" data-ntpserver-action="uninstall"><?=$h(ntpserver_t('Uninstall'));?></button>
		</div>
</div>
<script>
//	the buttons work without loading the page again, the form is not sent
$(function() {
	var texts = <?=json_encode($texts,JSON_HEX_TAG | JSON_UNESCAPED_UNICODE);?>;
	var progress = $('#ntpserver_progress');
	var say = function(text) {
		progress.text(text).prop('hidden',false);
	};
	var ask = function(action) {
		var data = new FormData(document.getElementById('iform'));
		data.set('maintenance',action);
		return fetch('ntpserver_gui.php',{ method: 'POST',body: data,credentials: 'same-origin' }).then(function(response) {
			if(!response.ok) {
				throw new Error(response.status);
			}
			return response.json();
		});
	};
	var busy = function(on) {
		$('[data-ntpserver-action]').prop('disabled',on);
	};
	var failed = function() {
		busy(false);
		say(texts.silent);
	};
	var version = function() {
		var cell = $('#ntpserver_version').text(texts.checking).css({ color: '', fontWeight: '' });
		return ask('version').then(function(reply) {
			var old = reply.offered !== '-' && reply.offered !== reply.used;
			var text = reply.offered === '-' ? texts.unknown : (old ? texts.newer : texts.current);
//			red: there is a newer one
			cell.text(text.replace('%s',reply.used).replace('%s',reply.offered)).css({ color: old ? '#c00000' : '', fontWeight: old ? 'bold' : '' });
		}).catch(failed);
	};
	var follow = function(misses) {
		setTimeout(function() {
			ask('status').then(function(status) {
				say(status.log || texts.starting);
				if(status.state === 'done') {
					setTimeout(function() { window.location.reload(); },4000);
				} else if(status.state === 'current' || status.state === 'error') {
					busy(false);
				} else if(misses < 120) {
					follow(misses + 1);
				} else {
					failed();
				}
			}).catch(function() {
				if(misses < 120) {
					follow(misses + 1);
				} else {
					failed();
				}
			});
		},1000);
	};
	$('[data-ntpserver-action]').on('click',function(event) {
		event.preventDefault();
		var action = $(this).attr('data-ntpserver-action');
		if(action === 'refresh') {
			busy(true);
			version().then(function() { busy(false); });
			return;
		}
		if(action === 'uninstall' && !window.confirm(texts.confirm)) {
			return;
		}
		busy(true);
		ask(action).then(function() {
			if(action === 'upgrade') {
				say(texts.starting);
				follow(0);
			} else {
				say(texts.removing);
				setTimeout(function() { window.location.href = 'index.php'; },10000);
			}
		}).catch(failed);
	});
	version();
});
</script>
<?php
	return ob_get_clean();
}
