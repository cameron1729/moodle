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

namespace report_log;

use context_course;
use core_user;

/**
 * Class report_log\renderable_test to cover functions in \report_log_renderable.
 *
 * @package    report_log
 * @copyright  2023 Stephan Robotta <stephan.robotta@bfh.ch>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */
#[\PHPUnit\Framework\Attributes\CoversMethod(\report_log_renderable::class, 'get_user_list')]
#[\PHPUnit\Framework\Attributes\CoversMethod(\report_log_renderable::class, 'get_group_list')]
#[\PHPUnit\Framework\Attributes\CoversMethod(\report_log_renderable::class, 'setup_table')]
final class renderable_test extends \advanced_testcase {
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
    /** @var array The groups in the course. */
    private $groups = [];

    /**
     * Get the data provider for test_get_user_list().
     *
     * @return array
     */
    public static function get_user_visibility_list_provider(): array {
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
            'separategroups: teacher 2 with group set to group 1' => [
                SEPARATEGROUPS,
                'teacher2',
                // All users in group1.
                [
                    'student1', 'student2',
                    'teacher1', 'teacher2',
                    'editingteacher1', 'editingteacher2',
                ],
                'group1',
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
            'visiblegroup: teacher 0' => [
                VISIBLEGROUPS,
                'teacher2',
                // All users.
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'visiblegroup: editing teacher 0' => [
                VISIBLEGROUPS,
                'editingteacher0',
                // All users.
                [
                    'student0', 'student1', 'student2', 'student3',
                    'teacher0', 'teacher1', 'teacher2', 'teacher3',
                    'editingteacher0', 'editingteacher1', 'editingteacher2',
                ],
            ],
            'visiblegroup: teacher 2 with group set to group 1' => [
                VISIBLEGROUPS,
                'teacher2',
                // All users in group1.
                [
                    'student1', 'student2',
                    'teacher1', 'teacher2',
                    'editingteacher1', 'editingteacher2',
                ],
                'group1',
            ],
        ];
    }

    /**
     * Data provider for test_get_group_list().
     *
     * @return array
     */
    public static function get_group_list_provider(): array {
        return [
            // The student sees his own group only.
            'separategroup: student in one group' => [SEPARATEGROUPS, 'student0', 1],
            'separategroup: student in two groups' => [SEPARATEGROUPS, 'student2', 2],
            // While the teacher is not allowed to see all groups.
            'separategroup: teacher in one group' => [SEPARATEGROUPS, 'teacher0', 1],
            'separategroup: teacher in two groups' => [SEPARATEGROUPS, 'teacher2', 2],
            // But editing teacher should see all.
            'separategroup: editingteacher' => [SEPARATEGROUPS, 'editingteacher0', 2],
            // The student sees all groups.
            'visiblegroup: student in one group' => [VISIBLEGROUPS, 'student0', 2],
            // Same for teacher.
            'visiblegroup: teacher in one group' => [VISIBLEGROUPS, 'teacher0', 2],
            // And editing teacher.
            'visiblegroup: editingteacher' => [VISIBLEGROUPS, 'editingteacher0', 2],
            // No group.
            'nogroups: student in one group' => [NOGROUPS, 'student0', 0],
            // Same for teacher.
            'nogroups: teacher in one group' => [NOGROUPS, 'teacher0', 0],
            // And editing teacher.
            'nogroups: editingteacher' => [NOGROUPS, 'editingteacher0', 0],
        ];
    }

    /**
     * Create the course and memberships for a visibility check.
     *
     * @param int $groupmode
     * @param string|null $onlyuser Create only this user when checking the group list.
     * @return \stdClass
     */
    private function create_group_course(int $groupmode, ?string $onlyuser = null): \stdClass {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => $groupmode]);
        if ($groupmode != NOGROUPS) {
            foreach (['group0', 'group1'] as $name) {
                $this->groups[$name] = $generator->create_group(['courseid' => $course->id, 'name' => $name]);
            }
        }

        foreach (self::SETUP_USER_DEFS as $role => $userdefs) {
            foreach ($userdefs as $username => $groups) {
                if ($onlyuser !== null && $username !== $onlyuser) {
                    continue;
                }
                $user = $generator->create_user([
                    'username' => $username,
                    'firstname' => "FN{$role}{$username}",
                    'lastname' => "LN{$role}{$username}",
                ]);
                $generator->enrol_user($user->id, $course->id, $role);
                foreach ($groups as $name) {
                    if (isset($this->groups[$name])) {
                        $generator->create_group_member(['groupid' => $this->groups[$name]->id, 'userid' => $user->id]);
                    }
                }
                $this->users[$username] = $user;
            }
        }

        return $course;
    }

    /**
     * Test report_log_renderable::get_user_list().
     *
     * @param int $groupmode
     * @param string $username
     * @param array $expectedusers
     * @param string|null $groupname
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('get_user_visibility_list_provider')]
    public function test_get_user_list(int $groupmode, string $username, array $expectedusers,
        ?string $groupname = null): void {
        global $PAGE, $CFG;
        $this->resetAfterTest();
        $currentcourse = $this->create_group_course($groupmode);
        $PAGE->set_url('/report/log/index.php?id=' . $currentcourse->id);
        // Fetch all users of group 1 and the guest user.
        $currentuser = $this->users[$username];
        $this->setUser($currentuser->id);
        $groupid = 0;
        if ($groupname) {
            $groupid = $this->groups[$groupname]->id;
        }
        $renderable = new \report_log_renderable(
            "", (int) $currentcourse->id, $currentuser->id, 0, '', $groupid);
        $userlist = $renderable->get_user_list();
        unset($userlist[$CFG->siteguest]); // We ignore guest.
        $usersid = array_keys($userlist);

        $users = array_map(function($userid) {
            return core_user::get_user($userid);
        }, $usersid);

        // Now check that the users are the expected ones.
        asort($expectedusers);
        $userlistbyname = array_column($users, 'username');
        asort($userlistbyname);
        $this->assertEquals(array_values($expectedusers), array_values($userlistbyname));

        // Check that users are in order lastname > firstname > id.
        $sortedusers = $users;
        // Sort user by lastname > firstname > id.
        usort($sortedusers, function($a, $b) {
            if ($a->lastname != $b->lastname) {
                return $a->lastname <=> $b->lastname;
            }
            if ($a->firstname != $b->firstname) {
                return $a->firstname <=> $b->firstname;
            }
            return $a->id <=> $b->id;
        });

        $sortedusernames = array_column($sortedusers, 'username');
        $userlistbyname = array_column($users, 'username');
        $this->assertEquals($sortedusernames, $userlistbyname);

    }

    /**
     * Test report_log_renderable::get_group_list().
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('get_group_list_provider')]
    public function test_get_group_list($groupmode, $username, $expectedcount): void {
        global $PAGE;
        $this->resetAfterTest();
        $course = $this->create_group_course($groupmode, $username);
        $othergroup = $this->getDataGenerator()->create_group(['courseid' => SITEID]);
        groups_add_member($othergroup, $this->users[$username]);
        $PAGE->set_url('/report/log/index.php?id=' . $course->id);
        $this->setUser($this->users[$username]->id);
        $renderable = new \report_log_renderable("", (int) $course->id, $this->users[$username]->id);
        $groups = $renderable->get_group_list();
        $this->assertCount($expectedcount, $groups);
    }

    /**
     * Test table_log
     *
     * @param int $groupmode
     * @param string $username
     * @param array $expectedusers
     * @param string|null $groupname
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('get_user_visibility_list_provider')]
    public function test_get_table_logs(int $groupmode, string $username, array $expectedusers, ?string $groupname = null): void {
        global $DB, $PAGE;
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
        $currentuser = $this->users[$username];
        $this->setUser($currentuser->id);
        $groupid = 0;
        if ($groupname) {
            $groupid = $this->groups[$groupname]->id;
        }
        $PAGE->set_url('/report/log/index.php?id=' . $course->id);
        $renderable = new \report_log_renderable("", (int) $course->id, 0, 0, '', $groupid);
        $renderable->setup_table();
        $table = $renderable->tablelog;
        $store->flush();
        $table->query_db(100);
        $usernames = [];
        foreach ($table->rawdata as $event) {
            if (get_class($event) !== \core\event\course_viewed::class) {
                continue;
            }
            $user = core_user::get_user($event->userid, '*', MUST_EXIST);
            $usernames[] = $user->username;
        }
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
        $PAGE->set_url('/report/log/index.php?id=' . $deletedcourseid);
        $renderable = new \report_log_renderable('', (int) $deletedcourseid);
        $renderable->setup_table();
        $store->flush();
        $table = $renderable->tablelog;
        $table->query_db(100);

        // Confirm we have logs for the course deletion and that the filtering is correct.
        $this->assertNotEmpty($table->totalrows);
        $expectedrows = count($DB->get_records('logstore_standard_log', ['courseid' => $deletedcourseid]));
        $this->assertEquals($expectedrows, $table->totalrows);
    }
}
