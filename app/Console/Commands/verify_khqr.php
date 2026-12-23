<?php

function crc16CcittFalse(string $data): string
{
    $crc = 0xFFFF;
    $len = strlen($data);
    for ($i = 0; $i < $len; $i++) {
        $crc ^= (ord($data[$i]) << 8);
        for ($j = 0; $j < 8; $j++) {
            if ($crc & 0x8000) {
                $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
            } else {
                $crc = ($crc << 1) & 0xFFFF;
            }
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

function parseTlv(string $payload): array
{
    $tags = [];
    $i = 0;
    $n = strlen($payload);
    while ($i + 4 <= $n) {
        $tag = substr($payload, $i, 2);
        $len = (int) substr($payload, $i + 2, 2);
        $val = substr($payload, $i + 4, $len);
        $tags[] = ['tag' => $tag, 'len' => $len, 'actual_len' => strlen($val), 'value' => $val];
        $i += 4 + $len;
    }
    return ['tags' => $tags, 'leftover' => substr($payload, $i)];
}

$qr = $argv[1] ?? '00020101021229210017chorn_savann@bkrt52045999530384054041.505802KH5906SAVANN6010Phnom Penh62170713POS179800726563048CF4';

$crcPos = strrpos($qr, '6304');
if ($crcPos === false) {
    echo "Missing 6304 CRC tag\n";
    exit(1);
}

$body = substr($qr, 0, $crcPos + 4);
$providedCrc = strtoupper(substr($qr, $crcPos + 4));
$computedCrc = crc16CcittFalse($body);

echo "CRC Provided : {$providedCrc}\n";
echo "CRC Computed : {$computedCrc}\n";
echo "CRC Match    : " . ($providedCrc === $computedCrc ? "YES" : "NO") . "\n\n";

$parsed = parseTlv(substr($qr, 0, $crcPos));
foreach ($parsed['tags'] as $t) {
    echo sprintf("Tag %s | declared=%02d actual=%02d | %s\n", $t['tag'], $t['len'], $t['actual_len'], $t['value']);
    if (in_array($t['tag'], ['29', '30', '62'], true)) {
        $sub = parseTlv($t['value']);
        foreach ($sub['tags'] as $s) {
            echo sprintf("   └─ Sub %s | declared=%02d actual=%02d | %s\n", $s['tag'], $s['len'], $s['actual_len'], $s['value']);
        }
        if ($sub['leftover'] !== '') {
            echo "   └─ Sub leftover: {$sub['leftover']}\n";
        }
    }
}
if ($parsed['leftover'] !== '') {
    echo "Top-level leftover: {$parsed['leftover']}\n";
}