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

namespace mod_lesson\output;

use lesson;
use mod_lesson\local\path_analyser;
use moodle_url;
use renderable;
use renderer_base;
use single_select;
use templatable;

/**
 * Page list of the lesson editor with jumps, learning path problems and page actions.
 *
 * Used for the list view (mode "collapsed") and the visual learning path view (mode "visual").
 *
 * @package    mod_lesson
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class edit_page_list implements renderable, templatable {
    /** @var array Symbols per jump direction. */
    protected const SYMBOLS = [
        path_analyser::DIR_NEXT => '↓',
        path_analyser::DIR_FORWARD => '↷',
        path_analyser::DIR_BACK => '↩',
        path_analyser::DIR_REPEAT => '↻',
        path_analyser::DIR_END => '⏹',
        path_analyser::DIR_DYNAMIC => '⤨',
        path_analyser::DIR_BROKEN => '⚠',
    ];

    /**
     * Constructor.
     *
     * @param lesson $lesson The lesson.
     * @param int $cmid The course module id.
     * @param bool $canedit Whether the user may edit pages and jumps.
     */
    public function __construct(
        /** @var lesson The lesson. */
        protected lesson $lesson,
        /** @var int The course module id. */
        protected int $cmid,
        /** @var bool Whether the user may edit pages and jumps. */
        protected bool $canedit,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $analyser = new path_analyser($this->lesson);
        $result = $analyser->analyse();
        $pages = $this->lesson->load_all_pages();
        $manager = \lesson_page_type_manager::get($this->lesson);
        $typenames = $manager->get_page_type_strings();
        $context = $this->lesson->context;
        $npages = count($result);

        $titles = [];
        foreach ($result as $id => $data) {
            $titles[$id] = $data['index'] . '. ' . format_string($pages[$id]->title, true, ['context' => $context]);
        }

        $list = [];
        foreach ($result as $id => $data) {
            $page = $pages[$id];
            $options = $this->canedit ? $analyser->get_jump_options($id) : [];
            $jumps = [];
            foreach ($data['jumps'] as $jump) {
                $jumps[] = $this->export_jump($jump, $options, $titles);
            }
            $incoming = array_map(fn($from) => $result[$from]['index'], $data['incoming']);
            sort($incoming);

            $list[] = [
                'id' => $id,
                'index' => $data['index'],
                'title' => format_string($page->title, true, ['context' => $context]),
                'typename' => $typenames[$page->qtype] ?? '',
                'typeclass' => clean_param($page->get_idstring(), PARAM_ALPHANUMEXT),
                'isquestion' => $page->type == \lesson_page::TYPE_QUESTION,
                'jumps' => $jumps,
                'branching' => $data['branching'],
                'unreachable' => $data['unreachable'],
                'deadend' => $data['deadend'],
                'brokenjump' => $data['brokenjump'],
                'isproblem' => $data['unreachable'] || $data['deadend'] || $data['brokenjump'],
                'incoming' => implode(', ', $incoming),
                'hasincoming' => !empty($incoming),
                'editurl' => (new moodle_url('/mod/lesson/editpage.php',
                    ['id' => $this->cmid, 'pageid' => $id, 'edit' => 1]))->out(false),
                'actions' => $this->canedit ? $this->export_actions($page, $npages > 1) : [],
                'addpage' => $this->canedit ? $this->render_add_page_select($output, $id) : '',
            ];
        }

        $problemcount = path_analyser::count_problems($result);
        return [
            'cmid' => $this->cmid,
            'canedit' => $this->canedit,
            'pagecount' => $npages,
            'pages' => $list,
            'allok' => $problemcount === 0,
            'problemcount' => $problemcount,
        ];
    }

    /**
     * Exports one jump.
     *
     * @param array $jump Jump from {@see path_analyser::analyse()}.
     * @param array $options Jump options of the page (empty if not editable).
     * @param array $titles Numbered page titles indexed by page id.
     * @return array Template data of the jump.
     */
    protected function export_jump(array $jump, array $options, array $titles): array {
        $jumpto = $jump['jumpto'];
        if (isset($titles[$jumpto])) {
            $target = $titles[$jumpto];
        } else if ($jump['direction'] === path_analyser::DIR_BROKEN) {
            $target = get_string('notdefined', 'lesson');
        } else if ($jump['answerid'] === 0) {
            $next = $jump['targets'][0];
            $target = $next === path_analyser::END ? get_string('endoflesson', 'lesson') : $titles[$next];
        } else {
            $target = $options[$jumpto] ?? $this->get_special_jump_label($jumpto);
        }

        $selectoptions = [];
        if ($options && $jump['answerid']) {
            if (!array_key_exists($jumpto, $options)) {
                $options[$jumpto] = $target;
            }
            foreach ($options as $value => $label) {
                $selectoptions[] = ['value' => $value, 'label' => $label, 'selected' => $value == $jumpto];
            }
        }

        return [
            'answerid' => $jump['answerid'],
            'label' => $jump['label'],
            'direction' => $jump['direction'],
            'symbol' => self::SYMBOLS[$jump['direction']],
            'target' => $target,
            'editable' => !empty($selectoptions),
            'options' => $selectoptions,
        ];
    }

    /**
     * Returns the label of a special jump value.
     *
     * @param int $jumpto Special jump value (LESSON_* constant).
     * @return string Label of the jump.
     */
    protected function get_special_jump_label(int $jumpto): string {
        $strings = [
            LESSON_THISPAGE => 'thispage',
            LESSON_NEXTPAGE => 'nextpage',
            LESSON_PREVIOUSPAGE => 'previouspage',
            LESSON_EOL => 'endoflesson',
            LESSON_UNSEENPAGE => 'nextpage',
            LESSON_UNANSWEREDPAGE => 'nextpage',
            LESSON_UNSEENBRANCHPAGE => 'unseenpageinbranch',
            LESSON_RANDOMPAGE => 'randompageinbranch',
            LESSON_RANDOMBRANCH => 'randombranch',
            LESSON_CLUSTERJUMP => 'clusterjump',
        ];
        return get_string($strings[$jumpto] ?? 'notdefined', 'lesson');
    }

    /**
     * Exports the secondary page actions for the ⋯ menu.
     *
     * @param \lesson_page $page The page.
     * @param bool $canmove Whether the page can be moved.
     * @return array Actions with url, label and danger flag.
     */
    protected function export_actions(\lesson_page $page, bool $canmove): array {
        $title = format_string($page->title, true, ['context' => $this->lesson->context]);
        $actions = [];
        if ($canmove) {
            $actions[] = [
                'url' => (new moodle_url('/mod/lesson/lesson.php',
                    ['id' => $this->cmid, 'action' => 'move', 'pageid' => $page->id, 'sesskey' => sesskey()]))->out(false),
                'label' => get_string('movepagenamed', 'lesson', $title),
            ];
        }
        $actions[] = [
            'url' => (new moodle_url('/mod/lesson/lesson.php',
                ['id' => $this->cmid, 'action' => 'duplicate', 'pageid' => $page->id, 'sesskey' => sesskey()]))->out(false),
            'label' => get_string('duplicatepagenamed', 'lesson', $title),
        ];
        $actions[] = [
            'url' => (new moodle_url('/mod/lesson/view.php', ['id' => $this->cmid, 'pageid' => $page->id]))->out(false),
            'label' => get_string('previewpagenamed', 'lesson', $title),
        ];
        $actions[] = [
            'url' => (new moodle_url('/mod/lesson/lesson.php',
                ['id' => $this->cmid, 'action' => 'confirmdelete', 'pageid' => $page->id, 'sesskey' => sesskey()]))->out(false),
            'label' => get_string('deletepagenamed', 'lesson', $title),
            'danger' => true,
        ];
        return $actions;
    }

    /**
     * Renders the "add a page after" select.
     *
     * @param renderer_base $output The renderer.
     * @param int $pageid Id of the page after which the new page is added.
     * @return string HTML of the select.
     */
    protected function render_add_page_select(renderer_base $output, int $pageid): string {
        $manager = \lesson_page_type_manager::get($this->lesson);
        $options = [];
        foreach ($manager->get_add_page_type_links($pageid) as $link) {
            $options[$link['type']] = $link['name'];
        }
        $options[0] = get_string('addaquestionpage', 'lesson');
        $url = new moodle_url('/mod/lesson/editpage.php', ['id' => $this->cmid, 'pageid' => $pageid, 'sesskey' => sesskey()]);
        $select = new single_select($url, 'qtype', $options, null,
            ['' => get_string('addpageafter', 'lesson')], 'addpageafter' . $pageid);
        $select->attributes = ['aria-label' => get_string('addpageafter', 'lesson')];
        $select->class = 'mod_lesson-addpage';
        return $output->render($select);
    }
}
