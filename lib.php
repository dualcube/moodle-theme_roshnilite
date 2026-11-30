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

/**
 * Roshnilite theme.
 *
 * @package    theme_roshnilite
 * @author DualCube <admin@dualcube.com>
 * @copyright  DualCube (https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Returns the SCSS to prepend to the main SCSS: setting-driven variables and the raw pre-SCSS setting.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_roshnilite_get_pre_scss($theme) {
    $scss = '';

    // The brand colour (or, when unset, the main theme colour) drives Bootstrap's
    // primary colour, so Moodle's own buttons, links and focus rings match.
    $primary = ($theme->settings->brandcolor ?? '') ?: ($theme->settings->maincolor ?? '');
    if (preg_match('/^#[0-9a-f]{3,8}$/i', $primary)) {
        $scss .= '$primary: ' . $primary . ";\n";
    }

    // The font size setting is in pixels; Bootstrap's base size is in rem.
    $fontsize = (float) ($theme->settings->fontsize ?? 0);
    if ($fontsize >= 10 && $fontsize <= 30) {
        $scss .= '$font-size-base: ' . round($fontsize / 16, 4) . "rem !default;\n";
    }

    // Prepend pre-scss.
    if (!empty($theme->settings->scsspre)) {
        $scss .= $theme->settings->scsspre;
    }

    return $scss;
}

/**
 * theme_roshnilite_get_extra_scss function for load custom settings.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_roshnilite_get_extra_scss($theme) {
    $content = '';

    // Set the page background image.
    $imageurl = $theme->setting_file_url('backgroundimage', 'backgroundimage');
    if (!empty($imageurl)) {
        $content .= '$imageurl: "' . $imageurl . '";';
        $content .= file_get_contents(__DIR__ . '/scss/roshnilite/body-background.scss');
    }

    if (!empty($theme->settings->scss)) {
        $content .= $theme->settings->scss;
    }
    return $content;
}

/**
 * Get compiled css.
 *
 * @return string compiled css
 */
function theme_roshnilite_get_precompiled_css() {
    return file_get_contents(__DIR__ . '/style/moodle.css');
}

/**
 * theme_roshnilite_get_main_scss_content function for load custom theme css settings.
 *
 * @param string $theme
 * @return string $pre,$scss and $post
 */
function theme_roshnilite_get_main_scss_content($theme) {
    global $CFG;

    $scss = '';
    $filename = !empty($theme->settings->preset) ? $theme->settings->preset : null;
    $fs = get_file_storage();
    $context = context_system::instance();

    // The built-in presets are Boost's own, so the SCSS always matches the
    // running Moodle release (Bootstrap 4 on 4.5, Bootstrap 5 and the design
    // system tokens on 5.x). Roshni Lite's look is layered on in pre/post.
    $boostpresets = $CFG->dirroot . '/theme/boost/scss/preset/';
    if ($filename === 'plain.scss') {
        $scss .= file_get_contents($boostpresets . 'plain.scss');
    } else if (
        $filename && $filename !== 'default.scss' &&
        ($presetfile = $fs->get_file($context->id, 'theme_roshnilite', 'preset', 0, '/', $filename))
    ) {
        $scss .= $presetfile->get_content();
    } else {
        $scss .= file_get_contents($boostpresets . 'default.scss');
    }

    // Pre CSS - this is loaded AFTER any prescss from the setting but before the main scss.
    $pre = file_get_contents(__DIR__ . '/scss/roshnilite/pre.scss');
    // Post CSS - this is loaded AFTER the main scss but before the extra scss from the setting.
    $post = file_get_contents(__DIR__ . '/scss/roshnilite/post.scss');

    return $pre . "\n" . $scss . "\n" . $post;
}

/**
 * Fills the theme settings into the CSS before it is cached.
 *
 * style/styles.css is plain, valid CSS with default values. Two comment
 * markers in it are replaced here: one with the rules built from the
 * settings (colours and fonts), placed after the default tokens so it
 * overrides them, and one at the very end with the admin's custom CSS.
 *
 * @param string $css The CSS.
 * @param theme_config $theme The theme config object.
 * @return string The CSS with the settings filled in.
 */
function theme_roshnilite_process_css($css, $theme) {
    return str_replace(
        ['/* [[setting:settingsrules]] */', '/* [[setting:customcss]] */'],
        [theme_roshnilite_get_settings_css($theme), (string) ($theme->settings->customcss ?? '')],
        $css
    );
}

/**
 * The CSS built from the theme settings: the main and brand colour tokens,
 * and the font rules. Colours that are not hex values are ignored, so a bad
 * value can never break the stylesheet; the defaults in styles.css stay.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_roshnilite_get_settings_css($theme) {
    $hex = '/^#[0-9a-f]{3,8}$/i';
    $main = trim((string) ($theme->settings->maincolor ?? ''));
    // The accent follows the main colour unless a separate brand colour is set.
    $brand = trim((string) ($theme->settings->brandcolor ?? '')) ?: $main;

    $tokens = '';
    if (preg_match($hex, $main)) {
        $tokens .= '--rl-primary: ' . $main . '; ';
    }
    if (preg_match($hex, $brand)) {
        $tokens .= '--rl-accent: ' . $brand . '; ';
    }
    $css = $tokens === '' ? '' : ':root { ' . $tokens . "}\n";

    return $css . theme_roshnilite_get_font_css($theme);
}

/**
 * Builds the CSS for the font settings: @font-face rules for uploaded font
 * files, and font-family rules for the body and heading font names. Empty when
 * no font is configured, so Moodle's own font stack applies.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_roshnilite_get_font_css($theme) {
    $fallback = 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
    // The body font applies to body text; the heading font replaces the theme's
    // display face (Figtree) wherever the design uses it.
    $selectors = [
        'body' => 'body',
        'heading' => ':root',
    ];
    $custom = ($theme->settings->fontselect ?? '') === '2';
    $formats = [
        'eot' => 'embedded-opentype',
        'woff' => 'woff',
        'wofftwo' => 'woff2',
        'otf' => 'opentype',
        'ttf' => 'truetype',
        'svg' => 'svg',
    ];

    $css = '';
    foreach ($selectors as $type => $selector) {
        // Font names end up inside CSS strings; keep only safe characters.
        $name = trim(preg_replace('/[^\p{L}\p{N} _-]/u', '', $theme->settings->{'fontname' . $type} ?? ''));
        if ($name === '') {
            continue;
        }
        if ($custom) {
            $sources = [];
            foreach ($formats as $suffix => $format) {
                $setting = 'fontfile' . $suffix . $type;
                // The EOT files have always been stored in the "fontfileweot" file areas.
                $filearea = $suffix === 'eot' ? 'fontfileweot' . $type : $setting;
                $url = $theme->setting_file_url($setting, $filearea);
                if (!empty($url)) {
                    $sources[] = "url('{$url}') format('{$format}')";
                }
            }
            if ($sources) {
                $css .= '@font-face { font-family: "' . $name . '"; font-display: swap; src: ' .
                    implode(', ', $sources) . "; }\n";
            }
        }
        $property = $type === 'heading' ? '--rl-font-display' : 'font-family';
        $css .= $selector . ' { ' . $property . ': "' . $name . '", ' . $fallback . "; }\n";
    }
    return $css;
}

/**
 * Serves any files associated with the theme settings.
 *
 * Theme setting files belong to the site itself: the system context, with no
 * course or course module. A request tied to either is refused.
 *
 * @param stdClass|null $course The course the file belongs to; null for theme files.
 * @param stdClass|null $cm The course module the file belongs to; null for theme files.
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_roshnilite_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_SYSTEM || $course !== null || $cm !== null) {
        send_file_not_found();
    }

    $allowed = '/^(logo|favicon|backgroundimage|preset|slideimage[1-6]|aboutsiteimage[1-4]|facultyimage[1-8]|' .
        'fontfile(weot|otf|svg|ttf|woff|wofftwo)(heading|body))$/';
    if (!preg_match($allowed, $filearea)) {
        send_file_not_found();
    }

    $theme = theme_config::load('roshnilite');
    return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
}
