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

use core\url;

/**
 * What the site offers: the "about the site" items, "How it works" and the
 * upcoming site events.
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class highlights extends section {
    /** @var int Number of "about the site" items. */
    public const ABOUT_ITEMS = 4;

    /** @var int Steps in "How it works". */
    public const STEPS = 3;

    /** @var int Site events listed under "Upcoming events". */
    private const EVENTS = 3;

    /**
     * The "about the site" feature items.
     *
     * @return array
     */
    public function export_about(): array {
        global $USER;

        $defaulturls = [
            1 => new url('/mod/forum/user.php', ['id' => $USER->id]),
            2 => new url('/course/index.php'),
            3 => new url('/blog/index.php', ['userid' => $USER->id]),
            4 => new url('/message/index.php'),
        ];
        $defaulttexts = [
            1 => 'aboutsitetext1default',
            2 => 'aboutsitetext2default',
            3 => 'aboutsitetext3default',
            4 => 'fraboutsitetextdescdefault',
        ];

        $icons = [1 => 'fa-pen-nib', 2 => 'fa-graduation-cap', 3 => 'fa-newspaper', 4 => 'fa-comments'];
        $items = [];
        for ($i = 1; $i <= self::ABOUT_ITEMS; $i++) {
            $name = $this->setting('aboutsitename' . $i) ?: get_string('aboutsitename' . $i . 'default', 'theme_roshnilite');
            $text = $this->setting('aboutsitetext' . $i) ?: get_string($defaulttexts[$i], 'theme_roshnilite');
            $url = $this->setting('aboutsiteurl' . $i) ?: $defaulturls[$i]->out(false);
            $items[] = [
                'name' => format_string($name, true, ['context' => $this->context, 'escape' => false]),
                'text' => $this->format_html($text),
                'url' => $url,
                // An uploaded image wins; otherwise a Font Awesome icon.
                'image' => $this->file_url('aboutsiteimage' . $i),
                'icon' => $icons[$i],
            ];
        }

        return [
            'heading' => $this->setting_html('aboutsiteheading', 'aboutsiteheadingdefault'),
            'subheading' => $this->setting_html('aboutsitesubheading', 'aboutsitesubheadingdefault'),
            'items' => $items,
        ];
    }

    /**
     * "How it works": the numbered steps.
     *
     * @return array|null
     */
    public function export_steps(): ?array {
        if (!$this->section_enabled('showhowitworks')) {
            return null;
        }
        $icons = [1 => 'fa-magnifying-glass', 2 => 'fa-laptop', 3 => 'fa-chart-line'];
        $visuals = [1 => 'find', 2 => 'learn', 3 => 'track'];
        $steps = [];
        for ($i = 1; $i <= self::STEPS; $i++) {
            $title = $this->setting('steptitle' . $i) ?: get_string('steptitle' . $i . 'default', 'theme_roshnilite');
            $text = $this->setting('steptext' . $i) ?: get_string('steptext' . $i . 'default', 'theme_roshnilite');
            $steps[] = [
                'number' => $i,
                'icon' => $icons[$i],
                'visual' => [$visuals[$i] => true],
                'title' => format_string($title, true, ['context' => $this->context, 'escape' => false]),
                'text' => format_string($text, true, ['context' => $this->context, 'escape' => false]),
            ];
        }
        return ['items' => $steps];
    }

    /**
     * The next site events from the calendar; null when there are none.
     *
     * @return array|null
     */
    public function export_events(): ?array {
        global $DB;
        if (!$this->section_enabled('showevents')) {
            return null;
        }
        $events = $DB->get_records_select(
            'event',
            "eventtype = :type AND visible = 1 AND timestart >= :now",
            ['type' => 'site', 'now' => time()],
            'timestart ASC',
            'id, name, timestart, timeduration, location',
            0,
            self::EVENTS
        );
        if (!$events) {
            return null;
        }
        $items = [];
        foreach ($events as $event) {
            $items[] = [
                'name' => format_string($event->name, true, ['context' => $this->context, 'escape' => false]),
                'day' => userdate($event->timestart, '%d'),
                'month' => userdate($event->timestart, '%b'),
                'when' => userdate($event->timestart, get_string('strftimedaytime', 'langconfig')),
                'location' => format_string((string) $event->location, true, ['context' => $this->context, 'escape' => false]),
                'url' => (new url('/calendar/view.php', ['view' => 'day', 'time' => $event->timestart]))->out(false)
                    . '#event_' . $event->id,
            ];
        }
        return [
            'items' => $items,
            'calendarurl' => (new url('/calendar/view.php', ['view' => 'upcoming']))->out(false),
        ];
    }
}
