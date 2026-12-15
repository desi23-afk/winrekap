<?php
declare(strict_types=1);

/**
 * WINrekap - modul validasi & perhitungan (dipisah dari tampilan
 * supaya mudah diuji dengan BVA / White Box).
 */

const MAX_TEAMS   = 12;
const MATCH_COUNT = 3;

/** Poin placement: rank 1..12 */
const RANK_POINTS = [
    1 => 12, 2 => 9, 3 => 8, 4 => 7, 5 => 6, 6 => 5,
    7 => 4, 8 => 3, 9 => 2, 10 => 1, 11 => 0, 12 => 0,
];

/** Poin per kill default. */
const DEFAULT_KILL_POINT = 1;

/** Nilai kosong dianggap data pertandingan tidak ada (0 poin). */
function is_blank($value): bool
{
    return $value === null || (is_string($value) && trim($value) === '');
}

/** Sistem poin default (placement 1-12 + poin per kill). */
function default_points(): array
{
    return ['placement' => RANK_POINTS, 'kill' => DEFAULT_KILL_POINT];
}

/** Poin placement untuk sebuah rank sesuai pengaturan aktif. Data kosong = 0. */
function placement_points(?int $rank, ?array $settings = null): int
{
    if ($rank === null) {
        return 0;
    }
    $placement = $settings['placement'] ?? RANK_POINTS;
    return isset($placement[$rank]) ? (int) $placement[$rank] : 0;
}

/** Poin per kill sesuai pengaturan aktif. */
function kill_points(?array $settings = null): int
{
    return (int) ($settings['kill'] ?? DEFAULT_KILL_POINT);
}

/**
 * Validasi satu nilai poin: wajib bilangan bulat >= 0.
 * @return array{value:?int, error:?string}
 */
function validate_point_value($value, string $label): array
{
    $text = trim((string) $value);
    if (!preg_match('/^\d+$/', $text)) {
        return ['value' => null, 'error' => $label . ' harus bilangan bulat 0 atau lebih.'];
    }
    return ['value' => (int) $text, 'error' => null];
}

/**
 * Validasi seluruh pengaturan sistem poin.
 * @return array{ok:bool, errors:array<string,string>, data:array}
 */
function validate_point_settings(array $post): array
{
    $errors    = [];
    $placement = [];
    for ($rank = 1; $rank <= 12; $rank++) {
        $check = validate_point_value($post['placement'][$rank] ?? null, 'Poin rank ' . $rank);
        if ($check['error'] !== null) {
            $errors['placement_' . $rank] = $check['error'];
        }
        $placement[$rank] = $check['value'] ?? 0;
    }

    $kill = validate_point_value($post['kill'] ?? null, 'Poin per kill');
    if ($kill['error'] !== null) {
        $errors['kill'] = $kill['error'];
    }

    return [
        'ok'     => $errors === [],
        'errors' => $errors,
        'data'   => ['placement' => $placement, 'kill' => $kill['value'] ?? DEFAULT_KILL_POINT],
    ];
}

/**
 * Validasi rank: boleh kosong, selain itu wajib bilangan bulat 1-12.
 * @return array{value:?int, error:?string}
 */
function validate_rank($value, string $label): array
{
    if (is_blank($value)) {
        return ['value' => null, 'error' => null];
    }
    $text = trim((string) $value);
    if (!preg_match('/^\d+$/', $text)) {
        return ['value' => null, 'error' => $label . ' harus bilangan bulat 1-12.'];
    }
    $number = (int) $text;
    if ($number < 1 || $number > 12) {
        return ['value' => null, 'error' => $label . ' harus bilangan bulat 1-12.'];
    }
    return ['value' => $number, 'error' => null];
}

/**
 * Validasi kill: boleh kosong, selain itu wajib bilangan bulat >= 0.
 * @return array{value:?int, error:?string}
 */
function validate_kill($value, string $label): array
{
    if (is_blank($value)) {
        return ['value' => null, 'error' => null];
    }
    $text = trim((string) $value);
    if (!preg_match('/^\d+$/', $text)) {
        return ['value' => null, 'error' => $label . ' harus bilangan bulat 0 atau lebih.'];
    }
    return ['value' => (int) $text, 'error' => null];
}

/**
 * Validasi seluruh input form rekap.
 *
 * @return array{ok:bool, errors:array<string,string>, data:array}
 */
function validate_submission(array $post): array
{
    $errors = [];
    $title  = trim((string) ($post['title'] ?? ''));
    $time   = trim((string) ($post['time'] ?? ''));
    $room   = trim((string) ($post['room'] ?? ''));

    if ($title === '') {
        $errors['title'] = 'Judul turnamen wajib diisi.';
    }

    $teams    = [];
    $nicknames = isset($post['nickname']) && is_array($post['nickname']) ? $post['nickname'] : [];

    for ($i = 0; $i < MAX_TEAMS; $i++) {
        $nickname = trim((string) ($nicknames[$i] ?? ''));
        if ($nickname === '') {
            continue; // tim tanpa nickname diabaikan
        }
        $matches = [];
        for ($m = 0; $m < MATCH_COUNT; $m++) {
            $rankLabel = sprintf('Rank M%d tim %s', $m + 1, $nickname);
            $killLabel = sprintf('Kill M%d tim %s', $m + 1, $nickname);

            $rank = validate_rank($post['rank'][$i][$m] ?? null, $rankLabel);
            $kill = validate_kill($post['kill'][$i][$m] ?? null, $killLabel);

            if ($rank['error'] !== null) {
                $errors['rank_' . $i . '_' . $m] = $rank['error'];
            }
            if ($kill['error'] !== null) {
                $errors['kill_' . $i . '_' . $m] = $kill['error'];
            }
            $matches[] = ['rank' => $rank['value'], 'kill' => $kill['value']];
        }
        $teams[] = ['nickname' => $nickname, 'matches' => $matches];
    }

    if ($teams === []) {
        $errors['teams'] = 'Isi minimal satu nickname tim.';
    }

    return [
        'ok'     => $errors === [],
        'errors' => $errors,
        'data'   => [
            'title' => $title,
            'time'  => $time,
            'room'  => $room,
            'teams' => $teams,
        ],
    ];
}

/**
 * Hitung poin tiap match, total kill, total poin,
 * lalu urutkan: total poin desc, total kill desc, urutan input asc.
 *
 * @return array<int, array>  baris leaderboard berurutan
 */
function calculate_leaderboard(array $teams, ?array $settings = null): array
{
    $killPoint = kill_points($settings);

    $rows = [];
    foreach ($teams as $order => $team) {
        $matches    = [];
        $totalKill  = 0;
        $totalPoint = 0;

        foreach ($team['matches'] as $match) {
            $rank   = $match['rank'];
            $kill   = $match['kill'] ?? 0;
            $points = placement_points($rank, $settings) + ($killPoint * $kill);

            $totalKill  += $kill;
            $totalPoint += $points;
            $matches[]   = ['rank' => $rank, 'kill' => $kill, 'points' => $points];
        }

        $rows[] = [
            'order'    => $order,
            'nickname' => $team['nickname'],
            'matches'  => $matches,
            'total_kill'   => $totalKill,
            'total_points' => $totalPoint,
        ];
    }

    usort($rows, static function (array $a, array $b): int {
        if ($a['total_points'] !== $b['total_points']) {
            return $b['total_points'] <=> $a['total_points'];
        }
        if ($a['total_kill'] !== $b['total_kill']) {
            return $b['total_kill'] <=> $a['total_kill'];
        }
        return $a['order'] <=> $b['order'];
    });

    foreach ($rows as $index => &$row) {
        $row['position'] = $index + 1;
    }
    unset($row);

    return $rows;
}

/** Ambil juara 1-3 dari leaderboard. */
function get_winners(array $leaderboard): array
{
    return array_slice($leaderboard, 0, 3);
}

/** Data contoh 12 tim Free Fire. */
function sample_data(): array
{
    $rows = [
        ['Alpha Fang',    [[1, 5], [2, 3], [4, 2]]],
        ['Bravo Six',     [[3, 4], [1, 6], [5, 1]]],
        ['Cyber Wolf',    [[5, 2], [4, 5], [2, 4]]],
        ['Delta Force',   [[2, 7], [6, 2], [1, 3]]],
        ['Echo Squad',    [[6, 1], [3, 4], [8, 3]]],
        ['Frost Bite',    [[4, 3], [7, 1], [3, 5]]],
        ['Ghost Ace',     [[7, 6], [5, 2], [6, 0]]],
        ['Hydra',         [[8, 2], [8, 3], [7, 4]]],
        ['Iron Lynx',     [[9, 1], [9, 2], [9, 1]]],
        ['Jade Viper',    [[10, 0], [10, 1], [10, 0]]],
        ['Kaze',          [[11, 3], [12, 0], [11, 2]]],
        ['Luna',          [[12, 0], [11, 2], [12, 0]]],
    ];

    $teams = [];
    foreach ($rows as $row) {
        $matches = [];
        foreach ($row[1] as $match) {
            $matches[] = ['rank' => $match[0], 'kill' => $match[1]];
        }
        $teams[] = ['nickname' => $row[0], 'matches' => $matches];
    }

    return [
        'title' => 'Free Fire Community Cup',
        'time'  => '19:30',
        'room'  => '4815162',
        'teams' => $teams,
    ];
}
