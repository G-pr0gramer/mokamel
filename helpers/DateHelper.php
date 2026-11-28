<?php
/**
 * Jalali (Shamsi) Date Helper for PHP 7.4+
 */

class DateHelper {
    public static function gregorianToJalali($gy, $gm, $gd) {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $jy = ($gy <= 1600) ? 0 : 979;
        $gy -= ($gy <= 1600) ? 621 : 1600;
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * ((int)($days / 12053));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        $jy += (int)(($days - 1) / 365);
        if ($days > 0) {
            $days = ($days - 1) % 365;
        }
        $jm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return [$jy, $jm, $jd];
    }

    public static function format($dateStr, $includeTime = false) {
        if (!$dateStr) return '—';
        $time = is_numeric($dateStr) ? (int)$dateStr : strtotime($dateStr);
        if (!$time) return (string)$dateStr;

        $gy = (int)date('Y', $time);
        $gm = (int)date('n', $time);
        $gd = (int)date('j', $time);
        $jDate = self::gregorianToJalali($gy, $gm, $gd);
        $res = sprintf('%04d/%02d/%02d', $jDate[0], $jDate[1], $jDate[2]);
        if ($includeTime) {
            $res .= ' ' . date('H:i', $time);
        }
        return $res;
    }
}
