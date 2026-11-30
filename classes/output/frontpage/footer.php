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
 * The site home footer: the site name and summary, quick links, contact
 * details and social links.
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class footer extends section {
    /** @var int Number of social links in the footer band. */
    private const SOCIAL_LINKS = 4;

    /**
     * The footer: the site's name and summary, quick links, and the contact
     * details and social links that are set.
     *
     * Without a site summary, the footer uses the theme's own tagline (the one
     * the default hero shows), so the brand block never stands empty.
     *
     * @return array
     */
    public function export_footer(): array {
        global $CFG, $SITE;
        require_once($CFG->libdir . '/authlib.php');
        $summary = format_text($SITE->summary ?? '', $SITE->summaryformat ?? FORMAT_HTML, ['context' => $this->context]);
        $summary = self::plain_text($summary, 160) ?: get_string('footersummarydefault', 'theme_roshnilite');
        $links = [
            ['url' => (new url('/course/index.php'))->out(false), 'text' => get_string('courses')],
            [
                'url' => (new url('/calendar/view.php', ['view' => 'upcoming']))->out(false),
                'text' => get_string('calendar', 'calendar'),
            ],
        ];
        if (isloggedin() && !isguestuser()) {
            $links[] = ['url' => (new url('/my/'))->out(false), 'text' => get_string('myhome')];
        } else {
            $links[] = ['url' => get_login_url(), 'text' => get_string('login')];
            if (signup_is_enabled()) {
                $links[] = [
                    'url' => (new url('/login/signup.php'))->out(false),
                    'text' => get_string('footersignup', 'theme_roshnilite'),
                ];
            }
        }
        $sitename = format_string($SITE->fullname, true, ['context' => $this->context, 'escape' => false]);
        return [
            'sitename' => $sitename,
            // The first letter of the site name, for the footer's brand mark.
            'initial' => \core_text::strtoupper(\core_text::substr(trim($sitename), 0, 1)),
            'summary' => $summary,
            'coursesurl' => (new url('/course/index.php'))->out(false),
            'links' => $links,
            'copyright' => get_string('footercopyright', 'theme_roshnilite', [
                'year' => userdate(time(), '%Y'),
                'site' => $sitename,
            ]),
        ];
    }

    /**
     * The contact details in the footer: only those the admin has filled in.
     *
     * @return array|null Null when none are set.
     */
    public function export_contact(): ?array {
        $items = [];
        $fields = [
            'address' => '<i class="fa fa-location-dot" aria-hidden="true"></i>',
            'email' => '<i class="fa fa-envelope" aria-hidden="true"></i>',
            'phone' => '<i class="fa fa-phone" aria-hidden="true"></i>',
        ];
        foreach ($fields as $field => $defaulticon) {
            $value = $this->setting($field);
            if (trim(strip_tags($value)) === '') {
                continue;
            }
            $icon = $this->setting($field . 'fontawesomeicon') ?: $defaulticon;
            $items[] = [
                'icon' => $this->format_html($icon),
                'text' => $this->format_html($value),
            ];
        }
        return $items ? ['items' => $items] : null;
    }

    /**
     * The social links in the footer: only those with a real address.
     *
     * @return array|null Null when none are set.
     */
    public function export_social(): ?array {
        $defaulticons = [
            1 => '<i class="fa fa-facebook" aria-hidden="true"></i>',
            2 => '<i class="fa fa-twitter" aria-hidden="true"></i>',
            3 => '<i class="fa fa-linkedin" aria-hidden="true"></i>',
            4 => '<i class="fa fa-youtube" aria-hidden="true"></i>',
        ];
        $links = [];
        for ($i = 1; $i <= self::SOCIAL_LINKS; $i++) {
            $url = $this->link_setting('socialicon' . $i);
            if ($url === null) {
                continue;
            }
            $links[] = [
                'url' => $url,
                'icon' => $this->format_html($this->setting('socialfontawesomeicon' . $i) ?: $defaulticons[$i]),
                'label' => get_string('socialiconlabel', 'theme_roshnilite', $i),
            ];
        }
        return [
            'heading' => $this->setting_html('socialheading', 'socialheadingdefault'),
            'links' => $links,
        ];
    }
}
