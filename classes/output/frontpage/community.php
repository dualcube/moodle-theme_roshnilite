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
 * The people of the site: the faculty, what learners say, and the questions
 * and answers.
 *
 * @package    theme_roshnilite
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class community extends section {
    /** @var int Testimonials that can be set. */
    public const TESTIMONIALS = 3;

    /** @var int Questions that can be set. */
    public const QUESTIONS = 4;

    /**
     * The faculty section.
     *
     * @return array|null
     */
    public function export_faculty(): ?array {
        $count = (int) $this->setting('facultycount');
        if ($count < 1) {
            return null;
        }
        $hasfirst = $this->file_url('facultyimage1') || $this->setting('facultyname1') !== ''
            || $this->setting('facultysubtext1') !== '';
        if (!$hasfirst) {
            return null;
        }

        $networks = [
            'facultyfburl' => ['icon' => 'fa-brands fa-facebook-f', 'label' => 'socialfacebook', 'class' => 'icoFacebook'],
            'facultytwitterurl' => ['icon' => 'fa-brands fa-x-twitter', 'label' => 'socialtwitter', 'class' => 'icoTwitter'],
            'facultygoogleurl' => ['icon' => 'fa-brands fa-google', 'label' => 'socialgoogle', 'class' => 'icoGoogle'],
            'facultylnkdnurl' => ['icon' => 'fa-brands fa-linkedin-in', 'label' => 'sociallinkedin', 'class' => 'icoLinkedin'],
        ];

        $members = [];
        for ($i = 1; $i <= $count; $i++) {
            $links = [];
            foreach ($networks as $setting => $network) {
                $url = $this->link_setting($setting . $i);
                if ($url === null) {
                    continue;
                }
                $links[] = [
                    'url' => $url,
                    'icon' => $network['icon'],
                    'class' => $network['class'],
                    'label' => get_string($network['label'], 'theme_roshnilite'),
                ];
            }
            $name = format_string($this->setting('facultyname' . $i), true, ['context' => $this->context, 'escape' => false]);
            $members[] = [
                'active' => $i === 1,
                'name' => $name,
                'initials' => $this->initials($name),
                'text' => $this->format_html($this->setting('facultysubtext' . $i)),
                'image' => $this->file_url('facultyimage' . $i),
                'links' => $links,
                'haslinks' => !empty($links),
            ];
        }

        return [
            'heading' => get_string('facultyheading', 'theme_roshnilite'),
            'members' => $members,
        ];
    }

    /**
     * Testimonials the admin has entered; null when there are none.
     *
     * @return array|null
     */
    public function export_testimonials(): ?array {
        $items = [];
        for ($i = 1; $i <= self::TESTIMONIALS; $i++) {
            $quote = trim($this->setting('testimonialquote' . $i));
            if ($quote === '') {
                continue;
            }
            $name = format_string($this->setting('testimonialname' . $i), true, ['context' => $this->context, 'escape' => false]);
            $items[] = [
                'quote' => format_string($quote, true, ['context' => $this->context, 'escape' => false]),
                'name' => $name,
                'initials' => $this->initials($name),
                'role' => format_string(
                    $this->setting('testimonialrole' . $i),
                    true,
                    ['context' => $this->context, 'escape' => false]
                ),
            ];
        }
        return $items ? ['items' => $items] : null;
    }

    /**
     * Questions and answers; null when switched off or all empty.
     *
     * @return array|null
     */
    public function export_faq(): ?array {
        if (!$this->section_enabled('showfaq')) {
            return null;
        }
        $items = [];
        for ($i = 1; $i <= self::QUESTIONS; $i++) {
            // An unset setting takes its default; one an admin cleared stays empty and is skipped.
            $question = $this->theme->settings->{'faqquestion' . $i}
                ?? get_string('faqquestion' . $i . 'default', 'theme_roshnilite');
            $answer = $this->theme->settings->{'faqanswer' . $i}
                ?? get_string('faqanswer' . $i . 'default', 'theme_roshnilite');
            if (trim((string) $question) === '') {
                continue;
            }
            $items[] = [
                'question' => format_string($question, true, ['context' => $this->context, 'escape' => false]),
                'answer' => $this->format_html((string) $answer),
            ];
        }
        return $items ? ['items' => $items] : null;
    }
}
