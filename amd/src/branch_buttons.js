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
 * Content page form: shows only the used button rows plus "+ Button" to add the next one.
 *
 * @module     mod_lesson/branch_buttons
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const ROW_SELECTOR = '.fitem[id^="fgroup_id_lessonbutton_"]';
const ADD_SELECTOR = '[data-action="mod_lesson/addbutton"]';

/**
 * Initialise the button rows.
 */
export const init = () => {
    const rows = [...document.querySelectorAll(ROW_SELECTOR)];
    const add = document.querySelector(ADD_SELECTOR);
    if (!rows.length || !add) {
        return;
    }
    const isEmpty = (row) => row.querySelector('input[type="text"]').value.trim() === '';
    // Keep all rows up to the last filled one, at least the first row.
    let lastfilled = 0;
    rows.forEach((row, index) => {
        if (!isEmpty(row)) {
            lastfilled = index;
        }
    });
    // Bootstrap display utilities override the hidden attribute, so use d-none.
    const isHidden = (row) => row.classList.contains('d-none');
    rows.forEach((row, index) => {
        row.classList.toggle('d-none', index > lastfilled);
    });
    const update = () => {
        add.closest('.fitem').classList.toggle('d-none', rows.every((row) => !isHidden(row)));
    };
    add.addEventListener('click', (e) => {
        e.preventDefault();
        const next = rows.find(isHidden);
        if (next) {
            next.classList.remove('d-none');
            next.querySelector('input[type="text"]').focus();
        }
        update();
    });
    update();
};
