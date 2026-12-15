<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_jadeepsync\local;

/**
 * Canonical JSON encoding, so that the same record always gives the same hash.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class canonical {
    /**
     * Encode data as canonical JSON: object keys sorted, no extra spaces, slashes and unicode unescaped.
     *
     * @param mixed $data array, object or scalar
     * @return string
     */
    public static function encode($data): string {
        return json_encode(self::normalise($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * SHA-256 of the canonical JSON of the data.
     *
     * @param mixed $data
     * @return string lower-case hex
     */
    public static function hash($data): string {
        return hash('sha256', self::encode($data));
    }

    /**
     * Turn objects into arrays and sort keys of associative arrays, recursively.
     *
     * @param mixed $data
     * @return mixed
     */
    protected static function normalise($data) {
        if (is_object($data)) {
            $data = (array) $data;
        }
        if (!is_array($data)) {
            return $data;
        }
        $islist = array_keys($data) === range(0, count($data) - 1);
        $out = [];
        foreach ($data as $key => $value) {
            $out[$key] = self::normalise($value);
        }
        if (!$islist) {
            ksort($out, SORT_STRING);
        }
        return $out;
    }
}
