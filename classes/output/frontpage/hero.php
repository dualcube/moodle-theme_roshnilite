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

use core\output\renderer_base;
use core\url;

/**
 * The hero and what is built around it: the slides, the headline numbers, the
 * course preview, the "New" announcement, the teachers, and the closing call to
 * action.
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hero extends section {
    /** @var int Courses listed in the hero's course preview. */
    private const PREVIEW_COURSES = 4;

    /** @var int Teachers shown as avatars in the hero. */
    private const TEACHER_AVATARS = 4;

    /**
     * @var int[] The smallest number worth showing for each headline stat. Small
     * numbers make a new site look empty, so a stat below its minimum is left out.
     */
    public const STAT_MINIMUMS = ['courses' => 6, 'categories' => 3, 'learners' => 50];

    /**
     * The hero shown when no slides are configured: the site name and summary.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_hero(renderer_base $output): array {
        global $SITE;
        $summary = format_text($SITE->summary ?? '', $SITE->summaryformat ?? FORMAT_HTML, ['context' => $this->context]);
        return [
            'title' => format_string($SITE->fullname, true, ['context' => $this->context, 'escape' => false]),
            'summary' => self::plain_text($summary, 220),
            'coursesurl' => (new url('/course/index.php'))->out(false),
            // Without an uploaded slide image the hero shows real courses instead of a stock photo.
            'image' => null,
            'defaultimage' => $output->image_url('sl-1', 'theme_roshnilite')->out(false),
        ];
    }

    /**
     * The hero slider.
     *
     * @return array|null
     */
    public function export_slider(): ?array {
        $count = (int) $this->setting('slidercount');
        if ($count < 1) {
            return null;
        }
        $hasfirst = $this->file_url('slideimage1') || $this->setting('slidertext1') !== ''
            || $this->setting('sliderbuttontext1') !== '' || $this->setting('sliderurl1') !== '';
        if (!$hasfirst) {
            return null;
        }

        $slides = [];
        for ($i = 1; $i <= $count; $i++) {
            $buttontext = $this->setting('sliderbuttontext' . $i);
            $slides[] = [
                'index' => $i - 1,
                'number' => $i,
                'active' => $i === 1,
                'image' => $this->file_url('slideimage' . $i),
                'text' => $this->format_html($this->setting('slidertext' . $i)),
                'buttontext' => $buttontext === '' ? null
                    : format_string($buttontext, true, ['context' => $this->context, 'escape' => false]),
                'url' => $this->setting('sliderurl' . $i),
            ];
        }
        return ['slides' => $slides, 'multiple' => count($slides) > 1];
    }

    /**
     * Headline numbers for the hero: courses, categories and learners, each
     * only once it is big enough to be worth showing.
     *
     * @return array
     */
    public function export_stats(): array {
        global $DB, $CFG;
        $courses = $DB->count_records_select('course', 'id <> :siteid AND visible = 1', ['siteid' => SITEID]);
        $categories = $DB->count_records('course_categories', ['visible' => 1]);
        $learners = $DB->count_records_select(
            'user',
            'deleted = 0 AND suspended = 0 AND confirmed = 1 AND id <> :guestid',
            ['guestid' => $CFG->siteguest]
        );
        $stats = [
            'courses' => ['value' => $courses, 'label' => get_string('courses')],
            'categories' => ['value' => $categories, 'label' => get_string('categories')],
            'learners' => ['value' => $learners, 'label' => get_string('statlearners', 'theme_roshnilite')],
        ];
        $stats = array_filter($stats, function (array $stat, string $key): bool {
            return $stat['value'] >= self::STAT_MINIMUMS[$key];
        }, ARRAY_FILTER_USE_BOTH);
        // One number on its own reads as a boast; show the strip only with two or more.
        return count($stats) >= 2 ? array_values($stats) : [];
    }

    /**
     * The closing call to action: browse courses, and sign up when self-registration is on.
     *
     * @return array
     */
    public function export_cta(): array {
        global $CFG;
        require_once($CFG->libdir . '/authlib.php');
        $signup = (!isloggedin() || isguestuser()) && signup_is_enabled();
        return [
            'coursesurl' => (new url('/course/index.php'))->out(false),
            'signupurl' => $signup ? (new url('/login/signup.php'))->out(false) : null,
        ];
    }

    /**
     * The courses listed in the hero's course preview: the first course of each
     * subject, so the preview shows the range on offer, topped up from the first
     * subject. Each row carries its subject's name and colour.
     *
     * @param array|null $catalogue
     * @return array
     */
    public function pick_preview(?array $catalogue): array {
        $rows = [];
        $add = function (array $course, array $subject) use (&$rows): void {
            $rows[] = $course + ['subject' => $subject['name'], 'subjecttone' => $subject['tone']];
        };
        foreach ($catalogue['subjects'] ?? [] as $subject) {
            $add($subject['courses'][0], $subject);
        }
        if (!empty($catalogue['subjects'])) {
            foreach (array_slice($catalogue['subjects'][0]['courses'], 1) as $course) {
                $add($course, $catalogue['subjects'][0]);
            }
        }
        $rows = array_slice($rows, 0, self::PREVIEW_COURSES);
        foreach (array_keys($rows) as $index) {
            $rows[$index]['highlight'] = $index === 1;
        }
        return $rows;
    }

    /**
     * The newest course still badged as new, announced above the hero headline.
     *
     * @param array|null $catalogue
     * @return array|null
     */
    public function pick_announcement(?array $catalogue): ?array {
        $newest = null;
        foreach ($catalogue['subjects'] ?? [] as $subject) {
            foreach ($subject['courses'] as $course) {
                if ($course['isnew'] && ($newest === null || $course['created'] > $newest['created'])) {
                    $newest = $course;
                }
            }
        }
        return $newest ? ['name' => $newest['name'], 'url' => $newest['url']] : null;
    }

    /**
     * The people teaching the catalogue's courses, shown as avatars in the hero;
     * null with fewer than two, since one name is not a faculty.
     *
     * @param array|null $catalogue
     * @return array|null
     */
    public function export_teachers(?array $catalogue): ?array {
        $teachers = [];
        foreach ($catalogue['subjects'] ?? [] as $subject) {
            foreach ($subject['courses'] as $course) {
                if ($course['teacher']) {
                    $teachers[$course['teacher']['name']] = $course['teacher'];
                }
            }
        }
        if (count($teachers) < 2) {
            return null;
        }
        return [
            'avatars' => array_slice(array_values($teachers), 0, self::TEACHER_AVATARS),
            'label' => get_string('teacherscount', 'theme_roshnilite', count($teachers)),
        ];
    }
}
