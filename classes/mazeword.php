<?php
namespace mod_mazeword;

defined('MOODLE_INTERNAL') || die();

class mazeword {

    public $cm;
    public $course;
    public $mazeword;
    public $context;

    public function __construct($cm, $course, $mazeword) {
        $this->cm = $cm;
        $this->course = $course;
        $this->mazeword = $mazeword;
        $this->context = \context_module::instance($cm->id);
    }

    public function get_or_create_attempt(?int $userid = null) {
        global $DB, $USER;

        if ($userid === null) {
            $userid = $USER->id;
        }

        $attempt = $DB->get_record('mazeword_attempts', [
            'mazewordid' => $this->mazeword->id,
            'userid' => $userid,
        ]);

        if (!$attempt) {
            $attempt = new \stdClass();
            $attempt->mazewordid = $this->mazeword->id;
            $attempt->userid = $userid;
            $attempt->completed = 0;
            $attempt->completionsource = 0;
            $attempt->attemptcount = 0;
            $attempt->successcount = 0;
            $attempt->timecreated = time();
            $attempt->timemodified = time();
            $attempt->id = $DB->insert_record('mazeword_attempts', $attempt);
        }

        return $attempt;
    }

    public function save_state(bool $completed = false): bool {
        global $DB, $USER;

        $attempt = $DB->get_record('mazeword_attempts', [
            'mazewordid' => $this->mazeword->id,
            'userid' => $USER->id,
        ]);

        if (!$attempt) {
            return false;
        }

        $attempt->timemodified = time();

        if ($completed && !$attempt->completed) {
            $attempt->completed = 1;
            $attempt->timecompleted = time();
            $attempt->attemptcount = (int) $attempt->attemptcount + 1;
            $attempt->successcount = (int) $attempt->successcount + 1;

            $event = \mod_mazeword\event\attempt_completed::create([
                'objectid' => $this->mazeword->id,
                'context' => $this->context,
                'userid' => $USER->id,
                'other' => [
                    'mazewordid' => $this->mazeword->id,
                ],
            ]);
            $event->add_record_snapshot('mazeword', $this->mazeword);
            $event->trigger();

            $completion = new \completion_info($this->course);
            $completion->update_state($this->cm, \COMPLETION_COMPLETE, $USER->id);
        }

        return $DB->update_record('mazeword_attempts', $attempt);
    }

    public function reset_attempt(bool $played = false): bool {
        global $DB, $USER;

        $attempt = $DB->get_record('mazeword_attempts', [
            'mazewordid' => $this->mazeword->id,
            'userid' => $USER->id,
        ]);

        if (!$attempt) {
            return false;
        }

        // The user abandoned a round (played but did not win): count it.
        // A reset after a win does not count again, because the win already
        // counted the round.
        if ($played && !$attempt->completed) {
            $attempt->attemptcount = (int) $attempt->attemptcount + 1;
        }

        $attempt->completed = 0;
        $attempt->timecompleted = 0;
        $attempt->timemodified = time();

        if (!$DB->update_record('mazeword_attempts', $attempt)) {
            return false;
        }

        // The attempt is no longer completed, so the completion state must be
        // re-evaluated (automatic completion re-computes from the rules).
        $completion = new \completion_info($this->course);
        $completion->update_state($this->cm, \COMPLETION_INCOMPLETE, $USER->id);

        return true;
    }

    public function get_game_config(): array {
        global $CFG;
        $mazesize = (int) $this->mazeword->mazesize;
        if ($mazesize % 2 === 0) {
            // The maze needs an odd grid: rooms sit on odd coordinates and the
            // outer row/column form the border walls. An even size would put
            // the goal on a wall and leave the last row/column unused.
            $mazesize++;
        }

        return [
            'solutionword' => strtoupper($this->mazeword->solutionword),
            'wrongword1' => strtoupper($this->mazeword->wrongword1),
            'wrongword2' => strtoupper($this->mazeword->wrongword2),
            'wrongword3' => strtoupper($this->mazeword->wrongword3),
            'mazesize' => $mazesize,
            'instanceid' => $this->mazeword->id,
            'cmid' => $this->cm->id,
            'sesskey' => sesskey(),
            'wwwroot' => $CFG->wwwroot,
        ];
    }
}
