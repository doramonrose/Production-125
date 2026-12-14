<?php
/**
 * Plan Admin — รายงานโครงการ (เลือกคอลัมน์ + Export Excel)
 * กฎ: 1 โครงการ = 1 แถว; AH/AI แตกเป็น 12 เดือน (ต.ค.–ก.ย.)
 */

if (!function_exists('pm_report_fiscal_month_defs')) {
	/** @return array<int, array{key:string,label:string,mon:string}> */
	function pm_report_fiscal_month_defs(): array
	{
		return [
			['key' => 'mon_10', 'label' => 'ต.ค.', 'mon' => '10'],
			['key' => 'mon_11', 'label' => 'พ.ย.', 'mon' => '11'],
			['key' => 'mon_12', 'label' => 'ธ.ค.', 'mon' => '12'],
			['key' => 'mon_01', 'label' => 'ม.ค.', 'mon' => '01'],
			['key' => 'mon_02', 'label' => 'ก.พ.', 'mon' => '02'],
			['key' => 'mon_03', 'label' => 'มี.ค.', 'mon' => '03'],
			['key' => 'mon_04', 'label' => 'เม.ย.', 'mon' => '04'],
			['key' => 'mon_05', 'label' => 'พ.ค.', 'mon' => '05'],
			['key' => 'mon_06', 'label' => 'มิ.ย.', 'mon' => '06'],
			['key' => 'mon_07', 'label' => 'ก.ค.', 'mon' => '07'],
			['key' => 'mon_08', 'label' => 'ส.ค.', 'mon' => '08'],
			['key' => 'mon_09', 'label' => 'ก.ย.', 'mon' => '09'],
		];
	}
}

if (!function_exists('pm_report_column_catalog')) {
	/**
	 * แคตตาล็อกคอลัมน์ที่ให้เลือก (ภาพ 2–4)
	 * @return array<int, array{id:string,label:string,group?:string,expand?:string}>
	 */
	function pm_report_column_catalog(): array
	{
		return [
			['id' => 'year_project', 'label' => 'ปีงบประมาณ', 'group' => 'ข้อมูลหลัก'],
			['id' => 'status_project', 'label' => 'สถานะโครงการ', 'group' => 'ข้อมูลหลัก'],
			['id' => 'code_pre_project', 'label' => 'รหัสโครงการ', 'group' => 'ข้อมูลหลัก'],
			['id' => 'name_project', 'label' => 'ชื่อโครงการ', 'group' => 'ข้อมูลหลัก'],
			['id' => 'budget_total', 'label' => 'งบประมาณรวม (บาท)', 'group' => 'ข้อมูลหลัก'],
			['id' => 'project_head', 'label' => 'ผู้รับผิดชอบโครงการ', 'group' => 'ข้อมูลหลัก'],
			['id' => 'project_staff', 'label' => 'ผู้ประสานงาน', 'group' => 'ข้อมูลหลัก'],
			['id' => 'project_person', 'label' => 'ผู้ร่วมโครงการ (ถ้ามี)', 'group' => 'ข้อมูลหลัก'],
			['id' => 'dept_main', 'label' => 'หน่วยงานหลัก', 'group' => 'ข้อมูลหลัก'],
			['id' => 'dept_joint', 'label' => 'หน่วยงานร่วม (ถ้ามี)', 'group' => 'ข้อมูลหลัก'],
			['id' => 'nature', 'label' => 'ลักษณะโครงการ', 'group' => 'ข้อมูลหลัก'],
			['id' => 'type', 'label' => 'ประเภทโครงการ', 'group' => 'ข้อมูลหลัก'],
			['id' => 'request_budget', 'label' => 'แหล่งงบที่ยื่นขอ (ถ้ามี)', 'group' => 'ข้อมูลหลัก'],
			['id' => 'date_start', 'label' => 'วันที่เริ่มต้น', 'group' => 'ข้อมูลหลัก'],
			['id' => 'date_end', 'label' => 'วันที่สิ้นสุด', 'group' => 'ข้อมูลหลัก'],
			['id' => 'location', 'label' => 'พื้นที่ดำเนินโครงการ', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'consistency_framework', 'label' => 'กรอบแผนของโครงการ', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'mission_side', 'label' => 'พันธกิจที่สนับสนุน', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'subprocess', 'label' => 'กระบวนการย่อย', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'mission_kpi', 'label' => 'ตัวชี้วัดเชิงพันธกิจ', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'ap', 'label' => 'แผนปฏิบัติการ (AP)', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'strategic_kr', 'label' => 'ตัวชี้วัดเชิงกลยุทธ์ (KR)', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'objective', 'label' => 'วัตถุประสงค์', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'target_project', 'label' => 'เป้าหมายโครงการ', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'project_kpi_unit', 'label' => 'ตัวชี้วัดเป้าหมายโครงการ (หน่วย)', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'project_kpi_plan', 'label' => 'ค่าเป้าหมายตัวชี้วัด (แผน)', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'project_kpi_result', 'label' => 'ค่าเป้าหมายตัวชี้วัด (ผล)', 'group' => 'ความสอดคล้อง/เนื้อหา'],
			['id' => 'activity_name', 'label' => 'ชื่อกิจกรรมหลัก', 'group' => 'กิจกรรม/กลุ่มเป้าหมาย'],
			['id' => 'target_group', 'label' => 'กลุ่มเป้าหมาย', 'group' => 'กิจกรรม/กลุ่มเป้าหมาย'],
			['id' => 'target_group_plan', 'label' => 'จำนวนของกลุ่มเป้าหมาย (แผน)', 'group' => 'กิจกรรม/กลุ่มเป้าหมาย'],
			['id' => 'target_group_result', 'label' => 'จำนวนของกลุ่มเป้าหมาย (ผล)', 'group' => 'กิจกรรม/กลุ่มเป้าหมาย'],
			['id' => 'budget_source', 'label' => 'แหล่งงบประมาณ', 'group' => 'งบประมาณ'],
			['id' => 'notify_result', 'label' => 'ผลการพิจารณา', 'group' => 'งบประมาณ'],
			['id' => 'expense_month_plan', 'label' => 'รายการค่าใช้จ่ายแต่ละเดือน (แผน)', 'group' => 'งบประมาณ', 'expand' => 'month_plan'],
			// ตามภาพ AI — แตก 12 เดือน; ข้อมูลใช้ยอดเบิกจ่ายจริงรายเดือน (ผล)
			['id' => 'expense_month_result', 'label' => 'รายการค่าใช้จ่ายแต่ละเดือน (ผล)', 'group' => 'งบประมาณ', 'expand' => 'month_result'],
		];
	}
}

if (!function_exists('pm_report_default_column_ids')) {
	/** @return string[] */
	function pm_report_default_column_ids(): array
	{
		$ids = [];
		foreach (pm_report_column_catalog() as $c) {
			$ids[] = (string)$c['id'];
		}
		return $ids;
	}
}

if (!function_exists('pm_report_resolve_selected_columns')) {
	/**
	 * @param string[] $selectedIds
	 * @return array<int, array{key:string,label:string,source:string}>
	 */
	function pm_report_resolve_selected_columns(array $selectedIds): array
	{
		$want = [];
		foreach ($selectedIds as $id) {
			$id = trim((string)$id);
			if ($id !== '') {
				$want[$id] = true;
			}
		}
		if (!$want) {
			foreach (pm_report_default_column_ids() as $id) {
				$want[$id] = true;
			}
		}

		$months = pm_report_fiscal_month_defs();
		$out = [];
		foreach (pm_report_column_catalog() as $c) {
			$id = (string)$c['id'];
			if (empty($want[$id])) {
				continue;
			}
			$expand = (string)($c['expand'] ?? '');
			if ($expand === 'month_plan') {
				foreach ($months as $m) {
					$out[] = [
						'key' => 'plan_' . $m['key'],
						'label' => $m['label'] . ' (แผน)',
						'source' => $id,
					];
				}
				continue;
			}
			if ($expand === 'month_result') {
				foreach ($months as $m) {
					$out[] = [
						'key' => 'result_' . $m['key'],
						'label' => $m['label'] . ' (ผล)',
						'source' => $id,
					];
				}
				continue;
			}
			$out[] = [
				'key' => $id,
				'label' => (string)$c['label'],
				'source' => $id,
			];
		}
		return $out;
	}
}

if (!function_exists('pm_report_resolve_unit_name')) {
	/** ชื่อหน่วยงานจาก map (รองรับ resolve id/code แบบเดียวกับหน้าโครงการ) */
	function pm_report_resolve_unit_name($db_Project, array $unitNames, string $codeUnit): string
	{
		$codeUnit = trim($codeUnit);
		if ($codeUnit === '') {
			return '';
		}
		if (isset($unitNames[$codeUnit]) && trim((string)$unitNames[$codeUnit]) !== '') {
			$nm = trim((string)$unitNames[$codeUnit]);
		} else {
			$resolved = function_exists('planResolvePreProjectCodeUnit')
				? planResolvePreProjectCodeUnit($db_Project, $codeUnit)
				: $codeUnit;
			$nm = trim((string)($unitNames[$resolved] ?? ''));
		}
		if ($nm !== '' && preg_match('/^\d+\s*[—\-–]\s*(.+)$/u', $nm, $m)) {
			$nm = trim((string)$m[1]);
		}
		return $nm;
	}
}

if (!function_exists('pm_report_join_unique')) {
	/** @param string[] $parts */
	function pm_report_join_unique(array $parts, string $sep = '; '): string
	{
		$seen = [];
		$out = [];
		foreach ($parts as $p) {
			$p = trim((string)$p);
			if ($p === '' || $p === '-') {
				continue;
			}
			if (isset($seen[$p])) {
				continue;
			}
			$seen[$p] = true;
			$out[] = $p;
		}
		return $out ? implode($sep, $out) : '';
	}
}

if (!function_exists('pm_report_plain_text')) {
	/** แปลงข้อความที่มี HTML (เช่น จาก editor) เป็นข้อความธรรมดาสำหรับรายงาน/Excel */
	function pm_report_plain_text($html): string
	{
		$s = (string)$html;
		if ($s === '') {
			return '';
		}
		// แปลง entity ก่อน แล้วค่อยตัดแท็ก (รองรับทั้ง &nbsp; และ &#160;)
		$s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$s = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $s) ?? $s;
		$s = preg_replace('/<\/\s*p\s*>/i', "\n", $s) ?? $s;
		$s = preg_replace('/<\/\s*div\s*>/i', "\n", $s) ?? $s;
		$s = preg_replace('/<\/\s*li\s*>/i', "\n", $s) ?? $s;
		$s = strip_tags($s);
		$s = str_replace("\xc2\xa0", ' ', $s); // NBSP
		$s = preg_replace("/[ \t]+/u", ' ', $s) ?? $s;
		$s = preg_replace("/\n{3,}/u", "\n\n", $s) ?? $s;
		return trim($s);
	}
}

if (!function_exists('pm_report_month_year_text')) {
	function pm_report_month_year_text($month, $year): string
	{
		$m = trim((string)$month);
		$y = trim((string)$year);
		if ($m === '' && $y === '') {
			return '';
		}
		$map = [
			'1' => 'ม.ค.', '01' => 'ม.ค.', '2' => 'ก.พ.', '02' => 'ก.พ.', '3' => 'มี.ค.', '03' => 'มี.ค.',
			'4' => 'เม.ย.', '04' => 'เม.ย.', '5' => 'พ.ค.', '05' => 'พ.ค.', '6' => 'มิ.ย.', '06' => 'มิ.ย.',
			'7' => 'ก.ค.', '07' => 'ก.ค.', '8' => 'ส.ค.', '08' => 'ส.ค.', '9' => 'ก.ย.', '09' => 'ก.ย.',
			'10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.',
		];
		$ml = $map[$m] ?? $m;
		return trim($ml . ($y !== '' ? ' ' . $y : ''));
	}
}

if (!function_exists('pm_report_load_staff_name_map')) {
	/** @param int[] $ids @return array<string,string> */
	function pm_report_load_staff_name_map($db_person, array $ids): array
	{
		$map = [];
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		if (!$ids || !($db_person instanceof mysqli)) {
			return $map;
		}
		$chunkSize = 400;
		for ($i = 0; $i < count($ids); $i += $chunkSize) {
			$chunk = array_slice($ids, $i, $chunkSize);
			$in = implode(',', $chunk);
			$q = @mysqli_query(
				$db_person,
				"SELECT id, CONCAT(TRIM(IFNULL(fname,'')),' ',TRIM(IFNULL(lname,''))) AS n
				 FROM staff WHERE id IN ($in)"
			);
			while ($q && ($r = mysqli_fetch_assoc($q))) {
				$id = (string)(int)($r['id'] ?? 0);
				$n = trim((string)($r['n'] ?? ''));
				if ($id !== '0' && $n !== '') {
					$map[$id] = $n;
				}
			}
		}
		return $map;
	}
}

if (!function_exists('pm_report_build_dataset')) {
	/**
	 * @param string[] $selectedColumnIds
	 * @return array{columns: array, rows: array<int, array<string, mixed>>, meta: array}
	 */
	function pm_report_build_dataset($db_Project, $db_KPI, $db_person, string $yearsSelect, array $selectedColumnIds): array
	{
		$columns = pm_report_resolve_selected_columns($selectedColumnIds);
		$yearsSelect = trim($yearsSelect);
		$meta = ['year' => $yearsSelect, 'count' => 0];
		if (!($db_Project instanceof mysqli) || $yearsSelect === '') {
			return ['columns' => $columns, 'rows' => [], 'meta' => $meta];
		}

		$need = [];
		foreach ($columns as $c) {
			$need[(string)$c['source']] = true;
		}
		$needAny = static function (array $ids) use ($need): bool {
			foreach ($ids as $id) {
				if (!empty($need[$id])) {
					return true;
				}
			}
			return false;
		};

		$yearEsc = mysqli_real_escape_string($db_Project, $yearsSelect);
		$projects = [];
		$q = @mysqli_query(
			$db_Project,
			"SELECT *
			 FROM pre_project
			 WHERE status!='99' AND year_project='{$yearEsc}'
			 ORDER BY
			   CASE WHEN TRIM(IFNULL(code_pre_project,''))='' THEN 1 ELSE 0 END ASC,
			   code_pre_project ASC,
			   id ASC"
		);
		while ($q && ($r = mysqli_fetch_assoc($q))) {
			$pid = (int)($r['id'] ?? 0);
			if ($pid > 0) {
				$projects[$pid] = $r;
			}
		}
		if (!$projects) {
			return ['columns' => $columns, 'rows' => [], 'meta' => $meta];
		}
		$pids = array_keys($projects);
		$pidIn = implode(',', $pids);

		$staffIds = [];
		$heads = [];
		$staffs = [];
		$persons = [];
		if ($needAny(['project_head', 'project_staff', 'project_person'])) {
			foreach (
				[
					'project_head' => &$heads,
					'project_staff' => &$staffs,
					'project_person' => &$persons,
				] as $table => &$bucket
			) {
				$qq = @mysqli_query(
					$db_Project,
					"SELECT project_id, staff_project FROM {$table}
					 WHERE status!='99' AND project_id IN ($pidIn)
					 ORDER BY id ASC"
				);
				while ($qq && ($rr = mysqli_fetch_assoc($qq))) {
					$pid = (int)($rr['project_id'] ?? 0);
					$sid = (int)($rr['staff_project'] ?? 0);
					if ($pid <= 0 || $sid <= 0) {
						continue;
					}
					$bucket[$pid][] = $sid;
					$staffIds[] = $sid;
				}
			}
			unset($bucket);
		}
		$staffNames = pm_report_load_staff_name_map($db_person, $staffIds);

		// ชื่อหน่วยงาน: ใช้ map เดียวกับหน้าโครงการ (set_unit)
		$unitNames = function_exists('pm_build_project_unit_names_map')
			? pm_build_project_unit_names_map($db_Project, $db_person)
			: [];
		if (!is_array($unitNames) || !$unitNames) {
			$uq = @mysqli_query($db_Project, "SELECT id, code, name FROM set_unit WHERE status!='99'");
			while ($uq && ($ur = mysqli_fetch_assoc($uq))) {
				$nm = trim((string)($ur['name'] ?? ''));
				$id = trim((string)($ur['id'] ?? ''));
				$code = trim((string)($ur['code'] ?? ''));
				if ($nm === '') {
					continue;
				}
				if ($id !== '') {
					$unitNames[$id] = $nm;
				}
				if ($code !== '' && !isset($unitNames[$code])) {
					$unitNames[$code] = $nm;
				}
			}
		}

		// หน่วยงานหลัก = pre_project.code_unit (1 หน่วย)
		// หน่วยงานร่วม = project_department (ในหน้าจัดการโครงการบันทึก co-unit เป็น level=1; รองรับ level=2 ของฟอร์มเก่า)
		$deptMain = [];
		$deptJoint = [];
		if ($needAny(['dept_main', 'dept_joint'])) {
			foreach ($projects as $pid => $p) {
				$mainCode = trim((string)($p['code_unit'] ?? ''));
				$mainName = pm_report_resolve_unit_name($db_Project, $unitNames, $mainCode);
				if ($mainName !== '') {
					$deptMain[$pid] = $mainName;
				}
			}
			$dq = @mysqli_query(
				$db_Project,
				"SELECT project_id, department_project, level
				 FROM project_department
				 WHERE status!='99' AND project_id IN ($pidIn)
				 ORDER BY id ASC"
			);
			while ($dq && ($dr = mysqli_fetch_assoc($dq))) {
				$pid = (int)($dr['project_id'] ?? 0);
				$uid = trim((string)($dr['department_project'] ?? ''));
				if ($pid <= 0 || $uid === '') {
					continue;
				}
				$name = pm_report_resolve_unit_name($db_Project, $unitNames, $uid);
				if ($name === '') {
					continue;
				}
				// ไม่ซ้ำกับหน่วยงานหลัก
				$mainName = (string)($deptMain[$pid] ?? '');
				if ($mainName !== '' && $name === $mainName) {
					continue;
				}
				$deptJoint[$pid][] = $name;
			}
		}

		// สถานะแบบหน้าโครงการทั้งหมด (ชั้น A/B) — โหลด extra แบบ batch
		$abCancelMaps = ['cancelled' => [], 'pending' => []];
		$abChgPending = [];
		$abChgUnapplied = [];
		$abRrRejected = [];
		if (!empty($need['status_project'])) {
			if (function_exists('pm_load_cancel_status_maps')) {
				$abCancelMaps = pm_load_cancel_status_maps($db_Project, $pids);
			}
			if (function_exists('pm_load_pending_change_project_ids')) {
				$abChgPending = pm_load_pending_change_project_ids($db_Project, $pids);
			}
			if (function_exists('pm_load_unapplied_change_project_ids')) {
				$abChgUnapplied = pm_load_unapplied_change_project_ids($db_Project, $pids);
			}
			$rrPending = [];
			foreach ($projects as $pid => $p) {
				$sub = trim((string)($p['result_report_submitted_at'] ?? ''));
				$done = trim((string)($p['result_report_completed_at'] ?? ''));
				if ($sub !== '' && $done === '') {
					$rrPending[] = (int)$pid;
				}
			}
			if ($rrPending) {
				$rrIn = implode(',', array_values(array_unique($rrPending)));
				$qRr = @mysqli_query(
					$db_Project,
					"SELECT DISTINCT project_id FROM project_result_report_certifier_decision
					 WHERE project_id IN ($rrIn) AND decision='rejected'"
				);
				while ($qRr && ($rr = mysqli_fetch_assoc($qRr))) {
					$rid = (int)($rr['project_id'] ?? 0);
					if ($rid > 0) {
						$abRrRejected[$rid] = true;
					}
				}
			}
		}

		$natureNames = [];
		$typeNames = [];
		if ($needAny(['nature', 'type'])) {
			$nq = @mysqli_query($db_Project, "SELECT id, name FROM set_project_nature");
			while ($nq && ($nr = mysqli_fetch_assoc($nq))) {
				$natureNames[(string)($nr['id'] ?? '')] = trim((string)($nr['name'] ?? ''));
			}
			$tq = @mysqli_query($db_Project, "SELECT id, name FROM set_project_type");
			while ($tq && ($tr = mysqli_fetch_assoc($tq))) {
				$typeNames[(string)($tr['id'] ?? '')] = trim((string)($tr['name'] ?? ''));
			}
		}

		$budgetTotals = [];
		if (!empty($need['budget_total']) || !empty($need['expense_month_plan'])) {
			$bq = @mysqli_query(
				$db_Project,
				"SELECT code_pre_project AS pid, IFNULL(SUM(total),0) AS amt
				 FROM project_activity_budget
				 WHERE status!='99' AND code_pre_project IN ($pidIn)
				 GROUP BY code_pre_project"
			);
			while ($bq && ($br = mysqli_fetch_assoc($bq))) {
				$budgetTotals[(int)($br['pid'] ?? 0)] = (float)($br['amt'] ?? 0);
			}
		}

		$planMonths = [];
		if (!empty($need['expense_month_plan'])) {
			foreach ($pids as $pid) {
				$planMonths[$pid] = array_fill_keys(array_column(pm_report_fiscal_month_defs(), 'key'), 0.0);
			}
			$mq = @mysqli_query(
				$db_Project,
				"SELECT code_pre_project AS pid,
				        IFNULL(SUM(mon_10),0) AS mon_10, IFNULL(SUM(mon_11),0) AS mon_11, IFNULL(SUM(mon_12),0) AS mon_12,
				        IFNULL(SUM(mon_01),0) AS mon_01, IFNULL(SUM(mon_02),0) AS mon_02, IFNULL(SUM(mon_03),0) AS mon_03,
				        IFNULL(SUM(mon_04),0) AS mon_04, IFNULL(SUM(mon_05),0) AS mon_05, IFNULL(SUM(mon_06),0) AS mon_06,
				        IFNULL(SUM(mon_07),0) AS mon_07, IFNULL(SUM(mon_08),0) AS mon_08, IFNULL(SUM(mon_09),0) AS mon_09
				 FROM project_activity_budget_detail
				 WHERE status!='99' AND code_pre_project IN ($pidIn)
				 GROUP BY code_pre_project"
			);
			while ($mq && ($mr = mysqli_fetch_assoc($mq))) {
				$pid = (int)($mr['pid'] ?? 0);
				if ($pid <= 0) {
					continue;
				}
				foreach (pm_report_fiscal_month_defs() as $m) {
					$k = $m['key'];
					$planMonths[$pid][$k] = (float)($mr[$k] ?? 0);
				}
			}
		}

		$resultMonths = [];
		if (!empty($need['expense_month_result'])) {
			foreach ($pids as $pid) {
				$resultMonths[$pid] = array_fill_keys(array_column(pm_report_fiscal_month_defs(), 'key'), 0.0);
			}
			$rq = @mysqli_query(
				$db_Project,
				"SELECT r.project_id AS pid, l.disburse_month, IFNULL(SUM(l.amount),0) AS amt
				 FROM project_budget_disburse_line l
				 INNER JOIN project_budget_disburse_report r ON r.id = l.report_id AND r.status='1'
				 WHERE l.status='1'
				   AND IFNULL(l.doc_status,'') = 'confirmed'
				   AND r.project_id IN ($pidIn)
				 GROUP BY r.project_id, l.disburse_month"
			);
			while ($rq && ($rr = mysqli_fetch_assoc($rq))) {
				$pid = (int)($rr['pid'] ?? 0);
				$dm = trim((string)($rr['disburse_month'] ?? ''));
				if ($pid <= 0 || $dm === '') {
					continue;
				}
				if (!preg_match('/^mon_\d{2}$/', $dm)) {
					$n = (int)preg_replace('/\D/', '', $dm);
					if ($n >= 1 && $n <= 12) {
						$dm = 'mon_' . str_pad((string)$n, 2, '0', STR_PAD_LEFT);
					}
				}
				if (isset($resultMonths[$pid][$dm])) {
					$resultMonths[$pid][$dm] += (float)($rr['amt'] ?? 0);
				}
			}
		}

		$budgetSources = [];
		if (!empty($need['budget_source'])) {
			$bsq = @mysqli_query(
				$db_Project,
				"SELECT project_id, code_budget, budget_other, budget_amount
				 FROM project_budget
				 WHERE status!='99' AND project_id IN ($pidIn)
				 ORDER BY id ASC"
			);
			while ($bsq && ($bsr = mysqli_fetch_assoc($bsq))) {
				$pid = (int)($bsr['project_id'] ?? 0);
				$code = trim((string)($bsr['code_budget'] ?? ''));
				$other = trim((string)($bsr['budget_other'] ?? ''));
				$amt = (float)($bsr['budget_amount'] ?? 0);
				$label = $other !== '' ? $other : $code;
				if ($label === '' || $label === '99') {
					continue;
				}
				if (function_exists('getBudget') || function_exists('pm_get_budget_source_by_id')) {
					// ใช้ชื่อจากแหล่งงบถ้ามี
					if ($code !== '' && $code !== '99' && function_exists('getBudget')) {
						$brow = getBudget($db_Project, $code);
						$bn = trim((string)($brow['name'] ?? $brow['budget_source_name'] ?? ''));
						if ($bn !== '') {
							$label = $bn;
						}
					}
				}
				if ($amt > 0) {
					$label .= ' (' . number_format($amt, 2) . ')';
				}
				$budgetSources[$pid][] = $label;
			}
		}

		$typeNameById = function_exists('pm_get_set_name_map_by_id')
			? pm_get_set_name_map_by_id($db_KPI, 'set_type')
			: [];
		$sideNameById = function_exists('pm_get_set_name_map_by_id')
			? pm_get_set_name_map_by_id($db_KPI, 'set_side')
			: [];
		$apNameById = function_exists('pm_get_set_name_map_by_id')
			? pm_get_set_name_map_by_id($db_KPI, 'set_ap')
			: [];
		$subprocessNames = [];
		if ($db_KPI instanceof mysqli) {
			$spq = @mysqli_query($db_KPI, "SELECT id, name FROM set_subprocess");
			while ($spq && ($spr = mysqli_fetch_assoc($spq))) {
				$subprocessNames[(string)($spr['id'] ?? '')] = trim((string)($spr['name'] ?? ''));
			}
		}

		$consistencyByPid = [];
		$consistencyKpiByCid = [];
		if ($needAny(['consistency_framework', 'mission_side', 'subprocess', 'mission_kpi', 'ap', 'strategic_kr'])) {
			$cq = @mysqli_query(
				$db_Project,
				"SELECT * FROM project_consistency
				 WHERE status!='99' AND project_id IN ($pidIn)
				 ORDER BY id ASC"
			);
			$cids = [];
			while ($cq && ($cr = mysqli_fetch_assoc($cq))) {
				$pid = (int)($cr['project_id'] ?? 0);
				$cid = (int)($cr['id'] ?? 0);
				if ($pid > 0) {
					$consistencyByPid[$pid][] = $cr;
				}
				if ($cid > 0) {
					$cids[] = $cid;
				}
			}
			if ($cids && $needAny(['mission_kpi', 'strategic_kr'])) {
				$cidIn = implode(',', array_values(array_unique($cids)));
				$ckq = @mysqli_query(
					$db_Project,
					"SELECT code_project_consistency, code_kpi_detail
					 FROM project_consistency_kpi
					 WHERE status!='99' AND code_project_consistency IN ($cidIn)
					 ORDER BY id ASC"
				);
				$kpiDetailIds = [];
				while ($ckq && ($ckr = mysqli_fetch_assoc($ckq))) {
					$cid = (int)($ckr['code_project_consistency'] ?? 0);
					$kid = (int)($ckr['code_kpi_detail'] ?? 0);
					if ($cid <= 0 || $kid <= 0) {
						continue;
					}
					$consistencyKpiByCid[$cid][] = $kid;
					$kpiDetailIds[] = $kid;
				}
				$kpiNames = [];
				if ($kpiDetailIds && $db_KPI instanceof mysqli) {
					$kidIn = implode(',', array_values(array_unique($kpiDetailIds)));
					$knq = @mysqli_query($db_KPI, "SELECT id, name FROM kpi WHERE id IN ($kidIn)");
					while ($knq && ($knr = mysqli_fetch_assoc($knq))) {
						$kpiNames[(int)($knr['id'] ?? 0)] = trim((string)($knr['name'] ?? ''));
					}
				}
				foreach ($consistencyKpiByCid as $cid => $kids) {
					$names = [];
					foreach ($kids as $kid) {
						$n = $kpiNames[$kid] ?? '';
						if ($n !== '') {
							$names[] = $n;
						}
					}
					$consistencyKpiByCid[$cid] = $names;
				}
			}
		}

		$missionTypeIds = [];
		$strategicTypeIds = [];
		if ($db_KPI instanceof mysqli && function_exists('getKpiTypes')) {
			$typesOrdered = getKpiTypes($db_KPI);
			foreach ($typesOrdered as $idx => $row) {
				if (!is_array($row)) {
					continue;
				}
				$tid = (string)($row['id'] ?? '');
				if ($tid === '') {
					continue;
				}
				if ($idx === 0) {
					$missionTypeIds[$tid] = true;
				} elseif ($idx === 1) {
					$strategicTypeIds[$tid] = true;
				}
			}
		}
		if (!$missionTypeIds && !$strategicTypeIds) {
			$missionTypeIds = ['1' => true, '15' => true];
			$strategicTypeIds = ['2' => true, '16' => true];
		}

		$projectKpis = [];
		$kpiResultSum = [];
		if ($needAny(['project_kpi_unit', 'project_kpi_plan', 'project_kpi_result'])) {
			$pkq = @mysqli_query(
				$db_Project,
				"SELECT * FROM project_kpi
				 WHERE status!='99' AND code_pre_project IN ($pidIn)
				 ORDER BY id ASC"
			);
			while ($pkq && ($pkr = mysqli_fetch_assoc($pkq))) {
				$pid = (int)($pkr['code_pre_project'] ?? 0);
				if ($pid > 0) {
					$projectKpis[$pid][] = $pkr;
				}
			}
			if (!empty($need['project_kpi_result'])) {
				$krq = @mysqli_query(
					$db_Project,
					"SELECT project_id, project_kpi_id, IFNULL(SUM(result_amount),0) AS amt
					 FROM project_kpi_result
					 WHERE status='1' AND project_id IN ($pidIn)
					 GROUP BY project_id, project_kpi_id"
				);
				while ($krq && ($krr = mysqli_fetch_assoc($krq))) {
					$pid = (int)($krr['project_id'] ?? 0);
					$kid = (int)($krr['project_kpi_id'] ?? 0);
					$kpiResultSum[$pid][$kid] = (float)($krr['amt'] ?? 0);
				}
			}
		}

		$activities = [];
		$targetsByActivity = [];
		$targetResultByPid = [];
		$targetNames = [];
		if ($needAny(['activity_name', 'target_group', 'target_group_plan', 'target_group_result'])) {
			$aq = @mysqli_query(
				$db_Project,
				"SELECT id, code_pre_project, activity_no, activity_name
				 FROM project_activity
				 WHERE status!='99' AND code_pre_project IN ($pidIn)
				 ORDER BY CASE WHEN activity_no IS NULL OR activity_no <= 0 THEN 1 ELSE 0 END ASC, activity_no ASC, id ASC"
			);
			$actIds = [];
			while ($aq && ($ar = mysqli_fetch_assoc($aq))) {
				$pid = (int)($ar['code_pre_project'] ?? 0);
				$aid = (int)($ar['id'] ?? 0);
				if ($pid > 0) {
					$activities[$pid][] = $ar;
				}
				if ($aid > 0) {
					$actIds[] = $aid;
				}
			}
			if ($actIds && $needAny(['target_group', 'target_group_plan', 'target_group_result'])) {
				$aidIn = implode(',', array_values(array_unique($actIds)));
				$tq = @mysqli_query(
					$db_Project,
					"SELECT code_activity, code_target, target_amount
					 FROM project_activity_target
					 WHERE status!='99' AND code_activity IN ($aidIn)
					 ORDER BY id ASC"
				);
				while ($tq && ($tr = mysqli_fetch_assoc($tq))) {
					$aid = (int)($tr['code_activity'] ?? 0);
					$targetsByActivity[$aid][] = $tr;
				}
				$tnq = @mysqli_query($db_Project, "SELECT id, name FROM set_project_target");
				while ($tnq && ($tnr = mysqli_fetch_assoc($tnq))) {
					$targetNames[(string)($tnr['id'] ?? '')] = trim((string)($tnr['name'] ?? ''));
				}
			}
			if (!empty($need['target_group_result'])) {
				$trq = @mysqli_query(
					$db_Project,
					"SELECT ar.project_id, IFNULL(SUM(art.result_amount),0) AS amt
					 FROM project_activity_result_target art
					 INNER JOIN project_activity_result ar ON ar.id = art.result_id AND ar.status='1'
					 WHERE art.status='1' AND ar.project_id IN ($pidIn)
					 GROUP BY ar.project_id"
				);
				while ($trq && ($trr = mysqli_fetch_assoc($trq))) {
					$targetResultByPid[(int)($trr['project_id'] ?? 0)] = (float)($trr['amt'] ?? 0);
				}
			}
		}

		$fmtNames = static function (array $ids) use ($staffNames): string {
			$parts = [];
			foreach ($ids as $sid) {
				$n = $staffNames[(string)(int)$sid] ?? '';
				if ($n !== '') {
					$parts[] = $n;
				}
			}
			return pm_report_join_unique($parts);
		};

		$rows = [];
		foreach ($projects as $pid => $p) {
			$row = [];
			foreach ($columns as $col) {
				$key = (string)$col['key'];
				$src = (string)$col['source'];
				$val = '';

				if ($src === 'year_project') {
					$val = (string)($p['year_project'] ?? '');
				} elseif ($src === 'status_project') {
					if (function_exists('pm_resolve_ab_status')) {
						$ab = pm_resolve_ab_status($p, [
							'db' => $db_Project,
							'user_fix_note' => trim((string)($p['user_fix_note'] ?? '')),
							'operate_reply_note' => trim((string)($p['operate_submitter_reply_note'] ?? '')),
							'report_submitted_at' => trim((string)($p['result_report_submitted_at'] ?? '')),
							'report_completed_at' => trim((string)($p['result_report_completed_at'] ?? '')),
							'report_plan_closed_at' => trim((string)($p['result_report_plan_closed_at'] ?? '')),
							'report_rejected' => !empty($abRrRejected[$pid]),
							'cancelled' => !empty($abCancelMaps['cancelled'][$pid]),
							'cancel_pending' => !empty($abCancelMaps['pending'][$pid]),
							'change_pending' => !empty($abChgPending[$pid]),
							'change_wait_apply' => !empty($abChgUnapplied[$pid]),
						]);
						$val = trim((string)($ab['label'] ?? ''));
					} else {
						$val = trim((string)($p['notify_result'] ?? ''));
						if ($val === '') {
							$val = trim((string)($p['status_project'] ?? ''));
						}
					}
				} elseif ($src === 'code_pre_project') {
					$val = trim((string)($p['code_pre_project'] ?? ''));
				} elseif ($src === 'name_project') {
					$val = pm_report_plain_text($p['name_project'] ?? '');
				} elseif ($src === 'budget_total') {
					$val = round((float)($budgetTotals[$pid] ?? 0), 2);
				} elseif ($src === 'project_head') {
					$val = $fmtNames($heads[$pid] ?? []);
				} elseif ($src === 'project_staff') {
					$val = $fmtNames($staffs[$pid] ?? []);
				} elseif ($src === 'project_person') {
					$val = $fmtNames($persons[$pid] ?? []);
				} elseif ($src === 'dept_main') {
					$val = (string)($deptMain[$pid] ?? '');
				} elseif ($src === 'dept_joint') {
					$val = pm_report_join_unique($deptJoint[$pid] ?? []);
				} elseif ($src === 'nature') {
					$val = $natureNames[(string)($p['code_nature'] ?? '')] ?? '';
				} elseif ($src === 'type') {
					$val = $typeNames[(string)($p['code_type'] ?? '')] ?? '';
				} elseif ($src === 'request_budget') {
					$val = function_exists('pm_get_request_budget_other')
						? pm_get_request_budget_other($db_Project, $pid, $p)
						: trim((string)($p['request_budget_other'] ?? ''));
				} elseif ($src === 'date_start') {
					$val = pm_report_month_year_text($p['start_month'] ?? '', $p['start_year'] ?? '');
				} elseif ($src === 'date_end') {
					$val = pm_report_month_year_text($p['end_month'] ?? '', $p['end_year'] ?? '');
				} elseif ($src === 'location') {
					$val = pm_report_plain_text($p['location'] ?? '');
				} elseif ($src === 'objective') {
					$val = pm_report_plain_text($p['objective'] ?? '');
				} elseif ($src === 'target_project') {
					$val = pm_report_plain_text($p['target_project'] ?? '');
				} elseif ($src === 'notify_result') {
					$val = trim((string)($p['notify_result'] ?? ''));
				} elseif ($src === 'budget_source') {
					$val = pm_report_join_unique($budgetSources[$pid] ?? []);
				} elseif ($src === 'activity_name') {
					$parts = [];
					foreach ($activities[$pid] ?? [] as $a) {
						$no = trim((string)($a['activity_no'] ?? ''));
						$nm = pm_report_plain_text($a['activity_name'] ?? '');
						if ($nm === '') {
							continue;
						}
						$parts[] = ($no !== '' ? ($no . '. ') : '') . $nm;
					}
					$val = pm_report_join_unique($parts);
				} elseif ($src === 'target_group' || $src === 'target_group_plan') {
					$names = [];
					$plans = [];
					foreach ($activities[$pid] ?? [] as $a) {
						$aid = (int)($a['id'] ?? 0);
						foreach ($targetsByActivity[$aid] ?? [] as $t) {
							$tid = (string)($t['code_target'] ?? '');
							$tn = $targetNames[$tid] ?? $tid;
							$amt = (float)($t['target_amount'] ?? 0);
							if ($tn !== '') {
								$names[] = $tn;
							}
							if ($tn !== '') {
								$plans[] = $tn . ': ' . rtrim(rtrim(number_format($amt, 2, '.', ''), '0'), '.');
							}
						}
					}
					$val = ($src === 'target_group')
						? pm_report_join_unique($names)
						: pm_report_join_unique($plans);
				} elseif ($src === 'target_group_result') {
					$amt = (float)($targetResultByPid[$pid] ?? 0);
					$val = $amt > 0 ? round($amt, 2) : '';
				} elseif (in_array($src, ['consistency_framework', 'mission_side', 'subprocess', 'mission_kpi', 'ap', 'strategic_kr'], true)) {
					$frames = [];
					$sides = [];
					$subs = [];
					$aps = [];
					$missionKpis = [];
					$strategicKrs = [];
					foreach ($consistencyByPid[$pid] ?? [] as $cRow) {
						$ct = trim((string)($cRow['code_kpi_type'] ?? ''));
						$sideid = trim((string)($cRow['code_side'] ?? ''));
						$apid = trim((string)($cRow['code_ap'] ?? ''));
						$spid = trim((string)($cRow['code_subprocess'] ?? ''));
						$cid = (int)($cRow['id'] ?? 0);
						$isMission = ($ct !== '' && isset($missionTypeIds[$ct]));
						$isStrategic = ($ct !== '' && isset($strategicTypeIds[$ct]));
						if (!$isMission && !$isStrategic) {
							if ($apid !== '') {
								$isStrategic = true;
							} elseif ($sideid !== '') {
								$isMission = true;
							}
						}
						if ($ct !== '') {
							$frames[] = $typeNameById[$ct] ?? $ct;
						}
						if ($sideid !== '') {
							$sides[] = $sideNameById[$sideid] ?? $sideid;
						}
						if ($apid !== '') {
							$aps[] = $apNameById[$apid] ?? $apid;
						}
						if ($spid !== '') {
							$subs[] = $subprocessNames[$spid] ?? $spid;
						}
						$kpiNames = $consistencyKpiByCid[$cid] ?? [];
						if ($isMission) {
							foreach ($kpiNames as $kn) {
								$missionKpis[] = $kn;
							}
						} elseif ($isStrategic) {
							foreach ($kpiNames as $kn) {
								$strategicKrs[] = $kn;
							}
						} else {
							foreach ($kpiNames as $kn) {
								$missionKpis[] = $kn;
							}
						}
					}
					if ($src === 'consistency_framework') {
						$val = pm_report_join_unique($frames);
					} elseif ($src === 'mission_side') {
						$val = pm_report_join_unique($sides);
					} elseif ($src === 'subprocess') {
						$val = pm_report_join_unique($subs);
					} elseif ($src === 'ap') {
						$val = pm_report_join_unique($aps);
					} elseif ($src === 'mission_kpi') {
						$val = pm_report_join_unique($missionKpis);
					} else {
						$val = pm_report_join_unique($strategicKrs);
					}
				} elseif ($src === 'project_kpi_unit' || $src === 'project_kpi_plan' || $src === 'project_kpi_result') {
					$parts = [];
					foreach ($projectKpis[$pid] ?? [] as $pk) {
						$kid = (int)($pk['id'] ?? 0);
						$kname = trim((string)($pk['kpi_name'] ?? ''));
						if ($kname === '' && !empty($pk['code_kpi']) && $db_KPI && function_exists('getKPI')) {
							$kr = getKPI($db_KPI, $pk['code_kpi']);
							$kname = trim((string)($kr['name'] ?? ''));
						}
						$kunit = trim((string)($pk['kpi_unit'] ?? ''));
						$label = $kname !== '' ? $kname : '-';
						if ($kunit !== '') {
							$label .= ' (' . $kunit . ')';
						}
						if ($src === 'project_kpi_unit') {
							$parts[] = $label;
						} elseif ($src === 'project_kpi_plan') {
							$sum = 0.0;
							foreach (pm_report_fiscal_month_defs() as $m) {
								$sum += (float)($pk[$m['key']] ?? 0);
							}
							$parts[] = $label . ': ' . rtrim(rtrim(number_format($sum, 2, '.', ''), '0'), '.');
						} else {
							$amt = (float)(($kpiResultSum[$pid][$kid] ?? 0));
							$parts[] = $label . ': ' . rtrim(rtrim(number_format($amt, 2, '.', ''), '0'), '.');
						}
					}
					$val = pm_report_join_unique($parts);
				} elseif ($src === 'expense_month_plan') {
					$mk = substr($key, strlen('plan_'));
					$num = (float)(($planMonths[$pid][$mk] ?? 0));
					$val = round($num, 2);
				} elseif ($src === 'expense_month_result') {
					$mk = substr($key, strlen('result_'));
					$num = (float)(($resultMonths[$pid][$mk] ?? 0));
					$val = round($num, 2);
				}

				$row[$key] = $val;
			}
			$rows[] = $row;
		}

		$meta['count'] = count($rows);
		return ['columns' => $columns, 'rows' => $rows, 'meta' => $meta];
	}
}
