<?php

/**
 * Converts a string into a boolean
 *
 * @param  string $str Any of (true|on|yes|y|1) will be interpreted as TRUE
 * @return bool
 */
function str2bool(string $str): bool
{
    return in_array(strtolower($str), ['true', 'on', 'yes', 'y', '1'], true);
}

/**
 * Format time duration human readable
 *
 * @param  float  $duration Seconds
 * @param  array  $units
 * @return string Time with unit "ms", "sec.", "min." or "h min."
 */
function time2str(float $duration, array $units = ['ms', 'sec.', 'min.', 'h', 'd']): string
{
    $sign = $duration < 0 ? '-' : '';
    $duration = abs($duration);

    switch (true) {
        case $duration < 1:
            // Milliseconds
            return sprintf('%s%d%s', $sign, $duration * 1000, $units[0]);

        case $duration < 60:
            // Seconds, trim ".0"
            return preg_replace('~\.0$~', '', sprintf('%s%.1f', $sign, $duration)) . $units[1];

        case $duration < 3600:
            // Minutes, trim ".0"
            return preg_replace('~\.0$~', '', sprintf('%s%.1f', $sign, $duration / 60)) . $units[2];

        case $duration < 86400:
            // Hours minutes
            $h = floor($duration / 3600);
            $m = round(($duration - $h * 3600) / 60);
            return $m ? sprintf('%s%d%s %d%s', $sign, $h, $units[3], $m, $units[2]) : $h . $units[3];

        default:
            // Days, hours, minutes
            $d = floor($duration / 86400);
            $h = floor(($duration - $d * 86400) / 3600);
            $m = round(($duration - $d * 86400 - $h * 3600) / 60);
            return sprintf('%s%d%s %d%s %d%s', $sign, $d, $units[4], $h, $units[3], $m, $units[2]);
    }
}
