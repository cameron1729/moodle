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

namespace quiz_statistics;

/**
 * Lock factory that simulates waits while using real locks.
 *
 * @package    quiz_statistics
 * @copyright  2026 Cameron Ball
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class clock_lock_factory extends \core\lock\timing_wrapper_lock_factory {
    /** @var string|null Configured lock factory to wrap. */
    public static ?string $factoryclass = null;

    /**
     * Wrap the configured lock factory.
     *
     * @param string $type Lock namespace.
     */
    public function __construct($type) {
        $factoryclass = self::$factoryclass;
        parent::__construct($type, new $factoryclass($type));
    }

    /**
     * Try the real lock immediately and simulate any unsuccessful wait.
     *
     * @param string $resource Lock identifier.
     * @param int $timeout Requested wait in seconds.
     * @param int $maxlifetime Maximum lock lifetime in seconds.
     * @return \core\lock\lock|false
     */
    public function get_lock($resource, $timeout, $maxlifetime = DAYSECS) {
        $lock = parent::get_lock($resource, 0, $maxlifetime);
        if (!$lock && $timeout > 0) {
            /** @var \frozen_clock $clock */
            $clock = \core\di::get(\core\clock::class);
            $clock->bump($timeout);
        }
        return $lock;
    }
}
