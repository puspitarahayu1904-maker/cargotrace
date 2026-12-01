<?php

namespace App\Support;

use App\Models\Location;

/**
 * Real-world shipping lanes expressed as intermediate waypoints [lat, lng]
 * (straits, canals, capes) so that simulated vessels follow sea routes instead of
 * flying across land. Lookup works in both directions.
 */
class RouteCatalog
{
    private static function parts(): array
    {
        return [
            'malacca'  => [[2.8, 100.6], [5.0, 98.4], [5.9, 95.0]],
            'indian'   => [[5.9, 87.0], [5.7, 80.5], [10.0, 65.0], [12.3, 51.5], [12.7, 45.0], [12.6, 43.3]],
            'redsea'   => [[15.5, 41.8], [20.0, 38.5], [25.0, 35.3], [27.8, 33.7], [29.9, 32.55], [31.3, 32.35]],
            'med'      => [[34.0, 28.0], [35.3, 18.0], [37.2, 10.0], [37.0, 3.0], [35.95, -5.6]],
            'atl_north' => [[36.5, -9.6], [43.0, -10.0], [48.6, -6.0], [50.0, -1.5], [51.0, 1.6], [52.0, 3.3]],
        ];
    }

    /** @return array<string, array<int, array{0: float, 1: float}>> */
    public static function lanes(): array
    {
        $p = self::parts();
        $sgToRtm = array_merge([[1.15, 103.45]], $p['malacca'], $p['indian'], $p['redsea'], $p['med'], $p['atl_north']);

        return [
            'SGSIN>NLRTM' => $sgToRtm,
            'IDBLW>NLRTM' => array_merge([[4.9, 98.2], [5.9, 95.0]], $p['indian'], $p['redsea'], $p['med'], $p['atl_north']),
            'IDBLW>SGSIN' => [[3.4, 99.9], [2.8, 100.6], [1.15, 103.45]],
            'SGSIN>AUFRE' => [[1.0, 104.5], [-3.5, 108.0], [-5.6, 111.5], [-8.75, 115.75], [-12.0, 114.5], [-28.0, 112.0]],
            'NLRTM>USNYC' => [[52.0, 3.3], [51.0, 1.6], [50.0, -1.5], [49.7, -6.0], [48.0, -30.0], [42.0, -55.0], [40.2, -72.5]],
            'BRSSZ>NLRTM' => [[-24.5, -44.0], [-10.0, -30.0], [5.0, -25.0], [20.0, -21.0], [36.0, -12.0], [43.0, -10.0], [48.6, -6.0], [50.0, -1.5], [51.0, 1.6], [52.0, 3.3]],
            'CNSHA>SGSIN' => [[28.5, 123.0], [25.0, 123.0], [22.0, 119.5], [16.0, 114.0], [8.0, 109.0], [2.5, 105.5]],
            'CNSHA>NLRTM' => array_merge([[28.5, 123.0], [25.0, 123.0], [22.0, 119.5], [16.0, 114.0], [8.0, 109.0], [2.5, 105.5]], $sgToRtm),
            'AEJEA>INNSA' => [[26.3, 55.2], [26.5, 56.5], [24.8, 58.8], [21.5, 64.5], [19.2, 70.5]],
        ];
    }

    /** Intermediate waypoints between two locations ([] = straight line). */
    public static function waypoints(?Location $from, ?Location $to): array
    {
        if (! $from || ! $to) return [];
        $lanes = self::lanes();
        if (isset($lanes["{$from->code}>{$to->code}"])) return $lanes["{$from->code}>{$to->code}"];
        if (isset($lanes["{$to->code}>{$from->code}"])) return array_reverse($lanes["{$to->code}>{$from->code}"]);
        return [];
    }
}
