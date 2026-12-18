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
 * Learning world player: read aloud, larger font, back button and the big action button in the footer.
 *
 * @module     lessonappearance_world/player
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

const FONT_KEY = 'lessonappearance_world_largefont';

const SELECTORS = {
    player: '[data-region="lessonappearance_world/player"]',
    readable: '[data-region="readable"]',
    answers: '.world-answers',
    footerActions: '[data-region="footer-actions"]',
    readAloud: '[data-action="readaloud"]',
    fontSize: '[data-action="fontsize"]',
    back: '[data-action="back"]',
};

/**
 * Initialise all players on the page.
 */
export const init = () => {
    document.querySelectorAll(SELECTORS.player).forEach((player) => {
        if (player.dataset.initialised) {
            return;
        }
        player.dataset.initialised = 'true';
        setLargeFont(player, window.localStorage.getItem(FONT_KEY) === '1');
        moveSubmitToFooter(player);
        player.addEventListener('click', (e) => {
            if (e.target.closest(SELECTORS.readAloud)) {
                readAloud(player);
            } else if (e.target.closest(SELECTORS.fontSize)) {
                const large = !player.classList.contains('is-large');
                window.localStorage.setItem(FONT_KEY, large ? '1' : '0');
                setLargeFont(player, large);
            } else if (e.target.closest(SELECTORS.back)) {
                window.history.back();
            }
        });
    });
};

/**
 * Switches the larger font on or off.
 *
 * @param {HTMLElement} player Player root.
 * @param {Boolean} large Whether to use the larger font.
 */
const setLargeFont = (player, large) => {
    player.classList.toggle('is-large', large);
    player.querySelector(SELECTORS.fontSize)?.setAttribute('aria-pressed', large ? 'true' : 'false');
};

/**
 * Shows the submit button of the question form as the big action button in the footer.
 *
 * The original button stays inside the form (Moodle form handling); the footer button submits it.
 *
 * @param {HTMLElement} player Player root.
 */
const moveSubmitToFooter = (player) => {
    const footer = player.querySelector(SELECTORS.footerActions);
    const form = player.querySelector(`${SELECTORS.answers} form`);
    if (!footer || !form || footer.children.length) {
        return;
    }
    const submit = form.querySelector('input[type="submit"], button[type="submit"]');
    if (!submit) {
        return;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-primary';
    button.textContent = submit.value || submit.textContent;
    button.addEventListener('click', () => form.requestSubmit(submit));
    footer.appendChild(button);
    submit.closest('.fitem')?.classList.add('d-none');
    getString('check', 'lessonappearance_world').then((label) => {
        button.textContent = label;
        return label;
    }).catch(() => null);
};

/**
 * Reads the text of the page aloud in the language of the world.
 *
 * @param {HTMLElement} player Player root.
 */
const readAloud = (player) => {
    if (!('speechSynthesis' in window)) {
        return;
    }
    if (window.speechSynthesis.speaking) {
        window.speechSynthesis.cancel();
        return;
    }
    const parts = [...player.querySelectorAll(`${SELECTORS.readable}, ${SELECTORS.answers} label`)]
        .map((element) => element.innerText.trim())
        .filter((text) => text !== '');
    const utterance = new SpeechSynthesisUtterance(parts.join('. '));
    utterance.lang = player.dataset.lang || document.documentElement.lang;
    utterance.rate = 0.9;
    window.speechSynthesis.speak(utterance);
};
