<?php
require_once('../../config.php');
require_once($CFG->dirroot . '/mod/mazeword/lib.php');
require_once($CFG->dirroot . '/mod/mazeword/locallib.php');

global $DB;

// Get parameters.
$id = optional_param('id', 0, PARAM_INT); // Course module ID.
$m = optional_param('m', 0, PARAM_INT);  // Mazeword instance ID.

if ($id) {
    list($course, $cm) = get_course_and_cm_from_cmid($id, 'mazeword');
    $mazewordrecord = $DB->get_record('mazeword', ['id' => $cm->instance], '*', MUST_EXIST);
} else {
    $mazewordrecord = $DB->get_record('mazeword', ['id' => $m], '*', MUST_EXIST);
    list($course, $cm) = get_course_and_cm_from_instance($mazewordrecord->id, 'mazeword');
}

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/mazeword:view', $context);

// Create the mazeword instance.
$mazeword = new \mod_mazeword\mazeword($cm, $course, $mazewordrecord);

// Check if trying to save state via AJAX POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();

    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $cmid = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($cmid !== (int) $cm->id) {
        echo json_encode(['success' => false, 'error' => 'Mismatched CM ID']);
        die();
    }

    if ($action === 'save_state') {
        require_capability('mod/mazeword:attempt', $context);

        $completed = isset($_POST['completed']) ? (int) $_POST['completed'] : 0;

        $mazeword->save_state((bool) $completed);

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        die();
    }

    if ($action === 'reset') {
        require_capability('mod/mazeword:attempt', $context);

        $mazeword->reset_attempt();

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        die();
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    die();
}

// Trigger module viewed event.
$event = \mod_mazeword\event\course_module_viewed::create([
    'objectid' => $mazewordrecord->id,
    'context' => $context,
    'userid' => $USER->id,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('mazeword', $mazewordrecord);
$event->trigger();

// Mark module as viewed for completion.
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

// Set up page.
$PAGE->set_url('/mod/mazeword/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($mazewordrecord->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->add_body_class('mod_mazeword');

// Check if user is teacher.
$isteacher = has_capability('mod/mazeword:configure', $context);

// Only users allowed to attempt may have an attempt record. Other users
// (e.g. guests) get a read-only, non-persisted attempt so the game renders
// without a phantom row in mazeword_attempts.
$canattempt = has_capability('mod/mazeword:attempt', $context);

if ($canattempt) {
    $attempt = $mazeword->get_or_create_attempt();
} else {
    $attempt = (object) [
        'completed' => 0,
    ];
}

// Display page.
echo $OUTPUT->header();

$renderer = $PAGE->get_renderer('mod_mazeword');
echo $renderer->render(new \mod_mazeword\output\game_view($mazeword, $attempt, $isteacher, $canattempt));

echo $OUTPUT->footer();
