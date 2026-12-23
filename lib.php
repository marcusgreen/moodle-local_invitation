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
 * Library of hook functions to manipulate the navigation or do some other stuff.
 * @package    local_invitation
 * @author     Andreas Grabs <info@grabs-edv.de>
 * @copyright  2020 Andreas Grabs EDV-Beratung
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_invitation\helper\util;
use local_invitation\output\navigation as nav;

/**
 * Allow plugins to provide some content to be rendered in the navbar.
 * The plugin must define a PLUGIN_render_navbar_output function that returns
 * the HTML they wish to add to the navbar.
 *
 * @return string HTML for the navbar
 */
function local_invitation_render_navbar_output() {
    return nav::create_nav_action();
}

/**
 * Fumble with Moodle's global navigation by leveraging Moodle's *_extend_navigation() hook.
 *
 * @param global_navigation $navigation
 */
function local_invitation_extend_navigation(global_navigation $navigation) {
    global $USER;

    // Prevent some urls to invited users.
    util::prevent_actions($USER);
}

/**
 * Fumble with Moodle's global navigation by leveraging Moodle's *_extend_navigation_course() hook.
 *
 * @param navigation_node $navigation
 */
function local_invitation_extend_navigation_course(navigation_node $navigation) {
    global $COURSE;

    // Check the permission.
    $context = \context_course::instance($COURSE->id);
    if (!util::can_use_invitation($context)) {
        return null;
    }

    if ($newnode = nav::create_navigation_node()) {
        $navigation->add_node($newnode);
    }
}

/**
 * Serve the images embedded in an invitation's title.
 *
 * Invitees reach this file area via join.php without being logged in, so this callback
 * deliberately does not call require_login(). Access is instead scoped to files whose itemid
 * matches a real invitation row belonging to the requested course.
 *
 * @param  stdClass $course
 * @param  stdClass $cm
 * @param  context  $context
 * @param  string   $filearea
 * @param  array    $args
 * @param  bool     $forcedownload
 * @param  array    $options
 * @return bool|void
 */
function local_invitation_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;

    if ($context->contextlevel != CONTEXT_COURSE || $filearea !== 'title') {
        return false;
    }

    $itemid = (int) array_shift($args);
    if (!$DB->record_exists('local_invitation', ['id' => $itemid, 'courseid' => $context->instanceid])) {
        return false;
    }

    $relativepath = implode('/', $args);
    $fullpath     = "/$context->id/local_invitation/$filearea/$itemid/$relativepath";

    $fs   = get_file_storage();
    $file = $fs->get_file_by_hash(sha1($fullpath));
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, null, 0, $forcedownload, $options);
}

/**
 * Get icon mapping for FontAwesome.
 */
function local_invitation_get_fontawesome_icon_map() {
    // We build a map of some icons we use in the navigation.
    $iconmap = [
        'local_invitation:envelope'      => 'fa-envelope-o',
        'local_invitation:envelope-open' => 'fa-envelope-open-o',
    ];

    return $iconmap;
}
