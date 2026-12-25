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
 * Unit tests for general local_invitation features.
 *
 * @package     local_invitation
 * @category    test
 * @author      Andreas Grabs <info@grabs-edv.de>
 * @copyright   2018 onwards Grabs EDV {@link https://www.grabs-edv.de}
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_invitation;

use local_invitation\helper\date_time as datetime;
use local_invitation\helper\util;

/**
 * Unit tests for general invitation features.
 *
 * @package     local_invitation
 * @category    test
 * @author      Andreas Grabs <info@grabs-edv.de>
 * @copyright   2018 onwards Grabs EDV {@link https://www.grabs-edv.de}
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lib_test extends \advanced_testcase {
    /** @var array */
    private $examples;

    /**
     * Set up the test.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();

        $this->resetAfterTest();
        $this->setAdminUser();

        set_config('useuserpicture', true, 'local_invitation');

        $examples       = file_get_contents($CFG->dirroot . '/local/invitation/tests/fixtures/sampeldata.json');
        $this->examples = json_decode($examples);
    }

    /**
     * Creates a new invitation for a course.
     *
     * @param int $courseid The ID of the course to create the invitation for.
     * @param int $maxusers The maximum number of users that can be invited.
     * @param int $userrole The role ID of the user role that can be invited.
     * @param string $groupname The name of the group to which the invitation should be limited.
     * @param int $groupid The ID of the group to which the invitation should be limited. If 0, no group is specified.
     * @param string $preferredlang The preferred language for the invited user. Empty means use the site default.
     * @return bool True if the invitation is created successfully, false otherwise.
     */
    protected function create_invitation(
        int $courseid,
        int $maxusers,
        int $userrole,
        string $groupname,
        int $groupid,
        string $preferredlang = ''
    ): bool {
        $invitedata                  = new \stdClass();
        $invitedata->courseid        = $courseid;
        $invitedata->title_editor    = ['text' => get_string('invitation', 'local_invitation'), 'format' => FORMAT_HTML];
        $invitedata->maxusers        = $maxusers;
        $invitedata->userrole        = $userrole;
        $invitedata->systemrole      = 0;
        $invitedata->timestart       = time();
        $invitedata->timeend         = time() + 2 * datetime::DAY;
        $invitedata->usegroup        = ($groupid !== 0);
        $invitedata->groupid         = $groupid;
        $invitedata->groupname       = $groupname;
        $invitedata->preferredlang   = $preferredlang;

        return (bool) util::create_invitation($invitedata, \context_course::instance($courseid));
    }

    /**
     * Creates a new group in a given course.
     *
     * @param int $courseid The ID of the course where the group will be created.
     * @param string $groupname The name of the group to be created.
     *
     * @return int The ID of the newly created group.
     */
    protected function create_group(int $courseid, string $groupname): int {
        global $CFG;

        require_once($CFG->dirroot . '/group/lib.php');

        $groupdata = new \stdClass();
        $groupdata->courseid = $courseid;
        $groupdata->name = $groupname;
        $groupdata->description = get_string('group_created_by_invitation', 'local_invitation');
        $groupdata->descriptionformat = FORMAT_HTML;
        $groupdata->enrolmentkey = '';
        return groups_create_group($groupdata);
    }

    /**
     * Simulates the use of an invitation to create and login a new user.
     *
     * This function creates a new user with the given firstname, lastname, and consent,
     * and then enrolls the user in the course associated with the given invitation.
     * After the user is created and enrolled, the function logs in the user.
     *
     * @param \stdClass $invitation The invitation object containing information about the course and user role.
     * @return \stdClass The newly created and logged-in user.
     *
     * @throws \coding_exception If there is an error creating or enrolling the user.
     * @throws \dml_exception If there is an error logging in the user.
     */
    protected function use_invitation($invitation) {
        $confirmdata            = new \stdClass();
        $confirmdata->firstname = 'George';
        $confirmdata->lastname  = 'Meyer';
        $confirmdata->consent   = true;
        // Create and login the new user.
        return util::create_login_and_enrol($invitation, $confirmdata);
    }
}
