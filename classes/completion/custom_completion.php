<?php
// This file is part of mod_mazeword for Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_mazeword\completion;

use core_completion\activity_custom_completion;

/**
 * Activity custom completion subclass for the mazeword activity.
 *
 * Defines the mazeword custom completion rules and fetches the completion
 * status of the custom completion rules for a given mazeword instance and a user.
 *
 * @package   mod_mazeword
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_completion extends activity_custom_completion {

    /**
     * Check the "completed attempts" rule: the user must have at least one
     * successful completion (i.e. their attempt record is completed).
     *
     * @return bool True if the rule is met.
     */
    protected function check_completed_attempts(): bool {
        global $DB;

        $attempt = $DB->get_record('mazeword_attempts', [
            'mazewordid' => $this->cm->instance,
            'userid' => $this->userid,
        ]);

        return !empty($attempt) && !empty($attempt->completed);
    }

    /**
     * Fetches the completion state for a given completion rule.
     *
     * @param string $rule The completion rule.
     * @return int The completion state.
     */
    public function get_state(string $rule): int {
        $this->validate_rule($rule);

        switch ($rule) {
            case 'completioncompletedattempts':
                $status = $this->check_completed_attempts();
                break;
            default:
                throw new \coding_exception("Undefined custom completion rule '$rule'");
        }

        return empty($status) ? COMPLETION_INCOMPLETE : COMPLETION_COMPLETE;
    }

    /**
     * Fetch the list of custom completion rules that this module defines.
     *
     * @return array
     */
    public static function get_defined_custom_rules(): array {
        return ['completioncompletedattempts'];
    }

    /**
     * Returns an associative array of the descriptions of custom completion rules.
     *
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        return [
            'completioncompletedattempts' => get_string('completioncompletedattempts_desc', 'mod_mazeword'),
        ];
    }

    /**
     * Returns an array of all completion rules, in the order they should be displayed to users.
     *
     * @return array
     */
    public function get_sort_order(): array {
        return [
            'completionview',
            'completioncompletedattempts',
        ];
    }
}
