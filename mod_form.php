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
 * Activity configuration and completion rules.
 *
 * @package   mod_superflipbook
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/moodleform_mod.php');
require_once($CFG->libdir . '/completionlib.php');

/**
 * Module form.
 */
class mod_superflipbook_mod_form extends moodleform_mod {

    /**
     * Display the MCP notice before the activity form to avoid nested forms.
     *
     * @return void
     */
    public function display(): void {
        global $OUTPUT, $PAGE;

        echo \mod_superflipbook\mcp_banner::render($OUTPUT, $PAGE->url);
        parent::display();
    }
    /**
     * Build the form.
     */
    public function definition() {
        global $PAGE;

        \mod_superflipbook\mcp_banner::dismiss_if_requested($PAGE->url);
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $this->standard_intro_elements();

        $mform->addElement('filemanager', 'pdf', get_string('pdfcontent', 'mod_superflipbook'), null,
            [
                'accepted_types' => ['.pdf'],
                'subdirs' => false,
            ]);
        $mform->addRule('pdf', null, 'required');

        $mform->addElement('header', 'readingrules', get_string('readingrules', 'mod_superflipbook'));

        $mform->addElement('text', 'minpercentage', get_string('minpercentage', 'mod_superflipbook'));
        $mform->setType('minpercentage', PARAM_INT);
        $mform->setDefault('minpercentage', 100);

        $mform->addElement('text', 'minseconds', get_string('minseconds', 'mod_superflipbook'));
        $mform->setType('minseconds', PARAM_INT);
        $mform->setDefault('minseconds', 0);

        $mform->addElement('advcheckbox', 'requirelastpage', get_string('requirelastpage', 'mod_superflipbook'));

        $mform->addElement('text', 'requiredpages', get_string('requiredpages', 'mod_superflipbook'), ['size' => 40]);
        $mform->setType('requiredpages', PARAM_TEXT);
        $mform->addHelpButton('requiredpages', 'requiredpages', 'mod_superflipbook');

        $mform->addElement('advcheckbox', 'requireack', get_string('requireack', 'mod_superflipbook'));

        $mform->addElement('textarea', 'ackstatement', get_string('ackstatement', 'mod_superflipbook'),
            ['rows' => 3, 'cols' => 60]);
        $mform->setType('ackstatement', PARAM_TEXT);
        $mform->hideIf('ackstatement', 'requireack', 'notchecked');

        $mform->addElement('header', 'privacysection', get_string('privacysection', 'mod_superflipbook'));

        foreach (['allowdownload', 'allowprint', 'watermark', 'recordip'] as $field) {
            $mform->addElement('advcheckbox', $field, get_string($field, 'mod_superflipbook'));
        }
        $mform->setDefault('watermark', 1);

        $mform->addElement('text', 'grade', get_string('grade', 'mod_superflipbook'), ['size' => 8]);
        $mform->setType('grade', PARAM_INT);
        $mform->setDefault('grade', 100);

        $this->standard_coursemodule_elements();

        $this->add_action_buttons();
    }

    /**
     * Register a custom completion condition for Moodle completion UI.
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $field = 'completionreading' . $this->completion_field_suffix();
        $mform->addElement('advcheckbox', $field, get_string('completionreading', 'mod_superflipbook'));
        $mform->setDefault($field, 1);
        return [$field];
    }

    /**
     * Whether the reading condition is enabled for this activity.
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionreading' . $this->completion_field_suffix()]);
    }

    /**
     * Completion form fields are unsuffixed in Moodle 3.11 and 4.0.
     * @return string
     */
    private function completion_field_suffix(): string {
        return method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
    }

    /**
     * Clear inactive reading rules when automatic completion is turned off.
     * @param stdClass $data Submitted form data.
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (!empty($data->completionunlocked)) {
            $suffix = $this->completion_field_suffix();
            $field = 'completionreading' . $suffix;
            $completion = 'completion' . $suffix;
            if (empty($data->$field) || (int)($data->$completion ?? 0) !== COMPLETION_TRACKING_AUTOMATIC) {
                $data->$field = 0;
            }
        }
    }

    /**
     * Descriptions of active rules.
     */
    public function get_completion_rule_descriptions() {
        return ['completionreading' => get_string('completionreading', 'mod_superflipbook')];
    }

    /**
     * File draft preprocessing.
     */
    public function data_preprocessing(&$defaultvalues) {
        if (!empty($this->current->instance)) {
            $draft = file_get_submitted_draft_itemid('pdf');
            file_prepare_draft_area($draft, $this->context->id, 'mod_superflipbook', 'content', 0,
                ['accepted_types' => ['.pdf']]);
            $defaultvalues['pdf'] = $draft;
        }
    }

    /**
     * Validate custom controls.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // No file count option is configured in filemanager due to a Moodle regression.
        $draftid = isset($data['pdf']) ? (int)$data['pdf'] : 0;
        $draftinfo = $draftid ? file_get_draft_area_info($draftid) : ['filecount' => 0];
        $count = (int)$draftinfo['filecount'];
        if ($count < 1 || $count > 30) {
            $errors['pdf'] = get_string('pdfcountinvalid', 'mod_superflipbook');
        }
        if ((int)$data['minpercentage'] < 0 || (int)$data['minpercentage'] > 100) {
            $errors['minpercentage'] = get_string('percentageerror', 'mod_superflipbook');
        }
        if ((int)$data['minseconds'] < 0) {
            $errors['minseconds'] = get_string('positiveerror', 'mod_superflipbook');
        }
        if ((int)$data['grade'] < 0 || (int)$data['grade'] > 100) {
            $errors['grade'] = get_string('percentageerror', 'mod_superflipbook');
        }
        if (!empty($data['requiredpages']) && !preg_match('/^\d+(\s*,\s*\d+)*$/', $data['requiredpages'])) {
            $errors['requiredpages'] = get_string('requiredpageserror', 'mod_superflipbook');
        }
        if (!empty($data['requireack']) && trim($data['ackstatement']) === '') {
            $errors['ackstatement'] = get_string('required');
        }
        return $errors;
    }
}
