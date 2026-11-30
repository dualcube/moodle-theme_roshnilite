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
use core_course_category;
use theme_roshnilite\output\course_cover;

/**
 * The course catalogue: subjects with their course cards, and the facts each
 * card shows (teacher, learners, price, "New").
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class catalogue extends section {
    /** @var int Most courses shown for each subject in the catalogue. */
    private const MAX_COURSES = 8;

    /** @var int Most subjects offered as catalogue tabs. */
    private const MAX_SUBJECTS = 6;

    /** @var int Courses read for the catalogue, across all subjects. */
    private const CATALOGUE_LIMIT = 60;

    /** @var int A course's learner count is shown from this number up. */
    public const MIN_LEARNERS_SHOWN = 10;

    /** @var int Days for which a course is badged as new. */
    private const NEW_DAYS = 30;

    /**
     * The course catalogue: subjects with courses, each with its course cards.
     *
     * Subjects are the course categories that hold visible courses, in category
     * order; a site with courses in several subjects gets one tab per subject.
     *
     * @return array|null Null when there are no courses to show.
     */
    public function export_catalogue(): ?array {
        $courses = core_course_category::top()->get_courses([
            'recursive' => true,
            'sort' => ['sortorder' => 1],
            'limit' => self::CATALOGUE_LIMIT,
            'summary' => true,
            'coursecontacts' => true,
        ]);
        if (empty($courses)) {
            return null;
        }

        $subjects = $this->export_subjects($courses);
        if (!$subjects) {
            return null;
        }

        return [
            'heading' => $this->setting_html('masonryheading', 'masonryheadingdefault'),
            'subheading' => $this->setting_html('masonrysubheading', 'masonrysubheadingdefault'),
            'subjects' => $subjects,
            'hastabs' => count($subjects) > 1,
            'allcoursesurl' => (new url('/course/index.php'))->out(false),
        ];
    }

    /**
     * The catalogue's subjects: course categories that hold visible courses, in
     * category order, up to MAX_SUBJECTS, the first one active.
     *
     * @param \core_course_list_element[] $courses The visible courses, keyed by id.
     * @return array
     */
    protected function export_subjects(array $courses): array {
        $bysubject = [];
        foreach ($courses as $course) {
            $bysubject[$course->category][] = $course;
        }
        $learners = $this->count_learners(array_keys($courses));
        $access = $this->course_access(array_keys($courses));

        $subjects = [];
        foreach (array_keys(core_course_category::make_categories_list()) as $id) {
            if (empty($bysubject[$id]) || count($subjects) >= self::MAX_SUBJECTS) {
                continue;
            }
            $subject = $this->export_subject((int) $id, $bysubject[$id], $learners, $access);
            if ($subject) {
                $subject['active'] = !$subjects;
                $subjects[] = $subject;
            }
        }
        return $subjects;
    }

    /**
     * One subject of the catalogue: a course category with its course cards.
     *
     * @param int $id The category id.
     * @param \core_course_list_element[] $courses The category's visible courses, in order.
     * @param int[] $learners Learner count per course id.
     * @param string[] $access Price or "Free" per course id.
     * @return array|null Null when the category no longer exists.
     */
    protected function export_subject(int $id, array $courses, array $learners, array $access): ?array {
        $category = core_course_category::get($id, IGNORE_MISSING);
        if (!$category) {
            return null;
        }
        $cards = [];
        foreach (array_slice($courses, 0, self::MAX_COURSES) as $course) {
            $cards[] = $this->export_course_card($course, $learners[$course->id] ?? 0, $access[$course->id] ?? null);
        }
        $description = format_text(
            $category->description ?? '',
            $category->descriptionformat ?? FORMAT_HTML,
            ['context' => $category->get_context()]
        );
        return [
            'id' => $id,
            'active' => false,
            'name' => $category->get_formatted_name(['escape' => false]),
            'tone' => course_cover::tone($id),
            'description' => self::plain_text($description, 180),
            'coursecount' => $this->course_count($category->get_courses_count()),
            'url' => (new url('/course/index.php', ['categoryid' => $id]))->out(false),
            'courses' => $cards,
        ];
    }

    /**
     * A course card: cover, title, teacher, and the facts that are true for it.
     *
     * @param \core_course_list_element $course
     * @param int $learners Number of learners enrolled.
     * @param string|null $price How the course can be joined: a price, "Free", or null when unknown.
     * @return array
     */
    protected function export_course_card(\core_course_list_element $course, int $learners, ?string $price): array {
        $context = \context_course::instance($course->id);
        $name = format_string($course->fullname, true, ['context' => $context, 'escape' => false]);
        $summary = $course->has_summary() ? format_text(
            file_rewrite_pluginfile_urls($course->summary, 'pluginfile.php', $context->id, 'course', 'summary', null),
            $course->summaryformat,
            ['context' => $context]
        ) : '';
        $contacts = $course->get_course_contacts();
        $teacher = $contacts ? reset($contacts) : null;
        return course_cover::export($course, $name) + [
            'name' => $name,
            'summary' => self::plain_text($summary, 160),
            'teacher' => $teacher ? [
                'name' => $teacher['username'],
                'initials' => $this->initials($teacher['username']),
            ] : null,
            'learners' => $learners >= self::MIN_LEARNERS_SHOWN
                ? get_string('learnerscount', 'theme_roshnilite', $learners) : null,
            'price' => $price,
            'isnew' => $course->timecreated > time() - self::NEW_DAYS * DAYSECS,
            'created' => (int) $course->timecreated,
            'url' => (new url('/course/view.php', ['id' => $course->id]))->out(false),
        ];
    }

    /**
     * Learners (users with a student role) per course, in one query.
     *
     * @param int[] $courseids
     * @return int[] Count per course id.
     */
    protected function count_learners(array $courseids): array {
        global $DB;
        $roleids = array_keys(get_archetype_roles('student'));
        if (!$courseids || !$roleids) {
            return [];
        }
        [$coursesql, $courseparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'r');
        $sql = "SELECT ctx.instanceid, COUNT(DISTINCT ra.userid)
                  FROM {role_assignments} ra
                  JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :level
                 WHERE ctx.instanceid $coursesql AND ra.roleid $rolesql
              GROUP BY ctx.instanceid";
        return array_map('intval', $DB->get_records_sql_menu($sql, ['level' => CONTEXT_COURSE] + $courseparams + $roleparams));
    }

    /**
     * How each course can be joined, from its enrolment methods: the fee of a
     * payment enrolment, or "Free" when learners can enrol themselves without
     * a key. Courses joined any other way get no label.
     *
     * @param int[] $courseids
     * @return string[] Label per course id.
     */
    protected function course_access(array $courseids): array {
        global $DB;
        $methods = array_values(array_filter(['fee', 'self'], 'enrol_is_enabled'));
        if (!$courseids || !$methods) {
            return [];
        }
        [$coursesql, $courseparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        [$methodsql, $methodparams] = $DB->get_in_or_equal($methods, SQL_PARAMS_NAMED, 'm');
        $instances = $DB->get_records_select(
            'enrol',
            "courseid $coursesql AND enrol $methodsql AND status = :enabled",
            $courseparams + $methodparams + ['enabled' => ENROL_INSTANCE_ENABLED],
            'enrol ASC, sortorder ASC'
        );
        $access = [];
        foreach ($instances as $instance) {
            if ($instance->enrol === 'fee' && (float) $instance->cost > 0) {
                // A price wins over a free route only if there is no free route.
                $access[$instance->courseid] ??= \core_payment\helper::get_cost_as_string(
                    (float) $instance->cost,
                    (string) $instance->currency
                );
            } else if ($instance->enrol === 'self' && !empty($instance->customint6) && (string) $instance->password === '') {
                $access[$instance->courseid] = get_string('pricefree', 'theme_roshnilite');
            }
        }
        return $access;
    }

    /**
     * "1 course" / "5 courses".
     *
     * @param int $count
     * @return string
     */
    protected function course_count(int $count): string {
        return $count === 1
            ? get_string('coursecountone', 'theme_roshnilite')
            : get_string('coursecount', 'theme_roshnilite', $count);
    }
}
