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

use lesson;

/**
 * Analyses the learning path of a lesson: jumps of every page, reachability and dead ends.
 *
 * @package    mod_lesson
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class path_analyser {
    /** @var int Pseudo node id for the end of the lesson. */
    public const END = -1;

    /** @var string Jump direction: next page in order. */
    public const DIR_NEXT = 'next';
    /** @var string Jump direction: forward, skipping pages. */
    public const DIR_FORWARD = 'forward';
    /** @var string Jump direction: back to an earlier page. */
    public const DIR_BACK = 'back';
    /** @var string Jump direction: the same page again. */
    public const DIR_REPEAT = 'repeat';
    /** @var string Jump direction: end of the lesson. */
    public const DIR_END = 'end';
    /** @var string Jump direction: decided at runtime (random/unseen/cluster). */
    public const DIR_DYNAMIC = 'dynamic';
    /** @var string Jump direction: target page does not exist. */
    public const DIR_BROKEN = 'broken';

    /** @var int[] Page ids in lesson order. */
    protected array $order = [];

    /** @var \lesson_page[] Pages indexed by id. */
    protected array $pages = [];

    /** @var array Analysis result per page id, see {@see analyse()}. */
    protected array $result = [];

    /**
     * Constructor.
     *
     * @param lesson $lesson The lesson to analyse.
     */
    public function __construct(
        /** @var lesson The lesson to analyse. */
        protected lesson $lesson,
    ) {
    }

    /**
     * Analyses the lesson.
     *
     * Returns per page id: index (1-based position), jumps (answerid, label, jumpto, direction, targets),
     * unreachable, deadend, branching, brokenjump and incoming (page ids that jump to this page).
     *
     * @return array Analysis result indexed by page id.
     */
    public function analyse(): array {
        global $DB;

        $this->pages = $this->lesson->load_all_pages();
        $this->order = [];
        $pageid = (int) $this->lesson->firstpageid;
        while ($pageid && isset($this->pages[$pageid]) && !in_array($pageid, $this->order)) {
            $this->order[] = $pageid;
            $pageid = (int) $this->pages[$pageid]->nextpageid;
        }

        $answersbypage = [];
        $answers = $DB->get_records('lesson_answers', ['lessonid' => $this->lesson->id], 'id ASC',
            'id, pageid, jumpto, answer, score');
        foreach ($answers as $answer) {
            $answersbypage[$answer->pageid][] = $answer;
        }

        $edges = [];
        $this->result = [];
        foreach ($this->order as $index => $id) {
            $jumps = $this->get_page_jumps($this->pages[$id], $answersbypage[$id] ?? []);
            $targets = [];
            foreach ($jumps as $jump) {
                $targets = array_merge($targets, $jump['targets']);
            }
            $targets = array_values(array_unique($targets));
            $edges[$id] = $targets;
            $this->result[$id] = [
                'index' => $index + 1,
                'jumps' => $jumps,
                'branching' => count(array_diff($targets, [$id])) > 1,
                'brokenjump' => in_array(self::DIR_BROKEN, array_column($jumps, 'direction')),
                'incoming' => [],
            ];
        }

        foreach ($edges as $from => $targets) {
            foreach ($targets as $to) {
                if ($to !== self::END && $to !== $from && isset($this->result[$to])) {
                    $this->result[$to]['incoming'][] = $from;
                }
            }
        }

        $reachable = $this->traverse($this->order ? [$this->order[0]] : [], $edges);
        $reverse = [];
        foreach ($edges as $from => $targets) {
            foreach ($targets as $to) {
                $reverse[$to][] = $from;
            }
        }
        $reachesend = $this->traverse([self::END], $reverse);

        foreach ($this->result as $id => $data) {
            $this->result[$id]['incoming'] = array_values(array_unique($data['incoming']));
            $this->result[$id]['unreachable'] = !isset($reachable[$id]);
            $this->result[$id]['deadend'] = isset($reachable[$id]) && !isset($reachesend[$id]);
        }
        return $this->result;
    }

    /**
     * Returns the number of pages with a problem (unreachable, dead end or broken jump).
     *
     * @param array $result Result of {@see analyse()}.
     * @return int Number of problem pages.
     */
    public static function count_problems(array $result): int {
        $count = 0;
        foreach ($result as $data) {
            if ($data['unreachable'] || $data['deadend'] || $data['brokenjump']) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Returns the jump options for a page (same options as in the page edit form).
     *
     * @param int $pageid The page id.
     * @return array Jump value => label.
     */
    public function get_jump_options(int $pageid): array {
        $page = $this->pages[$pageid];
        $options = [
            0 => get_string('thispage', 'lesson'),
            LESSON_NEXTPAGE => get_string('nextpage', 'lesson'),
            LESSON_PREVIOUSPAGE => get_string('previouspage', 'lesson'),
            LESSON_EOL => get_string('endoflesson', 'lesson'),
        ];
        $branchtypes = [LESSON_PAGE_BRANCHTABLE];
        if ($page->qtype == LESSON_PAGE_BRANCHTABLE ||
                $this->lesson->is_sub_page_of_type($pageid, $branchtypes, [LESSON_PAGE_ENDOFBRANCH, LESSON_PAGE_CLUSTER])) {
            $options[LESSON_UNSEENBRANCHPAGE] = get_string('unseenpageinbranch', 'lesson');
            $options[LESSON_RANDOMPAGE] = get_string('randompageinbranch', 'lesson');
        }
        if ($page->qtype == LESSON_PAGE_BRANCHTABLE) {
            $options[LESSON_RANDOMBRANCH] = get_string('randombranch', 'lesson');
        }
        if ($page->qtype == LESSON_PAGE_CLUSTER ||
                $this->lesson->is_sub_page_of_type($pageid, [LESSON_PAGE_CLUSTER], [LESSON_PAGE_ENDOFCLUSTER])) {
            $options[LESSON_CLUSTERJUMP] = get_string('clusterjump', 'lesson');
        }
        foreach ($this->order as $index => $id) {
            $options[$id] = ($index + 1) . '. ' . format_string($this->pages[$id]->title, true,
                ['context' => $this->lesson->context]);
        }
        return $options;
    }

    /**
     * Returns the jumps of a page with resolved targets.
     *
     * @param \lesson_page $page The page.
     * @param \stdClass[] $answers Answer records of the page ordered by id.
     * @return array List of jumps.
     */
    protected function get_page_jumps(\lesson_page $page, array $answers): array {
        $qtype = (int) $page->qtype;
        $twojumptypes = [(int) LESSON_PAGE_MATCHING];
        if (defined('LESSON_PAGE_WORDSGAME')) {
            $twojumptypes[] = (int) LESSON_PAGE_WORDSGAME;
        }
        $structuretypes = [(int) LESSON_PAGE_CLUSTER, (int) LESSON_PAGE_ENDOFCLUSTER, (int) LESSON_PAGE_ENDOFBRANCH];

        $jumps = [];
        if (in_array($qtype, $twojumptypes)) {
            $answers = array_slice($answers, 0, 2);
            foreach ($answers as $i => $answer) {
                $label = get_string($i === 0 ? 'correctresponse' : 'wrongresponse', 'lesson');
                $jumps[] = $this->build_jump($page, $answer, $label);
            }
        } else {
            foreach ($answers as $answer) {
                $text = trim(strip_tags((string) $answer->answer));
                if ($text === '' && in_array($qtype, [(int) LESSON_PAGE_BRANCHTABLE, (int) LESSON_PAGE_MULTICHOICE])) {
                    // Like get_jumps(): empty answers of these types are unused slots.
                    continue;
                }
                if ($answer->answer === LESSON_OTHER_ANSWERS) {
                    $label = get_string('allotheranswers', 'lesson');
                } else if ($text !== '') {
                    $label = shorten_text(format_string($text, true, ['context' => $this->lesson->context]), 40);
                } else if (in_array($qtype, $structuretypes)) {
                    $label = get_string('continue');
                } else {
                    $label = get_string('answer', 'lesson');
                }
                $jumps[] = $this->build_jump($page, $answer, $label);
            }
        }

        if (!$jumps) {
            // Pages without answers continue with the next page.
            $jumps[] = [
                'answerid' => 0,
                'label' => get_string('continue'),
                'jumpto' => LESSON_NEXTPAGE,
                'direction' => $page->nextpageid ? self::DIR_NEXT : self::DIR_END,
                'targets' => [$page->nextpageid ? (int) $page->nextpageid : self::END],
            ];
        }
        return $jumps;
    }

    /**
     * Builds one jump entry.
     *
     * @param \lesson_page $page The page the jump starts from.
     * @param \stdClass $answer The answer record holding the jump.
     * @param string $label Label of the answer or button.
     * @return array Jump with answerid, label, jumpto, direction and targets.
     */
    protected function build_jump(\lesson_page $page, \stdClass $answer, string $label): array {
        [$direction, $targets] = $this->resolve_jump((int) $page->id, (int) $answer->jumpto);
        return [
            'answerid' => (int) $answer->id,
            'label' => $label,
            'jumpto' => (int) $answer->jumpto,
            'direction' => $direction,
            'targets' => $targets,
        ];
    }

    /**
     * Resolves a jump value to its direction and possible target nodes.
     *
     * @param int $pageid The page the jump starts from.
     * @param int $jumpto The jump value.
     * @return array [direction, int[] targets]; {@see self::END} stands for the end of the lesson.
     */
    protected function resolve_jump(int $pageid, int $jumpto): array {
        $page = $this->pages[$pageid];
        $next = $page->nextpageid ? (int) $page->nextpageid : self::END;
        $position = array_search($pageid, $this->order);

        switch ($jumpto) {
            case LESSON_THISPAGE:
                return [self::DIR_REPEAT, [$pageid]];
            case LESSON_NEXTPAGE:
                return [$next === self::END ? self::DIR_END : self::DIR_NEXT, [$next]];
            case LESSON_PREVIOUSPAGE:
                return [self::DIR_BACK, [$page->prevpageid ? (int) $page->prevpageid : $pageid]];
            case LESSON_EOL:
                return [self::DIR_END, [self::END]];
            case LESSON_UNSEENPAGE:
            case LESSON_UNANSWEREDPAGE:
            case LESSON_UNSEENBRANCHPAGE:
            case LESSON_RANDOMPAGE:
            case LESSON_RANDOMBRANCH:
            case LESSON_CLUSTERJUMP:
                // Target is chosen at runtime: assume every later page and the end are possible.
                $targets = array_slice($this->order, $position + 1);
                $targets[] = self::END;
                return [self::DIR_DYNAMIC, $targets];
        }

        if (!isset($this->pages[$jumpto]) || !in_array($jumpto, $this->order)) {
            return [self::DIR_BROKEN, []];
        }
        $targetposition = array_search($jumpto, $this->order);
        if ($jumpto === $pageid) {
            return [self::DIR_REPEAT, [$jumpto]];
        } else if ($targetposition === $position + 1) {
            return [self::DIR_NEXT, [$jumpto]];
        } else if ($targetposition > $position) {
            return [self::DIR_FORWARD, [$jumpto]];
        }
        return [self::DIR_BACK, [$jumpto]];
    }

    /**
     * Breadth-first traversal.
     *
     * @param int[] $start Start nodes.
     * @param array $graph Adjacency list node => int[] nodes.
     * @return array Visited nodes as keys.
     */
    protected function traverse(array $start, array $graph): array {
        $visited = [];
        $queue = $start;
        while ($queue) {
            $node = array_shift($queue);
            if (isset($visited[$node])) {
                continue;
            }
            $visited[$node] = true;
            foreach ($graph[$node] ?? [] as $next) {
                if (!isset($visited[$next])) {
                    $queue[] = $next;
                }
            }
        }
        return $visited;
    }
}
