<?php
/**
 * Plan Admin — หน้ารายงานโครงการ (เลือกคอลัมน์ / แสดงผล / Export Excel)
 */
if (!isset($db_Project) || !$db_Project) {
	include_once __DIR__ . '/../../config/config_db.php';
}
include_once __DIR__ . '/../fn/main_project.php';
include_once __DIR__ . '/../fn/project_report_service.php';

if (function_exists('mysqli_report')) {
	@mysqli_report(MYSQLI_REPORT_OFF);
}

$years_select = isset($_GET['years_select']) ? trim((string)$_GET['years_select']) : '';
if ($years_select === '') {
	$qy = @mysqli_query($db_Project, "SELECT budget_year_name FROM budget_set_year WHERE budget_year_status='1' ORDER BY budget_year_name DESC LIMIT 1");
	$ry = $qy ? mysqli_fetch_assoc($qy) : null;
	$years_select = trim((string)($ry['budget_year_name'] ?? ''));
}
if ($years_select === '') {
	$years_select = function_exists('getCurrentBudgetYear')
		? getCurrentBudgetYear()
		: (string)((int)date('Y') + 543 + ((int)date('n') >= 10 ? 1 : 0));
}

$yearOptions = [];
$qy2 = @mysqli_query($db_Project, "SELECT budget_year_name FROM budget_set_year WHERE budget_year_status='1' ORDER BY budget_year_name DESC");
while ($qy2 && ($r = mysqli_fetch_assoc($qy2))) {
	$y = trim((string)($r['budget_year_name'] ?? ''));
	if ($y !== '') {
		$yearOptions[] = $y;
	}
}
if (empty($yearOptions)) {
	$yearOptions = [$years_select];
}

$catalog = pm_report_column_catalog();
$selectedRaw = $_GET['cols'] ?? null;
$selectedIds = [];
if (is_array($selectedRaw)) {
	foreach ($selectedRaw as $c) {
		$c = trim((string)$c);
		if ($c !== '') {
			$selectedIds[] = $c;
		}
	}
} elseif (is_string($selectedRaw) && $selectedRaw !== '') {
	foreach (explode(',', $selectedRaw) as $c) {
		$c = trim($c);
		if ($c !== '') {
			$selectedIds[] = $c;
		}
	}
}
$doShow = isset($_GET['show']) && (string)$_GET['show'] === '1';
if (!$selectedIds) {
	$selectedIds = pm_report_default_column_ids();
}
$selectedMap = array_fill_keys($selectedIds, true);

$dataset = ['columns' => [], 'rows' => [], 'meta' => ['count' => 0]];
if ($doShow) {
	$dataset = pm_report_build_dataset(
		$db_Project,
		$db_KPI ?? null,
		$db_person ?? null,
		$years_select,
		$selectedIds
	);
}

$groups = [];
foreach ($catalog as $c) {
	$g = (string)($c['group'] ?? 'อื่น ๆ');
	$groups[$g][] = $c;
}

$exportQs = http_build_query([
	'years_select' => $years_select,
	'cols' => implode(',', $selectedIds),
]);
?>
<style>
.pm-report-wrap { max-width: 100%; }
.pm-report-card {
	background: #fff;
	border: 1px solid #e8def2;
	border-radius: 12px;
	padding: 1rem 1.15rem;
	margin-bottom: 1rem;
	box-shadow: 0 1px 2px rgba(74,50,99,.04);
}
.pm-report-title {
	font-weight: 700;
	color: #4A3263;
	font-size: 1.15rem;
	margin: 0 0 .35rem;
}
.pm-report-sub { color: #6b7280; font-size: .9rem; margin-bottom: 0; }
.pm-report-group-title {
	font-weight: 700;
	color: #4A3263;
	font-size: .92rem;
	margin: .85rem 0 .45rem;
	padding-bottom: .25rem;
	border-bottom: 1px solid #f0e8f7;
}
.pm-report-cols {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
	gap: .35rem .75rem;
}
.pm-report-col-item {
	display: flex;
	align-items: flex-start;
	gap: .45rem;
	font-size: .9rem;
	line-height: 1.35;
	margin: 0;
	cursor: pointer;
}
.pm-report-col-item input { margin-top: .2rem; }
.pm-report-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
.pm-report-table-wrap {
	overflow: auto;
	max-height: 70vh;
	border: 1px solid #e8def2;
	border-radius: 10px;
}
.pm-report-table {
	margin: 0;
	min-width: 100%;
	border-collapse: separate;
	border-spacing: 0;
	font-size: .82rem;
}
.pm-report-table thead th {
	position: sticky;
	top: 0;
	z-index: 2;
	background: #4A3263;
	color: #fff;
	font-weight: 600;
	white-space: nowrap;
	padding: .55rem .65rem;
	border-right: 1px solid rgba(255,255,255,.12);
}
.pm-report-table tbody td {
	padding: .45rem .65rem;
	border-bottom: 1px solid #f1eaf7;
	border-right: 1px solid #f5f0fa;
	vertical-align: top;
	max-width: 280px;
	white-space: pre-wrap;
}
.pm-report-table tbody tr:nth-child(even) td { background: #faf7fc; }
.pm-report-hint { font-size: .85rem; color: #6b7280; }
</style>

<div class="pm-report-wrap">
	<div class="pm-report-card">
		<div class="d-flex flex-wrap justify-content-between align-items-start">
			<div>
				<p class="pm-report-title"><i class="fa fa-file-alt mr-1"></i> รายงานโครงการ</p>
				<p class="pm-report-sub">เลือกคอลัมน์ที่ต้องการ แล้วแสดงรายงานหรือ Export เป็น Excel (1 โครงการ = 1 แถว)</p>
			</div>
		</div>

		<form method="get" action="" id="pmReportForm" class="mt-3">
			<input type="hidden" name="page" value="project_report">
			<input type="hidden" name="show" value="1">

			<div class="form-row align-items-end mb-2">
				<div class="form-group col-md-3 mb-2">
					<label class="font-weight-bold mb-1">ปีงบประมาณ</label>
					<select name="years_select" class="form-control">
						<?php foreach ($yearOptions as $y): ?>
							<option value="<?= htmlspecialchars($y, ENT_QUOTES, 'UTF-8') ?>" <?= $years_select === $y ? 'selected' : '' ?>>
								<?= htmlspecialchars($y, ENT_QUOTES, 'UTF-8') ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="form-group col-md-9 mb-2">
					<div class="pm-report-actions pt-3">
						<button type="button" class="btn btn-sm btn-outline-secondary" id="pmReportSelectAll">เลือกทั้งหมด</button>
						<button type="button" class="btn btn-sm btn-outline-secondary" id="pmReportClearAll">ล้างทั้งหมด</button>
						<button type="submit" class="btn btn-sm btn-primary">
							<i class="fa fa-table mr-1"></i> แสดงรายงาน
						</button>
						<?php if ($doShow && !empty($dataset['rows'])): ?>
							<a class="btn btn-sm btn-success" href="export_project_report_excel.php?<?= htmlspecialchars($exportQs, ENT_QUOTES, 'UTF-8') ?>">
								<i class="fa fa-file-excel mr-1"></i> Export Excel
							</a>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<?php foreach ($groups as $gName => $items): ?>
				<div class="pm-report-group-title"><?= htmlspecialchars($gName, ENT_QUOTES, 'UTF-8') ?></div>
				<div class="pm-report-cols">
					<?php foreach ($items as $c):
						$id = (string)$c['id'];
						$checked = !empty($selectedMap[$id]);
						$expandNote = '';
						if (($c['expand'] ?? '') === 'month_plan' || ($c['expand'] ?? '') === 'month_result') {
							$expandNote = ' <span class="text-muted">(แตกเป็น 12 คอลัมน์ ต.ค.–ก.ย.)</span>';
						}
					?>
						<label class="pm-report-col-item">
							<input type="checkbox" name="cols[]" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" class="pm-report-col-cb" <?= $checked ? 'checked' : '' ?>>
							<span><?= htmlspecialchars((string)$c['label'], ENT_QUOTES, 'UTF-8') ?><?= $expandNote ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</form>
	</div>

	<?php if ($doShow): ?>
		<div class="pm-report-card">
			<div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
				<div class="font-weight-bold text-secondary">
					ผลการรายงาน ปีงบประมาณ <?= htmlspecialchars($years_select, ENT_QUOTES, 'UTF-8') ?>
					— <?= number_format((int)($dataset['meta']['count'] ?? 0)) ?> โครงการ
				</div>
				<?php if (!empty($dataset['rows'])): ?>
					<a class="btn btn-sm btn-success" href="export_project_report_excel.php?<?= htmlspecialchars($exportQs, ENT_QUOTES, 'UTF-8') ?>">
						<i class="fa fa-file-excel mr-1"></i> Export Excel
					</a>
				<?php endif; ?>
			</div>

			<?php if (empty($dataset['rows'])): ?>
				<p class="pm-report-hint mb-0">ไม่พบโครงการในปีงบประมาณนี้</p>
			<?php else: ?>
				<div class="pm-report-table-wrap">
					<table class="pm-report-table">
						<thead>
							<tr>
								<?php foreach ($dataset['columns'] as $col): ?>
									<th><?= htmlspecialchars((string)$col['label'], ENT_QUOTES, 'UTF-8') ?></th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($dataset['rows'] as $row): ?>
								<tr>
									<?php foreach ($dataset['columns'] as $col):
										$key = (string)$col['key'];
										$v = $row[$key] ?? '';
										if (is_float($v) || is_int($v)) {
											$show = ($v == 0) ? '0' : number_format((float)$v, 2);
										} else {
											$show = (string)$v;
											if ($show === '') {
												$show = '-';
											}
										}
									?>
										<td><?= htmlspecialchars($show, ENT_QUOTES, 'UTF-8') ?></td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<div class="pm-report-card">
			<p class="pm-report-hint mb-0">เลือกคอลัมน์แล้วกด “แสดงรายงาน” เพื่อดูข้อมูลก่อน Export</p>
		</div>
	<?php endif; ?>
</div>

<script>
(function(){
	var form = document.getElementById('pmReportForm');
	if (!form) return;
	var boxes = function(){ return Array.prototype.slice.call(form.querySelectorAll('.pm-report-col-cb')); };
	var btnAll = document.getElementById('pmReportSelectAll');
	var btnClear = document.getElementById('pmReportClearAll');
	if (btnAll) btnAll.addEventListener('click', function(){ boxes().forEach(function(cb){ cb.checked = true; }); });
	if (btnClear) btnClear.addEventListener('click', function(){ boxes().forEach(function(cb){ cb.checked = false; }); });
	form.addEventListener('submit', function(e){
		if (!boxes().some(function(cb){ return cb.checked; })) {
			e.preventDefault();
			alert('กรุณาเลือกอย่างน้อย 1 คอลัมน์');
		}
	});
})();
</script>
