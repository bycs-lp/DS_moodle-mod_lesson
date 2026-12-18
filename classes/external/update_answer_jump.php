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

namespace mod_lesson\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_lesson\local\path_analyser;

/**
 * Changes the jump of one answer (or content page button) and returns the new learning path state.
 *
 * @package    mod_lesson
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_answer_jump extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters Parameter definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the lesson'),
            'answerid' => new external_value(PARAM_INT, 'Answer id'),
            'jumpto' => new external_value(PARAM_INT, 'New jump value (page id or LESSON_* constant)'),
        ]);
    }

    /**
     * Updates the jump.
     *
     * @param int $cmid Course module id of the lesson.
     * @param int $answerid Answer id.
     * @param int $jumpto New jump value.
     * @return array Learning path state, structured as described in execute_returns().
     */
    public static function execute(int $cmid, int $answerid, int $jumpto): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/lesson/locallib.php');

        ['cmid' => $cmid, 'answerid' => $answerid, 'jumpto' => $jumpto] = self::validate_parameters(
            self::execute_parameters(), ['cmid' => $cmid, 'answerid' => $answerid, 'jumpto' => $jumpto]);
        [$course, $cm] = get_course_and_cm_from_cmid($cmid, 'lesson');
        $context = \core\context\module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/lesson:edit', $context);

        $lesson = new \lesson($DB->get_record('lesson', ['id' => $cm->instance], '*', MUST_EXIST), $cm, $course);
        $answer = $DB->get_record('lesson_answers', ['id' => $answerid, 'lessonid' => $lesson->id], '*', MUST_EXIST);

        $analyser = new path_analyser($lesson);
        $analyser->analyse();
        if (!array_key_exists($jumpto, $analyser->get_jump_options((int) $answer->pageid))) {
            throw new \invalid_parameter_exception('Invalid jump target');
        }

        $DB->update_record('lesson_answers', (object) [
            'id' => $answer->id,
            'jumpto' => $jumpto,
            'timemodified' => \core\di::get(\core\clock::class)->time(),
        ]);
        $page = $lesson->load_page($answer->pageid);
        \mod_lesson\event\page_updated::create_from_lesson_page($page, $context)->trigger();

        $result = (new path_analyser(new \lesson($lesson->properties(), $cm, $course)))->analyse();
        $pages = [];
        $direction = '';
        foreach ($result as $pageid => $data) {
            $incoming = array_map(fn($from) => $result[$from]['index'], $data['incoming']);
            sort($incoming);
            $pages[] = [
                'pageid' => $pageid,
                'unreachable' => $data['unreachable'],
                'deadend' => $data['deadend'],
                'brokenjump' => $data['brokenjump'],
                'branching' => $data['branching'],
                'incoming' => implode(', ', $incoming),
            ];
            foreach ($data['jumps'] as $jump) {
                if ($jump['answerid'] === (int) $answer->id) {
                    $direction = $jump['direction'];
                }
            }
        }

        return [
            'direction' => $direction,
            'problemcount' => path_analyser::count_problems($result),
            'pages' => $pages,
        ];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure Learning path state.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'direction' => new external_value(PARAM_ALPHA, 'Direction of the changed jump'),
            'problemcount' => new external_value(PARAM_INT, 'Number of pages with a problem'),
            'pages' => new external_multiple_structure(new external_single_structure([
                'pageid' => new external_value(PARAM_INT, 'Page id'),
                'unreachable' => new external_value(PARAM_BOOL, 'No path leads to this page'),
                'deadend' => new external_value(PARAM_BOOL, 'No path leads from this page to the end'),
                'brokenjump' => new external_value(PARAM_BOOL, 'A jump points to a missing page'),
                'branching' => new external_value(PARAM_BOOL, 'The page has more than one target'),
                'incoming' => new external_value(PARAM_TEXT, 'Comma separated numbers of the pages jumping here'),
            ])),
        ]);
    }
}
