<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Save the maze game state via AJAX.
 *
 * @param int $cmid - Course module ID.
 * @param bool $completed - Whether the game is completed.
 * @return object - Response object with success flag.
 */
function mazeword_save_state($cmid, $completed = false) {
    global $DB, $USER;

    $cm = get_coursemodule_from_id('mazeword', $cmid);
    if (!$cm) {
        return (object) ['success' => false, 'error' => 'Invalid course module'];
    }

    $context = context_module::instance($cm->id);
    require_capability('mod/mazeword:attempt', $context);

    $mazewordrecord = $DB->get_record('mazeword', ['id' => $cm->instance]);
    if (!$mazewordrecord) {
        return (object) ['success' => false, 'error' => 'Invalid activity'];
    }

    $mazeword = new \mod_mazeword\mazeword($cm, $DB->get_record('course', ['id' => $cm->course]), $mazewordrecord);

    $result = $mazeword->save_state($completed);

    return (object) ['success' => $result];
}

/**
 * Reset the maze game state via AJAX.
 *
 * @param int $cmid - Course module ID.
 * @return object - Response object with success flag.
 */
function mazeword_reset_state($cmid) {
    global $DB, $USER;

    $cm = get_coursemodule_from_id('mazeword', $cmid);
    if (!$cm) {
        return (object) ['success' => false, 'error' => 'Invalid course module'];
    }

    $context = context_module::instance($cm->id);
    require_capability('mod/mazeword:attempt', $context);

    $mazewordrecord = $DB->get_record('mazeword', ['id' => $cm->instance]);
    if (!$mazewordrecord) {
        return (object) ['success' => false, 'error' => 'Invalid activity'];
    }

    $mazeword = new \mod_mazeword\mazeword($cm, $DB->get_record('course', ['id' => $cm->course]), $mazewordrecord);

    $result = $mazeword->reset_attempt();

    return (object) ['success' => $result];
}
