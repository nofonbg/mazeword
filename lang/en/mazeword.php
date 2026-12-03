<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Maze Word';
$string['modulename'] = 'Maze Word';
$string['modulenameplural'] = 'Maze Words';
$string['thereareno'] = 'No {$a} available';
$string['mazeword:addinstance'] = 'Add a new Maze Word activity';
$string['mazeword:view'] = 'View Maze Word activity';
$string['mazeword:attempt'] = 'Attempt Maze Word activity';
$string['mazeword:manageattempts'] = 'Manage Maze Word attempts';
$string['mazeword:configure'] = 'Configure Maze Word activity';
$string['mazeword:viewreport'] = 'View Maze Word report';

// Form strings.
$string['activityname'] = 'Activity name';
$string['mazewordsettings'] = 'Maze Word Settings';
$string['solutionword'] = 'Solution word';
$string['solutionword_help'] = 'The word that students must find by navigating the correct path through the maze. This word will be placed along the solution path.';
$string['wrongword1'] = 'Distractor word 1';
$string['wrongword1_help'] = 'A wrong word placed in a dead-end branch of the maze. Students who take the wrong path will see these letters.';
$string['wrongword2'] = 'Distractor word 2';
$string['wrongword3'] = 'Distractor word 3';
$string['mazesize'] = 'Maze size';
$string['mazesize_help'] = 'The size of the maze grid (NxN). Larger mazes are more challenging. Default is 21x21.';
$string['wordtooshort'] = 'Word must be at least 3 characters long.';
$string['wordtoolong'] = 'Word must not exceed 30 characters.';
$string['wordtoolongforsize'] = 'The solution word ({$a->wordlen} characters) is too long for a {$a->size}x{$a->size} maze. {$a->needed}x{$a->needed} or larger is required, because the word must fit on the solution path.';
$string['wordonlyletters'] = 'Word must contain only letters (A-Z, Ä, Ö, Ü). ß is converted to SS.';
$string['wordmustdiffer'] = 'This word must be different from the solution word.';

// View page strings.
$string['pluginadministration'] = 'Maze Word administration';
$string['pluginheading'] = 'Maze Word Plugin';
$string['modulename_help'] = 'Maze Word is an interactive labyrinth puzzle game where students navigate through a maze to find the path that spells out a solution word.';
$string['solutionpath'] = 'Solution path';
$string['neustart'] = 'Restart';
$string['completed'] = 'Completed';
$string['inprogress'] = 'In progress';
$string['notattempted'] = 'Not attempted';
$string['deleteallattempts'] = 'Delete all maze attempts';

// Report strings.
$string['overview'] = 'Overview';
$string['reportsummary'] = '{$a->completed} of {$a->attempts} attempts completed ({$a->enrolled} enrolled)';
$string['status'] = 'Status';
$string['attempts'] = 'Attempts';
$string['successes'] = 'Successes';

// Completion strings.
$string['completioncompletedattempts'] = 'Complete when the maze is completed';
$string['completioncompletedattempts_desc'] = 'Complete when the user has completed the maze at least once.';

// Event strings.
$string['eventcoursemoduleviewed'] = 'Maze Word viewed';
$string['eventattemptcompleted'] = 'Maze Word attempt completed';

// Privacy strings.
$string['privacy:metadata:mazeword_attempts'] = 'Stores maze attempt data for students.';
$string['privacy:metadata:mazeword_attempts:userid'] = 'The ID of the user who made the attempt.';
$string['privacy:metadata:mazeword_attempts:completed'] = 'Whether the attempt was completed.';
