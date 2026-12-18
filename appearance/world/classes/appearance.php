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

/**
 * Learning world appearance: child friendly lesson player with mascot, framed background, progress header,
 * read aloud, larger font and big answer cards.
 *
 * @package    lessonappearance_world
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class appearance extends \lessonappearance_base\appearance {
    /** @var string Component name. */
    private const COMPONENT = 'lessonappearance_world';

    /** @var int[] Page types answered by writing (mascot pose "write"). */
    private const WRITE_TYPES = [1, 8, 10];

    #[\Override]
    public function get_config_form_elements(\MoodleQuickForm $mform, int $designid = 0): void {
        $config = $designid ? self::get_config_by_id($designid) : [];
        $mform->addElement('header', 'world_settings', get_string('pluginname', self::COMPONENT));
        $mform->addElement('select', 'world_theme', get_string('theme', self::COMPONENT), themes::get_options());
        $mform->setDefault('world_theme', $config['theme'] ?? themes::get_keys()[0]);
        $mform->addElement('text', 'world_accent', get_string('accent', self::COMPONENT), ['size' => 10]);
        $mform->setType('world_accent', PARAM_TEXT);
        $mform->setDefault('world_accent', $config['accent'] ?? '');
        $mform->addHelpButton('world_accent', 'accent', self::COMPONENT);
    }

    #[\Override]
    public function save_config_form_data(\stdClass $data, int $designid, \context $context): void {
        global $DB;
        $theme = in_array($data->world_theme ?? '', themes::get_keys()) ? $data->world_theme : themes::get_keys()[0];
        $accent = trim((string) ($data->world_accent ?? ''));
        $config = ['theme' => $theme, 'accent' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $accent) ? $accent : ''];
        $DB->set_field('lesson_appearance_designs', 'configdata', json_encode($config), ['id' => $designid]);
    }

    #[\Override]
    public function render(
        \lesson $lesson,
        \lesson_page $page,
        \mod_lesson_renderer $renderer,
        $attempt,
        string $progressbar = ''
    ): string {
        global $PAGE;

        $theme = $this->get_theme($lesson);
        [$current, $total] = $this->get_position($lesson, (int) $page->id);
        $isquestion = $page->type == \lesson_page::TYPE_QUESTION;
        if (!$isquestion) {
            $pose = 'intro';
        } else if (in_array((int) $page->qtype, self::WRITE_TYPES)) {
            $pose = 'write';
        } else {
            $pose = 'question';
        }

        $data = $this->get_frame_data($lesson, $theme) + [
            'content' => $page->get_page_content($renderer),
            'pagetype' => $page->get_typestring(),
            'pagetypeid' => clean_param($page->get_idstring(), PARAM_ALPHANUMEXT),
            'isquestion' => $isquestion,
            'qtypecontent' => $page->get_qtype_content($renderer, $attempt),
            'navigation_buttons' => $page->get_navigation_buttons($renderer),
            'avatarurl' => $theme['poses'][$pose],
            'current' => $current,
            'total' => $total,
            'percent' => $total ? (int) round($current / $total * 100) : 0,
            'kicker' => $isquestion ? '' : get_string('todaylearn', self::COMPONENT),
        ];

        return $PAGE->get_renderer('mod_lesson')->render_from_template('lessonappearance_world/main', $data);
    }

    #[\Override]
    public function render_continue(
        \lesson $lesson,
        \lesson_page $page,
        \stdClass $result,
        bool $reviewmode
    ): string {
        global $PAGE, $OUTPUT, $USER;

        $cm = $lesson->cm;
        $theme = $this->get_theme($lesson);
        $showresult = !$result->noanswer && !$result->isessayquestion;
        $correct = $showresult && !empty($result->correctanswer);
        $wrong = $showresult && empty($result->correctanswer);
        if ($correct) {
            $pose = 'success';
            $title = get_string('feedbackcorrect', self::COMPONENT);
        } else if ($wrong) {
            $pose = 'error';
            $title = get_string('feedbackwrong', self::COMPONENT);
        } else {
            $pose = $result->isessayquestion ? 'like' : 'speech';
            $title = $result->isessayquestion ? get_string('feedbacksaved', self::COMPONENT) : '';
        }

        $buttons = '';
        if (isset($USER->modattempts[$lesson->id])) {
            $buttons .= $OUTPUT->box(get_string('gotoendoflesson', 'lesson'), 'center');
            $buttons .= $OUTPUT->box(get_string('or', 'lesson'), 'center');
            $buttons .= $OUTPUT->box(get_string('continuetonextpage', 'lesson'), 'center');
            $finishurl = new \moodle_url('/mod/lesson/view.php', ['id' => $cm->id, 'pageid' => LESSON_EOL]);
            $buttons .= $OUTPUT->single_button($finishurl, get_string('finish', 'lesson'));
        }
        $canreview = $wrong && !$reviewmode && $lesson->review && !$result->maxattemptsreached;
        if ($canreview) {
            $reviewurl = new \moodle_url('/mod/lesson/view.php', ['id' => $cm->id, 'pageid' => $page->id]);
            $buttons .= $OUTPUT->single_button($reviewurl, get_string('reviewquestionback', 'lesson'));
        }
        $continueurl = new \moodle_url('/mod/lesson/view.php', ['id' => $cm->id, 'pageid' => $result->newpageid]);
        if ($lesson->review && $wrong && !$result->maxattemptsreached) {
            if ($page->id != $result->newpageid) {
                $buttons .= $OUTPUT->single_button($continueurl, get_string('reviewquestioncontinue', 'lesson'));
            }
        } else {
            $buttons .= $OUTPUT->single_button($continueurl, get_string('continue', 'lesson'), 'get',
                ['type' => \single_button::BUTTON_PRIMARY]);
        }

        $lessonoutput = $PAGE->get_renderer('mod_lesson');
        $data = $this->get_frame_data($lesson, $theme) + [
            'pagetype' => $page->get_typestring(),
            'title' => $title,
            'iscorrect' => $correct,
            'iswrong' => $wrong,
            'feedback' => $reviewmode ? '' : format_text($result->feedback, FORMAT_MOODLE,
                ['context' => $lesson->context, 'noclean' => true]),
            'ongoing_score' => ($lesson->ongoing && !$reviewmode) ? $lessonoutput->ongoing_score($lesson) : '',
            'navigation_buttons' => $buttons,
            'avatarurl' => $theme['poses'][$pose],
        ];
        return $lessonoutput->render_from_template('lessonappearance_world/continue', $data);
    }

    #[\Override]
    public function render_eol(\lesson $lesson, \stdClass $data): string {
        global $PAGE;

        $course = $lesson->courserecord;
        $messages = [];
        $simple = ['notenoughtimespent', 'numberofpagesviewed', 'youshouldview', 'numberofcorrectanswers',
            'yourcurrentgradeisoutof', 'yourcurrentgradeis'];
        foreach ($simple as $key) {
            if ($data->$key !== false) {
                $messages[] = get_string($key, 'lesson', $data->$key);
            }
        }
        if ($data->displayscorewithessays !== false) {
            $messages[] = get_string('displayscorewithessays', 'lesson', $data->displayscorewithessays);
        } else if ($data->displayscorewithoutessays !== false) {
            $messages[] = get_string('displayscorewithoutessays', 'lesson', $data->displayscorewithoutessays);
        }
        foreach (['eolstudentoutoftimenoanswers', 'welldone', 'displayofgrade'] as $key) {
            if ($data->$key !== false) {
                $messages[] = get_string($key, 'lesson');
            }
        }

        $buttons = '';
        if ($data->reviewlesson !== false) {
            $buttons .= \html_writer::link($data->reviewlesson, get_string('reviewlesson', 'lesson'),
                ['class' => 'btn btn-secondary']);
        }
        if ($data->modattemptsnoteacher !== false) {
            $buttons .= \html_writer::tag('p', get_string('modattemptsnoteacher', 'lesson'));
        }
        if ($data->activitylink !== false) {
            $buttons .= $data->activitylink;
        }
        $url = new \moodle_url('/course/view.php', ['id' => $course->id]);
        $buttons .= \html_writer::link($url, get_string('returnto', 'lesson', format_string($course->fullname, true)),
            ['class' => 'btn btn-primary']);
        if (has_capability('gradereport/user:view', \context_course::instance($course->id))
                && $course->showgrades && $lesson->grade != 0 && !$lesson->practice) {
            $url = new \moodle_url('/grade/index.php', ['id' => $course->id]);
            $buttons .= \html_writer::link($url, get_string('viewgrades', 'lesson'), ['class' => 'btn btn-secondary']);
        }

        $theme = $this->get_theme($lesson);
        $templatedata = $this->get_frame_data($lesson, $theme) + [
            'title' => $data->gradelesson ? get_string('congratulations', 'lesson') : get_string('finished', self::COMPONENT),
            'messages' => array_map(fn($m) => ['text' => $m], $messages),
            'navigation_buttons' => $buttons,
            'avatarurl' => $theme['poses']['like'],
            'percent' => $data->progresscompleted !== false ? (int) $data->progresscompleted : 100,
        ];
        return $PAGE->get_renderer('mod_lesson')->render_from_template('lessonappearance_world/eol', $templatedata);
    }

    #[\Override]
    public function init_page_editor(\lesson $lesson, int $qtype): void {
        global $PAGE;
        $theme = $this->get_theme($lesson);
        $structuretypes = [20, 21, 30, 31];
        if (!$qtype || in_array($qtype, $structuretypes)) {
            $pose = 'intro';
        } else if (in_array($qtype, self::WRITE_TYPES)) {
            $pose = 'write';
        } else {
            $pose = 'question';
        }
        $PAGE->requires->js_call_amd('lessonappearance_world/editor', 'init', [[
            'elementid' => 'id_contents_editor',
            'themekey' => $theme['key'],
            'colors' => array_intersect_key($theme, array_flip(['accent', 'accent2', 'ink', 'top', 'mid', 'bottom'])),
            'topurl' => $theme['topurl'],
            'bottomurl' => $theme['bottomurl'],
            'avatarurl' => $theme['poses'][$pose],
        ]]);
    }

    /**
     * Returns the preview HTML for the design tile in the lesson settings and the design list.
     *
     * @param \stdClass $design Design record.
     * @return string HTML of the preview.
     */
    public static function get_preview_html(\stdClass $design): string {
        global $OUTPUT;
        $config = json_decode((string) $design->configdata, true) ?: [];
        $theme = themes::get($config['theme'] ?? '', $config);
        return $OUTPUT->render_from_template('lessonappearance_world/preview', [
            'style' => self::get_style($theme),
            'topurl' => $theme['topurl'],
            'bottomurl' => $theme['bottomurl'],
            'avatarurl' => $theme['poses']['intro'],
            'greeting' => $theme['greeting'],
        ]);
    }

    /**
     * Returns the world of the lesson.
     *
     * @param \lesson $lesson The lesson.
     * @return array Theme data, see {@see themes::get()}.
     */
    protected function get_theme(\lesson $lesson): array {
        global $DB;
        $configdata = $DB->get_field('lesson_appearance_designs', 'configdata', ['uniqueid' => $lesson->appearance]);
        $config = json_decode((string) $configdata, true) ?: [];
        return themes::get($config['theme'] ?? '', $config);
    }

    /**
     * Returns the configuration of a design.
     *
     * @param int $designid Design id.
     * @return array Configuration.
     */
    protected static function get_config_by_id(int $designid): array {
        global $DB;
        $configdata = $DB->get_field('lesson_appearance_designs', 'configdata', ['id' => $designid]);
        return json_decode((string) $configdata, true) ?: [];
    }

    /**
     * Returns the data shared by all templates: theme, header and exit link.
     *
     * @param \lesson $lesson The lesson.
     * @param array $theme Theme data.
     * @return array Template data.
     */
    protected function get_frame_data(\lesson $lesson, array $theme): array {
        global $PAGE;
        $PAGE->requires->js_call_amd('lessonappearance_world/player', 'init');
        return [
            'themekey' => $theme['key'],
            'style' => self::get_style($theme),
            'topurl' => $theme['topurl'],
            'bottomurl' => $theme['bottomurl'],
            'lang' => $theme['lang'],
            'lessonname' => format_string($lesson->name, true, ['context' => $lesson->context]),
            'exiturl' => (new \moodle_url('/course/view.php', ['id' => $lesson->course]))->out(false),
        ];
    }

    /**
     * Returns the CSS custom properties of a world.
     *
     * @param array $theme Theme data.
     * @return string Inline style.
     */
    protected static function get_style(array $theme): string {
        $style = '';
        foreach (['accent', 'accent2', 'ink', 'top', 'mid', 'bottom'] as $key) {
            $style .= '--world-' . $key . ': ' . $theme[$key] . '; ';
        }
        return trim($style);
    }

    /**
     * Returns the position of a page in the lesson.
     *
     * @param \lesson $lesson The lesson.
     * @param int $pageid The page id.
     * @return int[] [position (1-based), number of pages]
     */
    protected function get_position(\lesson $lesson, int $pageid): array {
        $pages = $lesson->load_all_pages();
        $position = 0;
        $index = 0;
        $id = (int) $lesson->firstpageid;
        while ($id && isset($pages[$id]) && $index < count($pages)) {
            $index++;
            if ($id === $pageid) {
                $position = $index;
            }
            $id = (int) $pages[$id]->nextpageid;
        }
        return [$position, $index];
    }
}
