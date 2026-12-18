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

namespace mod_lesson\local;

use mod_lesson\external\update_answer_jump;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/lesson/locallib.php');

/**
 * Tests for the learning path analysis and the jump web service.
 *
 * @package    mod_lesson
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(path_analyser::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(update_answer_jump::class)]
final class path_analyser_test extends \advanced_testcase {
    /** @var \stdClass The lesson instance. */
    protected \stdClass $lessonrecord;

    /** @var \stdClass[] True/false pages in lesson order. */
    protected array $pages;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_lesson');
        $this->lessonrecord = $generator->create_instance(['course' => $course->id]);
        // The generator inserts new pages at the beginning, so create them in reverse order.
        $pages = [];
        foreach ([3, 2, 1] as $number) {
            $pages[$number] = $generator->create_question_truefalse($this->lessonrecord, ['title' => 'Page ' . $number]);
        }
        $this->pages = [$pages[1], $pages[2], $pages[3]];
    }

    /**
     * Sets the jumps of the two answers of a true/false page.
     *
     * @param \stdClass $page The page.
     * @param int $correct Jump of the correct answer.
     * @param int $wrong Jump of the wrong answer.
     */
    protected function set_jumps(\stdClass $page, int $correct, int $wrong): void {
        global $DB;
        $answers = array_values($DB->get_records('lesson_answers', ['pageid' => $page->id], 'id'));
        $DB->set_field('lesson_answers', 'jumpto', $correct, ['id' => $answers[0]->id]);
        $DB->set_field('lesson_answers', 'jumpto', $wrong, ['id' => $answers[1]->id]);
    }

    /**
     * Analyses the lesson.
     *
     * @return array Analysis result.
     */
    protected function analyse(): array {
        global $DB;
        $lesson = new \lesson($DB->get_record('lesson', ['id' => $this->lessonrecord->id]));
        return (new path_analyser($lesson))->analyse();
    }

    /**
     * Returns the id of the first answer of the first page.
     *
     * @return int Answer id.
     */
    protected function get_first_answerid(): int {
        global $DB;
        return (int) $DB->get_field_sql('SELECT MIN(id) FROM {lesson_answers} WHERE pageid = ?', [$this->pages[0]->id]);
    }

    public function test_linear_lesson_has_no_problems(): void {
        $result = $this->analyse();

        $this->assertSame([1, 2, 3], array_column($result, 'index'));
        $this->assertSame(0, path_analyser::count_problems($result));
        $first = $result[$this->pages[0]->id];
        $this->assertSame(path_analyser::DIR_NEXT, $first['jumps'][0]['direction']);
        $this->assertSame(path_analyser::DIR_REPEAT, $first['jumps'][1]['direction']);
        $this->assertFalse($first['branching']);
        $this->assertSame([(int) $this->pages[0]->id], $result[$this->pages[1]->id]['incoming']);
        $this->assertSame(path_analyser::DIR_END, $result[$this->pages[2]->id]['jumps'][0]['direction']);
    }

    public function test_unreachable_pages(): void {
        $this->set_jumps($this->pages[0], LESSON_EOL, LESSON_EOL);

        $result = $this->analyse();

        $this->assertFalse($result[$this->pages[0]->id]['unreachable']);
        $this->assertTrue($result[$this->pages[1]->id]['unreachable']);
        $this->assertTrue($result[$this->pages[2]->id]['unreachable']);
        $this->assertSame(2, path_analyser::count_problems($result));
    }

    public function test_dead_end_and_branching(): void {
        $this->set_jumps($this->pages[0], (int) $this->pages[2]->id, (int) $this->pages[1]->id);
        $this->set_jumps($this->pages[1], LESSON_THISPAGE, LESSON_THISPAGE);
        $this->set_jumps($this->pages[2], LESSON_EOL, LESSON_PREVIOUSPAGE);

        $result = $this->analyse();

        $this->assertTrue($result[$this->pages[0]->id]['branching']);
        $this->assertSame(path_analyser::DIR_FORWARD, $result[$this->pages[0]->id]['jumps'][0]['direction']);
        $this->assertTrue($result[$this->pages[1]->id]['deadend']);
        $this->assertSame(path_analyser::DIR_BACK, $result[$this->pages[2]->id]['jumps'][1]['direction']);
        $this->assertFalse($result[$this->pages[0]->id]['deadend']);
        $this->assertSame(1, path_analyser::count_problems($result));
    }

    public function test_broken_jump(): void {
        $this->set_jumps($this->pages[2], 999999, LESSON_EOL);

        $result = $this->analyse();

        $this->assertTrue($result[$this->pages[2]->id]['brokenjump']);
        $this->assertSame(path_analyser::DIR_BROKEN, $result[$this->pages[2]->id]['jumps'][0]['direction']);
        $this->assertSame(1, path_analyser::count_problems($result));
    }

    public function test_update_answer_jump(): void {
        global $DB;
        $answerid = $this->get_first_answerid();

        $result = update_answer_jump::execute((int) $this->lessonrecord->cmid, $answerid, LESSON_EOL);
        $result = \core_external\external_api::clean_returnvalue(update_answer_jump::execute_returns(), $result);

        $this->assertEquals(LESSON_EOL, $DB->get_field('lesson_answers', 'jumpto', ['id' => $answerid]));
        $this->assertSame(path_analyser::DIR_END, $result['direction']);
        $this->assertSame(2, $result['problemcount']);
        $this->assertCount(3, $result['pages']);
    }

    public function test_update_answer_jump_rejects_invalid_target(): void {
        $this->expectException(\invalid_parameter_exception::class);
        update_answer_jump::execute((int) $this->lessonrecord->cmid, $this->get_first_answerid(), 999999);
    }

    public function test_update_answer_jump_requires_capability(): void {
        global $DB;
        $answerid = $this->get_first_answerid();
        $course = $DB->get_record('course', ['id' => $this->lessonrecord->course]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        $this->expectException(\required_capability_exception::class);
        update_answer_jump::execute((int) $this->lessonrecord->cmid, $answerid, LESSON_EOL);
    }
}
