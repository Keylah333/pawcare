<?php
require_once 'includes/auth.php';
require_role('veterinarian');
$me = current_user($pdo);

$range = $_GET['range'] ?? 'month';
$year  = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('n'));

if ($range === 'week') {
    $start = date('Y-m-d', strtotime('monday this week'));
    $end   = date('Y-m-d', strtotime('sunday this week'));
    $label = 'This Week';
} elseif ($range === 'month') {
    $start = sprintf('%04d-%02d-01', $year, $month);
    $end   = date('Y-m-t', strtotime($start));
    $label = date('F Y', strtotime($start));
} elseif ($range === 'year') {
    $start = sprintf('%04d-01-01', $year);
    $end   = sprintf('%04d-12-31', $year);
    $label = (string)$year;
} else {
    $start = '2000-01-01';
    $end   = date('Y-m-d');
    $label = 'All History';
}

// Fetch data
$stmt = $pdo->prepare("SELECT YEARWEEK(created_at, 1) AS yw, MIN(DATE(created_at)) AS week_start, COUNT(*) AS cnt
    FROM pets WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY YEARWEEK(created_at, 1) ORDER BY week_start");
$stmt->execute([$start, $end]);
$weekly = $stmt->fetchAll();

$weekLabels = []; $weekCounts = [];
foreach ($weekly as $w) { $weekLabels[] = date('M d', strtotime($w['week_start'])); $weekCounts[] = (int)$w['cnt']; }

$stmt = $pdo->prepare("SELECT species, COUNT(*) AS cnt FROM pets WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY species ORDER BY cnt DESC");
$stmt->execute([$start, $end]);
$species = $stmt->fetchAll();

$speciesLabels = []; $speciesCounts = [];
foreach ($species as $s) { $speciesLabels[] = $s['species']; $speciesCounts[] = (int)$s['cnt']; }

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pets WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start, $end]);
$totalPets = (int)$stmt->fetchColumn();

// ============================================================
// CSV EXPORT — MUST RUN BEFORE ANY HTML OUTPUT
// ============================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pawcare_report_' . $range . '_' . date('Ymd') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['PawCare Report']);
    fputcsv($out, ['Range', $label]);
    fputcsv($out, ['From', $start]);
    fputcsv($out, ['To', $end]);
    fputcsv($out, []);
    fputcsv($out, ['Weekly Pet Registrations']);
    fputcsv($out, ['Week Starting', 'Registrations']);
    foreach ($weekLabels as $i => $lbl) fputcsv($out, [$lbl, $weekCounts[$i]]);
    fputcsv($out, []);
    fputcsv($out, ['Species Distribution']);
    fputcsv($out, ['Species', 'Count']);
    foreach ($speciesLabels as $i => $lbl) fputcsv($out, [$lbl, $speciesCounts[$i]]);
    fputcsv($out, []);
    fputcsv($out, ['Total Pets', $totalPets]);
    fclose($out);
    exit;
}

include 'includes/header.php';
?>
<div class="page-head">
  <div class="title"><i class="bi bi-bar-chart-fill"></i><h3>Reports</h3></div>
</div>

<div class="card mb-3"><div class="card-body">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label">Date Range</label>
      <select name="range" class="form-select" onchange="this.form.submit()">
        <option value="week"   <?= $range==='week'?'selected':'' ?>>This Week</option>
        <option value="month"  <?= $range==='month'?'selected':'' ?>>Month</option>
        <option value="year"   <?= $range==='year'?'selected':'' ?>>Year</option>
        <option value="history"<?= $range==='history'?'selected':'' ?>>All History</option>
      </select>
    </div>
    <?php if ($range === 'month'): ?>
    <div class="col-md-3">
      <label class="form-label">Month</label>
      <select name="month" class="form-select" onchange="this.form.submit()">
        <?php for ($m=1;$m<=12;$m++): ?>
          <option value="<?= $m ?>" <?= $month==$m?'selected':'' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <?php endif; ?>
    <?php if ($range === 'month' || $range === 'year'): ?>
    <div class="col-md-2">
      <label class="form-label">Year</label>
      <select name="year" class="form-select" onchange="this.form.submit()">
        <?php for ($y=date('Y');$y>=date('Y')-5;$y--): ?>
          <option value="<?= $y ?>" <?= $year==$y?'selected':'' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <?php endif; ?>
    <div class="col-md-4">
      <span class="badge bg-info"><i class="bi bi-calendar-range"></i> <?= e($label) ?> · <?= e($start) ?> → <?= e($end) ?></span>
    </div>
  </form>
</div></div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-bar-chart-fill"></i> Pet Registration Overview</div>
      <div class="card-body">
        <?php if (!$weekCounts): ?><div class="empty-state"><i class="bi bi-graph-down"></i><p>No registrations in this range.</p></div>
        <?php else: ?><div style="position:relative;height:260px"><canvas id="barChart"></canvas></div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-pie-chart-fill"></i> Pet Types Distribution</div>
      <div class="card-body">
        <?php if (!$speciesCounts): ?><div class="empty-state"><i class="bi bi-pie-chart"></i><p>No species data.</p></div>
        <?php else: ?><div style="position:relative;height:260px"><canvas id="pieChart"></canvas></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><i class="bi bi-lightning-charge-fill"></i> Quick Actions</div>
  <div class="card-body d-flex gap-2 flex-wrap align-items-center">
    <button class="btn btn-paw btn-sm" onclick="window.print()"><i class="bi bi-printer-fill"></i> Print Report</button>
    <a href="?range=<?= e($range) ?>&year=<?= $year ?>&month=<?= $month ?>&export=csv" class="btn btn-outline-primary btn-sm"><i class="bi bi-filetype-csv"></i> Export CSV</a>
    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-filetype-pdf"></i> Save as PDF</button>
    <span class="badge bg-info ms-auto"><i class="bi bi-paw-fill"></i> Total Pets: <?= $totalPets ?></span>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
<?php if ($weekCounts): ?>
new Chart(document.getElementById('barChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($weekLabels) ?>,
    datasets: [{
      label: 'Registrations',
      data: <?= json_encode($weekCounts) ?>,
      backgroundColor: 'rgba(124,107,232,.8)',
      borderRadius: 8, borderSkipped: false, maxBarThickness: 42
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(124,107,232,.1)' } },
      x: { grid: { display: false } }
    }
  }
});
<?php endif; ?>
<?php if ($speciesCounts): ?>
new Chart(document.getElementById('pieChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($speciesLabels) ?>,
    datasets: [{
      data: <?= json_encode($speciesCounts) ?>,
      backgroundColor: ['#7C6BE8','#5B9A8B','#E07A5F','#F2CC8F','#A89BF0','#C96245'],
      borderColor: '#fff', borderWidth: 3
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false, cutout: '55%',
    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
  }
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>