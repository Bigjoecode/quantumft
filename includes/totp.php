<?php
/**
 * Two-factor authentication helpers:
 *  - TOTP codes (RFC 6238, 30-second, 6 digits, SHA-1) for authenticator apps
 *  - one-time recovery codes
 *  - a small QR code generator (byte mode, error correction M, versions 1–10) that outputs SVG,
 *    so the setup secret never leaves this server.
 */

const TOTP_PERIOD = 30;
const TOTP_DIGITS = 6;
const RECOVERY_CODE_COUNT = 10;

function base32_encode(string $bin): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alpha[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function base32_decode(string $s): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $s = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s));
    $bits = '';
    foreach (str_split($s) as $c) {
        $bits .= str_pad(decbin(strpos($alpha, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_new_secret(): string
{
    return base32_encode(random_bytes(20));
}

function totp_code(string $secret, int $step): string
{
    $hash = hash_hmac('sha1', pack('J', $step), base32_decode($secret), true);
    $o = ord($hash[19]) & 0x0F;
    $n = ((ord($hash[$o]) & 0x7F) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
    return str_pad((string) ($n % (10 ** TOTP_DIGITS)), TOTP_DIGITS, '0', STR_PAD_LEFT);
}

/**
 * Check a code against the current 30-second step ±1 (clock drift).
 * Returns the matched step, or null. Steps at or before $lastStep are refused so a code can't be reused.
 */
function totp_verify(string $secret, string $code, ?int $lastStep = null): ?int
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== TOTP_DIGITS) {
        return null;
    }
    $now = intdiv(time(), TOTP_PERIOD);
    foreach ([0, -1, 1] as $d) {
        $step = $now + $d;
        if ($lastStep !== null && $step <= $lastStep) {
            continue;
        }
        if (hash_equals(totp_code($secret, $step), $code)) {
            return $step;
        }
    }
    return null;
}

function totp_uri(string $secret, string $account, string $issuer): string
{
    return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($account)
        . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&period=' . TOTP_PERIOD . '&digits=' . TOTP_DIGITS;
}

/** Returns [plain codes to show once, JSON of hashes to store]. */
function recovery_codes_new(): array
{
    $alpha = 'abcdefghjkmnpqrstuvwxyz23456789';
    $codes = [];
    for ($i = 0; $i < RECOVERY_CODE_COUNT; $i++) {
        $c = '';
        for ($k = 0; $k < 10; $k++) {
            $c .= $alpha[random_int(0, strlen($alpha) - 1)];
        }
        $codes[] = substr($c, 0, 5) . '-' . substr($c, 5);
    }
    $hashes = array_map(static fn($c) => hash('sha256', str_replace('-', '', $c)), $codes);
    return [$codes, json_encode($hashes)];
}

/** If $input matches an unused recovery code, return the updated JSON (code removed); otherwise null. */
function recovery_code_use(?string $json, string $input): ?string
{
    $hashes = json_decode((string) $json, true) ?: [];
    $h = hash('sha256', strtolower(preg_replace('/[^A-Za-z0-9]/', '', $input)));
    foreach ($hashes as $i => $stored) {
        if (hash_equals($stored, $h)) {
            unset($hashes[$i]);
            return json_encode(array_values($hashes));
        }
    }
    return null;
}

function recovery_codes_left(?string $json): int
{
    return count(json_decode((string) $json, true) ?: []);
}

/* ==========================================================================
   QR code → SVG
   ========================================================================== */

function qr_svg(string $text, int $px = 4): string
{
    $m = qr_matrix($text);
    $n = count($m);
    $q = 4; // quiet zone
    $path = '';
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            if ($m[$y][$x]) {
                $path .= 'M' . ($x + $q) . ',' . ($y + $q) . 'h1v1h-1z';
            }
        }
    }
    $size = $n + 2 * $q;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . ($size * $px) . '" height="' . ($size * $px)
        . '" shape-rendering="crispEdges" role="img" aria-label="QR code"><rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="' . $path . '"/></svg>';
}

function qr_gf_mul(int $x, int $y): int
{
    $z = 0;
    for ($i = 7; $i >= 0; $i--) {
        $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
        $z ^= (($y >> $i) & 1) * $x;
    }
    return $z;
}

function qr_rs_ecc(array $data, int $degree): array
{
    $div = array_fill(0, $degree, 0);
    $div[$degree - 1] = 1;
    $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        for ($j = 0; $j < $degree; $j++) {
            $div[$j] = qr_gf_mul($div[$j], $root);
            if ($j + 1 < $degree) {
                $div[$j] ^= $div[$j + 1];
            }
        }
        $root = qr_gf_mul($root, 0x02);
    }
    $res = array_fill(0, $degree, 0);
    foreach ($data as $b) {
        $f = $b ^ array_shift($res);
        $res[] = 0;
        for ($i = 0; $i < $degree; $i++) {
            $res[$i] ^= qr_gf_mul($div[$i], $f);
        }
    }
    return $res;
}

/** @return bool[][] modules[row][col] */
function qr_matrix(string $text): array
{
    // Error correction level M: version => [ec codewords per block, [[blocks, data codewords], ...]]
    $table = [
        1 => [10, [[1, 16]]], 2 => [16, [[1, 28]]], 3 => [26, [[1, 44]]], 4 => [18, [[2, 32]]],
        5 => [24, [[2, 43]]], 6 => [16, [[4, 27]]], 7 => [18, [[4, 31]]], 8 => [22, [[2, 38], [2, 39]]],
        9 => [22, [[3, 36], [2, 37]]], 10 => [26, [[4, 43], [1, 44]]],
    ];
    $align = [1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34], 7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50]];

    $bytes = array_values(unpack('C*', $text) ?: []);
    $len = count($bytes);
    $ver = 0;
    foreach ($table as $v => [, $groups]) {
        $cap = 0;
        foreach ($groups as [$b, $d]) {
            $cap += $b * $d;
        }
        if (4 + ($v < 10 ? 8 : 16) + 8 * $len <= $cap * 8) {
            $ver = $v;
            break;
        }
    }
    if (!$ver) {
        throw new RuntimeException('Text too long for QR code');
    }
    [$ecLen, $groups] = $table[$ver];
    $capBytes = 0;
    foreach ($groups as [$b, $d]) {
        $capBytes += $b * $d;
    }

    // Bit stream
    $bits = '0100' . str_pad(decbin($len), $ver < 10 ? 8 : 16, '0', STR_PAD_LEFT);
    foreach ($bytes as $b) {
        $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
    }
    $bits .= str_repeat('0', min(4, $capBytes * 8 - strlen($bits)));
    $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
    $data = array_map('bindec', str_split($bits, 8));
    for ($pad = 0xEC; count($data) < $capBytes; $pad ^= 0xEC ^ 0x11) {
        $data[] = $pad;
    }

    // Blocks + error correction, then interleave
    $blocks = [];
    $off = 0;
    foreach ($groups as [$b, $d]) {
        for ($i = 0; $i < $b; $i++) {
            $chunk = array_slice($data, $off, $d);
            $off += $d;
            $blocks[] = [$chunk, qr_rs_ecc($chunk, $ecLen)];
        }
    }
    $final = [];
    $maxD = max(array_map(static fn($bl) => count($bl[0]), $blocks));
    for ($i = 0; $i < $maxD; $i++) {
        foreach ($blocks as $bl) {
            if ($i < count($bl[0])) {
                $final[] = $bl[0][$i];
            }
        }
    }
    for ($i = 0; $i < $ecLen; $i++) {
        foreach ($blocks as $bl) {
            $final[] = $bl[1][$i];
        }
    }

    // Function patterns
    $n = 17 + 4 * $ver;
    $mod = array_fill(0, $n, array_fill(0, $n, false));
    $fn = array_fill(0, $n, array_fill(0, $n, false));
    $set = static function (int $x, int $y, bool $dark) use (&$mod, &$fn): void {
        $mod[$y][$x] = $dark;
        $fn[$y][$x] = true;
    };
    for ($i = 0; $i < $n; $i++) {
        $set(6, $i, $i % 2 === 0);
        $set($i, 6, $i % 2 === 0);
    }
    foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x >= 0 && $x < $n && $y >= 0 && $y < $n) {
                    $dist = max(abs($dx), abs($dy));
                    $set($x, $y, $dist !== 2 && $dist !== 4);
                }
            }
        }
    }
    $ap = $align[$ver];
    $last = count($ap) - 1;
    foreach ($ap as $i => $ay) {
        foreach ($ap as $j => $ax) {
            if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                continue;
            }
            for ($dy = -2; $dy <= 2; $dy++) {
                for ($dx = -2; $dx <= 2; $dx++) {
                    $set($ax + $dx, $ay + $dy, max(abs($dx), abs($dy)) !== 1);
                }
            }
        }
    }
    $drawFormat = static function (int $mask) use ($set, $n): void {
        $d = (0 << 3) | $mask; // level M = 00
        $rem = $d;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($d << 10) | $rem) ^ 0x5412;
        $bit = static fn(int $i): bool => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, $bit($i));
        }
        $set(8, 7, $bit(6));
        $set(8, 8, $bit(7));
        $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $set($n - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $n - 15 + $i, $bit($i));
        }
        $set(8, $n - 8, true);
    };
    $drawFormat(0); // reserve the area
    if ($ver >= 7) {
        $rem = $ver;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $vb = ($ver << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $b = (($vb >> $i) & 1) === 1;
            $a = $n - 11 + $i % 3;
            $c = intdiv($i, 3);
            $set($a, $c, $b);
            $set($c, $a, $b);
        }
    }

    // Data (zig-zag)
    $i = 0;
    $total = count($final) * 8;
    for ($right = $n - 1; $right >= 1; $right -= 2) {
        if ($right === 6) {
            $right = 5;
        }
        for ($vert = 0; $vert < $n; $vert++) {
            for ($j = 0; $j < 2; $j++) {
                $x = $right - $j;
                $up = (($right + 1) & 2) === 0;
                $y = $up ? $n - 1 - $vert : $vert;
                if (!$fn[$y][$x] && $i < $total) {
                    $mod[$y][$x] = (($final[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                    $i++;
                }
            }
        }
    }

    // Pick the mask with the lowest penalty
    $applyMask = static function (array $m, int $k) use ($fn, $n): array {
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($fn[$y][$x]) {
                    continue;
                }
                $inv = match ($k) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    7 => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
                };
                if ($inv) {
                    $m[$y][$x] = !$m[$y][$x];
                }
            }
        }
        return $m;
    };
    $best = null;
    $bestScore = PHP_INT_MAX;
    $base = $mod;
    for ($k = 0; $k < 8; $k++) {
        $mod = $base;
        $drawFormat($k);
        $cand = $applyMask($mod, $k);
        $score = qr_penalty($cand);
        if ($score < $bestScore) {
            $bestScore = $score;
            $best = $cand;
        }
    }
    return $best;
}

function qr_penalty(array $m): int
{
    $n = count($m);
    $score = 0;
    $dark = 0;
    $lines = [];
    for ($y = 0; $y < $n; $y++) {
        $row = '';
        $col = '';
        for ($x = 0; $x < $n; $x++) {
            $row .= $m[$y][$x] ? '1' : '0';
            $col .= $m[$x][$y] ? '1' : '0';
            $dark += $m[$y][$x] ? 1 : 0;
        }
        $lines[] = $row;
        $lines[] = $col;
    }
    foreach ($lines as $line) {
        if (preg_match_all('/0{5,}|1{5,}/', $line, $runs)) {
            foreach ($runs[0] as $r) {
                $score += 3 + strlen($r) - 5;
            }
        }
        $score += 40 * (substr_count($line, '10111010000') + substr_count($line, '00001011101'));
    }
    for ($y = 0; $y < $n - 1; $y++) {
        for ($x = 0; $x < $n - 1; $x++) {
            $c = $m[$y][$x];
            if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                $score += 3;
            }
        }
    }
    $score += 10 * (int) floor(abs($dark * 100 / ($n * $n) - 50) / 5);
    return $score;
}
