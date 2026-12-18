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
 * Installation of lessonappearance_world: creates one design per built-in world.
 *
 * @package    lessonappearance_world
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Creates the designs of the built-in worlds.
 *
 * @return bool Always true.
 */
function xmldb_lessonappearance_world_install(): bool {
    global $DB, $USER;
    $now = \core\di::get(\core\clock::class)->time();
    foreach (\lessonappearance_world\local\themes::get_keys() as $key) {
        if ($DB->record_exists('lesson_appearance_designs', ['uniqueid' => 'world_' . $key])) {
            continue;
        }
        $DB->insert_record('lesson_appearance_designs', (object) [
            'uniqueid' => 'world_' . $key,
            'name' => get_string('theme_' . $key, 'lessonappearance_world'),
            'type' => 'world',
            'enabled' => 1,
            'configdata' => json_encode(['theme' => $key, 'accent' => '']),
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $USER->id ?? 0,
        ]);
    }
    return true;
}
