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

/**
 * Unit tests for util helper class.
 *
 * @package     local_invitation
 * @category    test
 * @author      Marcus Green 2026
 * @copyright   2026 Marcus Green
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_invitation;

use local_invitation\helper\util;

/**
 * Unit tests for the util helper class.
 *
 * @package     local_invitation
 * @category    test
 * @author      Marcus Green 2026
 * @copyright   2026 Marcus Green
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversMethod(util::class, 'get_invitation_role_choices')]
#[\PHPUnit\Framework\Attributes\CoversMethod(util::class, 'get_invitation_systemrole_choices')]
#[\PHPUnit\Framework\Attributes\CoversMethod(util::class, 'get_invitation_preferredlang_choices')]
#[\PHPUnit\Framework\Attributes\CoversMethod(util::class, 'create_invitation')]
#[\PHPUnit\Framework\Attributes\CoversMethod(util::class, 'update_invitation')]
final class util_test extends \advanced_testcase {
    /**
     * Test get_invitation_role_choices includes standard course roles.
     *
     * @return void
     */
    public function test_get_invitation_role_choices_includes_course_roles(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);

        $rolechoices = util::get_invitation_role_choices($coursecontext);

        // Standard course roles should be present.
        foreach (['student', 'teacher', 'editingteacher'] as $shortname) {
            $role = $DB->get_record('role', ['shortname' => $shortname], 'id', IGNORE_MISSING);
            if ($role) {
                $this->assertArrayHasKey($role->id, $rolechoices);
            }
        }
    }

    /**
     * Test get_invitation_systemrole_choices includes a "none" option and system roles.
     *
     * @return void
     */
    public function test_get_invitation_systemrole_choices(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $rolechoices = util::get_invitation_systemrole_choices(\context_system::instance());

        // The "none" option (key 0) must always be present.
        $this->assertArrayHasKey(0, $rolechoices);

        // Standard system-assignable roles should be present (manager is assignable at system level by default).
        $managerrole = $DB->get_record('role', ['shortname' => 'manager'], 'id', IGNORE_MISSING);
        if ($managerrole) {
            $this->assertArrayHasKey($managerrole->id, $rolechoices);
        }
    }

    /**
     * Test get_invitation_preferredlang_choices includes a site-default option and installed languages.
     *
     * @return void
     */
    public function test_get_invitation_preferredlang_choices(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $langchoices = util::get_invitation_preferredlang_choices();

        // The site-default option (key '') must always be present.
        $this->assertArrayHasKey('', $langchoices);

        // English is always installed.
        $this->assertArrayHasKey('en', $langchoices);
    }

    /**
     * Test that create_invitation and update_invitation persist the preferredlang.
     *
     * @return void
     */

    public function test_invitation_persists_preferredlang(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $studentid = (int) $DB->get_record('role', ['shortname' => 'student'], 'id', MUST_EXIST)->id;

        $context = \context_course::instance($course->id);

        $invitedata                = new \stdClass();
        $invitedata->courseid      = $course->id;
        $invitedata->title_editor  = ['text' => 'Test invitation', 'format' => FORMAT_HTML];
        $invitedata->userrole      = $studentid;
        $invitedata->systemrole    = 0;
        $invitedata->preferredlang = 'en';
        $invitedata->maxusers      = 5;
        $invitedata->timestart     = time();
        $invitedata->timeend       = time() + DAYSECS;

        $id = util::create_invitation($invitedata, $context);
        $this->assertNotEmpty($id);

        $record = $DB->get_record('local_invitation', ['id' => $id], '*', MUST_EXIST);
        $this->assertEquals('en', $record->preferredlang);

        // Update the invitation to clear the preferred language (use site default).
        $invitedata->preferredlang = '';
        $invitedata->title_editor  = ['text' => 'Test invitation', 'format' => FORMAT_HTML];
        $this->assertTrue(util::update_invitation($record, $invitedata, $context));

        $record = $DB->get_record('local_invitation', ['id' => $id], '*', MUST_EXIST);
        $this->assertEquals('', $record->preferredlang);
    }

    /**
     * Test that create_invitation and update_invitation persist the systemrole.
     *
     * @return void
     */

    public function test_invitation_persists_systemrole(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $studentid = (int) $DB->get_record('role', ['shortname' => 'student'], 'id', MUST_EXIST)->id;
        $managerid = (int) $DB->get_record('role', ['shortname' => 'manager'], 'id', MUST_EXIST)->id;

        $context = \context_course::instance($course->id);

        // Create an invitation with a system role.
        $invitedata = new \stdClass();
        $invitedata->courseid   = $course->id;
        $invitedata->title_editor = ['text' => 'Test invitation', 'format' => FORMAT_HTML];
        $invitedata->userrole   = $studentid;
        $invitedata->systemrole = $managerid;
        $invitedata->preferredlang = '';
        $invitedata->maxusers   = 5;
        $invitedata->timestart  = time();
        $invitedata->timeend    = time() + DAYSECS;

        $id = util::create_invitation($invitedata, $context);
        $this->assertNotEmpty($id);

        $record = $DB->get_record('local_invitation', ['id' => $id], '*', MUST_EXIST);
        $this->assertEquals($managerid, $record->systemrole);

        // Update the invitation to clear the system role (none).
        $invitedata->systemrole = 0;
        $invitedata->title_editor = ['text' => 'Test invitation', 'format' => FORMAT_HTML];
        $this->assertTrue(util::update_invitation($record, $invitedata, $context));

        $record = $DB->get_record('local_invitation', ['id' => $id], '*', MUST_EXIST);
        $this->assertEquals(0, $record->systemrole);
    }
}
