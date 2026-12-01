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

/**
 * Mazeword report page - lists participants and their maze attempt results.
 *
 * @package   mod_mazeword
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->libdir.'/tablelib.php');
require_once($CFG->libdir.'/enrollib.php');
require_once($CFG->libdir.'/grouplib.php');

$id = required_param('id', PARAM_INT); // Course module ID.

$cm = get_coursemodule_from_id('mazeword', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$mazeword = $DB->get_record('mazeword', ['id' => $cm->instance], '*', MUST_EXIST);

$contextmodule = context_module::instance($cm->id);

$url = new moodle_url('/mod/mazeword/report.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_show_navigation_footer(false);

require_login($course, false, $cm);
$PAGE->set_pagelayout('report');

require_capability('mod/mazeword:viewreport', $contextmodule);

// Activate the secondary nav tab.
navigation_node::override_active_url($url);

$PAGE->set_title(format_string($mazeword->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->set_attrs([
    'hidecompletion' => true,
    'description' => ''
]);
$PAGE->navbar->add(get_string('overview', 'mod_mazeword'), $url);

echo $OUTPUT->header();

// Find out current groups mode.
$currentgroup = groups_get_activity_group($cm, true);
$groupmode = groups_get_activity_groupmode($cm);

if ($groupmode) {
    groups_print_activity_menu($cm, $url);
}

$coursecontext = context_course::instance($course->id);

// List of participants who are allowed to attempt.
list($allowedlistsql, $params) = get_enrolled_sql($contextmodule, 'mod/mazeword:attempt', (int) $currentgroup);

// Define table columns.
$columns = [];
$headers = [];

if (!empty($CFG->grade_report_showuserimage)) {
    $columns[] = 'picture';
    $headers[] = '';
}
$columns[] = 'fullname';
$headers[] = get_string('name');
$extrafields = core_user\fields::get_identity_fields($coursecontext, false);
foreach ($extrafields as $field) {
    $columns[] = $field;
    $headers[] = core_user\fields::get_display_name($field);
}
$columns[] = 'status';
$headers[] = get_string('status', 'mod_mazeword');
$columns[] = 'attempts';
$headers[] = get_string('attempts', 'mod_mazeword');
$columns[] = 'completed';
$headers[] = get_string('successes', 'mod_mazeword');

$table = new flexible_table('mod-mazeword-report');
$table->define_columns($columns);
$table->define_headers($headers);
$table->define_baseurl($PAGE->url);

$table->sortable(true);
$table->collapsible(true);

$table->column_suppress('picture');
$table->column_suppress('fullname');
foreach ($extrafields as $field) {
    $table->column_suppress($field);
}

$table->no_sorting('status');
$table->no_sorting('picture');

$table->column_class('picture', 'picture');
$table->column_class('fullname', 'bold');
$table->column_class('status', 'center');
$table->column_class('attempts', 'center');
$table->column_class('completed', 'center bold');

$table->set_attribute('cellspacing', '0');
$table->set_attribute('id', 'attempts');
$table->set_attribute('class', 'table generaltable');

// Start working -- this is necessary as soon as the niceties are over.
$table->setup();

// Construct the SQL.
$select = "SELECT u.*,
                  ya.attemptcount AS attemptcount,
                  ya.successcount AS successcount,
                  ya.completed AS completed,
                  ya.timecompleted AS attempt_timecompleted
           FROM {user} u
           LEFT JOIN {mazeword_attempts} ya ON ya.userid = u.id AND ya.mazewordid = :mazewordid";

// Sorting.
$sort = $table->get_sql_sort();
if (empty($sort)) {
    $sort = ' ORDER BY lastname ASC, firstname ASC';
} else {
    $sort = ' ORDER BY ' . $sort;
}

// Initials bar filter.
list($twhere, $tparams) = $table->get_sql_where();
$where = " WHERE u.id IN ({$allowedlistsql})";
if ($twhere) {
    $where .= ' AND ' . $twhere;
    $params = array_merge($params, $tparams);
}

$queryparams = array_merge($params, ['mazewordid' => $mazeword->id]);

// Summary counts.
$countsql = "SELECT COUNT(DISTINCT u.id) AS total,
                    COALESCE(SUM(ya.attemptcount), 0) AS attempted,
                    COALESCE(SUM(ya.successcount), 0) AS completed
             FROM {user} u
             LEFT JOIN {mazeword_attempts} ya ON ya.userid = u.id AND ya.mazewordid = :mazewordid";
$count = $DB->get_record_sql($countsql . $where, $queryparams);

$total = (int) $count->total;
$totalattempted = (int) $count->attempted;
$totalcompleted = (int) $count->completed;

// Pagination.
$pagesize = 20;
$table->pagesize($pagesize, $total);

// Summary block.
echo html_writer::start_div('mazeword-report-summary');
echo html_writer::tag('p', get_string('reportsummary', 'mod_mazeword', [
    'completed' => $totalcompleted,
    'attempts' => $totalattempted,
    'enrolled' => $total,
]));
echo html_writer::end_div();

echo html_writer::start_div('', ['id' => 'mazewordtablecontainer']);
$table->initialbars($total > 20);

$records = $DB->get_records_sql($select . $where . $sort, $queryparams,
    $table->get_page_start(), $table->get_page_size());

foreach ($records as $record) {
    $row = [];

    if (in_array('picture', $columns)) {
        $additionalfields = explode(',', implode(',', core_user\fields::get_picture_fields()));
        $user = username_load_fields_from_object(new stdClass(), $record, null, $additionalfields);
        $user->id = $record->id;
        $row[] = $OUTPUT->user_picture($user, ['courseid' => $course->id]);
    }

    $url = new moodle_url('/user/view.php', ['id' => $record->id, 'course' => $course->id]);
    $row[] = html_writer::link($url, fullname($record));

    foreach ($extrafields as $field) {
        $row[] = s($record->{$field} ?? '');
    }

    $completed = !empty($record->completed);
    $attempted = (int) ($record->attemptcount ?? 0) > 0;

    if ($completed) {
        $status = html_writer::tag('span', $OUTPUT->pix_icon('i/valid', '') . ' ' . get_string('completed', 'mod_mazeword'), ['class' => 'mazeword-status-completed']);
    } else if ($attempted) {
        $status = html_writer::tag('span', $OUTPUT->pix_icon('i/warning', '') . ' ' . get_string('inprogress', 'mod_mazeword'), ['class' => 'mazeword-status-inprogress']);
    } else {
        $status = html_writer::tag('span', get_string('notattempted', 'mod_mazeword'), ['class' => 'mazeword-status-notattempted']);
    }
    $row[] = $status;

    $row[] = (int) ($record->attemptcount ?? 0);
    $row[] = (int) ($record->successcount ?? 0);

    $table->add_data($row);
}

$table->finish_output();

echo html_writer::end_div();

echo $OUTPUT->footer();
