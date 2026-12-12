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

namespace theme_boost;

/**
 * Unit tests for scss compilation.
 *
 * @package   theme_boost
 * @copyright 2016 onwards Ankit Agarwal
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\core\output\theme_config::class)]
final class scss_test extends \advanced_testcase {
    /**
     * Test that Boost can be compiled using Dart Sass.
     */
    public function test_scss_compilation_with_dart_sass(): void {
        if (!defined('PHPUNIT_PATH_TO_DART_SASS')) {
            $this->markTestSkipped('Path to Dart Sass not provided');
        }

        $this->resetAfterTest();
        set_config('pathtodartsass', PHPUNIT_PATH_TO_DART_SASS);

        $this->assertNotEmpty(
            \theme_config::load('boost')->get_css_content_debug('scss', null, null)
        );
    }
}
