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

namespace lessonappearance_world\local;

use moodle_url;

/**
 * Registry of the built-in learning worlds (theme assets, colours and speech language).
 *
 * The assets of every world live in appearance/world/assets/<key>/: top.png and bottom.png frame the page,
 * the SVG files are the poses of the mascot.
 *
 * @package    lessonappearance_world
 * @copyright  2026 ISB Bayern
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class themes {
    /** @var string[] Poses of the mascot, each one an SVG file in the theme folder. */
    public const POSES = ['intro', 'question', 'speech', 'tip', 'write', 'success', 'error', 'like'];

    /** @var array Built-in worlds. */
    protected const THEMES = [
        'horst' => [
            'accent' => '#2f875f', 'accent2' => '#79b987', 'ink' => '#244b38',
            'top' => '#eaf7ff', 'mid' => '#f8fbf4', 'bottom' => '#eef7e8', 'lang' => 'de-DE', 'frame' => true,
        ],
        'latein' => [
            'accent' => '#a35e39', 'accent2' => '#8a9257', 'ink' => '#563a2c',
            'top' => '#eaf7ff', 'mid' => '#fff9ec', 'bottom' => '#f1e7d2', 'lang' => 'de-DE', 'frame' => true,
        ],
        'englisch' => [
            'accent' => '#c93455', 'accent2' => '#315f9b', 'ink' => '#243c5b',
            'top' => '#eaf7ff', 'mid' => '#f8fbff', 'bottom' => '#eef5fb', 'lang' => 'en-GB', 'frame' => true,
        ],
        'franzoesisch' => [
            'accent' => '#526ca8', 'accent2' => '#e87586', 'ink' => '#29385d',
            'top' => '#eaf7ff', 'mid' => '#fffaf6', 'bottom' => '#f9eef2', 'lang' => 'fr-FR', 'frame' => true,
        ],
        'sketch' => [
            'accent' => '#556b78', 'accent2' => '#d68c6d', 'ink' => '#34434b',
            'top' => '#eef3f1', 'mid' => '#fffaf1', 'bottom' => '#f2e9dc', 'lang' => 'de-DE', 'frame' => false,
        ],
    ];

    /**
     * Returns the keys of all built-in worlds.
     *
     * @return string[] Theme keys.
     */
    public static function get_keys(): array {
        return array_keys(self::THEMES);
    }

    /**
     * Returns the options for a theme select.
     *
     * @return array Theme key => localised name.
     */
    public static function get_options(): array {
        $options = [];
        foreach (self::get_keys() as $key) {
            $options[$key] = get_string('theme_' . $key, 'lessonappearance_world');
        }
        return $options;
    }

    /**
     * Returns the template data of a world.
     *
     * @param string $key Theme key; unknown keys fall back to the first world.
     * @param array $config Design configuration that may override the accent colour.
     * @return array Theme data with name, colours, language, background and pose URLs.
     */
    public static function get(string $key, array $config = []): array {
        if (!isset(self::THEMES[$key])) {
            $key = array_key_first(self::THEMES);
        }
        $theme = self::THEMES[$key];
        if (!empty($config['accent']) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $config['accent'])) {
            $theme['accent'] = $config['accent'];
        }
        $theme['key'] = $key;
        $theme['name'] = get_string('theme_' . $key, 'lessonappearance_world');
        $theme['greeting'] = get_string('greeting_' . $key, 'lessonappearance_world');
        $theme['topurl'] = $theme['frame'] ? self::asset_url($key, 'top.png') : '';
        $theme['bottomurl'] = $theme['frame'] ? self::asset_url($key, 'bottom.png') : '';
        $theme['poses'] = [];
        foreach (self::POSES as $pose) {
            $theme['poses'][$pose] = self::asset_url($key, $pose . '.svg');
        }
        return $theme;
    }

    /**
     * Returns the URL of a theme asset.
     *
     * @param string $key Theme key.
     * @param string $file File name inside the theme folder.
     * @return string URL of the asset.
     */
    public static function asset_url(string $key, string $file): string {
        return (new moodle_url('/mod/lesson/appearance/world/assets/' . $key . '/' . $file))->out(false);
    }
}
