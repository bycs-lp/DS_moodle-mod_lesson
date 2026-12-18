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

namespace lessonappearance_world;

use lessonappearance_world\local\themes;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/lesson/locallib.php');

/**
 * Tests for the learning world appearance.
 *
 * @package    lessonappearance_world
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(appearance::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(themes::class)]
final class appearance_test extends \advanced_testcase {
    public function test_install_creates_designs_with_existing_assets(): void {
        global $CFG, $DB;
        $this->resetAfterTest();

        foreach (themes::get_keys() as $key) {
            $design = $DB->get_record('lesson_appearance_designs', ['uniqueid' => 'world_' . $key], '*', MUST_EXIST);
            $this->assertSame('world', $design->type);
            $this->assertSame($key, json_decode($design->configdata, true)['theme']);
            foreach (themes::POSES as $pose) {
                $this->assertFileExists("{$CFG->dirroot}/mod/lesson/appearance/world/assets/{$key}/{$pose}.svg");
            }
        }
    }

    public function test_accent_override(): void {
        $this->resetAfterTest();

        $this->assertSame('#123456', themes::get('latein', ['accent' => '#123456'])['accent']);
        $this->assertSame('#a35e39', themes::get('latein', ['accent' => 'red;}'])['accent']);
        $this->assertSame('horst', themes::get('unknown')['key']);
    }

    public function test_render_question_page(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_lesson');
        $record = $generator->create_instance(['course' => $course->id]);
        $DB->set_field('lesson', 'appearance', 'world_latein', ['id' => $record->id]);
        $generator->create_question_truefalse($record);
        $generator->create_content($record);
        [$course, $cm] = get_course_and_cm_from_cmid($record->cmid, 'lesson');
        $lesson = new \lesson($DB->get_record('lesson', ['id' => $record->id]), $cm, $course);
        $PAGE->set_cm($cm);
        $PAGE->set_url('/mod/lesson/view.php', ['id' => $cm->id]);
        $pages = $lesson->load_all_pages();
        $page = $pages[$lesson->firstpageid];

        $html = (new appearance())->render($lesson, $page, $PAGE->get_renderer('mod_lesson'), false);

        $this->assertStringContainsString('lessonappearance-world world-latein', $html);
        $this->assertStringContainsString('/appearance/world/assets/latein/intro.svg', $html);
        $this->assertStringContainsString('1 of 2', $html);
    }
}
