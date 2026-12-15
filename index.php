<?php
declare(strict_types=1);
session_start();

require __DIR__ . '/includes/functions.php';

$page = $_GET['page'] ?? 'beranda';
if (!in_array($page, ['beranda', 'rekap', 'pengaturan', 'panduan'], true)) {
    $page = 'beranda';
}

/** Form kosong: 12 baris tim. */
function empty_form(): array
{
    $teams = [];
    for ($i = 0; $i < MAX_TEAMS; $i++) {
        $matches = [];
        for ($m = 0; $m < MATCH_COUNT; $m++) {
            $matches[] = ['rank' => '', 'kill' => ''];
        }
        $teams[] = ['nickname' => '', 'matches' => $matches];
    }
    return ['title' => '', 'time' => '', 'room' => '', 'teams' => $teams];
}

/** Ubah data (mentah / hasil sampel) menjadi form string. */
function form_from_data(array $data): array
{
    $form = empty_form();
    $form['title'] = (string) ($data['title'] ?? '');
    $form['time']  = (string) ($data['time'] ?? '');
    $form['room']  = (string) ($data['room'] ?? '');

    foreach (array_slice($data['teams'] ?? [], 0, MAX_TEAMS) as $i => $team) {
        $form['teams'][$i]['nickname'] = (string) ($team['nickname'] ?? '');
        foreach (array_slice($team['matches'] ?? [], 0, MATCH_COUNT) as $m => $match) {
            $rank = $match['rank'] ?? '';
            $kill = $match['kill'] ?? '';
            $form['teams'][$i]['matches'][$m]['rank'] = $rank === null ? '' : (string) $rank;
            $form['teams'][$i]['matches'][$m]['kill'] = $kill === null ? '' : (string) $kill;
        }
    }
    return $form;
}

/** Ambil nilai mentah dari POST agar form tetap terisi. */
function form_from_post(array $post): array
{
    $form = empty_form();
    $form['title'] = trim((string) ($post['title'] ?? ''));
    $form['time']  = trim((string) ($post['time'] ?? ''));
    $form['room']  = trim((string) ($post['room'] ?? ''));

    for ($i = 0; $i < MAX_TEAMS; $i++) {
        $form['teams'][$i]['nickname'] = trim((string) ($post['nickname'][$i] ?? ''));
        for ($m = 0; $m < MATCH_COUNT; $m++) {
            $form['teams'][$i]['matches'][$m]['rank'] = trim((string) ($post['rank'][$i][$m] ?? ''));
            $form['teams'][$i]['matches'][$m]['kill'] = trim((string) ($post['kill'][$i][$m] ?? ''));
        }
    }
    return $form;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'hitung';

    if ($action === 'simpan_poin') {
        $valid = validate_point_settings($_POST);
        if ($valid['ok']) {
            $_SESSION['points'] = $valid['data'];
            // Hasil lama memakai poin lama: kosongkan agar dihitung ulang.
            if (isset($_SESSION['rekap'])) {
                $_SESSION['rekap']['result'] = null;
            }
            unset($_SESSION['point_errors'], $_SESSION['point_form']);
            header('Location: index.php?page=pengaturan&saved=1');
        } else {
            $_SESSION['point_errors'] = $valid['errors'];
            $_SESSION['point_form']   = $_POST;
            header('Location: index.php?page=pengaturan');
        }
        exit;
    }

    if ($action === 'reset_poin') {
        unset($_SESSION['points'], $_SESSION['point_errors'], $_SESSION['point_form']);
        if (isset($_SESSION['rekap'])) {
            $_SESSION['rekap']['result'] = null;
        }
        header('Location: index.php?page=pengaturan&saved=1');
        exit;
    }

    if ($action === 'reset') {
        unset($_SESSION['rekap'], $_SESSION['errors']);
        header('Location: index.php?page=rekap');
        exit;
    }

    if ($action === 'contoh') {
        $form = form_from_data(sample_data());
        $form['teams'] = array_pad($form['teams'], MAX_TEAMS, ['nickname' => '', 'matches' => []]);
        $_SESSION['rekap']  = ['form' => $form, 'result' => null];
        unset($_SESSION['errors']);
        header('Location: index.php?page=rekap');
        exit;
    }

    $form   = form_from_post($_POST);
    $valid  = validate_submission($_POST);
    if ($valid['ok']) {
        $_SESSION['rekap'] = [
            'form'   => form_from_data($valid['data']),
            'result' => calculate_leaderboard($valid['data']['teams'], $_SESSION['points'] ?? default_points()),
        ];
        unset($_SESSION['errors']);
        header('Location: index.php?page=rekap#hasil');
    } else {
        $_SESSION['rekap']  = ['form' => $form, 'result' => null];
        $_SESSION['errors'] = $valid['errors'];
        header('Location: index.php?page=rekap');
    }
    exit;
}

$points   = $_SESSION['points'] ?? default_points();
$rekap    = $_SESSION['rekap'] ?? null;
$errors   = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
$form     = $rekap['form'] ?? empty_form();
$result   = $rekap['result'] ?? null;
$winners  = $result ? get_winners($result) : [];
$matchLabels = ['M1', 'M2', 'M3'];

$pointErrors  = $_SESSION['point_errors'] ?? [];
$pointRaw     = $_SESSION['point_form'] ?? null;
unset($_SESSION['point_errors'], $_SESSION['point_form']);
$pointValues  = [];
for ($rank = 1; $rank <= 12; $rank++) {
    $pointValues[$rank] = $pointRaw !== null
        ? (string) ($pointRaw['placement'][$rank] ?? '')
        : (string) ($points['placement'][$rank] ?? 0);
}
$killValue    = $pointRaw !== null ? (string) ($pointRaw['kill'] ?? '') : (string) $points['kill'];
$pointSaved   = isset($_GET['saved']);

/** Escape pendek. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Pratinjau poin satu match dari nilai form (null jika kosong/tidak valid). */
function preview_match_points($rank, $kill, array $settings): ?int
{
    if (is_blank($rank) && is_blank($kill)) {
        return null;
    }
    $r = validate_rank($rank, 'Rank');
    $k = validate_kill($kill, 'Kill');
    if ($r['error'] !== null || $k['error'] !== null) {
        return null;
    }
    return placement_points($r['value'], $settings) + kill_points($settings) * (int) ($k['value'] ?? 0);
}

/** Jumlah tim yang sudah diisi per match (nickname + rank/kill). */
$progress = [0 => 0, 1 => 0, 2 => 0];
foreach ($form['teams'] as $team) {
    if (trim((string) $team['nickname']) === '') {
        continue;
    }
    for ($m = 0; $m < MATCH_COUNT; $m++) {
        $rank = (string) ($team['matches'][$m]['rank'] ?? '');
        $kill = (string) ($team['matches'][$m]['kill'] ?? '');
        if (trim($rank) !== '' || trim($kill) !== '') {
            $progress[$m]++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WINrekap — Rekap Poin Free Fire</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="index.php">
      <span class="brand-mark">W</span>
      <span class="brand-text">WIN<span>rekap</span></span>
    </a>

    <nav class="main-nav" aria-label="Navigasi utama">
      <a href="index.php?page=beranda" class="<?= $page === 'beranda' ? 'active' : '' ?>">Beranda</a>
      <a href="index.php?page=rekap" class="<?= $page === 'rekap' ? 'active' : '' ?>">Rekap Poin</a>
      <a href="index.php?page=pengaturan" class="<?= $page === 'pengaturan' ? 'active' : '' ?>">Pengaturan</a>
      <a href="index.php?page=panduan" class="<?= $page === 'panduan' ? 'active' : '' ?>">Panduan</a>
    </nav>

    <div class="theme-switch" role="group" aria-label="Pilih tema">
      <button type="button" data-theme-set="light"    title="Tema Light"    aria-label="Tema Light"><span class="dot dot-light"></span></button>
      <button type="button" data-theme-set="dark"     title="Tema Dark"     aria-label="Tema Dark"><span class="dot dot-dark"></span></button>
      <button type="button" data-theme-set="gaming"   title="Tema Gaming"   aria-label="Tema Gaming"><span class="dot dot-gaming"></span></button>
      <button type="button" data-theme-set="esports"  title="Tema Esports"  aria-label="Tema Esports"><span class="dot dot-esports"></span></button>
    </div>
  </div>
</header>

<main>
<?php if ($page === 'beranda'): ?>
  <section class="hero container">
    <span class="badge">Turnamen Free Fire · Tanpa Login</span>
    <h1>Rekap poin pertandingan <em>cepat, akurat,</em> tanpa ribet.</h1>
    <p class="lead">Masukkan nickname, rank, dan kill tiap match. WINrekap menghitung total poin,
      mengurutkan leaderboard, dan menentukan juara 1–3 secara otomatis.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="index.php?page=rekap">Mulai Rekap Poin</a>
      <a class="btn btn-ghost" href="index.php?page=panduan">Lihat Panduan</a>
    </div>

    <div class="stat-grid">
      <div class="stat"><strong>12</strong><span>Tim per turnamen</span></div>
      <div class="stat"><strong>3</strong><span>Match (M1–M3)</span></div>
      <div class="stat"><strong>1</strong><span>Kill = 1 poin</span></div>
      <div class="stat"><strong>0</strong><span>Data kosong = 0 poin</span></div>
    </div>
  </section>

  <section class="container section">
    <h2 class="section-title">Masalah yang diselesaikan</h2>
    <div class="card-grid">
      <article class="card">
        <h3>Hitung manual rawan salah</h3>
        <p>Rekap poin dengan spreadsheet memakan waktu dan mudah keliru saat menentukan juara.</p>
      </article>
      <article class="card">
        <h3>Butuh hasil secepat mungkin</h3>
        <p>Organizer perlu mengumumkan hasil tepat setelah match terakhir tanpa menunggu lama.</p>
      </article>
      <article class="card">
        <h3>Tanpa akun &amp; database</h3>
        <p>Cukup buka halaman, isi data, dan dapatkan leaderboard lengkap di perangkat apa pun.</p>
      </article>
    </div>
  </section>

  <section class="container section">
    <h2 class="section-title">Tiga langkah saja</h2>
    <ol class="steps">
      <li><span class="step-num">1</span><div><h3>Isi info turnamen</h3><p>Judul, jam, dan room pertandingan.</p></div></li>
      <li><span class="step-num">2</span><div><h3>Input 12 nickname tim</h3><p>Lalu isi rank dan kill untuk M1, M2, dan M3.</p></div></li>
      <li><span class="step-num">3</span><div><h3>Hitung otomatis</h3><p>Total kill, total poin, leaderboard, dan juara 1–3 langsung tampil.</p></div></li>
    </ol>
  </section>

<?php elseif ($page === 'rekap'): ?>
  <section class="container section page-head">
    <div>
      <span class="badge">Rekap Poin</span>
      <h1>Input Pertandingan</h1>
      <p class="muted">Kosongkan rank/kill jika tim tidak memiliki data pada match tersebut (bernilai 0).</p>
    </div>
    <div class="page-head-actions">
      <form method="post" action="index.php?page=rekap">
        <input type="hidden" name="action" value="contoh">
        <button type="submit" class="btn btn-ghost">Isi Data Contoh</button>
      </form>
      <form method="post" action="index.php?page=rekap" id="reset-rekap">
        <input type="hidden" name="action" value="reset">
        <button type="submit" class="btn btn-danger">Reset</button>
      </form>
    </div>
  </section>

  <?php if ($errors !== []): ?>
  <section class="container">
    <div class="alert" role="alert">
      <strong>Periksa kembali input berikut:</strong>
      <ul>
        <?php foreach ($errors as $message): ?>
          <li><?= e($message) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <?php endif; ?>

  <script type="application/json" id="poin-config"><?= json_encode(['placement' => $points['placement'], 'kill' => kill_points($points)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

  <section class="container section">
    <form method="post" action="index.php?page=rekap" class="rekap-form" novalidate>
      <input type="hidden" name="action" value="hitung">

      <div class="card form-meta">
        <h2 class="card-title">Info Turnamen</h2>
        <div class="meta-grid">
          <label class="field">
            <span>Judul Turnamen</span>
            <input type="text" name="title" value="<?= e($form['title']) ?>" placeholder="Contoh: Free Fire Community Cup" maxlength="80">
            <?php if (isset($errors['title'])): ?><small class="error-text"><?= e($errors['title']) ?></small><?php endif; ?>
          </label>
          <label class="field">
            <span>Jam</span>
            <input type="time" name="time" value="<?= e($form['time']) ?>">
          </label>
          <label class="field">
            <span>Room</span>
            <input type="text" name="room" value="<?= e($form['room']) ?>" placeholder="ID / nama room" maxlength="40">
          </label>
        </div>
      </div>

      <div class="rekap-tools">
        <label class="field search-field">
          <span>Cari Tim</span>
          <input type="search" id="team-search" placeholder="Cari nickname…" autocomplete="off" aria-controls="team-list">
        </label>
        <label class="field filter-field">
          <span>Filter</span>
          <select id="team-filter">
            <option value="all">Semua tim</option>
            <option value="filled">Sudah diisi</option>
            <option value="empty">Belum diisi</option>
          </select>
        </label>
      </div>
      <p class="muted small-note tools-note">Draft tersimpan otomatis di perangkat ini (Local Storage).</p>

      <div class="match-tabs" id="match-tabs" role="group" aria-label="Pilih match">
        <?php foreach ($matchLabels as $m => $label): ?>
        <button type="button" class="match-tab<?= $m === 0 ? ' active' : '' ?>" data-match="<?= $m ?>"
                aria-pressed="<?= $m === 0 ? 'true' : 'false' ?>">
          <span class="match-tab-label"><?= $label ?></span>
          <span class="match-tab-progress"><span data-progress="<?= $m ?>"><?= $progress[$m] ?></span>/<?= MAX_TEAMS ?> terisi</span>
          <span class="match-tab-bar"><span data-progress-bar="<?= $m ?>" style="width:<?= (int) round($progress[$m] / MAX_TEAMS * 100) ?>%"></span></span>
        </button>
        <?php endforeach; ?>
      </div>

      <div class="team-list" id="team-list">
        <?php foreach ($form['teams'] as $i => $team): ?>
        <fieldset class="team-card" data-team="<?= $i ?>">
          <legend>Tim <?= $i + 1 ?></legend>
          <label class="field nickname">
            <span>Nickname</span>
            <input type="text" name="nickname[<?= $i ?>]" value="<?= e($team['nickname']) ?>"
                   placeholder="Nickname tim <?= $i + 1 ?>" maxlength="40" autocomplete="off">
          </label>
          <?php foreach ($matchLabels as $m => $label):
              $pv = preview_match_points($team['matches'][$m]['rank'] ?? '', $team['matches'][$m]['kill'] ?? '', $points);
          ?>
          <div class="match-panel" data-match="<?= $m ?>"<?= $m === 0 ? '' : ' hidden' ?>>
            <div class="match-panel-head">
              <span class="match-label"><?= $label ?></span>
              <span class="match-points" data-match-points="<?= $m ?>"><?= $pv === null ? '—' : (int) $pv . ' poin' ?></span>
            </div>
            <div class="match-inputs">
              <label class="field">
                <span>Rank 1–12</span>
                <input type="number" inputmode="numeric" min="1" max="12" step="1"
                       name="rank[<?= $i ?>][<?= $m ?>]"
                       value="<?= e($team['matches'][$m]['rank'] ?? '') ?>" placeholder="–">
              </label>
              <label class="field">
                <span>Kill</span>
                <input type="number" inputmode="numeric" min="0" step="1"
                       name="kill[<?= $i ?>][<?= $m ?>]"
                       value="<?= e($team['matches'][$m]['kill'] ?? '') ?>" placeholder="0">
              </label>
            </div>
          </div>
          <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>
      </div>

      <p class="muted small-note filter-empty-note" id="filter-empty-note" hidden>Tidak ada tim yang cocok dengan pencarian/filter ini.</p>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Hitung Leaderboard</button>
        <a class="btn btn-ghost" href="index.php?page=panduan">Baca aturan poin</a>
        <span class="draft-status" id="draft-status" role="status"></span>
      </div>
      <p class="muted small-note">Leaderboard bisa dihitung setelah M1, M2, maupun M3 — match yang belum diisi bernilai 0.</p>
    </form>
  </section>

  <?php if ($result !== null): ?>
  <section class="container section" id="hasil">
    <div class="section-head">
      <div>
        <h2 class="section-title">Hasil Rekap</h2>
        <p class="muted">
          <?= e($form['title'] !== '' ? $form['title'] : 'Turnamen') ?>
          <?php if ($form['time'] !== ''): ?> · <?= e($form['time']) ?><?php endif; ?>
          <?php if ($form['room'] !== ''): ?> · Room <?= e($form['room']) ?><?php endif; ?>
        </p>
      </div>
      <div class="result-actions">
        <span class="badge"><?= count($result) ?> tim</span>
        <button type="button" class="btn btn-primary" id="export-png">Unduh PNG</button>
      </div>
    </div>

    <div class="podium">
      <?php foreach ($winners as $winner): ?>
      <article class="podium-card place-<?= $winner['position'] ?>">
        <span class="podium-rank"><?= $winner['position'] === 1 ? '🥇' : ($winner['position'] === 2 ? '🥈' : '🥉') ?> Juara <?= $winner['position'] ?></span>
        <h3><?= e($winner['nickname']) ?></h3>
        <p><strong><?= $winner['total_points'] ?></strong> poin · <?= $winner['total_kill'] ?> kill</p>
      </article>
      <?php endforeach; ?>
    </div>

    <div class="table-wrap">
      <table class="leaderboard">
        <thead>
          <tr>
            <th>#</th>
            <th>Tim</th>
            <?php foreach ($matchLabels as $label): ?>
              <th><?= $label ?><small>Rank / Kill</small></th>
            <?php endforeach; ?>
            <th>Total Kill</th>
            <th>Total Poin</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($result as $row): ?>
          <tr class="<?= $row['position'] <= 3 ? 'top-' . $row['position'] : '' ?>">
            <td class="pos"><?= $row['position'] ?></td>
            <td class="team-name"><?= e($row['nickname']) ?></td>
            <?php foreach ($row['matches'] as $match): ?>
              <td class="match-cell">
                <span class="chip">#<?= $match['rank'] === null ? '–' : (int) $match['rank'] ?></span>
                <span class="kills"><?= (int) $match['kill'] ?> kill</span>
                <small><?= (int) $match['points'] ?> poin</small>
              </td>
            <?php endforeach; ?>
            <td class="num"><?= (int) $row['total_kill'] ?></td>
            <td class="num strong"><?= (int) $row['total_points'] ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php
    $exportData = [
        'title' => $form['title'] !== '' ? $form['title'] : 'Turnamen',
        'time'  => $form['time'],
        'room'  => $form['room'],
        'kill'  => kill_points($points),
        'teams' => array_map(static function (array $row): array {
            return [
                'position'     => $row['position'],
                'nickname'     => $row['nickname'],
                'matches'      => array_map(static function (array $match): array {
                    return ['rank' => $match['rank'], 'kill' => $match['kill']];
                }, $row['matches']),
                'total_kill'   => $row['total_kill'],
                'total_points' => $row['total_points'],
            ];
        }, $result),
    ];
    ?>
    <script type="application/json" id="export-data"><?= json_encode($exportData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  </section>
  <?php endif; ?>

<?php elseif ($page === 'pengaturan'): ?>
  <section class="container section page-head">
    <div>
      <span class="badge">Pengaturan</span>
      <h1>Sistem Poin</h1>
      <p class="muted">Atur poin placement rank 1–12 dan poin per kill. Pengaturan disimpan di sesi PHP
        dan langsung dipakai saat menghitung leaderboard.</p>
    </div>
  </section>

  <?php if ($pointSaved): ?>
  <section class="container">
    <div class="alert alert-success" role="status">Pengaturan poin tersimpan. Hitung ulang rekap agar hasil memakai sistem poin terbaru.</div>
  </section>
  <?php endif; ?>

  <?php if ($pointErrors !== []): ?>
  <section class="container">
    <div class="alert" role="alert">
      <strong>Periksa kembali pengaturan berikut:</strong>
      <ul>
        <?php foreach ($pointErrors as $message): ?>
          <li><?= e($message) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <?php endif; ?>

  <section class="container section">
    <form method="post" action="index.php?page=pengaturan" class="rekap-form">
      <input type="hidden" name="action" value="simpan_poin">

      <div class="card">
        <h2 class="card-title">Poin Placement</h2>
        <p class="muted">Isi bilangan bulat 0 atau lebih untuk setiap peringkat.</p>
        <div class="points-grid">
          <?php for ($rank = 1; $rank <= 12; $rank++): ?>
          <label class="field">
            <span>Rank <?= $rank ?></span>
            <input type="number" inputmode="numeric" min="0" step="1"
                   name="placement[<?= $rank ?>]" value="<?= e($pointValues[$rank]) ?>">
          </label>
          <?php endfor; ?>
        </div>

        <label class="field points-kill">
          <span>Poin per Kill</span>
          <input type="number" inputmode="numeric" min="0" step="1" name="kill" value="<?= e($killValue) ?>">
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
      </div>
    </form>

    <form method="post" action="index.php?page=pengaturan" class="reset-poin-form">
      <input type="hidden" name="action" value="reset_poin">
      <div class="form-actions">
        <button type="submit" class="btn btn-ghost">Reset ke Default</button>
      </div>
    </form>

    <p class="muted small-note">Sistem poin aktif saat ini: rank 1 = <?= (int) $points['placement'][1] ?> poin,
      <?= kill_points($points) ?> poin per kill.</p>
  </section>

<?php else: ?>
  <section class="container section page-head">
    <div>
      <span class="badge">Panduan</span>
      <h1>Cara Kerja &amp; Aturan Poin</h1>
      <p class="muted">Semua perhitungan dijalankan otomatis dan akurat, tanpa database.</p>
    </div>
  </section>

  <section class="container section">
    <div class="card-grid two">
      <article class="card">
        <h3>1. Input data</h3>
        <p>Isi judul turnamen, jam, dan room. Masukkan maksimal 12 nickname tim.
          Rank dan kill diisi untuk M1, M2, dan M3.</p>
      </article>
      <article class="card">
        <h3>2. Validasi</h3>
        <p>Rank wajib bilangan bulat 1–12. Kill wajib bilangan bulat 0 atau lebih.
          Field kosong dianggap data tidak ada dan bernilai 0.</p>
      </article>
      <article class="card">
        <h3>3. Perhitungan</h3>
        <p>Poin match = poin placement + jumlah kill. Total poin adalah jumlah ketiga match.</p>
      </article>
      <article class="card">
        <h3>4. Peringkat</h3>
        <p>Urutan: total poin terbesar, lalu total kill terbesar, lalu urutan input jika masih seri.</p>
      </article>
    </div>
  </section>

  <section class="container section">
    <h2 class="section-title">Tabel Poin Placement</h2>
    <div class="table-wrap">
      <table class="leaderboard points-table">
        <thead>
          <tr>
            <th>Rank</th>
            <?php foreach (array_keys($points['placement']) as $rank): ?><th><?= $rank ?></th><?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="team-name">Poin</td>
            <?php foreach ($points['placement'] as $pointsValue): ?><td class="num"><?= (int) $pointsValue ?></td><?php endforeach; ?>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="muted small-note">Tambahan: setiap 1 kill bernilai <?= kill_points($points) ?> poin.
      Contoh: rank 1 dengan 5 kill = <?= (int) $points['placement'][1] ?> + <?= 5 * kill_points($points) ?> =
      <?= (int) $points['placement'][1] + 5 * kill_points($points) ?> poin.</p>
  </section>

  <section class="container section">
    <h2 class="section-title">Tema Tampilan</h2>
    <p class="muted">Tersedia empat tema: Light, Dark, Gaming (ungu neon), dan Esports (merah hitam).
      Pilihan tema disimpan di Local Storage browser sehingga tetap aktif saat halaman dibuka kembali.</p>
  </section>
<?php endif; ?>
</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <span>&copy; 2026 WINrekap. All rights reserved.</span>
    <span>Rekap Cepat, Hasil Akurat.</span>
  </div>
</footer>

<script src="assets/app.js"></script>
</body>
</html>
