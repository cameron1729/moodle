<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace core_reportbuilder\local\aggregation;

use core_date;
use core_reportbuilder\local\report\column;
use DateTimeImmutable;
use DateTimeZone;
use IntlTimeZone;

/**
 * Abstract base class for date-related column aggregation types
 *
 * @package     core_reportbuilder
 * @copyright   2026 Paul Holden <paulh@moodle.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class datebase extends base {
    /**
     * This aggregation can be performed on timestamp columns
     *
     * @param int $columntype
     * @return bool
     */
    public static function compatible(int $columntype): bool {
        return $columntype === column::TYPE_TIMESTAMP;
    }

    /**
     * When applied to a column, we should group by its fields
     *
     * @return bool
     */
    public static function column_groupby(): bool {
        return true;
    }

    /**
     * Returns aggregated column type
     *
     * @param int $columntype
     * @return int
     */
    public static function get_column_type(int $columntype): int {
        return column::TYPE_TIMESTAMP;
    }

    /**
     * Return SQL to truncate a timestamp field to a given date boundary using DB-specific date functions
     *
     * Convert to the user's local time before truncating. The result is the local calendar date
     * expressed as midnight UTC, so it must also be formatted in UTC.
     *
     * @param string $field
     * @param string $unit The truncation unit: 'month' or 'year'
     * @return string
     */
    protected static function get_date_field_sql(string $field, string $unit): string {
        global $DB;

        // Zero represents an unset date and must be excluded before timezone conversion.
        $field = "NULLIF({$field}, 0)";
        $timezone = core_date::get_user_timezone_object();

        $dbfamily = $DB->get_dbfamily();
        if ($dbfamily === 'postgres') {
            $datetime = "TO_TIMESTAMP({$field}) AT TIME ZONE '{$timezone->getName()}'";
            return "EXTRACT(EPOCH FROM DATE_TRUNC('{$unit}', {$datetime}))";
        }

        // SQL Server uses Windows timezone identifiers. Some IANA zones have no Windows equivalent.
        $windowstimezone = $dbfamily === 'mssql' ? IntlTimeZone::getWindowsID($timezone->getName()) : false;

        // The offset lookup reuses the timestamp. Give parameterised expressions an alias so each parameter occurs once.
        if (!$windowstimezone && preg_match('/[:?$]/', $field)) {
            $source = $dbfamily === 'mssql'
                ? "(VALUES ({$field})) AS times(ts)"
                : "JSON_TABLE(JSON_ARRAY({$field}), '$[*]' COLUMNS (ts BIGINT PATH '$')) times";
            $field = 'times.ts';
        }

        if ($dbfamily === 'mssql') {
            $datetime = "DATEADD(SECOND, {$field}, '19700101')";
            if ($windowstimezone) {
                $datetime = "CONVERT(DATETIME2, {$datetime} AT TIME ZONE 'UTC' AT TIME ZONE '{$windowstimezone}')";
            } else {
                $offset = self::get_timezone_offset_sql($field, $timezone);
                $datetime = "DATEADD(SECOND, {$offset}, {$datetime})";
            }

            $start = "DATEADD({$unit}, DATEDIFF({$unit}, '19700101', {$datetime}), '19700101')";
            $timestamp = "DATEDIFF_BIG(SECOND, '19700101', {$start})";
        } else {
            // MySQL and MariaDB use the session timezone for FROM_UNIXTIME and UNIX_TIMESTAMP.
            $offset = self::get_timezone_offset_sql($field, $timezone);
            $datetime = "TIMESTAMPADD(SECOND, {$field} + {$offset}, '1970-01-01')";
            $dateformats = [
                'month' => '%Y-%m-01',
                'year' => '%Y-01-01',
            ];
            $start = "DATE_FORMAT({$datetime}, '{$dateformats[$unit]}')";
            $timestamp = "TIMESTAMPDIFF(SECOND, '1970-01-01', {$start})";
        }

        return isset($source) ? "(SELECT {$timestamp} FROM {$source})" : $timestamp;
    }

    /**
     * Look up the UTC offset at the time of the event when the database cannot resolve named timezones.
     * In particular, the MySQL and MariaDB timezone tables are optional.
     *
     * @param string $field
     * @param DateTimeZone $timezone
     * @return string
     */
    private static function get_timezone_offset_sql(string $field, DateTimeZone $timezone): string {
        global $DB;

        // Include dates beyond the last explicit transition in the timezone database (typically 2037).
        $transitions = $timezone->getTransitions(PHP_INT_MIN, (new DateTimeImmutable('2100-01-01 UTC'))->getTimestamp());
        if (!$transitions) {
            return (string) $timezone->getOffset(new DateTimeImmutable('@0'));
        }

        $initial = array_shift($transitions)['offset'];
        if (!$transitions) {
            return (string) $initial;
        }

        if ($DB->get_dbfamily() === 'mssql') {
            $sql = 'CASE';
            foreach (array_reverse($transitions) as $transition) {
                $sql .= " WHEN {$field} >= {$transition['ts']} THEN {$transition['offset']}";
            }
            return "{$sql} ELSE {$initial} END";
        }

        // INTERVAL uses a binary search to find which offset applies at the time of the event.
        $offsets = implode(',', array_column($transitions, 'offset'));
        $times = implode(',', array_column($transitions, 'ts'));
        return "ELT(1 + INTERVAL({$field}, {$times}), {$initial}, {$offsets})";
    }
}
