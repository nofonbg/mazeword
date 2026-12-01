<?php
// This file is part of Moodle - https://moodle.org/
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

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade step for mod_mazeword.
 *
 * @param int $oldversion The version we are upgrading from.
 * @param stdClass|null $module The module definition (unused).
 * @return bool
 */
function xmldb_mazeword_upgrade($oldversion, $module = null) {
    global $DB;

    if ($oldversion < 2026080911) {
        // The maze is generated on an odd sized grid: rooms sit on odd
        // coordinates and row/column 0 and size-1 are border walls. Even sizes
        // (10/20/30) could not form a symmetric border and put the goal on a
        // wall, so they are raised to the next odd size.
        $records = $DB->get_records('mazeword', [], '', 'id, mazesize');
        foreach ($records as $record) {
            if (((int) $record->mazesize) % 2 === 0) {
                $record->mazesize = ((int) $record->mazesize) + 1;
                $DB->update_record('mazeword', $record);
            }
        }

        // The start cell moved from (0,0) to (1,1) and the border is now closed,
        // therefore all saved attempts are reset.
        $DB->delete_records('mazeword_attempts');

        upgrade_mod_savepoint(true, 2026080911, 'mazeword');
    }

    if ($oldversion < 2026112911) {
        // The attempt capability was granted to the editingteacher and manager
        // archetypes. Moodle does not re-apply archetype changes to existing
        // capabilities during upgrades, so the grants are assigned explicitly.
        $systemcontext = context_system::instance();
        foreach (['editingteacher', 'manager'] as $archetype) {
            foreach (get_archetype_roles($archetype) as $role) {
                assign_capability('mod/mazeword:attempt', CAP_ALLOW, $role->id, $systemcontext->id);
            }
        }

        upgrade_mod_savepoint(true, 2026112911, 'mazeword');
    }

    if ($oldversion < 2026112912) {
        // The per-move game state columns are no longer kept: the attempt only
        // records whether the game was completed (and when).
        $table = new xmldb_table('mazeword_attempts');
        foreach (['playerx', 'playery', 'visitedcells', 'solutionvisited', 'clearedcells', 'collectedletters', 'movetrail'] as $fieldname) {
            if ($DB->get_manager()->field_exists($table, $fieldname)) {
                $DB->get_manager()->drop_field($table, new xmldb_field($fieldname));
            }
        }

        upgrade_mod_savepoint(true, 2026112912, 'mazeword');
    }

    if ($oldversion < 2026113001) {
        // Per-user attempt counters: the report shows how many rounds the user
        // played (including abandoned ones) and how many times they won.
        $table = new xmldb_table('mazeword_attempts');
        $attemptcount = new xmldb_field('attemptcount', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'completionsource');
        $successcount = new xmldb_field('successcount', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'attemptcount');
        if (!$DB->get_manager()->field_exists($table, 'attemptcount')) {
            $DB->get_manager()->add_field($table, $attemptcount);
        }
        if (!$DB->get_manager()->field_exists($table, 'successcount')) {
            $DB->get_manager()->add_field($table, $successcount);
        }

        // Existing completed attempts were won at least once: count one
        // successful round so the report shows a meaningful value.
        $DB->execute('UPDATE {mazeword_attempts} SET attemptcount = 1, successcount = 1 WHERE completed = 1');

        upgrade_mod_savepoint(true, 2026113001, 'mazeword');
    }

    if ($oldversion < 2026113000) {
        // New custom completion rule: "completed attempts" (at least one
        // successful completion). Stored as an int flag on the mazeword table.
        $table = new xmldb_table('mazeword');
        $field = new xmldb_field('completioncompletedattempts', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'mazesize');
        if (!$DB->get_manager()->field_exists($table, 'completioncompletedattempts')) {
            $DB->get_manager()->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026113000, 'mazeword');
    }

    return true;
}
