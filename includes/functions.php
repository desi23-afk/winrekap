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

/** Nilai kosong dianggap data pertandingan tidak ada (0 poin). */
function is_blank($value): bool
{
    return $value === null || (is_string($value) && trim($value) === '');
}

/** Poin placement untuk sebuah rank. Data kosong = 0. */
function placement_points(?int $rank): int
{
    if ($rank === null) {
        return 0;
    }
    return RANK_POINTS[$rank] ?? 0;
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
function calculate_leaderboard(array $teams): array
{
    $rows = [];
    foreach ($teams as $order => $team) {
        $matches    = [];
        $totalKill  = 0;
        $totalPoint = 0;

        foreach ($team['matches'] as $match) {
            $rank   = $match['rank'];
            $kill   = $match['kill'] ?? 0;
            $points = placement_points($rank) + $kill;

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
