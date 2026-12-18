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
 * Web service calls of the lesson editor.
 *
 * @module     mod_lesson/repository
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';

/**
 * Changes the jump of an answer.
 *
 * @param {Number} cmid Course module id.
 * @param {Number} answerid Answer id.
 * @param {Number} jumpto New jump value.
 * @returns {Promise<Object>} Learning path state.
 */
export const updateAnswerJump = (cmid, answerid, jumpto) => fetchMany([{
    methodname: 'mod_lesson_update_answer_jump',
    args: {cmid, answerid, jumpto},
}])[0];
