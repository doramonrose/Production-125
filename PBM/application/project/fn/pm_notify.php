<?php
/**
 * แจ้งเตือนภายนอก (อีเมล CMU + Smart Pharmacy) แบบเดียวกับระบบเบิกจ่าย
 * - ทุกครั้งที่ pm_staff_notify() บันทึกกระดิ่ง จะเข้าคิวส่งอีเมล/Smart ด้วย
 * - pm_turn_watch_schedule(): หลังคำสั่งที่เปลี่ยนสถานะ ตรวจคิวพิจารณาที่เกิดใหม่ (ถึงคิวท่านรับรอง/อนุมัติ ฯลฯ) แล้วแจ้งครั้งเดียวต่อรอบ
 * ทุกอย่างส่งหลังตอบผู้ใช้แล้ว (shutdown + fastcgi_finish_request) และไม่ทำให้งานหลักล้มเหลว
 */

require_once __DIR__ . '/../config/notify.php';

if (!function_exists('pm_notify_bind_db')) {
	function pm_notify_bind_db($db_Project = null, $db_person = null): void
	{
		if ($db_Project instanceof mysqli) {
			$GLOBALS['pm_notify_db_project'] = $db_Project;
		}
		if ($db_person instanceof mysqli) {
			$GLOBALS['pm_notify_db_person'] = $db_person;
		}
	}
}

if (!function_exists('pm_notify_db')) {
	function pm_notify_db(string $which): ?mysqli
	{
		$key = $which === 'person' ? 'pm_notify_db_person' : 'pm_notify_db_project';
		$fallback = $which === 'person' ? 'db_person' : 'db_Project';
		$db = $GLOBALS[$key] ?? ($GLOBALS[$fallback] ?? null);
		return $db instanceof mysqli ? $db : null;
	}
}

if (!function_exists('pm_notify_register_shutdown')) {
	function pm_notify_register_shutdown(): void
	{
		if (!empty($GLOBALS['pm_notify_shutdown_registered'])) {
			return;
		}
		$GLOBALS['pm_notify_shutdown_registered'] = true;
		register_shutdown_function('pm_notify_shutdown_run');
	}
}

/** เข้าคิวส่งอีเมล + Smart ให้ staff (เรียกจาก pm_staff_notify) */
if (!function_exists('pm_notify_queue_external')) {
	function pm_notify_queue_external(int $staffId, string $kind, string $title, string $body = '', string $link = ''): void
	{
		$cfg = pm_notify_config();
		if ($staffId <= 0 || !$cfg['enabled']) {
			return;
		}
		$GLOBALS['pm_notify_staff_this_request'][$staffId] = true;
		$GLOBALS['pm_notify_ext_queue'][] = [
			'staff_id' => $staffId,
			'kind' => $kind,
			'title' => $title,
			'body' => $body,
			'link' => $link,
		];
		pm_notify_register_shutdown();
	}
}

/** ให้ตรวจคิวพิจารณาใหม่หลังตอบผู้ใช้ */
if (!function_exists('pm_turn_watch_schedule')) {
	function pm_turn_watch_schedule($db_Project = null, $db_person = null): void
	{
		if (!pm_notify_config()['enabled']) {
			return;
		}
		pm_notify_bind_db($db_Project, $db_person);
		$GLOBALS['pm_turn_watch_pending'] = true;
		pm_notify_register_shutdown();
	}
}

/** คำสั่ง POST ที่อาจเปลี่ยนคิวพิจารณา (ไม่รวม autosave ทั่วไป) */
if (!function_exists('pm_turn_watch_op_matches')) {
	function pm_turn_watch_op_matches(string $op): bool
	{
		if ($op === '' || preg_match('/^(get_|render_|load_|download_|mark_)/', $op)) {
			return false;
		}
		return (bool)preg_match('/(certify|approve|reject|request_|submit|recall|send|reply|decision|decide|accept|confirm|finalize|rechain|return|cancel|plan_unit|change)/', $op);
	}
}

if (!function_exists('pm_notify_shutdown_run')) {
	function pm_notify_shutdown_run(): void
	{
		if (function_exists('fastcgi_finish_request')) {
			@fastcgi_finish_request();
		}
		@ignore_user_abort(true);
		if (!empty($GLOBALS['pm_turn_watch_pending'])) {
			$GLOBALS['pm_turn_watch_pending'] = false;
			$dbP = pm_notify_db('project');
			$dbS = pm_notify_db('person');
			if ($dbP && $dbS) {
				try {
					pm_turn_watch_run($dbP, $dbS);
				} catch (Throwable $e) {
					error_log('[pm_notify] turn watch: ' . $e->getMessage());
				}
			}
		}
		$queue = $GLOBALS['pm_notify_ext_queue'] ?? [];
		$GLOBALS['pm_notify_ext_queue'] = [];
		if (!empty($queue)) {
			try {
				pm_notify_send_batch($queue);
			} catch (Throwable $e) {
				error_log('[pm_notify] send: ' . $e->getMessage());
			}
		}
	}
}

/** หมวดของการแจ้งเตือนจาก kind — ใช้กับหัวอีเมลและป้ายสถานะ */
if (!function_exists('pm_notify_kind_meta')) {
	function pm_notify_kind_meta(string $kind): array
	{
		$flow = 'ระบบบริหารโครงการ';
		if (strpos($kind, 'include') === 0) {
			$flow = 'พิจารณาแผนงาน';
		} elseif (strpos($kind, 'operate') === 0) {
			$flow = 'อนุมัติโครงการ';
		} elseif (strpos($kind, 'report') === 0) {
			$flow = 'รายงานผล';
		} elseif (strpos($kind, 'change') === 0 || strpos($kind, 'cancel') === 0) {
			$flow = 'เปลี่ยนแปลง/ยกเลิก';
		}
		if (preg_match('/(rejected|returned)$/', $kind)) {
			return ['flow' => $flow, 'badge' => 'รอแก้ไข', 'badge_bg' => '#f59e0b', 'button' => 'เปิดรายการเพื่อแก้ไข'];
		}
		if (preg_match('/(_turn|_plan_turn|resubmit|fix_resent|fix_confirmed)$/', $kind) || $kind === 'change_request') {
			return ['flow' => $flow, 'badge' => 'รอพิจารณา', 'badge_bg' => '#38bdf8', 'button' => 'เปิดรายการเพื่อพิจารณา'];
		}
		if (preg_match('/(approved|closed|result)$/', $kind)) {
			return ['flow' => $flow, 'badge' => 'แจ้งผล', 'badge_bg' => '#34d399', 'button' => 'เปิดรายการ'];
		}
		return ['flow' => $flow, 'badge' => 'แจ้งเตือน', 'badge_bg' => '#e5e7eb', 'button' => 'เปิดรายการ'];
	}
}

if (!function_exists('pm_notify_abs_url')) {
	function pm_notify_abs_url(string $link, bool $isPlan): string
	{
		$cfg = pm_notify_config();
		$link = trim($link);
		if ($link === '') {
			return '';
		}
		if (preg_match('#^https?://#i', $link)) {
			return $link;
		}
		$base = $cfg['app_url'] . '/' . ($isPlan ? 'Plan' : 'User') . '/page.php';
		return $base . ($link[0] === '?' ? $link : ('?' . ltrim($link, '/?')));
	}
}

if (!function_exists('pm_notify_send_batch')) {
	function pm_notify_send_batch(array $queue): void
	{
		$cfg = pm_notify_config();
		$dbS = pm_notify_db('person');
		if (!$dbS) {
			return;
		}
		$ids = [];
		foreach ($queue as $it) {
			$ids[(int)$it['staff_id']] = (int)$it['staff_id'];
		}
		$staff = [];
		$q = @mysqli_query($dbS, "SELECT id, fname, lname, email, job_code FROM staff WHERE id IN (" . implode(',', array_map('intval', $ids)) . ")");
		while ($q && ($r = mysqli_fetch_assoc($q))) {
			$staff[(int)$r['id']] = $r;
		}
		$seen = [];
		foreach ($queue as $it) {
			$sid = (int)$it['staff_id'];
			$st = $staff[$sid] ?? null;
			if (!$st) {
				continue;
			}
			$dedupe = $sid . "\n" . $it['title'] . "\n" . $it['body'];
			if (isset($seen[$dedupe])) {
				continue;
			}
			$seen[$dedupe] = true;
			$isPlan = trim((string)($st['job_code'] ?? '')) === $cfg['plan_job_code'];
			$url = pm_notify_abs_url((string)$it['link'], $isPlan);
			$name = trim((string)($st['fname'] ?? '') . ' ' . (string)($st['lname'] ?? ''));
			$msg = [
				'staff_id' => $sid,
				'email' => trim((string)($st['email'] ?? '')),
				'name' => $name !== '' ? $name : ('#' . $sid),
				'kind' => (string)$it['kind'],
				'title' => (string)$it['title'],
				'body' => (string)$it['body'],
				'url' => $url,
			];
			if ($cfg['dry_run']) {
				error_log('[pm_notify:dry] ' . json_encode(['to' => $sid, 'kind' => $msg['kind'], 'title' => $msg['title'], 'url' => $url], JSON_UNESCAPED_UNICODE));
				$GLOBALS['pm_notify_dry_log'][] = $msg;
				continue;
			}
			if ($cfg['smart_enabled']) {
				pm_notify_send_smart($msg);
			}
			if ($cfg['mail_enabled'] && $msg['email'] !== '') {
				pm_notify_send_mail($msg);
			}
		}
	}
}

if (!function_exists('pm_notify_send_smart')) {
	function pm_notify_send_smart(array $msg): void
	{
		$cfg = pm_notify_config();
		$url = trim($cfg['smart_url']);
		if ($url === '' || !function_exists('curl_init')) {
			return;
		}
		$text = trim($msg['title'] . ($msg['body'] !== '' ? (' - ' . preg_replace('/\s+/u', ' ', $msg['body'])) : ''));
		$payload = json_encode([
			'staffId' => (string)$msg['staff_id'],
			'message' => $text,
			'systemName' => $cfg['system_name'],
			'actionUrl' => $msg['url'],
			'createdBy' => 'system',
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$ch = @curl_init($url);
		if ($ch === false) {
			return;
		}
		@curl_setopt_array($ch, [
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $payload,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 3,
			CURLOPT_TIMEOUT => 8,
			CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
		]);
		@curl_exec($ch);
		$code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
		$err = curl_error($ch);
		@curl_close($ch);
		if ($err !== '' || $code < 200 || $code >= 300) {
			error_log(sprintf('[pm_notify] smart staff=%d status=%d err=%s', (int)$msg['staff_id'], $code, $err));
		}
	}
}

if (!function_exists('pm_notify_mail_html')) {
	function pm_notify_mail_html(array $msg): string
	{
		$h = static function ($s): string {
			return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
		};
		$meta = pm_notify_kind_meta($msg['kind']);
		$lines = preg_split('/\r?\n/', trim((string)$msg['body'])) ?: [];
		$main = trim((string)array_shift($lines));
		$extra = trim(implode("\n", $lines));
		$url = (string)$msg['url'];
		ob_start();
		?>
<!doctype html>
<html lang="th">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $h($msg['title']) ?></title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Tahoma,'Sarabun',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;padding:28px 12px;"><tr><td align="center">
<table role="presentation" width="640" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(15,23,42,0.06);">
<tr><td style="padding:18px 22px;background:#0f172a;color:#ffffff;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr>
<td style="vertical-align:middle;">
<div style="font-size:18px;font-weight:800;letter-spacing:0.2px;">แจ้งเตือนระบบบริหารโครงการ</div>
<div style="font-size:13px;opacity:0.9;margin-top:6px;line-height:1.5;"><?= $h($meta['flow']) ?></div>
</td>
<td align="right" style="vertical-align:middle;"><span style="display:inline-block;background:<?= $h($meta['badge_bg']) ?>;color:#111827;padding:6px 10px;border-radius:999px;font-size:12px;font-weight:800;"><?= $h($meta['badge']) ?></span></td>
</tr></table>
</td></tr>
<tr><td style="padding:22px;">
<p style="margin:0 0 14px 0;font-size:15px;line-height:1.7;"><strong>เรียน <?= $h($msg['name']) ?></strong><br><?= $h($msg['title']) ?></p>
<?php if ($extra !== ''): ?>
<div style="margin:0 0 14px 0;padding:10px 12px;border-radius:10px;background:#fef2f2;color:#991b1b;font-size:13px;line-height:1.6;border:1px solid #fecaca;white-space:pre-line;"><?= $h($extra) ?></div>
<?php endif; ?>
<?php if ($main !== ''): ?>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:separate;border-spacing:0;width:100%;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
<tr><td style="padding:14px;">
<div style="font-size:12px;color:#64748b;font-weight:700;letter-spacing:0.2px;">รายการ</div>
<div style="margin-top:4px;font-size:15px;font-weight:800;color:#0f172a;"><?= $h($main) ?></div>
</td></tr>
</table>
<?php endif; ?>
<?php if ($url !== ''): ?>
<div style="margin-top:18px;">
<a href="<?= $h($url) ?>" style="display:inline-block;background:#0284c7;color:#ffffff;text-decoration:none;padding:11px 18px;border-radius:10px;font-size:14px;font-weight:800;"><?= $h($meta['button']) ?></a>
<div style="margin-top:10px;font-size:12px;line-height:1.6;color:#64748b;">หากปุ่มกดไม่ได้ ให้คัดลอกลิงก์นี้ไปเปิดในเบราว์เซอร์:<br><span style="word-break:break-all;color:#0f172a;"><?= $h($url) ?></span></div>
</div>
<?php endif; ?>
</td></tr>
<tr><td style="padding:14px 22px;background:#f8fafc;color:#64748b;font-size:12px;line-height:1.6;">
<div style="font-weight:700;color:#475569;">ระบบบริหารโครงการ (PBM Project)</div>
<div>อีเมลนี้ถูกส่งอัตโนมัติ กรุณาอย่าตอบกลับ</div>
</td></tr>
</table>
<div style="max-width:640px;color:#94a3b8;font-size:11px;line-height:1.6;margin-top:10px;">หากคุณไม่ได้เป็นผู้เกี่ยวข้องกับรายการนี้ กรุณาติดต่อผู้ดูแลระบบ</div>
</td></tr></table>
</body>
</html>
		<?php
		return (string)ob_get_clean();
	}
}

if (!function_exists('pm_notify_send_mail')) {
	function pm_notify_send_mail(array $msg): void
	{
		$cfg = pm_notify_config();
		if ($cfg['mail_host'] === '' || $cfg['mail_from_address'] === '') {
			return;
		}
		$autoload = dirname(__DIR__, 2) . '/vendor-cmu/autoload.php';
		if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer') && is_file($autoload)) {
			require_once $autoload;
		}
		if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
			return;
		}
		$meta = pm_notify_kind_meta($msg['kind']);
		$firstLine = trim((string)strtok((string)$msg['body'], "\n"));
		$subject = '[ระบบโครงการ] ' . $msg['title'] . ($firstLine !== '' ? (' ' . mb_substr($firstLine, 0, 80)) : '');
		try {
			$m = new PHPMailer\PHPMailer\PHPMailer(true);
			$m->CharSet = 'UTF-8';
			$m->Encoding = 'base64';
			$m->isSMTP();
			$m->Host = $cfg['mail_host'];
			$m->SMTPAuth = true;
			$m->Username = $cfg['mail_username'];
			$m->Password = $cfg['mail_password'];
			$m->Port = $cfg['mail_port'] > 0 ? $cfg['mail_port'] : 587;
			$m->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
			$m->SMTPAutoTLS = true;
			$m->Timeout = 10;
			$m->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
			$m->setFrom($cfg['mail_from_address'], $cfg['mail_from_name']);
			$m->addAddress($msg['email'], $msg['name']);
			$m->Subject = $subject;
			$m->isHTML(true);
			$m->Body = pm_notify_mail_html($msg);
			$m->AltBody = 'เรียน ' . $msg['name'] . "\n\n" . $msg['title'] . "\n" . $msg['body'] . ($msg['url'] !== '' ? ("\n\nลิงก์: " . $msg['url']) : '') . "\n\n(" . $meta['flow'] . ')';
			$m->send();
		} catch (Throwable $e) {
			error_log(sprintf('[pm_notify] mail staff=%d err=%s', (int)$msg['staff_id'], $e->getMessage()));
		}
	}
}

/* ---------------------------------------------------------------------------
 * Turn watcher: หาคิวพิจารณาที่เกิดใหม่จากข้อมูลจริง (ใช้ชุดคำนวณเดียวกับ Portal)
 * ------------------------------------------------------------------------- */

if (!function_exists('pm_turn_watch_ensure_table')) {
	function pm_turn_watch_ensure_table(mysqli $db): void
	{
		@mysqli_query($db, "CREATE TABLE IF NOT EXISTS project_notify_turn_log (
			id INT UNSIGNED NOT NULL AUTO_INCREMENT,
			notify_key VARCHAR(191) NOT NULL,
			staff_id INT UNSIGNED NOT NULL DEFAULT 0,
			sent TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uq_pntl_key (notify_key)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
	}
}

if (!function_exists('pm_turn_watch_plan_staff')) {
	function pm_turn_watch_plan_staff(mysqli $dbS): array
	{
		$ids = pm_notify_config()['plan_staff_ids'];
		$out = [];
		if (empty($ids)) {
			return $out;
		}
		$q = @mysqli_query($dbS, "SELECT id FROM staff WHERE id IN (" . implode(',', array_map('intval', $ids)) . ") AND work_status='0'");
		while ($q && ($r = mysqli_fetch_assoc($q))) {
			$out[] = (int)$r['id'];
		}
		return $out;
	}
}

/**
 * รายการที่ควรแจ้ง: [notify_key => [staff_id, kind, title, body, link, ref_type, ref_id]]
 */
if (!function_exists('pm_turn_watch_collect')) {
	function pm_turn_watch_collect(mysqli $dbP, mysqli $dbS): array
	{
		require_once __DIR__ . '/portal_api_service.php';
		$staffMap = pm_portal_load_staff_map($dbS);
		$bulk = pm_portal_load_bulk_data($dbP);
		$planStaff = pm_turn_watch_plan_staff($dbS);
		$out = [];
		$add = static function (string $key, int $sid, string $kind, string $title, string $body, string $link, string $refType, int $refId) use (&$out): void {
			if ($sid > 0) {
				$out[$key . '|' . $sid] = compact('sid', 'kind', 'title', 'body', 'link', 'refType', 'refId');
			}
		};
		$label = static function (array $rec): string {
			$ref = trim((string)($rec['reference_no'] ?? ''));
			$sub = trim((string)($rec['subject'] ?? ''));
			return trim(($ref !== '' ? $ref . ' ' : '') . $sub);
		};
		$addWorkItems = static function (array $b, int $pid, int $rid) use ($add, $label): void {
			foreach ($b['work_items'] as $wi) {
				if (($wi['state'] ?? '') !== 'pending' || !in_array($wi['type'] ?? '', ['review', 'verify'], true)) {
					continue;
				}
				$wid = (string)$wi['id'];
				$sid = (int)($wi['assignee']['staff_id'] ?? 0);
				$key = 'T|' . $wid . '|' . (string)($wi['assigned_at'] ?? '');
				if (strpos($wid, 'WI-OP-') === 0) {
					$link = '?page=project_approve&flow=operate&tab=pending&open_project_id=' . $pid . '&project_id=' . $pid;
					$add($key, $sid, 'operate_turn', 'รอท่าน' . $wi['title'], $label($b['record']), $link, 'pre_project', $pid);
				} elseif (strpos($wid, 'WI-REP-') === 0) {
					$link = '?page=project_approve&flow=report&tab=pending&open_project_id=' . $pid . '&project_id=' . $pid;
					$add($key, $sid, 'report_turn', 'มีรายงานผลโครงการรอท่านพิจารณารับรอง', $label($b['record']), $link, 'pre_project', $pid);
				} elseif (strpos($wid, 'WI-INC-') === 0) {
					$link = '?page=project_approve&flow=include&request_id=' . $rid;
					$add($key, $sid, 'include_turn', 'มีคำขอพิจารณาแผนงานรอท่านพิจารณา', $label($b['record']), $link, 'include_request', $rid);
				} elseif (strpos($wid, 'WI-CHG-') === 0) {
					$link = '?page=project_approve&open_flow=change&open_project_id=' . $pid . '&change_request_id=' . $rid . '&project_id=' . $pid;
					$add($key, $sid, 'change_turn', 'รอท่าน' . $wi['title'], $label($b['record']), $link, 'project_change', $rid);
				}
			}
		};

		foreach ($bulk['projects'] as $proj) {
			$pid = (int)$proj['id'];
			$b = pm_portal_build_project_bundle($proj, $bulk, $staffMap, null, false);
			$addWorkItems($b, $pid, 0);
			$lbl = $label($b['record']);
			$submitter = (int)($proj['staff_insert'] ?? 0);
			$step = (string)($b['record']['current_step']['code'] ?? '');
			$src = (string)($b['record']['source_state']['code'] ?? '');
			$manageLink = '?page=project_manage&op=add_project&project_id=' . $pid;
			if ($src === '1_approved' || $src === 'report_review') {
				$add('OPOK|' . $pid, $submitter, 'operate_approved', 'โครงการได้รับอนุมัติดำเนินการแล้ว', $lbl, $manageLink, 'pre_project', $pid);
			}
			if ($step === 'operate_plan_assign') {
				foreach ($planStaff as $ps) {
					$add('OPPLAN|' . $pid . '|' . (int)$b['record']['revision'], $ps, 'operate_plan_turn', 'ขอดำเนินการโครงการผ่านการรับรองแล้ว รอหน่วยแผนเลือกผู้อนุมัติ', $lbl, '?page=project_approve&flow=operate&tab=pending&open_project_id=' . $pid . '&project_id=' . $pid, 'pre_project', $pid);
				}
			}
			$nr = trim((string)($proj['notify_result'] ?? ''));
			if ($nr !== '' && in_array((string)($proj['status_project'] ?? ''), ['4', '8', '1'], true)) {
				$add('INCRES|' . $pid . '|' . $nr, $submitter, 'include_result', 'แจ้งผลการพิจารณาแผนงาน: ' . $nr, $lbl, $manageLink, 'pre_project', $pid);
			}
			$repDone = trim((string)($proj['result_report_completed_at'] ?? ''));
			$repClosed = trim((string)($proj['result_report_plan_closed_at'] ?? ''));
			if ($repDone !== '' && $repClosed === '') {
				foreach ($planStaff as $ps) {
					$add('REPDONE|' . $pid . '|' . $repDone, $ps, 'report_plan_turn', 'รายงานผลโครงการผ่านการรับรองแล้ว รอหน่วยแผนปิดโครงการ', $lbl, '?page=project_approve&flow=report&tab=pending&open_project_id=' . $pid . '&project_id=' . $pid, 'pre_project', $pid);
				}
				$add('REPDONE|' . $pid . '|' . $repDone, $submitter, 'report_approved', 'รายงานผลโครงการผ่านการรับรองแล้ว รอหน่วยแผนปิดโครงการ', $lbl, $manageLink, 'pre_project', $pid);
			}
		}

		foreach ($bulk['incReqs'] as $req) {
			$rid = (int)$req['id'];
			$b = pm_portal_build_include_bundle($req, $bulk, $staffMap, null, false);
			$addWorkItems($b, 0, $rid);
			if ((string)($b['record']['source_state']['code'] ?? '') === 'waiting_plan') {
				foreach ($planStaff as $ps) {
					$add('INCPLAN|' . $rid, $ps, 'include_plan_turn', 'คำขอพิจารณาแผนงานผ่านการรับรองครบแล้ว รอหน่วยแผนพิจารณา', $label($b['record']), '?page=project_approve&flow=include&request_id=' . $rid, 'include_request', $rid);
				}
			}
		}

		foreach ($bulk['chgReqs'] as $req) {
			$rid = (int)$req['id'];
			$pid = (int)($req['project_id'] ?? 0);
			$b = pm_portal_build_change_bundle($req, $bulk, $staffMap, null, false);
			$addWorkItems($b, $pid, $rid);
			if ((string)($b['record']['current_step']['code'] ?? '') === 'change_plan_assign') {
				foreach ($planStaff as $ps) {
					$add('CHGPLAN|' . $rid . '|' . (int)$b['record']['revision'], $ps, 'change_plan_turn', 'คำขอเปลี่ยนแปลงโครงการผ่านการรับรองแล้ว รอหน่วยแผนเลือกผู้อนุมัติ', $label($b['record']), '?page=project_approve&open_flow=change&open_project_id=' . $pid . '&change_request_id=' . $rid . '&project_id=' . $pid, 'project_change', $rid);
				}
			}
		}

		$qc = @mysqli_query($dbP, "SELECT id, project_id, project_code, project_name, submitted_at FROM project_cancel_request WHERE status='1' AND req_status='pending'");
		while ($qc && ($c = mysqli_fetch_assoc($qc))) {
			$rid = (int)$c['id'];
			$lbl = trim((string)$c['project_code'] . ' ' . (string)$c['project_name']);
			foreach ($planStaff as $ps) {
				$add('CXL|' . $rid . '|' . (string)$c['submitted_at'], $ps, 'cancel_plan_turn', 'มีคำขอยกเลิกโครงการรอหน่วยแผนพิจารณา', $lbl, '?page=project_approve&open_flow=change&open_project_id=' . (int)$c['project_id'] . '&project_id=' . (int)$c['project_id'], 'project_cancel', $rid);
			}
		}
		return $out;
	}
}

if (!function_exists('pm_turn_watch_run')) {
	/** @return array<int,array> รายการที่ส่งรอบนี้ */
	function pm_turn_watch_run(mysqli $dbP, mysqli $dbS): array
	{
		pm_turn_watch_ensure_table($dbP);
		$lock = @mysqli_query($dbP, "SELECT GET_LOCK('pm_turn_watch', 5) AS l");
		$lockRow = $lock ? mysqli_fetch_assoc($lock) : null;
		if ((int)($lockRow['l'] ?? 0) !== 1) {
			return [];
		}
		$sentNow = [];
		try {
			$known = [];
			$q = @mysqli_query($dbP, "SELECT notify_key FROM project_notify_turn_log");
			while ($q && ($r = mysqli_fetch_row($q))) {
				$known[(string)$r[0]] = true;
			}
			$isSeed = empty($known);
			$items = pm_turn_watch_collect($dbP, $dbS);
			$already = $GLOBALS['pm_notify_staff_this_request'] ?? [];
			foreach ($items as $key => $it) {
				if (isset($known[$key])) {
					continue;
				}
				$send = !$isSeed && empty($already[$it['sid']]);
				$keyEsc = mysqli_real_escape_string($dbP, mb_substr($key, 0, 191));
				$ok = @mysqli_query($dbP, "INSERT IGNORE INTO project_notify_turn_log (notify_key, staff_id, sent, created_at) VALUES ('" . $keyEsc . "', '" . (int)$it['sid'] . "', '" . ($send ? 1 : 0) . "', NOW())");
				if (!$ok || mysqli_affected_rows($dbP) !== 1 || !$send) {
					continue;
				}
				if (function_exists('pm_staff_notify')) {
					pm_staff_notify($dbP, $it['sid'], $it['kind'], $it['title'], $it['body'], $it['link'], $it['refType'], $it['refId']);
				} else {
					pm_notify_queue_external($it['sid'], $it['kind'], $it['title'], $it['body'], $it['link']);
				}
				$sentNow[] = $it + ['key' => $key];
			}
		} finally {
			@mysqli_query($dbP, "SELECT RELEASE_LOCK('pm_turn_watch')");
		}
		return $sentNow;
	}
}
