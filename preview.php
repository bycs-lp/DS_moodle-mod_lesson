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
 * Renders one lesson page as students see it, without recording an attempt; used for the page thumbnails of the editor.
 *
 * @package    mod_lesson
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/mod/lesson/locallib.php');

$id = required_param('id', PARAM_INT);
$pageid = required_param('pageid', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'lesson');
require_login($course, false, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('mod/lesson:edit', $context);

$lesson = new lesson($DB->get_record('lesson', ['id' => $cm->instance], '*', MUST_EXIST), $cm, $course);
$page = $lesson->load_page($pageid);

$PAGE->set_url('/mod/lesson/preview.php', ['id' => $cm->id, 'pageid' => $pageid]);
$PAGE->set_pagelayout('embedded');
$PAGE->add_body_class('mod_lesson-thumbnailpage');
$PAGE->activityheader->disable();
$PAGE->set_show_navigation_footer(false);
$PAGE->set_title(format_string($page->title, true, ['context' => $context]));

$lessonoutput = $PAGE->get_renderer('mod_lesson');
$appearance = \mod_lesson\local\controller::get_appearance_instance($lesson) ?? new \lessonappearance_base\appearance();
$content = $appearance->render($lesson, $page, $lessonoutput, false);

echo $OUTPUT->header();
echo html_writer::div($content, 'mod_lesson-thumbnailcontent');
echo $OUTPUT->footer();
