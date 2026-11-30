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

namespace theme_roshnilite\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use theme_roshnilite\output\frontpage\catalogue;
use theme_roshnilite\output\frontpage\community;
use theme_roshnilite\output\frontpage\footer;
use theme_roshnilite\output\frontpage\hero;
use theme_roshnilite\output\frontpage\highlights;

/**
 * Data for the Roshni Lite site home: puts together the sections exported by
 * the classes in \theme_roshnilite\output\frontpage.
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class frontpage implements renderable, templatable {
    /** @var \theme_config The theme whose settings are shown. */
    protected \theme_config $theme;

    /**
     * Constructor.
     *
     * @param \theme_config $theme The theme whose settings are shown.
     */
    public function __construct(\theme_config $theme) {
        $this->theme = $theme;
    }

    /**
     * Export the data for the frontpage template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $hero = new hero($this->theme);
        $highlights = new highlights($this->theme);
        $community = new community($this->theme);
        $footer = new footer($this->theme);

        $catalogue = (new catalogue($this->theme))->export_catalogue();
        // Moodle's own site home content: its full course list (and course search) would
        // repeat the catalogue and the hero search, so they give way; anything else stays.
        $coreitems = $this->core_frontpage_items();
        $othercore = array_diff($coreitems, [FRONTPAGEALLCOURSELIST, FRONTPAGECOURSESEARCH]);
        $showmaincontent = !empty($this->theme->settings->moodlemaincontentinfrontpage)
            && ($catalogue === null || $othercore);
        $events = $highlights->export_events();
        $preview = $hero->pick_preview($catalogue);

        return [
            'hero' => $hero->export_hero($output),
            'search' => ['action' => (new url('/course/search.php'))->out(false)],
            'featured' => $catalogue['subjects'][0]['courses'][0] ?? null,
            'announcement' => $hero->pick_announcement($catalogue),
            'preview' => $preview ? [
                'courses' => $preview,
                'url' => (new url('/course/index.php'))->out(false),
                'event' => $events['items'][0] ?? null,
            ] : null,
            'teachers' => $hero->export_teachers($catalogue),
            'stats' => $hero->export_stats(),
            'cta' => $hero->export_cta(),
            'slider' => $hero->export_slider(),
            'about' => $highlights->export_about(),
            'catalogue' => $catalogue,
            'faculty' => $community->export_faculty(),
            'steps' => $highlights->export_steps(),
            'events' => $events,
            'testimonials' => $community->export_testimonials(),
            'faq' => $community->export_faq(),
            'contact' => $footer->export_contact(),
            'social' => $footer->export_social(),
            'footer' => $footer->export_footer(),
            'showmaincontent' => $showmaincontent,
            'hidecorecourselist' => $catalogue !== null && in_array(FRONTPAGEALLCOURSELIST, $coreitems, true),
        ];
    }

    /**
     * The items Moodle's own site home content shows to this user (Site home settings).
     *
     * @return string[]
     */
    protected function core_frontpage_items(): array {
        global $CFG;
        $items = isloggedin() && !isguestuser() ? ($CFG->frontpageloggedin ?? '') : ($CFG->frontpage ?? '');
        return array_values(array_diff(explode(',', (string) $items), ['', 'none']));
    }
}
