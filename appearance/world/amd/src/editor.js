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
 * Shows the learning world inside the TinyMCE editor of the page content, so that teachers write directly
 * on the content card in front of the world background and next to the mascot.
 *
 * @module     lessonappearance_world/editor
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getInstanceForElementId} from 'editor_tiny/editor';

/** @var {String} Class of the editor body while the world is shown. */
const BODY_CLASS = 'lessonappearance-world-editor';

/**
 * Initialise the themed editor.
 *
 * @param {Object} config Theme configuration.
 * @param {String} config.elementid Id of the editor textarea.
 * @param {String} config.themekey Key of the world.
 * @param {Object} config.colors Colours of the world (accent, accent2, ink, top, mid, bottom).
 * @param {String} config.topurl URL of the top background image (may be empty).
 * @param {String} config.bottomurl URL of the bottom background image (may be empty).
 * @param {String} config.avatarurl URL of the mascot pose.
 */
export const init = (config) => {
    const textarea = document.getElementById(config.elementid);
    if (!textarea) {
        return;
    }
    const apply = () => {
        const editor = getInstanceForElementId(config.elementid);
        if (!editor) {
            return false;
        }
        if (editor.initialized) {
            applyTheme(editor, config);
        } else {
            editor.on('init', () => applyTheme(editor, config));
        }
        return true;
    };
    if (apply()) {
        return;
    }
    // TinyMCE is set up asynchronously: wait until its container is added next to the textarea.
    const observer = new MutationObserver(() => {
        if (apply()) {
            observer.disconnect();
        }
    });
    observer.observe(textarea.parentElement, {childList: true, subtree: true});
};

/**
 * Applies the world to the editor content area.
 *
 * @param {Object} editor TinyMCE editor.
 * @param {Object} config Theme configuration, see init().
 */
const applyTheme = (editor, config) => {
    const body = editor.getBody();
    if (body.classList.contains(BODY_CLASS)) {
        return;
    }
    body.classList.add(BODY_CLASS, `world-${config.themekey}`);
    const c = config.colors;
    const layers = [];
    if (config.avatarurl) {
        layers.push(`url("${config.avatarurl}") left 2% bottom 6rem / min(12rem, 24%) auto no-repeat`);
    }
    if (config.topurl) {
        layers.push(`url("${config.topurl}") left top / 100% auto no-repeat`);
    }
    if (config.bottomurl) {
        layers.push(`url("${config.bottomurl}") center bottom / 100% auto no-repeat`);
    }
    layers.push(`linear-gradient(180deg, ${c.top} 0%, ${c.mid} 45%, ${c.bottom} 100%)`);

    editor.dom.addStyle(`
        html {
            background: ${layers.join(', ')} !important;
            min-height: 100%;
        }
        body.${BODY_CLASS} {
            background: rgba(255, 255, 255, .92) !important;
            border-radius: 1.75rem !important;
            box-shadow: 0 10px 30px rgba(41, 54, 48, .12) !important;
            box-sizing: border-box !important;
            color: ${c.ink} !important;
            font-size: 1.15rem !important;
            line-height: 1.55 !important;
            margin: 7rem 4% 8rem max(28%, 13rem) !important;
            min-height: 12rem !important;
            padding: 1.5rem 2rem !important;
        }
        body.${BODY_CLASS} h1, body.${BODY_CLASS} h2, body.${BODY_CLASS} h3, body.${BODY_CLASS} h4 {
            color: ${c.ink};
            font-weight: 500;
        }
        body.${BODY_CLASS} a {
            color: ${c.accent};
        }
    `);

    // A taller content area shows the world around the card.
    const iframe = editor.getContainer()?.querySelector('iframe');
    if (iframe) {
        iframe.style.minHeight = '34rem';
    }
    const container = editor.getContainer();
    if (container && container.offsetHeight < 560) {
        container.style.height = '640px';
    }
};
