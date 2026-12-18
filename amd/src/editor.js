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
 * Lesson editor: change jumps in place and filter pages with learning path problems.
 *
 * @module     mod_lesson/editor
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import Pending from 'core/pending';
import {add as addToast} from 'core/toast';
import {getString} from 'core/str';
import {updateAnswerJump} from './repository';

const SYMBOLS = {
    next: '↓',
    forward: '↷',
    back: '↩',
    repeat: '↻',
    end: '⏹',
    dynamic: '⤨',
    broken: '⚠',
};

const SELECTORS = {
    jumpSelect: '[data-action="changejump"]',
    onlyProblems: '[data-action="onlyproblems"]',
    page: '[data-region="page"]',
    jump: '[data-region="jump"]',
    symbol: '[data-region="symbol"]',
    badge: (name) => `[data-badge="${name}"]`,
    incoming: '[data-region="incoming"]',
    incomingList: '[data-region="incominglist"]',
    statusOk: '[data-region="status-ok"]',
    statusProblems: '[data-region="status-problems"]',
    problemCount: '[data-region="problemcount"]',
};

/**
 * Initialise the editor.
 *
 * @param {String} selector Selector of the editor root element.
 */
export const init = (selector) => {
    const root = document.querySelector(selector);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = 'true';

    root.addEventListener('change', (e) => {
        const select = e.target.closest(SELECTORS.jumpSelect);
        if (select) {
            changeJump(root, select);
            return;
        }
        const filter = e.target.closest(SELECTORS.onlyProblems);
        if (filter) {
            applyFilter(root, filter.checked);
        }
    });
};

/**
 * Saves the changed jump and updates the learning path state.
 *
 * @param {HTMLElement} root Editor root element.
 * @param {HTMLSelectElement} select The changed select.
 */
const changeJump = async(root, select) => {
    const pending = new Pending('mod_lesson/editor:changejump');
    select.disabled = true;
    try {
        const state = await updateAnswerJump(
            Number(root.dataset.cmid), Number(select.dataset.answerid), Number(select.value));
        const jump = select.closest(SELECTORS.jump);
        jump.dataset.direction = state.direction;
        jump.querySelector(SELECTORS.symbol).textContent = SYMBOLS[state.direction] ?? '';
        updateState(root, state);
        addToast(await getString('jumpsaved', 'mod_lesson'));
    } catch (error) {
        Notification.exception(error);
    } finally {
        select.disabled = false;
        pending.resolve();
    }
};

/**
 * Updates badges, incoming pages and status after a change.
 *
 * @param {HTMLElement} root Editor root element.
 * @param {Object} state Learning path state returned by the web service.
 */
const updateState = (root, state) => {
    state.pages.forEach((page) => {
        const row = root.querySelector(`${SELECTORS.page}[data-pageid="${page.pageid}"]`);
        if (!row) {
            return;
        }
        ['unreachable', 'deadend', 'brokenjump', 'branching'].forEach((name) => {
            row.querySelector(SELECTORS.badge(name)).hidden = !page[name];
        });
        row.classList.toggle('is-branching', page.branching);
        row.dataset.problem = (page.unreachable || page.deadend || page.brokenjump) ? '1' : '0';
        row.querySelector(SELECTORS.incoming).hidden = page.incoming === '';
        row.querySelector(SELECTORS.incomingList).textContent = page.incoming;
    });
    root.querySelector(SELECTORS.statusOk).hidden = state.problemcount > 0;
    root.querySelector(SELECTORS.statusProblems).hidden = state.problemcount === 0;
    root.querySelector(SELECTORS.problemCount).textContent = state.problemcount;
    applyFilter(root, root.querySelector(SELECTORS.onlyProblems).checked);
};

/**
 * Shows only pages with problems or all pages.
 *
 * @param {HTMLElement} root Editor root element.
 * @param {Boolean} onlyProblems Whether to show only pages with problems.
 */
const applyFilter = (root, onlyProblems) => {
    root.querySelectorAll(SELECTORS.page).forEach((row) => {
        row.hidden = onlyProblems && row.dataset.problem !== '1';
    });
};
