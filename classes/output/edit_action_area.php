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
 * Output the actionbar for this activity.
 *
 * @package   mod_lesson
 * @copyright 2021 Adrian Greeve <adrian@moodle.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_lesson\output;

use moodle_url;
use templatable;
use renderable;

/**
 * Output the actionbar for this activity.
 *
 * @package   mod_lesson
 * @copyright 2021 Adrian Greeve <adrian@moodle.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class edit_action_area implements templatable, renderable {

    /** @var int The course module ID. */
    protected $cmid;
    /** @var moodle_url The current url for the page. */
    protected $currenturl;
    /** @var int Id of the last page, new pages from the "add page" button are added after it. */
    protected $lastpageid;

    /**
     * Constructor for this object.
     *
     * @param int        $cmid       The course module ID.
     * @param moodle_url $currenturl The current url for the page.
     * @param int $lastpageid Id of the last page of the lesson (0 if there are no pages).
     */
    public function __construct(int $cmid, moodle_url $currenturl, int $lastpageid = 0) {
        $this->cmid = $cmid;
        $this->currenturl = $currenturl;
        $this->lastpageid = $lastpageid;
    }

    /**
     * Data for use with a template.
     *
     * @param \renderer_base $output render base output.
     * @return array Said data.
     */
    public function export_for_template(\renderer_base $output): array {
        global $PAGE;

        $currentmode = $this->currenturl->get_param('mode');
        $views = [];
        $modes = [
            'collapsed' => ['viewlist', '☰'],
            'preview' => ['viewpreview', '▦'],
            'visual' => ['viewvisual', '🗺'],
            'full' => ['full', '✎'],
        ];
        foreach ($modes as $mode => $view) {
            $views[] = [
                'link' => (new moodle_url('/mod/lesson/edit.php', ['id' => $this->cmid, 'mode' => $mode]))->out(false),
                'text' => get_string($view[0], 'mod_lesson'),
                'icon' => $view[1],
                'active' => $currentmode === $mode,
            ];
        }

        $context = \core\context\module::instance($this->cmid);
        $addpage = null;
        if (has_capability('mod/lesson:edit', $context)) {
            $addpage = [
                'text' => get_string('addpage', 'mod_lesson'),
                'link' => (new moodle_url('/mod/lesson/editpage.php',
                    ['id' => $this->cmid, 'pageid' => $this->lastpageid, 'qtype' => LESSON_PAGE_BRANCHTABLE]))->out(false),
            ];
        }

        $headinglevel = $PAGE->activityheader->get_heading_level();
        return [
            'back' => [
                'text' => get_string('back', 'core'),
                'link' => (new moodle_url('/mod/lesson/view.php', ['id' => $this->cmid]))->out(false)
            ],
            'addpage' => $addpage,
            'views' => $views,
            'viewslabel' => get_string('displaymode', 'mod_lesson'),
            'heading' => get_string('editinglesson', 'mod_lesson'),
            'headinglevel' => $headinglevel,
        ];
    }
}
