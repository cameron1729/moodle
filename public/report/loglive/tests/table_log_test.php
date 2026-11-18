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
namespace report_loglive;

use advanced_testcase;
use context_course;
use core_user;

/**
 * Tests for table log and groups.
 *
 * @package    report_loglive
 * @copyright  2024 onwards Laurent David <laurent.david@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */
#[\PHPUnit\Framework\Attributes\CoversMethod(\report_log_renderable::class, 'get_user_list')]
#[\PHPUnit\Framework\Attributes\CoversMethod(\report_loglive_renderable::class, 'get_table')]
final class table_log_test extends advanced_testcase {
    /**
     * @var array The setup of users.
     */
    const SETUP_USER_DEFS = [
        // Make student2 also member of group1.
        'student' => [
            'student0' => ['group0'],
            'student1' => ['group1'],
            'student2' => ['group0', 'group1'],
            'student3' => [],
        ],
        // Make teacher2 also member of group1.
        'teacher' => [
            'teacher0' => ['group0'],
            'teacher1' => ['group1'],
            'teacher2' => ['group0', 'group1'],
            'teacher3' => [],
        ],
        // Make editingteacher also member of group1.
        'editingteacher' => [
            'editingteacher0' => ['group0'],
            'editingteacher1' => ['group1'],
            'editingteacher2' => ['group0', 'group1'],
        ],
    ];
    /**
     * @var array|\stdClass all users indexed by username.
     */
    private $users = [];
    /**
     * Data provider for test_get_table_logs.
     *
     * @return array
     */
    public static function get_report_logs_provider(): array {
        return [
            'separategroups: student 0' => [
                SEPARATEGROUPS,
                'student0',
                // All users in group 0.
                [
                    'student0', 'student2',
                    'teacher0', 'teacher2',
                    'editingteacher0', 'editingteacher2',
                ],
            ],
            'separategroups: student 1' => [
                SEPARATEGROUPS,
                'student1',
                // All users in group1.
                [
                    'student1', 'student2',
                    'teacher1', 'teacher2',
                    'editingteacher1', 'editingteacher2',
                ],
            ],
            'separategroups: student 2' => [
                SEPARATEGROUPS,
                'student2',
                // All users in group0 and group1.
                [
                    'student0', 'student1', 'student2',
                    'teacher0', 'teacher1', 'teacher2',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'separategroups: student3' => [
                SEPARATEGROUPS,
                'student3',
                // Student 3 is not in any group so should only see user without a group.
                [
                    'student3',
                    'teacher3',
                ],
            ],
            'separategroups: editing teacher 0' => [
                SEPARATEGROUPS,
                'editingteacher0',
                // All users including student 3 as we can see all users (event the one not in a group).
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'separategroups: teacher 0' => [
                SEPARATEGROUPS,
                'teacher0',
                // All users in group 0.
                [
                    'student0', 'student2',
                    'teacher0', 'teacher2',
                    'editingteacher0', 'editingteacher2',
                ],
            ],
            'separategroups: teacher 2' => [
                SEPARATEGROUPS,
                'teacher2',
                // All users in group0 and group1.
                [
                    'student0', 'student1', 'student2',
                    'teacher0', 'teacher1', 'teacher2',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'separategroups: teacher 3' => [
                SEPARATEGROUPS,
                'teacher3',
                // Teacher 3 is not in any group so should only see user without a group.
                [
                    'student3',
                    'teacher3',
                ],
            ],
            'visiblegroup: editing teacher' => [
                VISIBLEGROUPS,
                'editingteacher0',
                // All users.
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'visiblegroup: student' => [
                VISIBLEGROUPS,
                'student0',
                // All users.
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'nogroup: teacher 0' => [
                VISIBLEGROUPS,
                'teacher2',
                // All users.
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'nogroup: editing teacher 0' => [
                VISIBLEGROUPS,
                'editingteacher0',
                // All users.
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'nogroup: student' => [
                VISIBLEGROUPS,
                'student0',
                // All users.
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
        ];
    }

    /**
     * Create the course and memberships for a visibility check.
     *
     * @param int $groupmode
     * @return \stdClass
     */
    private function create_group_course(int $groupmode): \stdClass {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => $groupmode]);
        $coursegroups = [];
        if ($groupmode != NOGROUPS) {
            foreach (['group0', 'group1'] as $name) {
                $coursegroups[$name] = $generator->create_group(['courseid' => $course->id, 'name' => $name]);
            }
        }

        foreach (self::SETUP_USER_DEFS as $role => $userdefs) {
            foreach ($userdefs as $username => $groups) {
                $user = $generator->create_user([
                    'username' => $username,
                    'firstname' => "FN{$role}{$username}",
                    'lastname' => "LN{$role}{$username}",
                ]);
                $generator->enrol_user($user->id, $course->id, $role);
                foreach ($groups as $name) {
                    if (isset($coursegroups[$name])) {
                        $generator->create_group_member(['groupid' => $coursegroups[$name]->id, 'userid' => $user->id]);
                    }
                }
                $this->users[$username] = $user;
            }
        }

        return $course;
    }

    /**
     * Test table_log
     *
     * @param int $groupmode
     * @param string $username
     * @param array $expectedusers
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('get_report_logs_provider')]
    public function test_get_table_logs(int $groupmode, string $username, array $expectedusers): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->create_group_course($groupmode);
        // Configure log store.
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        $manager = get_log_manager(true);
        $stores = $manager->get_readers();
        $store = $stores['logstore_standard'];
        $DB->delete_records('logstore_standard_log');

        // Include the viewer's log from another course to exercise the course filter.
        $store->write(\core\event\course_viewed::create([
            'context' => context_course::instance(SITEID),
            'userid' => $this->users[$username]->id,
        ]));
        foreach ($this->users as $user) {
            $store->write(\core\event\course_viewed::create([
                'context' => context_course::instance($course->id),
                'userid' => $user->id,
            ]));
        }
        // Build the report.
        $url = new \moodle_url("/report/loglive/index.php");
        $renderable = new \report_loglive_renderable('logstore_standard', $course, $url);
        $table = $renderable->get_table();
        $currentuser = $this->users[$username];
        $this->setUser($currentuser->id);
        $store->flush();
        $table->query_db(100);
        $filteredevents =
            array_filter(
                $table->rawdata, fn($event) => get_class($event) === \core\event\course_viewed::class
            );
        $usernames = array_map(
            function($event) {
                $user = core_user::get_user($event->userid, '*', MUST_EXIST);
                return $user->username;
            },
            $filteredevents);
        sort($expectedusers);
        sort($usernames);
        $this->assertEquals($expectedusers, $usernames);
    }

    /**
     * Test getting logs for deleted courses.
     *
     * @return void
     */
    public function test_get_deleted_course_logs(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();

        // Configure log store and user.
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        $manager = get_log_manager(true);
        $stores = $manager->get_readers();
        $store = $stores['logstore_standard'];
        $this->setUser(get_admin());

        // Set and delete course.
        $store->write(\core\event\course_viewed::create([
            'context' => context_course::instance(SITEID),
            'userid' => get_admin()->id,
        ]));
        $course = $this->getDataGenerator()->create_course();
        $deletedcourseid = $course->id;
        $sink = $this->redirectEvents();
        delete_course($course, false);
        $sink->close();

        // Store the actual deletion events without committing the test transaction.
        foreach ($sink->get_events() as $event) {
            $store->write($event);
        }
        $this->assertFalse($DB->record_exists('course', ['id' => $deletedcourseid]));

        // Test rendering.
        $PAGE->set_url('/report/loglive/index.php?id=' . $deletedcourseid);
        $renderable = new \report_loglive_renderable('', (int) $deletedcourseid);
        $table = $renderable->get_table();
        $store->flush();
        $table->query_db(100);

        // Confirm we have logs for the course deletion and that the filtering is correct.
        $this->assertNotEmpty($table->totalrows);
        $expectedrows = count($DB->get_records('logstore_standard_log', ['courseid' => $deletedcourseid]));
        $this->assertEquals($expectedrows, $table->totalrows);
    }
}
