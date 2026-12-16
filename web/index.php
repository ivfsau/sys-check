<?php
declare(strict_types=1);

$baseDir = dirname(__DIR__);
$logFile = $baseDir . '/logs/health.log';
$dbFile  = $baseDir . '/data/sys-check.db';

function getLastReportBlock(string $path): ?string {
    if (!is_readable($path)) {
        return null;
    }
    $content = file_get_contents($path);
    if ($content === false || trim($content) === '') {
        return null;
    }
    $blocks = preg_split('/\R\s*\R/', trim($content)) ?: [];
    return $blocks !== [] ? end($blocks) : null;
}

function parseReport(string $block): array {
    $lines = preg_split('/\R/', trim($block)) ?: [];
    $header = [
        'timestamp' => 'Sin fecha',
        'host'      => 'Desconocido',
        'uptime'    => '',
        'exit_code' => null,
    ];
    $items = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '====')) {
            continue;
        }
        if (preg_match('/^REPORTE SYS-CHECK\s*-\s*(.+)$/', $line, $m)) {
            $header['timestamp'] = trim($m[1]);
            continue;
        }
        if (preg_match('/^Host:\s*([^|]+?)\s*\|\s*Uptime:\s*(.+)$/', $line, $m)) {
            $header['host']   = trim($m[1]);
            $header['uptime'] = trim($m[2]);
            continue;
        }
        if (preg_match('/^\[(OK|WARNING|CRITICAL)\]\s*(.+)$/', $line, $m)) {
            $items[] = [
                'status' => $m[1],
                'detail' => trim($m[2]),
            ];
            continue;
        }
        if (preg_match('/^Estado final de salida:\s*(\d+)$/', $line, $m)) {
            $header['exit_code'] = (int) $m[1];
        }
    }

    return ['header' => $header, 'items' => $items];
}

function getSqlitePeaks(string $dbPath): ?array {
    if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        return null;
    }
    if (!is_readable($dbPath)) {
        return null;
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS total_runs,
            MAX(recorded_at) AS last_run,
            MAX(mem_pct) AS peak_ram,
            MAX(disk_pct) AS peak_disk,
            MAX(carga_1m) AS peak_load,
            MAX(temp_c) AS peak_temp
        FROM checks
    ");

    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    return is_array($row) && (int) ($row['total_runs'] ?? 0) > 0 ? $row : null;
}

$lastBlock = getLastReportBlock($logFile);
$report    = $lastBlock !== null ? parseReport($lastBlock) : null;
$peaks     = getSqlitePeaks($dbFile);

function badgeClass(string $status): string {
    return match ($status) {
        'CRITICAL' => 'badge crit',
        'WARNING'  => 'badge warn',
        default    => 'badge ok',
    };
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>sys-check Dashboard</title>
  <style>
    :root {
      --bg: #0f172a;
      --card: #1e293b;
      --text: #f1f5f9;
      --muted: #94a3b8;
      --border: #334155;
      --ok: #16a34a;
      --warn: #d97706;
      --crit: #dc2626;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 24px;
      font-family: system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
    }
    .wrap { max-width: 900px; margin: 0 auto; }
    .top { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 12px; }
    .muted { color: var(--muted); font-size: 0.9rem; }
    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 18px;
      margin-top: 16px;
    }
    .list { list-style: none; padding: 0; margin: 0; }
    .list li {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 0;
      border-bottom: 1px solid var(--border);
    }
    .list li:last-child { border-bottom: none; }
    .badge {
      font-size: 0.75rem;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 6px;
      min-width: 82px;
      text-align: center;
    }
    .ok { background: color-mix(in srgb, var(--ok) 22%, transparent); color: #86efac; border: 1px solid var(--ok); }
    .warn { background: color-mix(in srgb, var(--warn) 22%, transparent); color: #fcd34d; border: 1px solid var(--warn); }
    .crit { background: color-mix(in srgb, var(--crit) 22%, transparent); color: #fca5a5; border: 1px solid var(--crit); }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 12px;
      margin-top: 12px;
    }
    .stat {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 12px;
    }
    .stat .val { font-size: 1.35rem; font-weight: 700; margin-top: 4px; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="top">
      <h1>sys-check — Estado del Sistema</h1>
      <?php if ($report !== null): ?>
        <div class="muted">
          Host: <strong><?= htmlspecialchars($report['header']['host'], ENT_QUOTES, 'UTF-8') ?></strong>
          · Último chequeo: <strong><?= htmlspecialchars($report['header']['timestamp'], ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($report === null): ?>
      <div class="card">
        <p>No se pudo leer un reporte válido desde <code>logs/health.log</code>. Verificá que el archivo exista y que el servidor web tenga permiso de lectura.</p>
      </div>
    <?php else: ?>
      <?php if ($report['header']['uptime'] !== ''): ?>
        <p class="muted">Uptime: <?= htmlspecialchars($report['header']['uptime'], ENT_QUOTES, 'UTF-8') ?> · Exit code: <?= $report['header']['exit_code'] ?? '-' ?></p>
      <?php endif; ?>

      <div class="card">
        <h2>Último diagnóstico</h2>
        <ul class="list">
          <?php foreach ($report['items'] as $item): ?>
            <li>
              <span class="<?= badgeClass($item['status']) ?>"><?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?></span>
              <span><?= htmlspecialchars($item['detail'], ENT_QUOTES, 'UTF-8') ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($peaks !== null): ?>
      <div class="card">
        <h2>Picos históricos (SQLite)</h2>
        <p class="muted">Total de ejecuciones: <?= (int) $peaks['total_runs'] ?> · Última: <?= htmlspecialchars((string) $peaks['last_run'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="grid">
          <div class="stat">
            <div class="muted">Pico RAM</div>
            <div class="val"><?= (int) $peaks['peak_ram'] ?>%</div>
          </div>
          <div class="stat">
            <div class="muted">Pico Disco (/)</div>
            <div class="val"><?= (int) $peaks['peak_disk'] ?>%</div>
          </div>
          <div class="stat">
            <div class="muted">Pico Load 1m</div>
            <div class="val"><?= htmlspecialchars((string) $peaks['peak_load'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <div class="stat">
            <div class="muted">Pico Temp CPU</div>
            <div class="val"><?= $peaks['peak_temp'] !== null ? htmlspecialchars((string) $peaks['peak_temp'], ENT_QUOTES, 'UTF-8') . '°C' : 'N/A' ?></div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>