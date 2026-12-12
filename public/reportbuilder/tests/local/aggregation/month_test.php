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

use core_reportbuilder_generator;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\local\report\column;
use core_reportbuilder\manager;
use core_reportbuilder\tests\core_reportbuilder_testcase;
use core_user\reportbuilder\datasource\users;

/**
 * Unit tests for month aggregation
 *
 * @package     core_reportbuilder
 * @copyright   2026 Paul Holden <paulh@moodle.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\core_reportbuilder\local\aggregation\month::class)]
final class month_test extends core_reportbuilder_testcase {
    /**
     * Mock the clock
     */
    protected function setUp(): void {
        parent::setUp();

        $this->setTimezone('Europe/London', 'Europe/London');
        $this->mock_clock_with_frozen(1609495200);
    }

    /**
     * Test aggregation at the start of a month in the user's timezone.
     *
     * @param string $timezone
     */
    #[\PHPUnit\Framework\Attributes\TestWith(['Europe/London'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['America/New_York'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['UTC'])]
    public function test_column_aggregation(string $timezone): void {
        global $USER;

        $this->resetAfterTest();
        $USER->timezone = $timezone;

        // Include both sides of local midnight, and distinguish January 1970 from an unset last access.
        $june = make_timestamp(2021, 6, 1);
        $this->getDataGenerator()->create_user(['firstname' => 'Andy', 'lastaccess' => $june - 1]);
        $this->getDataGenerator()->create_user(['firstname' => 'Bob', 'lastaccess' => $june]);
        $this->getDataGenerator()->create_user(['firstname' => 'Charlie', 'lastaccess' => make_timestamp(2021, 6, 2)]);
        $this->getDataGenerator()->create_user(['firstname' => 'Deb', 'lastaccess' => make_timestamp(1970, 1, 2)]);

        /** @var core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Users', 'source' => users::class, 'default' => 0]);

        // Report columns, aggregated/sorted by user lastaccess.
        $generator->create_column([
            'reportid' => $report->get('id'),
            'uniqueidentifier' => 'user:lastaccess',
            'aggregation' => month::get_class_name(),
            'sortenabled' => 1,
            'sortdirection' => SORT_ASC,
        ]);

        // Month aggregation requires other columns to be aggregated to make any sense.
        $generator->create_column([
            'reportid' => $report->get('id'),
            'uniqueidentifier' => 'user:firstname',
            'aggregation' => groupconcat::get_class_name(),
        ]);

        $content = $this->get_custom_report_content($report->get('id'));
        $this->assertEquals([
            ['', 'Admin'],
            ['January 1970', 'Deb'],
            ['May 2021', 'Andy'],
            ['June 2021', 'Bob, Charlie'],
        ], array_map('array_values', $content));
    }

    /**
     * Timestamp expressions can contain query parameters, which must only occur once.
     *
     * @param string $timezone
     */
    #[\PHPUnit\Framework\Attributes\TestWith(['Europe/London'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['Antarctica/Troll'])]
    public function test_get_field_sql_with_parameter(string $timezone): void {
        global $DB, $USER;

        $this->resetAfterTest();
        $USER->timezone = $timezone;
        $sql = month::get_field_sql(':eventtime', column::TYPE_TIMESTAMP);
        $month = $DB->get_field_sql("SELECT {$sql} AS monthstart", ['eventtime' => make_timestamp(2021, 6, 1)]);
        $this->assertEquals(make_timestamp(2021, 6, 1, timezone: 'UTC'), $month);
    }

    /**
     * Group a calculated timestamp by both month and year in a timezone without a Windows identifier.
     */
    public function test_grouped_timestamp_with_parameter(): void {
        global $USER;

        $this->resetAfterTest();
        $USER->timezone = 'Antarctica/Troll';

        /** @var core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Users', 'source' => users::class, 'default' => 0]);
        foreach ([month::get_class_name(), year::get_class_name()] as $aggregation) {
            $generator->create_column([
                'reportid' => $report->get('id'),
                'uniqueidentifier' => 'user:lastaccess',
                'aggregation' => $aggregation,
            ]);
        }

        // Supply a default timestamp for users who have never logged in.
        $instance = manager::get_report_from_persistent($report);
        $param = database::generate_param_name();
        $instance->get_column('user:lastaccess')->add_field(
            "COALESCE(NULLIF({$instance->get_main_table_alias()}.lastaccess, 0), :{$param})",
            'lastaccess',
            [$param => make_timestamp(2021, 6, 1)],
        );

        $content = $this->get_custom_report_content($report->get('id'));
        $this->assertSame([['June 2021', '2021']], array_map('array_values', $content));
    }
}
