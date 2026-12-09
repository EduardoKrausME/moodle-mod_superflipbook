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
 * Compatibility tests for legacy and current Moodle APIs.
 * @package   mod_superflipbook
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_superflipbook;

use advanced_testcase;
use mod_superflipbook_mod_form;
use ReflectionClass;

/**
 * The activity and completion form support both old and new Moodle APIs.
 * @covers ::superflipbook_supports
 * @covers \mod_superflipbook_mod_form
 */
final class compatibility_test extends advanced_testcase {
    /**
     * Unknown features must return null even when chooser-purpose constants do not exist.
     */
    public function test_activity_features(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/superflipbook/lib.php');
        $this->assertNull(superflipbook_supports('superflipbook_unknown_feature'));
        $this->assertTrue(superflipbook_supports(FEATURE_COMPLETION_HAS_RULES));
        if (defined('FEATURE_MOD_PURPOSE')) {
            $this->assertSame(MOD_PURPOSE_CONTENT, superflipbook_supports(FEATURE_MOD_PURPOSE));
        }
    }

    /**
     * Verify the rule key and postprocessing independently of a submitted PDF.
     */
    public function test_reading_completion_rule(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/mod/superflipbook/mod_form.php');
        $form = (new ReflectionClass(mod_superflipbook_mod_form::class))->newInstanceWithoutConstructor();
        $this->assertTrue($form->completion_rule_enabled(['completionreading' => 1]));
        $this->assertFalse($form->completion_rule_enabled(['completionreading' => 0]));

        $data = (object)[
            'completionunlocked' => 1,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionreading' => 1,
        ];
        $form->data_postprocessing($data);
        $this->assertSame(1, $data->completionreading);

        $data->completion = COMPLETION_TRACKING_NONE;
        $form->data_postprocessing($data);
        $this->assertSame(0, $data->completionreading);
    }
}
