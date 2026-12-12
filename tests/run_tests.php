<?php
declare(strict_types=1);

/**
 * Uji validasi & perhitungan WINrekap (BVA sederhana, tanpa framework).
 * Jalankan: php tests/run_tests.php
 */

require __DIR__ . '/../includes/functions.php';

$passed = 0;
$failed = 0;

function check(string $name, $actual, $expected): void
{
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        echo "  OK   {$name}\n";
    } else {
        $failed++;
        echo "  FAIL {$name}\n";
        echo "       expected: " . var_export($expected, true) . "\n";
        echo "       actual  : " . var_export($actual, true) . "\n";
    }
}

function team(string $name, array $matches): array
{
    $list = [];
    foreach ($matches as $m) {
        $list[] = ['rank' => $m[0], 'kill' => $m[1]];
    }
    return ['nickname' => $name, 'matches' => $list];
}

echo "== Pemetaan poin placement ==\n";
$expectedPoints = [1 => 12, 2 => 9, 3 => 8, 4 => 7, 5 => 6, 6 => 5, 7 => 4, 8 => 3, 9 => 2, 10 => 1, 11 => 0, 12 => 0];
foreach ($expectedPoints as $rank => $points) {
    check("rank {$rank} = {$points} poin", placement_points($rank), $points);
}
check('rank kosong (null) = 0 poin', placement_points(null), 0);

echo "\n== Validasi rank (BVA) ==\n";
check('rank "1" valid', validate_rank('1', 'Rank')['value'], 1);
check('rank "12" valid', validate_rank('12', 'Rank')['value'], 12);
check('rank "0" ditolak', validate_rank('0', 'Rank')['value'], null);
check('rank "0" pesan error', validate_rank('0', 'Rank')['error'] !== null, true);
check('rank "13" ditolak', validate_rank('13', 'Rank')['error'] !== null, true);
check('rank "1.5" ditolak', validate_rank('1.5', 'Rank')['error'] !== null, true);
check('rank "abc" ditolak', validate_rank('abc', 'Rank')['error'] !== null, true);
check('rank kosong diterima (0 poin)', validate_rank('', 'Rank'), ['value' => null, 'error' => null]);

echo "\n== Validasi kill (BVA) ==\n";
check('kill "0" valid', validate_kill('0', 'Kill')['value'], 0);
check('kill "20" valid', validate_kill('20', 'Kill')['value'], 20);
check('kill "-1" ditolak', validate_kill('-1', 'Kill')['error'] !== null, true);
check('kill "2.5" ditolak', validate_kill('2.5', 'Kill')['error'] !== null, true);
check('kill kosong diterima (0 poin)', validate_kill('', 'Kill'), ['value' => null, 'error' => null]);

echo "\n== Validasi form ==\n";
$empty = validate_submission([]);
check('judul kosong ditolak', isset($empty['errors']['title']), true);
check('tanpa tim ditolak', isset($empty['errors']['teams']), true);
$bad = validate_submission([
    'title'    => 'Cup',
    'nickname' => ['Tim A'],
    'rank'     => [[0, 2, 3]],
    'kill'     => [[5, -2, 1]],
]);
check('form dengan rank 0 tidak valid', $bad['ok'], false);
check('error rank tercatat', isset($bad['errors']['rank_0_0']), true);
check('error kill tercatat', isset($bad['errors']['kill_0_1']), true);

echo "\n== Perhitungan & urutan (data contoh) ==\n";
$sample = sample_data();
$board  = calculate_leaderboard($sample['teams']);

check('jumlah tim = 12', count($board), 12);
check('juara 1 = Delta Force', $board[0]['nickname'], 'Delta Force');
check('poin juara 1 = 38', $board[0]['total_points'], 38);
check('kill juara 1 = 12', $board[0]['total_kill'], 12);
check('juara 2 = Alpha Fang (seri poin, kill lebih kecil)', $board[1]['nickname'], 'Alpha Fang');
check('juara 3 = Bravo Six', $board[2]['nickname'], 'Bravo Six');
check('posisi terakhir = Luna', $board[11]['nickname'], 'Luna');
check('total poin seluruh tim = 261', array_sum(array_column($board, 'total_points')), 261);
check('juara 1-3', array_column(get_winners($board), 'nickname'), ['Delta Force', 'Alpha Fang', 'Bravo Six']);

echo "\n== Seri total poin & kill: urutan input ==\n";
$tie = calculate_leaderboard([
    team('Pertama', [[1, 2], [5, 0], [10, 0]]),
    team('Kedua',   [[2, 2], [3, 0], [9, 0]]),
]);
check('kedua tim sama-sama 21 poin & 2 kill', [$tie[0]['total_points'], $tie[0]['total_kill']], [21, 2]);
check('seri poin & kill -> input pertama menang', $tie[0]['nickname'], 'Pertama');

echo "\n== Data kosong bernilai 0 ==\n";
$zero = calculate_leaderboard([team('Tanpa Data', [[null, null], [null, null], [null, null]])]);
check('total poin = 0', $zero[0]['total_points'], 0);
check('total kill = 0', $zero[0]['total_kill'], 0);
check('poin match = 0', $zero[0]['matches'][0]['points'], 0);

echo "\n== Hasil ==\n";
echo "Lulus: {$passed} | Gagal: {$failed}\n";
exit($failed === 0 ? 0 : 1);
