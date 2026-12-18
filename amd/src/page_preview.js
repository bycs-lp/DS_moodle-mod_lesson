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
 * Full screen preview of a lesson page with device switch (desktop, tablet, phone).
 *
 * @module     mod_lesson/page_preview
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Modal from 'core/modal';
import Templates from 'core/templates';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString} from 'core/str';

/** @var {Object} Viewport sizes of the devices in CSS pixels. */
const DEVICES = {
    desktop: {width: 1280, height: 800},
    tablet: {width: 820, height: 1180},
    phone: {width: 390, height: 844},
};

/**
 * Initialise the preview button.
 *
 * @param {String} previewurl URL of the page preview.
 * @param {Boolean} autoopen Whether to open the preview immediately.
 */
export const init = (previewurl, autoopen) => {
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-action="mod_lesson/openpreview"]')) {
            e.preventDefault();
            openPreview(previewurl);
        }
    });
    if (autoopen) {
        openPreview(previewurl);
    }
};

/**
 * Opens the preview dialog.
 *
 * @param {String} previewurl URL of the page preview.
 */
const openPreview = async(previewurl) => {
    const pending = new Pending('mod_lesson/page_preview:open');
    try {
        // Cache buster: always show the last saved state.
        const url = new URL(previewurl);
        url.searchParams.set('t', Date.now());
        const modal = await Modal.create({
            title: await getString('pagepreview', 'mod_lesson'),
            body: Templates.render('mod_lesson/page_preview_modal', {previewurl: url.toString()}),
            large: true,
            removeOnClose: true,
        });
        modal.getModal()[0].classList.add('modal-fullscreen');
        modal.show();
        await modal.getBodyPromise();
        setupDevices(modal.getBody()[0]);
    } catch (error) {
        Notification.exception(error);
    } finally {
        pending.resolve();
    }
};

/**
 * Sets up the device switch and scales the device to the available space.
 *
 * @param {HTMLElement} body Modal body.
 */
const setupDevices = (body) => {
    const root = body.querySelector('[data-region="mod_lesson/devicepreview"]');
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = 'true';
    const stage = root.querySelector('[data-region="stage"]');
    const device = root.querySelector('[data-region="device"]');
    const iframe = device.querySelector('iframe');

    const layout = () => {
        const size = DEVICES[root.dataset.device];
        const scale = Math.min(1, (stage.clientWidth - 32) / size.width, (stage.clientHeight - 32) / size.height);
        iframe.style.width = `${size.width}px`;
        iframe.style.height = `${size.height}px`;
        iframe.style.transform = `scale(${scale})`;
        device.style.width = `${size.width * scale}px`;
        device.style.height = `${size.height * scale}px`;
    };

    root.addEventListener('click', (e) => {
        const button = e.target.closest('button[data-device]');
        if (!button) {
            return;
        }
        root.dataset.device = button.dataset.device;
        root.querySelectorAll('button[data-device]').forEach((b) => {
            b.classList.toggle('active', b === button);
            b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
        });
        layout();
    });
    new ResizeObserver(layout).observe(stage);
    layout();
};
