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

/**
 * Tests for the Roshni Lite site home sections set in the theme settings.
 *
 * @package    theme_roshnilite
 * @category   test
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_roshnilite\output\frontpage\highlights
 * @covers     \theme_roshnilite\output\frontpage\community
 */
#[\PHPUnit\Framework\Attributes\CoversClass(frontpage\highlights::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(frontpage\community::class)]
final class frontpage_sections_test extends \advanced_testcase {
    /**
     * Export the site home data as the given user.
     *
     * @return array
     */
    protected function export(): array {
        global $PAGE;
        \theme_reset_all_caches();
        $theme = \theme_config::load('roshnilite');
        return (new frontpage($theme))->export_for_template($PAGE->get_renderer('core'));
    }

    /**
     * "How it works" and the questions use their defaults, can be switched off, and skip cleared questions.
     */
    public function test_steps_and_questions(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $data = $this->export();
        $this->assertCount(frontpage\highlights::STEPS, $data['steps']['items']);
        $this->assertSame(get_string('steptitle1default', 'theme_roshnilite'), $data['steps']['items'][0]['title']);
        $this->assertCount(frontpage\community::QUESTIONS, $data['faq']['items']);
        $this->assertSame(get_string('faqquestion1default', 'theme_roshnilite'), $data['faq']['items'][0]['question']);

        set_config('faqquestion2', '', 'theme_roshnilite');
        set_config('showhowitworks', 0, 'theme_roshnilite');
        $data = $this->export();
        $this->assertNull($data['steps']);
        $this->assertCount(frontpage\community::QUESTIONS - 1, $data['faq']['items'], 'A cleared question is not shown.');

        set_config('showfaq', 0, 'theme_roshnilite');
        $this->assertNull($this->export()['faq']);
    }

    /**
     * Upcoming events list future site events only, and the section is hidden without any.
     */
    public function test_events(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();

        $this->assertNull($this->export()['events']);

        $generator = $this->getDataGenerator();
        $generator->create_event(['name' => 'Open day', 'eventtype' => 'site', 'courseid' => SITEID,
            'timestart' => time() + DAYSECS, 'location' => 'Main hall']);
        $generator->create_event(['name' => 'Past day', 'eventtype' => 'site', 'courseid' => SITEID,
            'timestart' => time() - DAYSECS]);
        $generator->create_event(['name' => 'Course only', 'eventtype' => 'course', 'courseid' => $course->id,
            'timestart' => time() + DAYSECS]);

        $events = $this->export()['events'];
        $this->assertSame(['Open day'], array_column($events['items'], 'name'));
        $this->assertSame('Main hall', $events['items'][0]['location']);
    }

    /**
     * Testimonials appear only once an admin has entered a quote.
     */
    public function test_testimonials(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->assertNull($this->export()['testimonials'], 'No made-up quotes by default.');

        set_config('testimonialquote2', 'It changed how I study.', 'theme_roshnilite');
        set_config('testimonialname2', 'Priya Nair', 'theme_roshnilite');
        $items = $this->export()['testimonials']['items'];

        $this->assertCount(1, $items);
        $this->assertSame('It changed how I study.', $items[0]['quote']);
        $this->assertSame('PN', $items[0]['initials']);
    }

    /**
     * Configured slides and faculty members are exported, skipping empty social links.
     */
    public function test_slider_and_faculty(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('slidercount', 2, 'theme_roshnilite');
        set_config('slidertext1', '<h2>Welcome</h2>', 'theme_roshnilite');
        set_config('sliderbuttontext1', 'Start', 'theme_roshnilite');
        set_config('sliderurl1', 'https://example.com', 'theme_roshnilite');
        set_config('facultycount', 1, 'theme_roshnilite');
        set_config('facultyname1', 'Jane Doe', 'theme_roshnilite');
        set_config('facultyfburl1', 'https://facebook.com/jane', 'theme_roshnilite');
        set_config('facultytwitterurl1', 'javascript:void(0);', 'theme_roshnilite');
        set_config('socialicon1', 'https://example.com/us', 'theme_roshnilite');
        set_config('socialicon2', '#', 'theme_roshnilite');
        set_config('phone', '+1 555 0100', 'theme_roshnilite');

        $data = $this->export();

        $this->assertCount(2, $data['slider']['slides']);
        $this->assertSame('Start', $data['slider']['slides'][0]['buttontext']);
        $this->assertNull($data['slider']['slides'][1]['buttontext']);
        $this->assertSame('Jane Doe', $data['faculty']['members'][0]['name']);
        $this->assertSame('JD', $data['faculty']['members'][0]['initials']);
        $this->assertNull($data['faculty']['members'][0]['image'], 'No photo uploaded, so the initials avatar is used.');
        $this->assertTrue($data['slider']['multiple'], 'Two slides show the indicators.');
        $this->assertCount(1, $data['faculty']['members'][0]['links'], 'Placeholder links are skipped.');
        $this->assertSame(['https://example.com/us'], array_column($data['social']['links'], 'url'));
        $this->assertCount(1, $data['contact']['items'], 'Only contact details that are set are shown.');
    }
}
