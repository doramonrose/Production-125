<?php
/**
 * ค่าการแจ้งเตือนภายนอก (อีเมล CMU + Smart Pharmacy) ของระบบบริหารโครงการ
 * ค่าลับอยู่ใน config/notify.local.php (ไม่ commit) — ถ้าไม่มี ใช้ค่า SMTP/Notification API ชุดเดียวกับระบบเบิกจ่าย (withdraw/.env)
 */

if (!function_exists('pm_notify_config')) {
	function pm_notify_config(): array
	{
		static $cfg = null;
		if (is_array($cfg)) {
			return $cfg;
		}
		$local = [];
		$localFile = __DIR__ . '/notify.local.php';
		if (is_file($localFile)) {
			$loaded = include $localFile;
			if (is_array($loaded)) {
				$local = $loaded;
			}
		}
		$env = [];
		$envFile = dirname(__DIR__, 2) . '/withdraw/.env';
		if (is_readable($envFile)) {
			foreach ((array)@file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
				$line = trim((string)$line);
				if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
					continue;
				}
				[$k, $v] = explode('=', $line, 2);
				$v = trim($v);
				if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
					$v = substr($v, 1, -1);
				}
				$env[trim($k)] = $v;
			}
		}
		$get = static function (string $key, $default = '') use ($local, $env) {
			if (array_key_exists($key, $local)) {
				return $local[$key];
			}
			$envVal = getenv($key);
			if ($envVal !== false && $envVal !== '') {
				return $envVal;
			}
			return $env[$key] ?? $default;
		};
		$flag = static function ($v): bool {
			return in_array(strtolower(trim((string)$v)), ['1', 'true', 'yes', 'on'], true);
		};
		$cfg = [
			'enabled' => !$flag($get('PM_NOTIFY_DISABLED', '0')),
			'dry_run' => $flag($get('PM_NOTIFY_DRY_RUN', '0')),
			'mail_enabled' => !$flag($get('PM_NOTIFY_MAIL_DISABLED', '0')),
			'smart_enabled' => !$flag($get('PM_NOTIFY_SMART_DISABLED', '0')),
			'app_url' => rtrim((string)$get('PM_NOTIFY_APP_URL', 'https://pbm.pharmacy.cmu.ac.th/application/project'), '/'),
			'plan_job_code' => (string)$get('PM_NOTIFY_PLAN_JOB_CODE', '120103'),
			// ผู้รับแจ้งเตือนฝั่งหน่วยแผน (staff.id): ปิยพร มานะกิจ, ปิณฑิรา วลีธนาพันธ์
			'plan_staff_ids' => array_values(array_filter(array_map('intval', explode(',', (string)$get('PM_NOTIFY_PLAN_STAFF_IDS', '158,323'))))),
			'system_name' => (string)$get('PM_NOTIFY_SYSTEM_NAME', 'ระบบบริหารโครงการ'),
			'smart_url' => (string)$get('NOTIFICATION_API_URL', 'https://api.pharmacy.cmu.ac.th/api/notifications'),
			'mail_host' => (string)$get('MAIL_HOST', ''),
			'mail_port' => (int)$get('MAIL_PORT', 587),
			'mail_username' => (string)$get('MAIL_USERNAME', ''),
			'mail_password' => (string)$get('MAIL_PASSWORD', ''),
			'mail_from_address' => (string)$get('MAIL_FROM_ADDRESS', ''),
			'mail_from_name' => (string)$get('PM_NOTIFY_MAIL_FROM_NAME', 'ระบบบริหารโครงการ (PBM Project)'),
		];
		return $cfg;
	}
}
