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

namespace theme_roshnilite\output\dashboard;

use core\url;

/**
 * The course to jump back into on the Dashboard header: its cover, summary,
 * category and the learner's progress.
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class featured_course {
    /** @var \stdClass The user the dashboard belongs to. */
    protected \stdClass $user;

    /**
     * Constructor.
     *
     * @param \stdClass $user The user the dashboard belongs to.
     */
    public function __construct(\stdClass $user) {
        $this->user = $user;
    }

    /**
     * The course to jump back into: the most recently accessed one, or else the first enrolment.
     *
     * @param array $courses The user's enrolled courses, keyed by id.
     * @param array $progress Completion percentage (or null) per course id.
     * @return array|null
     */
    public function export(array $courses, array $progress): ?array {
        if (!$courses) {
            return null;
        }
        $course = reset($courses);
        foreach (course_get_recent_courses($this->user->id, 1) as $recent) {
            $course = $courses[$recent->id] ?? $course;
        }

        $context = \context_course::instance($course->id);
        $category = \core_course_category::get($course->category, IGNORE_MISSING);
        $percentage = $progress[$course->id] ?? null;
        $name = format_string($course->fullname, true, ['context' => $context, 'escape' => false]);
        return \theme_roshnilite\output\course_cover::export($course, $name) + [
            'name' => $name,
            'summary' => $this->summary($course, $context),
            'category' => $category ? $category->get_formatted_name(['escape' => false]) : '',
            'url' => (new url('/course/view.php', ['id' => $course->id]))->out(false),
            'hasprogress' => $percentage !== null,
            'progress' => $percentage === null ? 0 : (int) floor($percentage),
        ];
    }

    /**
     * A short plain-text course summary.
     *
     * @param \stdClass $course
     * @param \context_course $context
     * @return string
     */
    protected function summary(\stdClass $course, \context_course $context): string {
        $summary = file_rewrite_pluginfile_urls($course->summary ?? '', 'pluginfile.php', $context->id, 'course', 'summary', null);
        $summary = format_text($summary, $course->summaryformat ?? FORMAT_HTML, ['context' => $context]);
        return \theme_roshnilite\output\frontpage\section::plain_text($summary, 140);
    }
}
