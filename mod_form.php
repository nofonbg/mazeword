<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_mazeword_mod_form extends moodleform_mod {

    public function definition(): void {
        global $CFG;

        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('activityname', 'mod_mazeword'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        $mform->addElement('header', 'mazewordsection', get_string('mazewordsettings', 'mod_mazeword'));

        $mform->addElement('text', 'solutionword', get_string('solutionword', 'mod_mazeword'), ['size' => '40']);
        $mform->setType('solutionword', PARAM_TEXT);
        $mform->addRule('solutionword', null, 'required', null, 'client');
        $mform->addHelpButton('solutionword', 'solutionword', 'mod_mazeword');

        $mform->addElement('text', 'wrongword1', get_string('wrongword1', 'mod_mazeword'), ['size' => '40']);
        $mform->setType('wrongword1', PARAM_TEXT);
        $mform->addRule('wrongword1', null, 'required', null, 'client');
        $mform->addHelpButton('wrongword1', 'wrongword1', 'mod_mazeword');

        $mform->addElement('text', 'wrongword2', get_string('wrongword2', 'mod_mazeword'), ['size' => '40']);
        $mform->setType('wrongword2', PARAM_TEXT);
        $mform->addRule('wrongword2', null, 'required', null, 'client');

        $mform->addElement('text', 'wrongword3', get_string('wrongword3', 'mod_mazeword'), ['size' => '40']);
        $mform->setType('wrongword3', PARAM_TEXT);
        $mform->addRule('wrongword3', null, 'required', null, 'client');

        // Only odd sizes: they allow a symmetric border wall around the maze.
        $mform->addElement('select', 'mazesize', get_string('mazesize', 'mod_mazeword'), [
            11 => '11x11',
            15 => '15x15',
            21 => '21x21',
            25 => '25x25',
            31 => '31x31',
        ]);
        $mform->setDefault('mazesize', 21);
        $mform->addHelpButton('mazesize', 'mazesize', 'mod_mazeword');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Add module-specific completion rules to the form.
     *
     * Part of the API defined by moodleform_mod.
     *
     * @return array Array of string IDs of added items, empty array if none
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $suffix = $this->get_suffix();

        $completioncompletedattemptsel = 'completioncompletedattempts' . $suffix;
        $mform->addElement(
            'advcheckbox',
            $completioncompletedattemptsel,
            '',
            get_string('completioncompletedattempts', 'mod_mazeword')
        );
        $mform->setType($completioncompletedattemptsel, PARAM_INT);
        // Enable this completion rule by default.
        $mform->setDefault($completioncompletedattemptsel, 1);

        return [$completioncompletedattemptsel];
    }

    /**
     * Called during validation. Indicates whether the module-specific completion
     * rule is selected.
     *
     * @param array $data Input data (not yet validated)
     * @return bool True if the rule is enabled, false if not
     */
    public function completion_rule_enabled($data) {
        $suffix = $this->get_suffix();
        return !empty($data['completioncompletedattempts' . $suffix]);
    }

    /**
     * Allows module to modify the data returned by form get_data().
     * This method is also called in the bulk activity completion form.
     *
     * @param stdClass $data the form data to be modified
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        $suffix = $this->get_suffix();

        $completioncompletedattemptsel = 'completioncompletedattempts' . $suffix;
        $completion = $data->{'completion' . $suffix} ?? 0;
        $autocompletion = !empty($completion) && $completion == COMPLETION_TRACKING_AUTOMATIC;

        if (empty($data->{$completioncompletedattemptsel}) || !$autocompletion) {
            $data->{$completioncompletedattemptsel} = 0;
        }
    }

    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        $sol = strtoupper(str_replace('ß', 'SS', trim($data['solutionword'] ?? '')));
        $data['wrongword1'] = strtoupper(str_replace('ß', 'SS', trim($data['wrongword1'] ?? '')));
        $data['wrongword2'] = strtoupper(str_replace('ß', 'SS', trim($data['wrongword2'] ?? '')));
        $data['wrongword3'] = strtoupper(str_replace('ß', 'SS', trim($data['wrongword3'] ?? '')));

        if (!empty($sol)) {
            if (mb_strlen($sol) < 3) {
                $errors['solutionword'] = get_string('wordtooshort', 'mod_mazeword');
            }
            if (mb_strlen($sol) > 30) {
                $errors['solutionword'] = get_string('wordtoolong', 'mod_mazeword');
            }
            if (!preg_match('/^[A-ZÄÖÜ]+$/', $sol)) {
                $errors['solutionword'] = get_string('wordonlyletters', 'mod_mazeword');
            }
        }

        // A solution word longer than the shortest possible solution path of the
        // chosen maze size would be silently truncated by the maze generator.
        // The shortest path between the start cell (1,1) and the goal cell
        // (size-2, size-2) has length 2*size - 5 (Manhattan distance + 1 cell).
        $wordLen = mb_strlen($sol);
        if (!empty($sol) && $wordLen >= 3 && $wordLen <= 30 && preg_match('/^[A-ZÄÖÜ]+$/', $sol)) {
            $size = (int) ($data['mazesize'] ?? 21);
            $minPath = 2 * $size - 5;
            if ($wordLen > $minPath) {
                $needed = null;
                foreach ([11, 15, 21, 25, 31] as $candidate) {
                    if (2 * $candidate - 5 >= $wordLen) {
                        $needed = $candidate;
                        break;
                    }
                }
                if ($needed !== null) {
                    $errors['solutionword'] = get_string('wordtoolongforsize', 'mod_mazeword', ['wordlen' => $wordLen, 'size' => $size, 'needed' => $needed]);
                }
            }
        }

        foreach (['wrongword1', 'wrongword2', 'wrongword3'] as $field) {
            if (!empty($data[$field])) {
                if (mb_strlen($data[$field]) < 3) {
                    $errors[$field] = get_string('wordtooshort', 'mod_mazeword');
                }
                if (!preg_match('/^[A-ZÄÖÜ]+$/', $data[$field])) {
                    $errors[$field] = get_string('wordonlyletters', 'mod_mazeword');
                }
            }
        }

        if (!empty($sol)) {
            foreach (['wrongword1', 'wrongword2', 'wrongword3'] as $field) {
                if (!empty($data[$field]) && $data[$field] === $sol) {
                    $errors[$field] = get_string('wordmustdiffer', 'mod_mazeword');
                }
            }
        }

        return $errors;
    }
}
