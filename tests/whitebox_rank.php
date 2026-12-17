<?php
declare(strict_types=1);

// Simpan di folder tests WINrekap, lalu jalankan: php tests/whitebox_rank.php
require __DIR__ . '/../includes/functions.php';

// Salinan fungsi asli validate_rank dengan pencatat simpul.
// Logika dan urutan evaluasi kondisi tetap dipertahankan.
// Fungsi asli juga dipanggil terpisah untuk memeriksa kesamaan hasil.
function validate_rank_trace($value, string $label, array &$path): array
{
    $record = function (int $node, bool $condition) use (&$path): bool {
        $path[] = $node;
        return $condition;
    };

    $path = [1];
    if ($record(2, is_blank($value))) {
        $path[] = 3;
        $path[] = 12;
        return ['value' => null, 'error' => null];
    }
    $path[] = 4;
    $text = trim((string) $value);
    if ($record(5, !preg_match('/^\d+$/', $text))) {
        $path[] = 6;
        $path[] = 12;
        return ['value' => null, 'error' => $label . ' harus bilangan bulat 1-12.'];
    }
    $path[] = 7;
    $number = (int) $text;
    if ($record(8, $number < 1) || $record(9, $number > 12)) {
        $path[] = 10;
        $path[] = 12;
        return ['value' => null, 'error' => $label . ' harus bilangan bulat 1-12.'];
    }
    $path[] = 11;
    $path[] = 12;
    return ['value' => $number, 'error' => null];
}

$label = 'Rank M1 tim TEST TEAM';
$error = ['value' => null, 'error' => $label . ' harus bilangan bulat 1-12.'];
$cases = [
    ['P1', '',    ['value' => null, 'error' => null], [1,2,3,12]],
    ['P2', 'abc', $error, [1,2,4,5,6,12]],
    ['P3', '0',   $error, [1,2,4,5,7,8,10,12]],
    ['P4', '13',  $error, [1,2,4,5,7,8,9,10,12]],
    ['P5', '7',   ['value' => 7, 'error' => null], [1,2,4,5,7,8,9,11,12]],
];

$passed = 0;
echo "WHITE BOX TESTING WINrekap - validate_rank()\n";
echo "File: includes/functions.php\n";
echo "Cabang dicatat dari salinan berinstrumentasi; keluaran diuji juga pada fungsi asli.\n";
foreach ($cases as [$id, $input, $expected, $expectedPath]) {
    $path = [];
    $actual = validate_rank($input, $label);
    $traced = validate_rank_trace($input, $label, $path);
    $ok = $actual === $expected && $traced === $actual && $path === $expectedPath;
    if ($ok) {
        $passed++;
    }
    echo "\n{$id} | Input: " . var_export($input, true) . "\n";
    echo "Jalur harapan : " . implode(' -> ', $expectedPath) . "\n";
    echo "Jalur aktual  : " . implode(' -> ', $path) . "\n";
    echo "Harapan       : " . json_encode($expected, JSON_UNESCAPED_UNICODE) . "\n";
    echo "Aktual asli   : " . json_encode($actual, JSON_UNESCAPED_UNICODE) . "\n";
    echo "Hasil trace   : " . ($traced === $actual ? 'Sesuai fungsi asli' : 'Berbeda dari fungsi asli') . "\n";
    echo "Status        : " . ($ok ? 'LULUS' : 'GAGAL') . "\n";
}
echo "\nTotal: " . count($cases) . " | Lulus: {$passed} | Gagal: " . (count($cases) - $passed) . "\n";
exit($passed === count($cases) ? 0 : 1);
