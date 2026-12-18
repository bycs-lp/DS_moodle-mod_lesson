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
use moodle_url;
use renderable;
use renderer_base;
use templatable;

/**
 * Picture previews of all pages of a lesson, as students see them in the selected template.
 *
 * Used as sidebar on the page edit form and as preview view of the lesson editor.
 *
 * @package    mod_lesson
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_thumbnails implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param lesson $lesson The lesson.
     * @param int $cmid Course module id.
     * @param int $currentpageid Id of the page being edited (0 if none).
     * @param bool $large Whether to show the large grid instead of the sidebar.
     */
    public function __construct(
        /** @var lesson The lesson. */
        protected lesson $lesson,
        /** @var int Course module id. */
        protected int $cmid,
        /** @var int Id of the page being edited (0 if none). */
        protected int $currentpageid = 0,
        /** @var bool Whether to show the large grid instead of the sidebar. */
        protected bool $large = false,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $pages = $this->lesson->load_all_pages();
        $manager = \lesson_page_type_manager::get($this->lesson);
        $typenames = $manager->get_page_type_strings();
        $list = [];
        $pageid = (int) $this->lesson->firstpageid;
        while ($pageid && isset($pages[$pageid]) && count($list) < count($pages)) {
            $page = $pages[$pageid];
            $list[] = [
                'id' => $pageid,
                'index' => count($list) + 1,
                'title' => format_string($page->title, true, ['context' => $this->lesson->context]),
                'typename' => $typenames[$page->qtype] ?? '',
                'current' => $pageid === $this->currentpageid,
                'editurl' => (new moodle_url('/mod/lesson/editpage.php',
                    ['id' => $this->cmid, 'pageid' => $pageid, 'edit' => 1]))->out(false),
                'previewurl' => (new moodle_url('/mod/lesson/preview.php',
                    ['id' => $this->cmid, 'pageid' => $pageid]))->out(false),
            ];
            $pageid = (int) $page->nextpageid;
        }
        return [
            'large' => $this->large,
            'pages' => $list,
            'haspages' => !empty($list),
        ];
    }
}
