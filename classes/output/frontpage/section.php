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

namespace theme_roshnilite\output\frontpage;

/**
 * Shared helpers for the site home sections: reading theme settings and
 * formatting what admins entered.
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class section {
    /** @var \theme_config The theme whose settings are shown. */
    protected \theme_config $theme;

    /** @var \context_system The system context, used to format admin-entered text. */
    protected \context_system $context;

    /**
     * Constructor.
     *
     * @param \theme_config $theme The theme whose settings are shown.
     */
    public function __construct(\theme_config $theme) {
        $this->theme = $theme;
        $this->context = \context_system::instance();
    }

    /**
     * Read a raw theme setting.
     *
     * @param string $name
     * @return string
     */
    protected function setting(string $name): string {
        return (string) ($this->theme->settings->{$name} ?? '');
    }

    /**
     * A web address from a setting, or null when it is empty or a placeholder
     * such as "#" or "javascript:void(0);" that leads nowhere.
     *
     * @param string $name
     * @return string|null
     */
    protected function link_setting(string $name): ?string {
        $url = trim($this->setting($name));
        return preg_match('~^(https?:)?//~i', $url) ? $url : null;
    }

    /**
     * Admin-entered rich text from a setting, formatted, or the theme's default
     * string when the setting is empty.
     *
     * @param string $name The setting name.
     * @param string $stringid The language string used when it is empty.
     * @return string
     */
    protected function setting_html(string $name, string $stringid): string {
        return $this->format_html($this->setting($name) ?: get_string($stringid, 'theme_roshnilite'));
    }

    /**
     * Format admin-entered rich text from a setting.
     *
     * @param string $text
     * @return string
     */
    protected function format_html(string $text): string {
        return format_text($text, FORMAT_HTML, ['context' => $this->context]);
    }

    /**
     * URL of a file uploaded to a theme file setting, or null when none is uploaded.
     *
     * @param string $setting
     * @return string|null
     */
    protected function file_url(string $setting): ?string {
        $url = $this->theme->setting_file_url($setting, $setting);
        return empty($url) ? null : $url;
    }

    /**
     * Whether a site home section's on/off setting is on (on unless switched off).
     *
     * @param string $name
     * @return bool
     */
    protected function section_enabled(string $name): bool {
        return ($this->theme->settings->{$name} ?? '1') !== '0';
    }

    /**
     * Up to two initials for an avatar, e.g. "JD" for "Jane Doe".
     *
     * @param string $name
     * @return string
     */
    protected function initials(string $name): string {
        $words = preg_split('/\s+/u', trim(html_entity_decode(strip_tags($name))), -1, PREG_SPLIT_NO_EMPTY);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= \core_text::substr($word, 0, 1);
        }
        return \core_text::strtoupper($initials);
    }

    /**
     * Formatted HTML as a short single line of plain text for cards.
     *
     * Unlike html_to_text(), emphasis is not turned into capitals.
     *
     * @param string $html
     * @param int $length The maximum length.
     * @return string
     */
    public static function plain_text(string $html, int $length): string {
        // Keep words apart where blocks and line breaks end.
        $html = preg_replace('~<(br|/p|/div|/li|/h[1-6]|/td)\b[^>]*>~i', '$0 ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return shorten_text(trim(preg_replace('/\s+/u', ' ', $text)), $length);
    }
}
