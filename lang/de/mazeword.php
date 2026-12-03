<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Maze Word';
$string['modulename'] = 'Maze Word';
$string['modulenameplural'] = 'Maze Words';
$string['thereareno'] = 'Keine {$a} verfügbar';
$string['mazeword:addinstance'] = 'Neue Maze Word Aktivität hinzufügen';
$string['mazeword:view'] = 'Maze Word Aktivität anzeigen';
$string['mazeword:attempt'] = 'Maze Word Aktivität versuchen';
$string['mazeword:manageattempts'] = 'Maze Word Versuche verwalten';
$string['mazeword:configure'] = 'Maze Word Aktivität konfigurieren';
$string['mazeword:viewreport'] = 'Maze Word Bericht anzeigen';

// Form strings.
$string['activityname'] = 'Aktivitätname';
$string['mazewordsettings'] = 'Maze Word Einstellungen';
$string['solutionword'] = 'Lösungswort';
$string['solutionword_help'] = 'Das Wort, das die Schüler finden müssen, indem sie den richtigen Weg durch das Labyrinth navigieren. Dieses Wort wird entlang des Lösungswegs platziert.';
$string['wrongword1'] = 'Ablenkungswort 1';
$string['wrongword1_help'] = 'Ein falsches Wort, das in einem Sackgassenast des Labyrinths platziert ist. Schüler, die den falschen Weg nehmen, sehen diese Buchstaben.';
$string['wrongword2'] = 'Ablenkungswort 2';
$string['wrongword3'] = 'Ablenkungswort 3';
$string['mazesize'] = 'Labyrinthgröße';
$string['mazesize_help'] = 'Die Größe des Labyrinthrasters (NxN). Größere Labyrinthe sind anspruchsvoller. Standard ist 21x21.';
$string['wordtooshort'] = 'Das Wort muss mindestens 3 Zeichen lang sein.';
$string['wordtoolong'] = 'Das Wort darf 30 Zeichen nicht überschreiten.';
$string['wordtoolongforsize'] = 'Das Lösungswort ({$a->wordlen} Zeichen) ist für ein {$a->size}x{$a->size} Labyrinth zu lang. {$a->needed}x{$a->needed} oder größer ist erforderlich, da das Wort auf dem Lösungsweg passen muss.';
$string['wordonlyletters'] = 'Das Wort darf nur Buchstaben enthalten (A-Z, Ä, Ö, Ü). ß wird in SS umgewandelt.';
$string['wordmustdiffer'] = 'Dieses Wort muss sich vom Lösungswort unterscheiden.';

// View page strings.
$string['pluginadministration'] = 'Maze Word Verwaltung';
$string['pluginheading'] = 'Maze Word Plugin';
$string['modulename_help'] = 'Maze Word ist ein interaktives Labyrinth-Puzzlespiel, bei dem Schüler durch ein Labyrinth navigieren, um den Weg zu finden, der ein Lösungswort buchstabiert.';
$string['solutionpath'] = 'Lösungsweg';
$string['neustart'] = 'Neustart';
$string['completed'] = 'Abgeschlossen';
$string['inprogress'] = 'In Bearbeitung';
$string['notattempted'] = 'Nicht versucht';
$string['deleteallattempts'] = 'Alle Labyrinth-Versuche löschen';

// Report strings.
$string['overview'] = 'Übersicht';
$string['reportsummary'] = '{$a->completed} von {$a->attempts} Versuchen abgeschlossen ({$a->enrolled} Eingeschriebene)';
$string['status'] = 'Status';
$string['attempts'] = 'Versuche';
$string['successes'] = 'Erfolge';

// Completion strings.
$string['completioncompletedattempts'] = 'Abschließen, wenn das Labyrinth abgeschlossen wurde';
$string['completioncompletedattempts_desc'] = 'Abschließen, wenn der Benutzer das Labyrinth mindestens einmal abgeschlossen hat.';

// Event strings.
$string['eventcoursemoduleviewed'] = 'Maze Word angesehen';
$string['eventattemptcompleted'] = 'Maze Word Versuch abgeschlossen';

// Privacy strings.
$string['privacy:metadata:mazeword_attempts'] = 'Speichert Labyrinth-Versuchsdaten für Schüler.';
$string['privacy:metadata:mazeword_attempts:userid'] = 'Die ID des Benutzers, der den Versuch unternommen hat.';
$string['privacy:metadata:mazeword_attempts:completed'] = 'Ob der Versuch abgeschlossen wurde.';
