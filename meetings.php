<?php
/* Copyright (C) 2026 IT-Tabelander <https://it.tabelander.co.at>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    meetings.php
 * \ingroup vereine
 * \brief   Meetings of the board and general assemblies: plan, check the recipients, invite.
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

require_once __DIR__.'/class/vereinemeetings.class.php';
require_once __DIR__.'/class/vereineminutes.class.php';
require_once __DIR__.'/class/vereineresolutions.class.php';
require_once __DIR__.'/class/vereinearrears.class.php';
require_once __DIR__.'/class/vereinemeetingportal.class.php';
require_once __DIR__.'/class/vereinemeetingdocs.class.php';
require_once __DIR__.'/class/vereineballots.class.php';
require_once __DIR__.'/class/vereinecheckin.class.php';
require_once __DIR__.'/class/vereinemail.class.php';
require_once __DIR__.'/lib/vereine.lib.php';

$langs->loadLangs(array('members', 'vereine@vereine'));

if (!isModEnabled('vereine')) {
	accessforbidden('Module not enabled');
}
if (!empty($user->socid) && $user->socid > 0) {
	accessforbidden();
}
if (!$user->hasRight('vereine', 'association', 'read') || !$user->hasRight('adherent', 'lire')) {
	accessforbidden();
}

$today = dol_print_date(dol_now(), '%Y-%m-%d', 'tzserver');
$meetings = new VereineMeetings($db);
$minutes = new VereineMinutes($db);
$register = new VereineResolutions($db);
$docs = new VereineMeetingDocs($db);
$signatures = new VereineSignatures($db);
$statutes = new VereineStatutes($db);
$rules = $statutes->rules();
$canWrite = $user->hasRight('adherent', 'creer');
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$entered = null;
$changeEntered = null;


/*
 * Actions
 */

if ($action === 'document') {
	$row = $docs->fetch(GETPOSTINT('document'));
	$file = $row !== null ? VereineMeetingDocs::path($row) : '';
	if ($file === '' || !is_file($file)) {
		accessforbidden();
	}
	$types = array('pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png');
	$extension = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
	header('Content-Type: '.(isset($types[$extension]) ? $types[$extension] : 'application/octet-stream'));
	header('Content-Disposition: attachment; filename="'.basename($file).'"');
	header('Content-Length: '.filesize($file));
	readfile($file);
	exit;
} elseif ($action === 'updoc' && $canWrite) {
	$upload = isset($_FILES['doc_file']) && is_array($_FILES['doc_file']) ? $_FILES['doc_file'] : array();
	$result = $docs->upload($id, GETPOST('kind', 'aZ09'), GETPOSTINT('object'), GETPOST('label', 'alphanohtml'), $upload, $user);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMeetingDocStored'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingdocs');
		exit;
	}
	setEventMessages($result < 0 ? $docs->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $docs->errors), 'errors');
} elseif ($action === 'countsheet' && $canWrite) {
	$meetingOfSheet = $meetings->fetch($id);
	$sheet = VereineMeetingDocRules::sheet(array('item' => GETPOST('item', 'alphanohtml'), 'question' => GETPOST('question', 'alphanohtml'),
		'candidates' => GETPOST('candidates', 'restricthtml'), 'rows' => GETPOST('rows', 'alphanohtml')));
	$file = VereineMeetingDocs::directory($id).'/zaehlliste-'.dol_print_date(dol_now(), '%Y%m%d-%H%M%S', 'tzserver').'.pdf';
	if ($meetingOfSheet === null) {
		setEventMessages($langs->trans('VereineMeetingDocErrorMeeting'), null, 'errors');
	} elseif ($docs->buildSheet($meetingOfSheet, $sheet, $file, $langs) === '') {
		setEventMessages($docs->error !== '' ? $docs->error : null, $docs->error !== '' ? null : array_map(array($langs, 'trans'), $docs->errors), 'errors');
	} else {
		header('Content-Type: application/pdf');
		header('Content-Disposition: attachment; filename="'.basename($file).'"');
		header('Content-Length: '.filesize($file));
		readfile($file);
		dol_delete_file($file);
		exit;
	}
} elseif ($action === 'savemeeting' && $canWrite) {
	$entered = array();
	foreach (array('kind', 'title', 'day', 'time', 'place', 'format') as $key) {
		$entered[$key] = GETPOST($key, 'alphanohtml');
	}
	foreach (array('access', 'agenda') as $key) {
		$entered[$key] = GETPOST($key, 'restricthtml');
	}
	$chosen = array();
	foreach ($register->openTasks() as $task) {
		if (in_array((string) $task['id'], (array) GETPOST('follow', 'array:aZ09'), true)) {
			$chosen[] = $task;
		}
	}
	if ($chosen) {
		$items = VereineResolutionRules::suggestions($chosen, $langs);
		$entered['agenda'] = trim(trim((string) $entered['agenda'])."\n".implode("\n", $items));
	}
	// Fee arrears go before the board only: an invitation to the general assembly reaches every member (#17).
	$arrears = new VereineArrears($db);
	$takenArrears = array();
	foreach ($arrears->waiting() as $arrear) {
		if (in_array((string) $arrear['id'], (array) GETPOST('arrear', 'array:aZ09'), true)) {
			$takenArrears[] = $arrear;
		}
	}
	if ($takenArrears && $entered['kind'] !== VereineMeetingRules::KIND_BOARD) {
		$meetings->errors = array('VereineArrearOnlyBoard');
		$result = 0;
	} else {
		foreach ($takenArrears as $arrear) {
			$entered['agenda'] = trim(trim((string) $entered['agenda'])."\n".VereineArrearRules::agendaItem($arrear['name'], $arrear['invoice_ref'], $langs));
		}
		$result = $meetings->save($id, $entered, $user);
		if ($result > 0 && $takenArrears && $arrears->putOnAgenda(array_column($takenArrears, 'id'), $result, $user) < 0) {
			setEventMessages($arrears->error, null, 'errors');
		}
	}
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMeetingSaved'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$result);
		exit;
	}
	if ($result < 0) {
		setEventMessages($meetings->error, null, 'errors');
	} else {
		setEventMessages(null, array_map(array($langs, 'trans'), $meetings->errors), 'errors');
	}
	$entered = VereineMeetingRules::normalize($entered);
} elseif ($action === 'reschedule' && $canWrite) {
	// Title, day and time after the invitation, with the history and, if wanted, a notice to those invited (#290).
	$changeEntered = array('title' => GETPOST('title', 'alphanohtml'), 'day' => GETPOST('day', 'alphanohtml'), 'time' => GETPOST('time', 'alphanohtml'));
	$result = $meetings->reschedule($id, $changeEntered, GETPOSTISSET('notify'), $user, $langs);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMeetingChanged'), null, 'mesgs');
		if ($meetings->notice['notified'] > 0 || $meetings->notice['letters'] > 0) {
			setEventMessages($langs->trans('VereineMeetingChangeTold', $meetings->notice['notified'], $meetings->notice['letters']), null, 'mesgs');
		}
		if ($meetings->notice['failed'] > 0) {
			setEventMessages($langs->trans('VereineMeetingChangeFailed', $meetings->notice['failed']), null, 'warnings');
		}
		if ($meetings->notice['late'] !== '') {
			setEventMessages($langs->trans('VereineMeetingChangeLate', vereineFormatDay($meetings->notice['late'])), null, 'warnings');
		}
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingchanges');
		exit;
	}
	setEventMessages($result < 0 ? $meetings->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $meetings->errors), 'errors');
} elseif ($action === 'changeletters') {
	$file = VereineMeetings::changeLettersPath($id, GETPOSTINT('change'));
	if ($meetings->fetch($id) === null || !is_file($file)) {
		accessforbidden();
	}
	header('Content-Type: application/pdf');
	header('Content-Disposition: attachment; filename="'.basename($file).'"');
	header('Content-Length: '.filesize($file));
	readfile($file);
	exit;
} elseif ($action === 'invite' && $canWrite) {
	if (!GETPOSTISSET('checked')) {
		setEventMessages($langs->trans('VereineMeetingErrorNotChecked'), null, 'errors');
	} else {
		$result = $meetings->invite($id, $user, $langs);
		if ($result > 0) {
			setEventMessages($langs->trans('VereineMeetingInvited', $result), null, 'mesgs');
			header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id);
			exit;
		}
		if ($result < 0) {
			setEventMessages($meetings->error, null, 'errors');
		} else {
			setEventMessages(null, array_map(array($langs, 'trans'), $meetings->errors), 'errors');
		}
	}
} elseif ($action === 'resend' && $canWrite) {
	$result = $meetings->resend($id, $user, $langs);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMeetingResent', $result), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetinginvitations');
		exit;
	}
	setEventMessages($result < 0 ? $meetings->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $meetings->errors), 'errors');
} elseif ($action === 'confirm_delete' && GETPOST('confirm', 'alpha') === 'yes' && $canWrite) {
	// A meeting planned only or called off, with nothing recorded in it (#266).
	$result = $meetings->delete($id, $user);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMeetingDeleted'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF']);
		exit;
	}
	setEventMessages($result < 0 ? $meetings->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $meetings->errors), 'errors');
} elseif ($action === 'begin' && $canWrite) {
	// The assembly begins now; applications that follow the change feed learn of it (#271).
	$result = $meetings->begin($id, $user);
	if ($result > 0) {
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id);
		exit;
	}
	setEventMessages($result < 0 ? $meetings->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $meetings->errors), 'errors');
} elseif (($action === 'held' || $action === 'cancel') && $canWrite) {
	$result = $meetings->setStatus($id, $action === 'held' ? VereineMeetingRules::STATUS_HELD : VereineMeetingRules::STATUS_CANCELLED, $user);
	if ($result <= 0) {
		setEventMessages($result < 0 ? $meetings->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $meetings->errors), 'errors');
	} else {
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id);
		exit;
	}
} elseif ($action === 'saveattendance' && $canWrite) {
	$result = $meetings->saveAttendance($id, (array) GETPOST('attendance', 'array'), $user);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineAttendanceSaved'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereineattendance');
		exit;
	}
	if ($result < 0) {
		setEventMessages($meetings->error, null, 'errors');
	} else {
		$names = $meetings->attendance($id)['names'];
		$messages = array_map(array($langs, 'trans'), $meetings->errors);
		foreach ($meetings->rowErrors as $memberId => $keys) {
			foreach ($keys as $key) {
				$messages[] = $langs->trans('VereineAttendanceErrorRow', isset($names[$memberId]) ? $names[$memberId] : $memberId, $langs->transnoentitiesnoconv($key));
			}
		}
		setEventMessages(null, $messages, 'errors');
	}
} elseif ($action === 'savevote' && $canWrite) {
	$entered = array();
	foreach (array('kind', 'item', 'title', 'yes', 'no', 'abstain', 'tie', 'time', 'function_id', 'candidate_id') as $key) {
		$entered[$key] = GETPOST($key, 'alphanohtml');
	}
	$entered['secret'] = GETPOSTISSET('secret');
	$result = $meetings->saveVote($id, $entered, $user, $langs);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineVoteSaved'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinevotes');
		exit;
	}
	if ($result < 0) {
		setEventMessages($meetings->error, null, 'errors');
	} else {
		setEventMessages(null, array_map(array($langs, 'trans'), $meetings->errors), 'errors');
	}
	$entered = null;
} elseif ($action === 'addagreement' && $canWrite) {
	$meetingOfAgreement = $meetings->fetch($id);
	$result = $meetingOfAgreement === null ? 0 : $register->addAgreement($meetingOfAgreement, GETPOSTINT('agreement_item'), array(
		'label' => GETPOST('agreement_label', 'alphanohtml'), 'deadline' => GETPOST('agreement_deadline', 'alphanohtml'),
		'member_ids' => (array) GETPOST('agreement_members', 'array:int')), $user);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineAgreementSaved', $result), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingnotes');
		exit;
	}
	setEventMessages($result < 0 ? $register->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $register->errors), 'errors');
} elseif ($action === 'agreementdone' && $canWrite) {
	$result = $register->taskDone(GETPOSTINT('task'), $user);
	if ($result > 0) {
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingnotes');
		exit;
	}
	setEventMessages($result < 0 ? $register->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $register->errors), 'errors');
} elseif ($action === 'savenotes' && $canWrite) {
	$result = $meetings->saveNotes($id, (array) GETPOST('note', 'array:restricthtml'), $user, (array) GETPOST('kind', 'array:aZ09'));
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMinutesSaved'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingnotes');
		exit;
	}
	setEventMessages($result < 0 ? $meetings->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $meetings->errors), 'errors');
} elseif ($action === 'saveroles' && $canWrite) {
	$result = $minutes->saveRoles($id, GETPOSTINT('chair'), GETPOSTINT('keeper'), $user);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMinutesRolesSaved'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingminutes');
		exit;
	}
	setEventMessages($result < 0 ? $minutes->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $minutes->errors), 'errors');
} elseif ($action === 'draft' && $canWrite) {
	$meeting = $meetings->fetch($id);
	$file = $meeting === null ? '' : $minutes->buildDraft($meeting, $langs);
	if ($file === '') {
		setEventMessages($minutes->error !== '' ? $minutes->error : $langs->trans('VereineMinutesErrorMeeting'), null, 'errors');
	} else {
		header('Content-Type: application/pdf');
		header('Content-Disposition: attachment; filename="'.basename($file).'"');
		header('Content-Length: '.filesize($file));
		readfile($file);
		exit;
	}
} elseif ($action === 'finalize' && $canWrite) {
	$result = $minutes->finalize($id, GETPOST('approved_on', 'alphanohtml'), GETPOST('note', 'alphanohtml'), $user, $langs);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMinutesFinalized'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingminutes');
		exit;
	}
	setEventMessages($result < 0 ? $minutes->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $minutes->errors), 'errors');
} elseif ($action === 'minutes') {
	$version = $minutes->version(GETPOSTINT('version'));
	$file = $version !== null ? VereineMinutes::path($version) : '';
	if ($file === '') {
		accessforbidden();
	}
	header('Content-Type: application/pdf');
	header('Content-Disposition: attachment; filename="'.basename($file).'"');
	header('Content-Length: '.filesize($file));
	readfile($file);
	exit;
} elseif ($action === 'sendminutes' && $canWrite) {
	$result = $minutes->send(GETPOSTINT('version'), GETPOST('audience', 'aZ09'), $user, $langs);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineMinutesSent', $result), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingminutes');
		exit;
	}
	setEventMessages($result < 0 ? $minutes->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $minutes->errors ? $minutes->errors : array('VereineMinutesErrorNobody')), 'errors');
} elseif ($action === 'sheet' || $action === 'signed') {
	$run = $signatures->fetch(GETPOSTINT('signature'));
	$file = '';
	if ($run !== null && $run['kind'] === VereineSignatureRules::KIND_MINUTES) {
		$file = $action === 'sheet' ? VereineSignatures::sheetPath($run['id']) : VereineSignatures::scanPath($run);
	}
	if ($file === '' || !is_file($file)) {
		accessforbidden();
	}
	header('Content-Type: application/pdf');
	header('Content-Disposition: attachment; filename="'.basename($file).'"');
	header('Content-Length: '.filesize($file));
	readfile($file);
	exit;
} elseif ($action === 'startsign' && $canWrite) {
	$version = $minutes->version(GETPOSTINT('object'));
	$meeting = $version !== null ? $meetings->fetch($version['meeting_id']) : null;
	$result = $meeting === null ? 0 : $signatures->start(VereineSignatureRules::KIND_MINUTES, $version['id'], VereineMinutes::path($version), $meeting['day'], $user);
	if ($result > 0) {
		setEventMessages($langs->trans('VereineSignatureStarted'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingminutes');
		exit;
	}
	setEventMessages($result < 0 ? $signatures->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $signatures->errors ? $signatures->errors : array('VereineSignatureErrorDocument')), 'errors');
} elseif ($action === 'sign' || ($action === 'signscan' && $canWrite)) {
	// Whoever has to sign signs without the right to change members; the run checks the person and the password (#269).
	$run = $signatures->fetch(GETPOSTINT('signature'));
	$version = $run !== null ? $minutes->version($run['object_id']) : null;
	$file = $version !== null ? VereineMinutes::path($version) : '';
	$message = 'VereineSignatureSigned';
	if ($action === 'sign') {
		$result = $file === '' ? 0 : $signatures->sign($run['id'], GETPOST('password', 'password'), $file, $user, $langs);
	} else {
		$upload = isset($_FILES['scan_file']) && is_array($_FILES['scan_file']) ? $_FILES['scan_file'] : array();
		$result = $file === '' ? 0 : $signatures->uploadScan($run['id'], $upload, $user, $langs);
		$message = 'VereineSignatureScanStored';
	}
	if ($result > 0) {
		setEventMessages($langs->trans($message), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingminutes');
		exit;
	}
	setEventMessages($result < 0 ? $signatures->error : null, $result < 0 ? null : array_map(array($langs, 'trans'), $run === null ? array('VereineSignatureErrorNotOpen') : $signatures->errors), 'errors');
} elseif ($action === 'decidemotion' && $canWrite) {
	$portal = new VereineMeetingPortal($db);
	if ($portal->decide(GETPOSTINT('motion'), GETPOST('state', 'aZ09'), $user) < 0) {
		setEventMessages($portal->error, null, 'errors');
	} else {
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.$id.'#vereinemeetingportal');
		exit;
	}
} elseif ($action === 'letters') {
	$file = VereineMeetings::lettersPath($id);
	if ($meetings->fetch($id) === null || !is_file($file)) {
		accessforbidden();
	}
	header('Content-Type: application/pdf');
	header('Content-Disposition: attachment; filename="'.basename($file).'"');
	header('Content-Length: '.filesize($file));
	readfile($file);
	exit;
}


/*
 * View
 */

llxHeader('', $langs->trans('VereineMeetingsTitle'), '', '', 0, 0, '', '', '', 'mod-vereine page-meetings');

/**
 * The form of a meeting.
 *
 * @param array<string,mixed>            $meeting     Meeting to show
 * @param int                            $id          Meeting, 0 for a new one
 * @param array<int,array<string,mixed>> $suggestions Open follow-ups of resolutions, offered as agenda items
 * @param array<int,array<string,mixed>> $arrears     Fee arrears waiting for the board, offered for a board meeting
 * @return void
 */
function vereineMeetingForm(array $meeting, $id, array $suggestions = array(), array $arrears = array())
{
	global $langs;

	print '<form method="POST" action="'.$_SERVER['PHP_SELF'].($id > 0 ? '?id='.$id : '').'" name="vereinemeeting">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="savemeeting">';
	print '<table class="border centpercent">';
	print '<tr><td class="titlefieldcreate fieldrequired"><label for="kind">'.$langs->trans('VereineMeetingKind').'</label></td><td><select id="kind" name="kind">';
	foreach (VereineMeetingRules::KINDS as $kind) {
		print '<option value="'.$kind.'"'.($meeting['kind'] === $kind ? ' selected' : '').'>'.$langs->trans('VereineMeetingKind_'.$kind).'</option>';
	}
	print '</select></td></tr>';
	print '<tr><td class="fieldrequired"><label for="title">'.$langs->trans('VereineMeetingTitle').'</label></td>';
	print '<td><input type="text" id="title" name="title" class="minwidth300" maxlength="255" value="'.dol_escape_htmltag($meeting['title']).'"></td></tr>';
	print '<tr><td class="fieldrequired"><label for="day">'.$langs->trans('VereineMeetingWhen').'</label></td>';
	print '<td><input type="date" id="day" name="day" value="'.dol_escape_htmltag($meeting['day']).'"> <input type="time" name="time" value="'.dol_escape_htmltag($meeting['time']).'"></td></tr>';
	print '<tr><td><label for="format">'.$langs->trans('VereineMeetingFormat').'</label></td><td><select id="format" name="format">';
	foreach (VereineMeetingRules::FORMATS as $format) {
		print '<option value="'.$format.'"'.($meeting['format'] === $format ? ' selected' : '').'>'.$langs->trans('VereineMeetingFormat_'.$format).'</option>';
	}
	print '</select> <span class="opacitymedium small">'.$langs->trans('VereineMeetingFormatHelp').'</span></td></tr>';
	print '<tr><td><label for="place">'.$langs->trans('VereineMeetingPlace').'</label></td>';
	print '<td><input type="text" id="place" name="place" class="minwidth300" maxlength="255" value="'.dol_escape_htmltag($meeting['place']).'"></td></tr>';
	print '<tr><td class="tdtop"><label for="access">'.$langs->trans('VereineMeetingAccess').'</label></td>';
	print '<td><textarea id="access" name="access" rows="2" class="centpercent">'.dol_escape_htmltag($meeting['access'], 0, 1).'</textarea>';
	print '<div class="opacitymedium small">'.$langs->trans('VereineMeetingAccessHelp').'</div></td></tr>';
	print '<tr><td class="tdtop fieldrequired"><label for="agenda">'.$langs->trans('VereineMeetingAgenda').'</label></td>';
	print '<td><textarea id="agenda" name="agenda" rows="6" class="centpercent">'.dol_escape_htmltag(implode("\n", $meeting['agenda']), 0, 1).'</textarea>';
	print '<div class="opacitymedium small">'.$langs->trans('VereineMeetingAgendaHelp').'</div></td></tr>';
	if ($suggestions) {
		print '<tr><td class="tdtop">'.$langs->trans('VereineResolutionOpenTitle').'</td><td>';
		foreach ($suggestions as $task) {
			print '<div><label data-follow="'.((int) $task['id']).'"><input type="checkbox" name="follow[]" value="'.((int) $task['id']).'"> ';
			print dol_escape_htmltag($task['label']).' <span class="opacitymedium small">'.dol_escape_htmltag($task['ref']).'</span></label></div>';
		}
		print '<div class="opacitymedium small">'.$langs->trans('VereineResolutionOpenHelp').'</div></td></tr>';
	}
	if ($arrears) {
		print '<tr><td class="tdtop">'.$langs->trans('VereineArrearOpenTitle').'</td><td>';
		foreach ($arrears as $arrear) {
			print '<div><label data-arrear="'.((int) $arrear['id']).'"><input type="checkbox" name="arrear[]" value="'.((int) $arrear['id']).'"> ';
			print dol_escape_htmltag($arrear['name']).' <span class="opacitymedium small">'.dol_escape_htmltag($arrear['invoice_ref']).'</span></label></div>';
		}
		print '<div class="opacitymedium small">'.$langs->trans('VereineArrearOpenHelp').'</div></td></tr>';
	}
	print '</table>';
	print '<div class="center"><input type="submit" class="button button-save" value="'.dol_escape_htmltag($langs->transnoentitiesnoconv('Save')).'"></div>';
	print '</form>';
}

/**
 * Change title, day and time of a meeting after it was invited, and the history of such changes (#290).
 *
 * @param VereineMeetings          $meetings Meetings
 * @param array<string,mixed>      $meeting  Meeting to show
 * @param array<string,mixed>|null $entered  What was entered and refused, null for the meeting as it is
 * @param bool                     $canWrite Whether the user may change it
 * @return void
 */
function vereineMeetingChanges($meetings, array $meeting, $entered, $canWrite)
{
	global $langs;

	$history = $meetings->history($meeting['id']);
	$records = $meetings->records($meeting['id']);
	$refused = array_diff(VereineMeetingRules::changeRefused($meeting, array('title' => array('', '')), $records['minutes'] > 0, $records['resolutions']),
		array('VereineMeetingChangeErrorNothing'));
	$offered = $canWrite && $meeting['status'] !== VereineMeetingRules::STATUS_PLANNED && !$refused;
	if (!$history && !$offered) {
		return;
	}
	print '<br>'.load_fiche_titre($langs->trans('VereineMeetingChangeTitle'), '', '', 0, 'vereinemeetingchanges');
	if ($offered) {
		$values = $entered !== null ? $entered : $meeting;
		print '<a id="vereinemeetingchange"></a>';
		if (VereineMeetingRules::noticeOffered($meeting)) {
			$sent = count(array_filter($meetings->invitations($meeting['id']), function ($invitation) {
				return !empty($invitation['sent_at']);
			}));
			print '<div class="warning" data-meeting-invited-already="'.$sent.'">'.$langs->trans('VereineMeetingChangeInvited', dol_print_date($meeting['invited_at'], 'day', 'tzuserrel'), $sent).'</div>';
		} else {
			print '<div class="info" data-meeting-change-correction="1">'.$langs->trans('VereineMeetingChangeCorrection').'</div>';
		}
		if ($records['resolutions'] > 0) {
			print '<div class="opacitymedium small paddingbottom" data-meeting-day-fixed="1">'.$langs->trans('VereineMeetingChangeErrorResolutions').'</div>';
		}
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingchanges" name="vereinemeetingchange">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="reschedule">';
		print '<table class="border centpercent">';
		print '<tr><td class="titlefieldcreate fieldrequired"><label for="changetitle">'.$langs->trans('VereineMeetingTitle').'</label></td>';
		print '<td><input type="text" id="changetitle" name="title" class="minwidth300" maxlength="255" value="'.dol_escape_htmltag($values['title']).'"></td></tr>';
		print '<tr><td class="fieldrequired"><label for="changeday">'.$langs->trans('VereineMeetingWhen').'</label></td>';
		print '<td><input type="date" id="changeday" name="day" value="'.dol_escape_htmltag($values['day']).'"'.($records['resolutions'] > 0 ? ' readonly' : '').'>';
		print ' <input type="time" name="time" value="'.dol_escape_htmltag($values['time']).'"></td></tr>';
		if (VereineMeetingRules::noticeOffered($meeting)) {
			print '<tr><td></td><td><label><input type="checkbox" name="notify" value="1" checked> '.$langs->trans('VereineMeetingChangeNotify').'</label>';
			print '<div class="opacitymedium small">'.$langs->trans('VereineMeetingChangeNotifyHelp').'</div></td></tr>';
		}
		print '</table>';
		print '<div class="center"><input type="submit" class="button button-save" value="'.dol_escape_htmltag($langs->trans('VereineMeetingChangeSave')).'"></div>';
		print '</form>';
	}
	if ($history) {
		print '<div class="div-table-responsive-no-min paddingtop"><table class="noborder centpercent">';
		print '<tr class="liste_titre"><td>'.$langs->trans('Date').'</td><td>'.$langs->trans('VereineMeetingChangeBy').'</td><td>'.$langs->trans('VereineMeetingChangeBefore').'</td>';
		print '<td>'.$langs->trans('VereineMeetingChangeAfter').'</td><td>'.$langs->trans('VereineMeetingChangeNotice').'</td></tr>';
		foreach ($history as $row) {
			print '<tr class="oddeven" data-meeting-change="'.$row['id'].'" data-notified="'.$row['notified'].'" data-letters="'.$row['letters'].'">';
			print '<td class="nowraponall">'.dol_print_date($row['date'], 'dayhour', 'tzuserrel').'</td><td>'.dol_escape_htmltag($row['user']).'</td>';
			foreach (array('old', 'new') as $side) {
				print '<td>'.dol_escape_htmltag($row[$side.'_title']).'<br><span class="opacitymedium">'.vereineFormatDay($row[$side.'_day']).' '.dol_escape_htmltag($row[$side.'_time']).'</span></td>';
			}
			print '<td>';
			if ($row['notified'] + $row['failed'] + $row['letters'] > 0) {
				print $langs->trans('VereineMeetingChangeTold', $row['notified'], $row['letters']);
				print $row['failed'] > 0 ? ' <span class="error">'.$langs->trans('VereineMeetingChangeFailed', $row['failed']).'</span>' : '';
				if ($row['letters'] > 0 && is_file(VereineMeetings::changeLettersPath($meeting['id'], $row['id']))) {
					print '<br><a href="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'&amp;action=changeletters&amp;change='.$row['id'].'&amp;token='.newToken().'">';
					print img_picto('', 'pdf').' '.$langs->trans('VereineMeetingChangeLetters').'</a>';
				}
			} else {
				print '<span class="opacitymedium">'.$langs->trans('VereineMeetingChangeNoNotice').'</span>';
			}
			print '</td></tr>';
		}
		print '</table></div>';
	}
}

/**
 * The steps of a meeting on top of it: what is done, what is next, whether the law or the statutes require it.
 *
 * @param VereineMeetings     $meetings   Meetings
 * @param VereineMinutes      $minutes    Minutes
 * @param VereineSignatures   $signatures Signature runs
 * @param array<string,mixed> $meeting    Meeting to show
 * @param array<string,mixed> $rules      Rules of the statutes
 * @param string              $today      Today as YYYY-MM-DD
 * @return void
 */
function vereineMeetingSteps($meetings, $minutes, $signatures, array $meeting, array $rules, $today)
{
	global $langs;

	$invited = false;
	foreach ($meetings->invitations($meeting['id']) as $invitation) {
		$invited = $invited || !empty($invitation['sent_at']);
	}
	$attendance = $meetings->attendance($meeting['id']);
	$met = (bool) $meetings->votes($meeting['id']);
	foreach ($attendance['rows'] as $row) {
		$met = $met || $row['state'] === VereineAttendanceRules::STATE_PRESENT;
	}
	$versions = $minutes->versions($meeting['id']);
	$final = (bool) $versions;
	$signed = false;
	if ($final) {
		$last = end($versions);
		$run = $signatures->current(VereineSignatureRules::KIND_MINUTES, (int) $last['id']);
		$signed = $run !== null && $run['status'] === VereineSignatures::STATUS_DONE;
	}
	$states = VereineMeetingRules::steps($meeting, array('invited' => $invited, 'met' => $met, 'final' => $final, 'signed' => $signed), $today);
	$anchors = array('plan' => 'vereinemeetingnotes', 'invite' => 'vereinemeetinginvitations', 'meet' => 'vereineattendance', 'minutes' => 'vereinemeetingnotes',
		'close' => 'vereinemeetingminutes');
	$badges = array('done' => 'success', 'now' => 'warning', 'later' => 'secondary');
	print '<div class="paddingbottom" data-meeting-steps="1" style="display: flex; flex-wrap: wrap; gap: 0.5em;">';
	$number = 0;
	foreach (VereineMeetingRules::STEPS as $step) {
		$number++;
		$state = $states[$step];
		$hint = $step === 'invite' && $meeting['kind'] === VereineMeetingRules::KIND_GENERAL
			? $langs->trans('VereineMeetingStepHint_invite_general', (int) $rules['invite_days']) : $langs->trans('VereineMeetingStepHint_'.$step.($step === 'invite' ? '_board' : ''));
		print '<a href="#'.$anchors[$step].'" class="border" style="flex: 1 1 11em; padding: 0.5em 0.7em; border-radius: 4px; text-decoration: none;'.($state === 'now' ? ' border-width: 2px;' : '').'"';
		print ' data-step="'.$step.'" data-state="'.$state.'">';
		print '<div>'.$number.'. <strong>'.$langs->trans('VereineMeetingStep_'.$step).'</strong> '.dolGetBadge($langs->trans('VereineMeetingStepState_'.$state), '', $badges[$state]).'</div>';
		print '<div class="opacitymedium small">'.$hint.'</div></a>';
	}
	print '</div>';
	print '<details class="paddingbottom small" data-glossary="1"><summary>'.$langs->trans('VereineGlossaryTitle').'</summary><ul>';
	foreach (array('quorum', 'majority', 'proxy', 'kinds', 'circular', 'keeper') as $term) {
		print '<li><strong>'.$langs->trans('VereineGlossary_'.$term).'</strong> – '.$langs->trans('VereineGlossaryText_'.$term).'</li>';
	}
	print '</ul></details>';
}

/**
 * The documents of a meeting: proof of the votes, signed proxies, and the count sheet to print.
 *
 * @param VereineMeetingDocs  $docs     Documents
 * @param VereineMeetings     $meetings Meetings
 * @param array<string,mixed> $meeting  Meeting to show
 * @param bool                $canWrite Whether the user may add documents
 * @return void
 */
function vereineMeetingDocuments($docs, $meetings, array $meeting, $canWrite)
{
	global $langs;

	$all = $docs->all($meeting['id']);
	$attendance = $meetings->attendance($meeting['id']);
	$titles = array();
	foreach ($meetings->votes($meeting['id']) as $vote) {
		$titles[$vote['id']] = $vote['title'];
	}
	print '<br>'.load_fiche_titre($langs->trans('VereineMeetingDocsTitle'), '', '', 0, 'vereinemeetingdocs');
	print '<div class="opacitymedium small paddingbottom">'.$langs->trans('VereineMeetingDocsHowTo').'</div>';
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('VereineMeetingDocKind_other').'</td><td>'.$langs->trans('VereineMeetingDocLabel').'</td>';
	print '<td>'.$langs->trans('VereineMeetingDocFile').'</td><td>'.$langs->trans('Date').'</td></tr>';
	if (!$all) {
		print '<tr class="oddeven"><td colspan="4"><span class="opacitymedium">'.$langs->trans('VereineMeetingDocsNone').'</span></td></tr>';
	}
	foreach ($all as $row) {
		$belongs = '';
		if ($row['vote_id'] > 0 && isset($titles[$row['vote_id']])) {
			$belongs = $titles[$row['vote_id']];
		} elseif ($row['member_id'] > 0 && isset($attendance['names'][$row['member_id']])) {
			$belongs = $attendance['names'][$row['member_id']];
		}
		print '<tr class="oddeven" data-document="'.$row['id'].'" data-kind="'.$row['kind'].'" data-vote="'.$row['vote_id'].'" data-member="'.$row['member_id'].'">';
		print '<td>'.$langs->trans('VereineMeetingDocKind_'.$row['kind']).($belongs !== '' ? ' <span class="opacitymedium">('.dol_escape_htmltag($belongs).')</span>' : '').'</td>';
		print '<td>'.dol_escape_htmltag($row['label']).'</td>';
		print '<td><a href="'.$_SERVER['PHP_SELF'].'?action=document&amp;document='.$row['id'].'&amp;token='.newToken().'">'.img_picto('', 'file').' ';
		print dol_escape_htmltag($row['filename']).'</a> <span class="opacitymedium small">'.substr($row['sha'], 0, 8).'</span></td>';
		print '<td class="nowraponall">'.dol_print_date($row['date'], 'dayhour').'</td></tr>';
	}
	print '</table></div>';

	if (!$canWrite) {
		return;
	}
	$represented = array();
	foreach ($attendance['rows'] as $memberId => $row) {
		if ($row['state'] === VereineAttendanceRules::STATE_REPRESENTED) {
			$represented[$memberId] = isset($attendance['names'][$memberId]) ? $attendance['names'][$memberId] : (string) $memberId;
		}
	}
	if ($represented) {
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingdocs" name="vereinemeetingproxy" enctype="multipart/form-data" class="paddingtop">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="updoc">';
		print '<input type="hidden" name="kind" value="'.VereineMeetingDocRules::KIND_PROXY.'">';
		print '<span class="paddingright">'.$langs->trans('VereineMeetingDocProxyUpload').'</span>';
		print '<select name="object">';
		foreach ($represented as $memberId => $name) {
			print '<option value="'.((int) $memberId).'">'.dol_escape_htmltag($name).'</option>';
		}
		print '</select> <input type="text" name="label" class="width100" maxlength="255" value="'.dol_escape_htmltag($langs->transnoentitiesnoconv('VereineMeetingDocProxy')).'"> ';
		print '<input type="file" name="doc_file" accept="application/pdf,image/jpeg,image/png"> ';
		print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineMeetingDocUpload')).'">';
		print '</form>';
	}
	print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingdocs" name="vereinemeetingdoc" enctype="multipart/form-data" class="paddingtop">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="updoc">';
	print '<input type="hidden" name="kind" value="'.VereineMeetingDocRules::KIND_OTHER.'">';
	print '<span class="paddingright">'.$langs->trans('VereineMeetingDocKind_other').'</span>';
	print '<input type="text" name="label" class="width200" maxlength="255" placeholder="'.dol_escape_htmltag($langs->trans('VereineMeetingDocLabel')).'"> ';
	print '<input type="file" name="doc_file" accept="application/pdf,image/jpeg,image/png"> ';
	print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineMeetingDocUpload')).'">';
	print '</form>';
	print '<div class="opacitymedium small paddingbottom">'.$langs->trans('VereineMeetingDocFileHelp').'</div>';

	// The count sheet to print before the meeting; it comes back filled in and is uploaded as proof.
	print '<br>'.load_fiche_titre($langs->trans('VereineMeetingDocSheet'), '', '', 0, 'vereinemeetingsheet');
	print '<div class="opacitymedium small paddingbottom">'.$langs->trans('VereineMeetingDocSheetHowTo').'</div>';
	print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingsheet" name="vereinemeetingsheet">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="countsheet">';
	print '<table class="border centpercent">';
	print '<tr><td class="titlefieldcreate">'.$langs->trans('VereineVoteItem').'</td><td><select name="item"><option value="0"></option>';
	foreach ($meeting['agenda'] as $index => $item) {
		print '<option value="'.($index + 1).'">'.($index + 1).'. '.dol_escape_htmltag($item).'</option>';
	}
	print '</select></td></tr>';
	print '<tr><td class="fieldrequired"><label for="question">'.$langs->trans('VereineMeetingDocSheetQuestionField').'</label></td>';
	print '<td><input type="text" id="question" name="question" class="minwidth300" maxlength="255" value=""></td></tr>';
	print '<tr><td class="tdtop"><label for="candidates">'.$langs->trans('VereineMeetingDocSheetCandidatesField').'</label></td>';
	print '<td><textarea id="candidates" name="candidates" rows="3" class="centpercent"></textarea></td></tr>';
	print '<tr><td><label for="rows">'.$langs->trans('VereineMeetingDocSheetRows').'</label></td>';
	print '<td><input type="number" id="rows" name="rows" class="width50" min="1" max="'.VereineMeetingDocRules::SHEET_ROWS_MAX.'" value="'.VereineMeetingDocRules::SHEET_ROWS.'"></td></tr>';
	print '</table><div class="center"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('VereineMeetingDocSheetBuild')).'"></div>';
	print '</form>';
}

/**
 * The texts of the agenda items for the minutes, with the real numbers once the meeting was invited to.
 *
 * @param VereineMeetings     $meetings Meetings
 * @param array<string,mixed> $meeting  Meeting to show
 * @param bool                $canWrite Whether the user may change the texts
 * @return void
 */
function vereineMeetingNotes($meetings, array $meeting, $canWrite)
{
	global $langs, $user, $db;

	$register = new VereineResolutions($db);
	$agreements = array();
	$names = array();
	foreach ($meetings->members($meeting['day']) as $member) {
		$names[$member['id']] = $member['name'];
	}
	foreach ($register->tasks(0, $meeting['id']) as $task) {
		$agreements[$task['item']][] = $task;
	}

	$planned = $meeting['status'] === VereineMeetingRules::STATUS_PLANNED;
	print '<br>'.load_fiche_titre($langs->trans('VereineMinutesTitle'), '', '', 0, 'vereinemeetingnotes');
	print '<div class="opacitymedium small paddingbottom">'.$langs->trans($planned ? 'VereineMinutesHowToPlanned' : 'VereineMinutesHowTo');
	if (!empty($user->admin)) {
		print ' <a href="'.dol_buildpath('/vereine/admin/meetings.php', 1).'">'.$langs->trans('VereineMinutesTemplatesLink').'</a>';
	}
	print '</div>';
	if ($canWrite) {
		vereinePlaceholderList(array('minutes', 'association'), (new VereinePlaceholders($db))->associationValues());
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingnotes" name="vereinemeetingnotes">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="savenotes">';
	}
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td class="width25p">'.$langs->trans('VereineVoteItem').'</td><td>'.$langs->trans('VereineMinutesItemKind').'</td>';
	print '<td>'.$langs->trans('VereineMinutesText').'</td></tr>';
	foreach ($meetings->items($meeting, $langs) as $item) {
		print '<tr class="oddeven tdtop" data-note="'.$item['item'].'" data-stored="'.($item['stored'] ? 1 : 0).'" data-item-kind="'.$item['kind'].'">';
		print '<td>'.$item['item'].'. '.dol_escape_htmltag($item['title']).'</td><td class="nowraponall">';
		if ($canWrite) {
			print '<select name="kind['.$item['item'].']">';
			foreach (VereineMinutesRules::ITEM_KINDS as $kind) {
				print '<option value="'.$kind.'"'.($item['kind'] === $kind ? ' selected' : '').'>'.$langs->trans('VereineMinutesItemKind_'.$kind).'</option>';
			}
			print '</select>';
		} else {
			print $langs->trans('VereineMinutesItemKind_'.$item['kind']);
		}
		print '</td><td>';
		if ($canWrite) {
			print '<textarea name="note['.$item['item'].']" rows="3" class="centpercent">'.dol_escape_htmltag($item['text'], 0, 1).'</textarea>';
		}
		// The preview only helps where placeholders become real numbers; a plain text would stand there twice.
		if (!$planned && $item['filled'] !== '' && $item['filled'] !== $item['text']) {
			print '<div class="'.($canWrite ? 'opacitymedium small paddingtop ' : '').'" data-note-preview="'.$item['item'].'">'.nl2br(dol_escape_htmltag($item['filled'], 0, 1)).'</div>';
		} elseif (!$canWrite) {
			print nl2br(dol_escape_htmltag($item['text'], 0, 1));
		}
		foreach (isset($agreements[$item['item']]) ? $agreements[$item['item']] : array() as $task) {
			print '<div class="paddingtop small" data-agreement="'.$task['id'].'" data-done="'.($task['done'] !== '' ? 1 : 0).'">'.img_picto('', 'user').' ';
			print $langs->trans('VereineAgreementLine', dol_escape_htmltag(isset($names[$task['member_id']]) ? $names[$task['member_id']] : (string) $task['member_id']),
				dol_escape_htmltag($task['label']), $task['deadline'] !== '' ? vereineFormatDay($task['deadline']) : $langs->transnoentitiesnoconv('VereineAgreementNoDeadline'));
			if ($task['done'] !== '') {
				print ' '.dolGetBadge($langs->trans('VereineResolutionTaskDone'), '', 'success');
			}
			print '</div>';
		}
		print '</td></tr>';
	}
	print '</table></div>';
	print '<div class="opacitymedium small paddingtop">'.$langs->trans('VereineMinutesItemKindHelp').'</div>';
	if ($canWrite) {
		print '<div class="center"><input type="submit" class="button button-save" value="'.dol_escape_htmltag($langs->trans('VereineMinutesSave')).'"></div>';
		print '</form>';

		// Who does what until when: an agreement, without a vote. A vote on the same item takes it over.
		print '<br>'.load_fiche_titre($langs->trans('VereineAgreementTitle'), '', '', 0, 'vereinemeetingagreement');
		print '<div class="opacitymedium small paddingbottom">'.$langs->trans('VereineAgreementHowTo').'</div>';
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingnotes" name="vereinemeetingagreement">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="addagreement">';
		print '<table class="border centpercent">';
		print '<tr><td class="titlefieldcreate fieldrequired">'.$langs->trans('VereineVoteItem').'</td><td><select name="agreement_item">';
		foreach (array_values($meeting['agenda']) as $index => $title) {
			print '<option value="'.($index + 1).'">'.($index + 1).'. '.dol_escape_htmltag($title).'</option>';
		}
		print '</select></td></tr>';
		print '<tr><td class="fieldrequired tdtop">'.$langs->trans('VereineAgreementWho').'</td><td><select name="agreement_members[]" multiple size="5" class="minwidth300">';
		foreach ($names as $memberId => $name) {
			print '<option value="'.((int) $memberId).'">'.dol_escape_htmltag($name).'</option>';
		}
		print '</select><div class="opacitymedium small">'.$langs->trans('VereineAgreementWhoHelp').'</div></td></tr>';
		print '<tr><td class="fieldrequired">'.$langs->trans('VereineAgreementWhat').'</td>';
		print '<td><input type="text" name="agreement_label" class="minwidth300" maxlength="255" value=""></td></tr>';
		print '<tr><td>'.$langs->trans('VereineAgreementUntil').'</td><td><input type="date" name="agreement_deadline" value=""></td></tr>';
		print '</table><div class="center"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('VereineAgreementSave')).'"></div></form>';
	}
}

/**
 * The minutes of a meeting: who presided and kept them, the draft, the final versions with their signatures.
 *
 * @param VereineMinutes      $minutes    Minutes store
 * @param VereineSignatures   $signatures Signature store
 * @param array<string,mixed> $meeting    Meeting to show
 * @param bool                $canWrite   Whether the user may change the minutes
 * @return void
 */
function vereineMeetingMinutes($minutes, $signatures, array $meeting, $canWrite)
{
	global $langs;

	$roles = $minutes->roles($meeting);
	$versions = $minutes->versions($meeting['id']);
	$day = dol_print_date(dol_now(), '%Y-%m-%d', 'tzserver');
	print '<br>'.load_fiche_titre($langs->trans('VereineMinutesPdfSection'), '', '', 0, 'vereinemeetingminutes');
	print '<div class="opacitymedium small paddingbottom">'.$langs->trans('VereineMinutesPdfHowTo').'</div>';
	if ($meeting['status'] !== VereineMeetingRules::STATUS_PLANNED) {
		$meetingsOfMinutes = new VereineMeetings($minutes->db);
		$open = array();
		foreach ($meetingsOfMinutes->items($meeting, $langs) as $item) {
			if (VereineMinutesRules::votes($item['kind']) && !$item['voted']) {
				$open[] = $item['item'].'. '.$item['title'];
			}
		}
		if ($open) {
			print '<div class="warning" data-decisions-without-vote="'.count($open).'">'.$langs->trans('VereineMinutesDecisionsWithoutVote').' ';
			print dol_escape_htmltag(implode('; ', $open)).'</div>';
		}
	}
	if ($canWrite) {
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingminutes" name="vereinemeetingroles">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="saveroles">';
	}
	print '<table class="border centpercent" data-minutes="'.$meeting['id'].'" data-versions="'.count($versions).'" data-suggested="'.($roles['suggested'] ? 1 : 0).'">';
	foreach (array('chair' => 'VereineMinutesChair', 'keeper' => 'VereineMinutesKeeper') as $role => $label) {
		print '<tr><td class="titlefieldcreate">'.$langs->trans($label).'</td><td>';
		if ($canWrite) {
			print '<select name="'.$role.'" data-role="'.$role.'"><option value="0"></option>';
			foreach ($roles['names'] as $memberId => $name) {
				print '<option value="'.$memberId.'"'.($roles[$role] === $memberId ? ' selected' : '').'>'.dol_escape_htmltag($name).'</option>';
			}
			print '</select>';
		} else {
			print dol_escape_htmltag(isset($roles['names'][$roles[$role]]) ? $roles['names'][$roles[$role]] : $langs->trans('VereineMinutesNobody'));
		}
		print '</td></tr>';
	}
	if ($canWrite) {
		print '<tr><td></td><td><input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineMinutesRolesSave')).'">';
		if ($roles['suggested']) {
			print ' <span class="opacitymedium small">'.$langs->trans('VereineMinutesRolesSuggested').'</span>';
		}
		print '</td></tr>';
	}
	print '</table>';
	if ($canWrite) {
		print '</form>';
		print '<div class="paddingtop">';
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'" name="vereinemeetingdraft" class="inline-block paddingright">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="draft">';
		print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineMinutesDraftButton')).'">';
		print '</form>';
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingminutes" name="vereinemeetingfinalize" class="inline-block">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="finalize">';
		print '<label>'.$langs->trans('VereineMinutesApprovedOn').' <input type="date" name="approved_on" value="'.$day.'"></label> ';
		print '<input type="text" name="note" class="minwidth200" maxlength="255" placeholder="'.dol_escape_htmltag($langs->trans('VereineMinutesApprovedNote')).'"> ';
		print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineMinutesFinalize')).'">';
		print '</form></div>';
	}
	print '<div class="div-table-responsive-no-min paddingtop"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('VereineMinutesVersion').'</td><td>'.$langs->trans('VereineMinutesApprovedOn').'</td>';
	print '<td>'.$langs->trans('VereineSignatureTitle').'</td><td>'.$langs->trans('VereineMinutesSendTitle').'</td><td></td></tr>';
	if (!$versions) {
		print '<tr class="oddeven"><td colspan="5"><span class="opacitymedium">'.$langs->trans('VereineMinutesNoVersion').'</span></td></tr>';
	}
	foreach ($versions as $version) {
		$file = VereineMinutes::path($version);
		print '<tr class="oddeven tdtop" data-version="'.$version['id'].'" data-number="'.$version['version'].'">';
		print '<td>'.$version['version'].'<div class="opacitymedium small">'.dol_escape_htmltag(substr($version['doc_sha'], 0, 16)).'</div></td>';
		print '<td>'.($version['approved_on'] !== '' ? vereineFormatDay($version['approved_on']) : '<span class="opacitymedium">'.$langs->trans('VereineMinutesNotApproved').'</span>');
		print ($version['note'] !== '' ? '<div class="opacitymedium small">'.dol_escape_htmltag($version['note']).'</div>' : '').'</td><td>';
		vereineSignatureBlock($signatures, VereineSignatureRules::KIND_MINUTES, $version['id'], $file, $canWrite, 'vereinemeetingminutes');
		print '</td><td>';
		foreach (array(VereineMinutes::AUDIENCE_BOARD => 'sent_board', VereineMinutes::AUDIENCE_MEMBERS => 'sent_members') as $audience => $field) {
			print '<div data-sent="'.$audience.'" data-when="'.($version[$field] > 0 ? 1 : 0).'">';
			if ($version[$field] > 0) {
				print $langs->trans('VereineMinutesSentOn', $langs->transnoentitiesnoconv('VereineMinutesAudience_'.$audience), dol_print_date($version[$field], 'dayhour', 'tzuserrel'));
			} elseif ($canWrite && $file !== '') {
				print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingminutes" name="vereinesend'.$audience.$version['id'].'">';
				print '<input type="hidden" name="token" value="'.newToken().'">';
				print '<input type="hidden" name="action" value="sendminutes">';
				print '<input type="hidden" name="version" value="'.$version['id'].'">';
				print '<input type="hidden" name="audience" value="'.$audience.'">';
				print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineMinutesSend_'.$audience)).'">';
				print '</form>';
			}
			print '</div>';
		}
		print '</td><td class="right">';
		if ($file !== '') {
			print '<a href="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'&amp;action=minutes&amp;version='.$version['id'].'&amp;token='.newToken().'">';
			print img_picto('', 'pdf').' '.dol_escape_htmltag($version['filename']).'</a>';
		}
		print '</td></tr>';
	}
	print '</table></div>';
}

$meeting = $id > 0 ? $meetings->fetch($id) : null;
if ($id > 0 && $meeting === null) {
	print '<div class="error">'.$langs->trans('VereineMeetingUnknown').'</div>';
	llxFooter();
	$db->close();
	exit;
}

if ($meeting === null) {
	print load_fiche_titre($langs->trans('VereineMeetingsTitle'), '', 'fa-landmark');
	print '<div class="info" data-meetings-howto="1"><ul>';
	foreach (array('VereineMeetingsHowToWho', 'VereineMeetingsHowToWhen', 'VereineMeetingsHowToProof') as $line) {
		print '<li>'.$langs->trans($line).'</li>';
	}
	print '</ul></div>';
	$overdue = VereineMeetingRules::generalOverdue($meetings->lastGeneral($today), $today, $rules);
	if ($overdue !== '') {
		print '<div class="warning" data-general-overdue="'.$overdue.'">'.$langs->trans('VereineMeetingGeneralOverdue_'.$overdue, vereineFormatDay($meetings->lastGeneral($today))).'</div>';
	}
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('VereineMeetingWhen').'</td><td>'.$langs->trans('VereineMeetingKind').'</td><td>'.$langs->trans('VereineMeetingTitle').'</td>';
	print '<td>'.$langs->trans('Status').'</td></tr>';
	$all = $meetings->fetchAll();
	if (!$all) {
		print '<tr class="oddeven"><td colspan="4"><span class="opacitymedium">'.$langs->trans('VereineMeetingsNone').'</span></td></tr>';
	}
	foreach ($all as $row) {
		print '<tr class="oddeven" data-meeting="'.$row['id'].'" data-kind="'.$row['kind'].'" data-status="'.$row['status'].'">';
		print '<td>'.vereineFormatDay($row['day']).' '.dol_escape_htmltag($row['time']).'</td><td>'.$langs->trans('VereineMeetingKind_'.$row['kind']).'</td>';
		print '<td><a href="'.$_SERVER['PHP_SELF'].'?id='.$row['id'].'">'.dol_escape_htmltag($row['title']).'</a></td>';
		print '<td>'.dolGetBadge($langs->trans('VereineMeetingStatus_'.$row['status']), '', $row['status'] === VereineMeetingRules::STATUS_CANCELLED ? 'secondary' : 'info').'</td></tr>';
	}
	print '</table></div><br>';
	if ($canWrite) {
		print load_fiche_titre($langs->trans('VereineMeetingNew'), '', '', 0, 'vereinemeetingnew');
		$template = GETPOST('template', 'aZ09');
		print '<div class="paddingbottom" data-templates="1">'.$langs->trans('VereineMeetingFromTemplate');
		foreach (VereineMeetingRules::KINDS as $kind) {
			print ' <a class="button smallpaddingimp marginleftonly" href="'.$_SERVER['PHP_SELF'].'?template='.$kind.'#vereinemeetingnew" data-template-link="'.$kind.'">';
			print $langs->trans('VereineMeetingKind_'.$kind).'</a>';
		}
		print '</div>';
		$source = $entered === null && GETPOSTINT('copy') > 0 ? $meetings->fetch(GETPOSTINT('copy')) : null;
		if ($source !== null) {
			// A copy, to plan a meeting anew with another title, kind or day (#266); a day gone by becomes the next possible one.
			$entered = VereineMeetingRules::normalize(array('kind' => $source['kind'], 'title' => $source['title'],
				'day' => $source['day'] >= $today ? $source['day'] : VereineMeetingRules::addDays($today, (int) $rules['invite_days']),
				'time' => $source['time'], 'place' => $source['place'], 'format' => $source['format'], 'access' => $source['access'],
				'agenda' => implode("\n", $source['agenda'])));
			print '<div class="info" data-meeting-copy="'.((int) $source['id']).'">'.$langs->trans('VereineMeetingCopyOf', dol_escape_htmltag($source['title'])).'</div>';
		}
		if ($entered === null && in_array($template, VereineMeetingRules::KINDS, true)) {
			$entered = VereineMeetingRules::normalize(array('kind' => $template, 'title' => $langs->transnoentitiesnoconv('VereineMeetingKind_'.$template).' '.substr($today, 0, 4),
				'day' => VereineMeetingRules::addDays($today, $template === VereineMeetingRules::KIND_GENERAL ? (int) $rules['invite_days'] : 1),
				'agenda' => implode("\n", VereineMinutesRules::agenda($meetings->templates(), $template))));
		}
		$suggested = VereineMeetingRules::normalize(array('day' => VereineMeetingRules::addDays($today, (int) $rules['invite_days'])));
		vereineMeetingForm($entered !== null ? $entered : $suggested, 0, $register->openTasks(), (new VereineArrears($db))->waiting());
	}
	llxFooter();
	$db->close();
	exit;
}

// One meeting.
print load_fiche_titre(dol_escape_htmltag($meeting['title']), '<a href="'.$_SERVER['PHP_SELF'].'">'.$langs->trans('BackToList').'</a>', 'fa-landmark');
$inviteBy = VereineMeetingRules::inviteBy($meeting, $rules);
$motionsBy = VereineMeetingRules::motionsBy($meeting, $rules);
$late = $meeting['status'] === VereineMeetingRules::STATUS_PLANNED && $inviteBy !== '' && $today > $inviteBy;
if ($meeting['status'] !== VereineMeetingRules::STATUS_CANCELLED) {
	vereineMeetingSteps($meetings, $minutes, $signatures, $meeting, $rules, $today);
}
print '<table class="border centpercent" data-meeting-card="'.$meeting['id'].'" data-kind="'.$meeting['kind'].'" data-status="'.$meeting['status'].'" data-invite-by="'.$inviteBy.'" data-late="'.($late ? 1 : 0).'">';
print '<tr><td class="titlefield">'.$langs->trans('VereineMeetingKind').'</td><td>'.$langs->trans('VereineMeetingKind_'.$meeting['kind']).'</td></tr>';
print '<tr><td>'.$langs->trans('VereineMeetingWhen').'</td><td>'.vereineFormatDay($meeting['day']).' '.dol_escape_htmltag($meeting['time']).'</td></tr>';
print '<tr><td>'.$langs->trans('VereineMeetingFormat').'</td><td>'.$langs->trans('VereineMeetingFormat_'.$meeting['format']).($meeting['place'] !== '' ? ', '.dol_escape_htmltag($meeting['place']) : '').'</td></tr>';
if ($meeting['access'] !== '') {
	print '<tr><td>'.$langs->trans('VereineMeetingAccess').'</td><td>'.nl2br(dol_escape_htmltag($meeting['access'], 0, 1)).'</td></tr>';
}
print '<tr><td class="tdtop">'.$langs->trans('VereineMeetingAgenda').'</td><td><ol>';
foreach ($meeting['agenda'] as $item) {
	print '<li>'.dol_escape_htmltag($item).'</li>';
}
print '</ol></td></tr>';
print '<tr><td>'.$langs->trans('Status').'</td><td>'.$langs->trans('VereineMeetingStatus_'.$meeting['status']);
if ($meeting['started_at'] > 0) {
	print ' <span class="opacitymedium" data-meeting-started="1">'.$langs->trans('VereineMeetingStartedAt', dol_print_date($meeting['started_at'], 'hour', 'tzuserrel'));
	print $meeting['ended_at'] > 0 ? ', '.$langs->trans('VereineMeetingEndedAt', dol_print_date($meeting['ended_at'], 'hour', 'tzuserrel')) : '';
	print '</span>';
}
print '</td></tr>';
if ($inviteBy !== '') {
	print '<tr><td>'.$langs->trans('VereineMeetingInviteBy').'</td><td>'.vereineFormatDay($inviteBy).' <span class="opacitymedium small">'.$langs->trans('VereineMeetingInviteByHelp', $rules['invite_days']).'</span></td></tr>';
}
if ($motionsBy !== '') {
	print '<tr><td>'.$langs->trans('VereineMeetingMotionsBy').'</td><td>'.vereineFormatDay($motionsBy).'</td></tr>';
}
print '</table>';
// What can be done with the meeting, at the top where it is found (#266).
if ($canWrite) {
	if ($action === 'delete') {
		print (new Form($db))->formconfirm($_SERVER['PHP_SELF'].'?id='.$meeting['id'], $langs->trans('VereineMeetingDelete'),
			$langs->trans('VereineMeetingDeleteQuestion', $meeting['title']), 'confirm_delete', '', 0, 1);
	}
	$records = $meetings->records($meeting['id']);
	$deleteRefused = VereineMeetingRules::deletable($meeting['status'], $records);
	print '<div class="tabsAction" data-meeting-actions="'.$meeting['id'].'">';
	if ($meeting['status'] === VereineMeetingRules::STATUS_PLANNED) {
		print '<a class="butAction" href="#vereinemeetingedit">'.$langs->trans('VereineMeetingEdit').'</a>';
	} elseif ($meeting['status'] !== VereineMeetingRules::STATUS_CANCELLED) {
		// Title, day and time still change after the invitation; final minutes keep them as they say (#290).
		$changeRefused = array_diff(VereineMeetingRules::changeRefused($meeting, array('title' => array('', '')), $records['minutes'] > 0, $records['resolutions']),
			array('VereineMeetingChangeErrorNothing'));
		if (!$changeRefused) {
			print '<a class="butAction" href="#vereinemeetingchange" data-meeting-change-link="1">'.$langs->trans('VereineMeetingChangeAction').'</a>';
		} else {
			$why = implode(' ', array_map(array($langs, 'transnoentitiesnoconv'), $changeRefused));
			print '<span class="butActionRefused classfortooltip" title="'.dol_escape_htmltag($why).'" data-meeting-change-link="0">'.$langs->trans('VereineMeetingChangeAction').'</span>';
		}
	}
	if ($meeting['status'] === VereineMeetingRules::STATUS_INVITED) {
		// Begun, the meeting is ended rather than marked held; not begun yet, it can still be called off (#271).
		$moves = $meeting['started_at'] > 0 ? array('held' => 'VereineMeetingEnd')
			: array('begin' => 'VereineMeetingBegin', 'held' => 'VereineMeetingMarkHeld', 'cancel' => 'VereineMeetingMarkCancelled');
		foreach ($moves as $status => $label) {
			print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'" name="vereinemeeting'.$status.'" class="inline-block">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<input type="hidden" name="action" value="'.$status.'">';
			print '<input type="submit" class="butAction" value="'.dol_escape_htmltag($langs->trans($label)).'">';
			print '</form>';
		}
	}
	print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?copy='.$meeting['id'].'#vereinemeetingnew" data-meeting-copy-link="1">'.$langs->trans('VereineMeetingCopy').'</a>';
	if ($meeting['status'] === VereineMeetingRules::STATUS_PLANNED || $meeting['status'] === VereineMeetingRules::STATUS_CANCELLED) {
		if (!$deleteRefused) {
			print '<a class="butActionDelete" href="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'&amp;action=delete&amp;token='.newToken().'" data-meeting-delete="1">'.$langs->trans('Delete').'</a>';
		} else {
			$why = implode(' ', array_map(array($langs, 'transnoentitiesnoconv'), $deleteRefused));
			print '<span class="butActionRefused classfortooltip" title="'.dol_escape_htmltag($why).'" data-meeting-delete="0">'.$langs->trans('Delete').'</span>';
		}
	}
	print '</div>';
	if ($deleteRefused && $meeting['status'] !== VereineMeetingRules::STATUS_HELD && $meeting['status'] !== VereineMeetingRules::STATUS_INVITED) {
		print '<div class="opacitymedium small" data-meeting-delete-why="1">'.dol_escape_htmltag(implode(' ', array_map(array($langs, 'transnoentitiesnoconv'), $deleteRefused))).'</div>';
	}
}
if ($late) {
	print '<div class="warning">'.$langs->trans('VereineMeetingLate', vereineFormatDay($inviteBy)).'</div>';
}
$missing = VereineMinutesRules::missing($meetings->templates(), $meeting['kind'], $meeting['agenda']);
if ($missing && $meeting['status'] !== VereineMeetingRules::STATUS_CANCELLED) {
	print '<div class="warning" data-missing-items="'.count($missing).'">'.$langs->trans('VereineMeetingMissingItems').'<ul>';
	foreach ($missing as $title) {
		print '<li>'.dol_escape_htmltag($title).'</li>';
	}
	print '</ul></div>';
}
print '<br>';

if ($meeting['status'] === VereineMeetingRules::STATUS_PLANNED) {
	$recipients = $meetings->recipients($meeting);
	$byChannel = array(VereineMeetingRules::CHANNEL_EMAIL => 0, VereineMeetingRules::CHANNEL_LETTER => 0);
	foreach ($recipients as $recipient) {
		$byChannel[$recipient['channel']]++;
	}
	print load_fiche_titre($langs->trans('VereineMeetingRecipients'), '', '', 0, 'vereinemeetingrecipients');
	print '<div class="info">'.$langs->trans('VereineMeetingRecipientsHelp_'.$meeting['kind'], count($recipients), $byChannel['email'], $byChannel['letter']).'</div>';
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('Name').'</td><td>'.$langs->trans('Email').'</td><td>'.$langs->trans('VereineMeetingChannel').'</td>';
	print '<td>'.$langs->trans('VereineMeetingVoting').'</td></tr>';
	foreach ($recipients as $recipient) {
		print '<tr class="oddeven" data-recipient="'.$recipient['member_id'].'" data-channel="'.$recipient['channel'].'" data-voting="'.($recipient['voting'] ? 1 : 0).'">';
		print '<td>'.dol_escape_htmltag($recipient['name']).'</td><td>'.dol_escape_htmltag($recipient['email']).'</td>';
		print '<td>'.$langs->trans('VereineMeetingChannel_'.$recipient['channel']).'</td><td>'.yn($recipient['voting']).'</td></tr>';
	}
	print '</table></div>';
	if ($recipients) {
		// Exactly the e-mail the first recipient will get, so nothing surprises after sending.
		$preview = $meetings->invitationText($meeting, $recipients[0], $rules, $langs);
		print '<details class="paddingtop" data-invitation-preview="1"><summary>'.$langs->trans('VereineMeetingPreview', dol_escape_htmltag($recipients[0]['name'])).'</summary>';
		print '<div class="border" style="padding: 0.8em; white-space: pre-wrap;">'.dol_escape_htmltag($preview, 0, 1).'</div></details>';
	}
	vereineMeetingNotes($meetings, $meeting, $canWrite);
	if ($canWrite) {
		print '<br>';
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'" name="vereinemeetinginvite" class="center paddingtop">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="invite">';
		print '<label><input type="checkbox" name="checked" value="1"> '.$langs->trans('VereineMeetingChecked').'</label> ';
		print '<input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('VereineMeetingInvite')).'">';
		print '</form><br>';
		print load_fiche_titre($langs->trans('VereineMeetingEdit'), '', '', 0, 'vereinemeetingedit');
		vereineMeetingForm($entered !== null ? $entered : $meeting, $meeting['id']);
	}
	vereineMeetingChanges($meetings, $meeting, null, $canWrite);
} else {
	print load_fiche_titre($langs->trans('VereineMeetingInvitations'), '', '', 0, 'vereinemeetinginvitations');
	$invitations = $meetings->invitations($meeting['id']);
	$failed = array_filter($invitations, function ($invitation) {
		return $invitation['channel'] === VereineMeetingRules::CHANNEL_EMAIL && !$invitation['sent_at'];
	});
	if ($failed) {
		// Nobody reached is not an invited meeting, whatever the status says.
		$key = count($failed) === count($invitations) ? 'VereineMeetingNobodyReached' : 'VereineMeetingSomeNotReached';
		print '<div class="error" data-invitations-failed="'.count($failed).'">'.$langs->trans($key, count($failed)).' ';
		print dol_escape_htmltag(VereineMail::describe((string) current($failed)['error'], $langs)).'</div>';
		if ($canWrite) {
			print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetinginvitations" name="vereinemeetingresend" class="paddingbottom">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<input type="hidden" name="action" value="resend">';
			print '<input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('VereineMeetingResend', count($failed))).'"> ';
			print '<span class="opacitymedium small">'.$langs->trans('VereineMeetingResendHelp', dol_escape_htmltag(VereineMail::sender())).'</span>';
			print '</form>';
		}
	}
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('Name').'</td><td>'.$langs->trans('VereineMeetingChannel').'</td><td>'.$langs->trans('VereineMeetingSentAt').'</td>';
	print '<td>'.$langs->trans('VereineMeetingVoting').'</td></tr>';
	foreach ($invitations as $invitation) {
		print '<tr class="oddeven" data-invited="'.$invitation['member_id'].'" data-channel="'.$invitation['channel'].'" data-sent="'.($invitation['sent_at'] ? 1 : 0).'"';
		print ' data-attempts="'.$invitation['attempts'].'">';
		print '<td>'.dol_escape_htmltag($invitation['name']).($invitation['email'] !== '' ? ' <span class="opacitymedium">'.dol_escape_htmltag($invitation['email']).'</span>' : '').'</td>';
		print '<td>'.$langs->trans('VereineMeetingChannel_'.$invitation['channel']).'</td><td>';
		if ($invitation['sent_at']) {
			print dol_print_date($invitation['sent_at'], 'dayhour', 'tzuserrel');
			if ($invitation['attempts'] > 1) {
				print ' <span class="opacitymedium small">'.$langs->trans('VereineMeetingAttempt', $invitation['attempts']).'</span>';
			}
		} else {
			// The answer of the mail server in plain words; the original stays below, with its line breaks.
			print '<span class="error" data-mail-error="'.dol_escape_htmltag(VereineMailRules::explain($invitation['error'])['cause']).'">';
			print dol_escape_htmltag(VereineMail::describe($invitation['error'], $langs)).'</span>';
			print '<details class="small opacitymedium"><summary>'.$langs->trans('VereineMailAnswer').'</summary>';
			print nl2br(dol_escape_htmltag(VereineMailRules::readable($invitation['error']), 0, 1)).'</details>';
		}
		print '</td><td>'.yn($invitation['voting']).'</td></tr>';
	}
	print '</table></div>';
	if (is_file(VereineMeetings::lettersPath($meeting['id']))) {
		print '<div class="paddingtop"><a href="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'&amp;action=letters&amp;token='.newToken().'">'.img_picto('', 'pdf').' '.$langs->trans('VereineMeetingLetters').'</a></div>';
	}
	// What members answered through an application, and their motions for the agenda (#159).
	$portal = (new VereineMeetingPortal($db))->forMeeting($meeting['id']);
	if (array_sum($portal['responses']) > 0 || $portal['motions']) {
		print '<br>'.load_fiche_titre($langs->trans('VereineMeetingPortalTitle'), '', '', 0, 'vereinemeetingportal');
		print '<div class="paddingbottom" data-responses="'.$portal['responses']['yes'].'-'.$portal['responses']['no'].'-'.$portal['responses']['maybe'].'">'
			.$langs->trans('VereineMeetingResponses', $portal['responses']['yes'], $portal['responses']['no'], $portal['responses']['maybe']).'</div>';
		if ($portal['motions']) {
			print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
			print '<tr class="liste_titre"><td>'.$langs->trans('VereineMotion').'</td><td>'.$langs->trans('Member').'</td><td>'.$langs->trans('VereineMotionReceived').'</td><td></td></tr>';
			foreach ($portal['motions'] as $motion) {
				print '<tr class="oddeven" data-motion="'.$motion['id'].'" data-motion-status="'.$motion['status'].'" data-motion-late="'.($motion['late'] ? 1 : 0).'">';
				print '<td><strong>'.dol_escape_htmltag($motion['title']).'</strong><br><span class="small">'.dol_nl2br(dol_escape_htmltag($motion['text'])).'</span></td>';
				print '<td>'.dol_escape_htmltag($motion['name']).'</td><td class="nowraponall">'.vereineFormatDay(substr($motion['received_at'], 0, 10))
					.($motion['late'] ? ' '.dolGetBadge($langs->trans('VereineMotionLate'), '', 'warning') : '').'</td><td class="right nowraponall">';
				if ($motion['status'] !== 'received') {
					print $langs->trans('VereineMotionState_'.$motion['status']);
				} elseif ($canWrite) {
					foreach (array('accepted', 'rejected') as $state) {
						print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'" name="vereinemotion'.$motion['id'].$state.'" class="inline-block">';
						print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="decidemotion">';
						print '<input type="hidden" name="motion" value="'.$motion['id'].'"><input type="hidden" name="state" value="'.$state.'">';
						print '<input type="submit" class="button smallpaddingimp" value="'.dol_escape_htmltag($langs->trans('VereineMotionDecide_'.$state)).'"></form> ';
					}
				}
				print '</td></tr>';
			}
			print '</table></div>';
		}
		print '<div class="opacitymedium small">'.$langs->trans('VereineMeetingPortalHowTo').'</div>';
	}
	// Attendance, proxies and quorum.
	$attendance = $meetings->attendance($meeting['id']);
	$at = GETPOST('at', 'alpha');
	$at = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $at) ? $at : '';
	$quorum = VereineAttendanceRules::quorum($meeting['kind'], $attendance['rows'], $attendance['voting'], $rules, $at);
	print '<br>'.load_fiche_titre($langs->trans('VereineAttendance'), '', '', 0, 'vereineattendance');
	print '<div class="opacitymedium small paddingbottom">'.$langs->trans('VereineAttendanceHowTo_'.($meeting['kind'] === VereineMeetingRules::KIND_BOARD ? 'board' : 'general')).'</div>';
	$beforeDay = $today < $meeting['day'] && !$quorum['reached'];
	if ($beforeDay) {
		print '<div class="opacitymedium" data-quorum-before-day="1">'.$langs->trans('VereineAttendanceBeforeDay', vereineFormatDay($meeting['day'])).'</div>';
	}
	print '<div class="'.($quorum['reached'] ? 'ok' : ($beforeDay ? 'opacitymedium' : 'warning')).'" data-quorum-reached="'.($quorum['reached'] ? 1 : 0).'" data-votes="'.$quorum['votes'].'" data-present="'.$quorum['present'].'"';
	print ' data-represented="'.$quorum['represented'].'" data-eligible="'.$quorum['eligible'].'" data-required="'.$quorum['required'].'" data-at="'.$at.'">';
	print $langs->trans($quorum['reached'] ? 'VereineAttendanceReached' : 'VereineAttendanceMissing').' ';
	print $meeting['kind'] === VereineMeetingRules::KIND_BOARD ? $langs->trans('VereineAttendanceQuorumBoard', $quorum['present'], $quorum['eligible'], max(1, $quorum['required']))
		: $langs->trans('VereineAttendanceQuorumGeneral', $quorum['votes'], $quorum['present'], $quorum['represented'], $quorum['required']).' '.$langs->trans('VereineAttendanceEligible', $quorum['eligible']);
	print '</div>';
	print '<form method="GET" action="'.$_SERVER['PHP_SELF'].'#vereineattendance" name="vereinequorumat" class="paddingtop paddingbottom">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="id" value="'.$meeting['id'].'">';
	print '<label>'.$langs->trans('VereineAttendanceAt').' <input type="time" name="at" value="'.dol_escape_htmltag($at).'"></label> ';
	print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineAttendanceAtShow')).'">';
	print '</form>';
	if ($canWrite) {
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereineattendance" name="vereineattendance">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="saveattendance">';
	}
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('Name').'</td><td>'.$langs->trans('VereineMeetingVoting').'</td><td>'.$langs->trans('Status').'</td>';
	print '<td>'.$langs->trans('VereineAttendanceHolder').'</td><td>'.$langs->trans('VereineAttendanceArrived').'</td><td>'.$langs->trans('VereineAttendanceLeft').'</td></tr>';
	foreach ($attendance['rows'] as $memberId => $row) {
		print '<tr class="oddeven" data-attendance="'.$memberId.'" data-state="'.$row['state'].'" data-voting="'.(!empty($attendance['voting'][$memberId]) ? 1 : 0).'">';
		print '<td>'.dol_escape_htmltag($attendance['names'][$memberId]).'</td><td>'.yn(!empty($attendance['voting'][$memberId])).'</td>';
		if (!$canWrite) {
			print '<td>'.$langs->trans('VereineAttendanceState_'.$row['state']).'</td><td>'.($row['holder'] > 0 && isset($attendance['names'][$row['holder']]) ? dol_escape_htmltag($attendance['names'][$row['holder']]) : '').'</td>';
			print '<td>'.dol_escape_htmltag($row['arrived']).'</td><td>'.dol_escape_htmltag($row['left']).'</td></tr>';
			continue;
		}
		print '<td><select name="attendance['.$memberId.'][state]">';
		foreach (VereineAttendanceRules::STATES as $state) {
			print '<option value="'.$state.'"'.($row['state'] === $state ? ' selected' : '').'>'.$langs->trans('VereineAttendanceState_'.$state).'</option>';
		}
		print '</select></td><td><select name="attendance['.$memberId.'][holder]"><option value="0"></option>';
		foreach ($attendance['names'] as $holderId => $name) {
			if ($holderId !== $memberId && !empty($attendance['voting'][$holderId])) {
				print '<option value="'.$holderId.'"'.($row['holder'] === $holderId ? ' selected' : '').'>'.dol_escape_htmltag($name).'</option>';
			}
		}
		print '</select></td>';
		print '<td><input type="time" name="attendance['.$memberId.'][arrived]" value="'.dol_escape_htmltag($row['arrived']).'"></td>';
		print '<td><input type="time" name="attendance['.$memberId.'][left]" value="'.dol_escape_htmltag($row['left']).'"></td></tr>';
	}
	print '</table></div>';
	if ($canWrite) {
		print '<div class="center"><input type="submit" class="button button-save" value="'.dol_escape_htmltag($langs->trans('VereineAttendanceSave')).'"></div>';
		print '</form>';
	}
	// Where the attendance came from when an application checked members in (#272).
	$checkins = (new VereineCheckIn($db))->history($meeting['id']);
	if ($checkins) {
		print '<div class="paddingtop"><strong>'.$langs->trans('VereineCheckInHistory').'</strong></div>';
		print '<div class="div-table-responsive-no-min"><table class="noborder centpercent" data-checkins="'.count($checkins).'">';
		print '<tr class="liste_titre"><td>'.$langs->trans('VereineCheckInAt').'</td><td>'.$langs->trans('Member').'</td><td>'.$langs->trans('VereineCheckInWhat').'</td>';
		print '<td>'.$langs->trans('VereineCheckInBy').'</td><td>'.$langs->trans('VereineCheckInApp').'</td><td>'.$langs->trans('VereineCheckInReason').'</td></tr>';
		foreach ($checkins as $checkin) {
			print '<tr class="oddeven" data-checkin-member="'.$checkin['member_id'].'" data-checkin-action="'.$checkin['action'].'">';
			print '<td class="nowraponall">'.dol_print_date($checkin['at'], 'dayhour', 'tzuserrel').'</td>';
			print '<td>'.dol_escape_htmltag(isset($attendance['names'][$checkin['member_id']]) ? $attendance['names'][$checkin['member_id']] : '#'.$checkin['member_id']).'</td>';
			print '<td>'.$langs->trans('VereineCheckInAction_'.$checkin['action'], $checkin['arrived']).'</td>';
			print '<td>'.dol_escape_htmltag(isset($attendance['names'][$checkin['actor_id']]) ? $attendance['names'][$checkin['actor_id']] : '#'.$checkin['actor_id']).'</td>';
			print '<td>'.dol_escape_htmltag($checkin['client']).'</td><td>'.dol_escape_htmltag($checkin['reason']).'</td></tr>';
		}
		print '</table></div>';
	}

	// Votes and elections.
	require_once __DIR__.'/class/vereinefunctions.class.php';
	$functionStore = new VereineFunctions($db);
	$catalogue = array();
	foreach ($functionStore->fetchAll(true) as $function) {
		$catalogue[$function['id']] = $function['label'];
	}
	$ballotLink = '<a href="'.dol_buildpath('/vereine/ballots.php', 1).'?meeting='.$meeting['id'].'" data-ballots-link="1">'
		.$langs->trans($meeting['kind'] === VereineMeetingRules::KIND_BOARD ? 'VereineBallotsLinkBoard' : 'VereineBallotsLink').'</a>';
	// A vote waiting for the user in this meeting, where it cannot be missed (#267).
	$waitingRights = 0;
	foreach ((new VereineBallots($db))->openRights((int) $user->fk_member) as $right) {
		$waitingRights += $right['meeting_id'] === $meeting['id'] ? 1 : 0;
	}
	if ($waitingRights > 0) {
		print '<div class="warning" data-meeting-vote-waiting="'.$waitingRights.'"><a href="'.dol_buildpath('/vereine/ballots.php', 1).'?meeting='.$meeting['id'].'#vereineballots">'
			.$langs->trans('VereineBallotWaitingHere', $waitingRights).'</a></div>';
	}
	print '<br>'.load_fiche_titre($langs->trans('VereineVotes'), $ballotLink, '', 0, 'vereinevotes');
	print '<div class="opacitymedium small paddingbottom">'.$langs->trans('VereineVotesHowTo').'</div>';
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>'.$langs->trans('VereineVoteItem').'</td><td>'.$langs->trans('VereineVoteTitle').'</td><td>'.$langs->trans('VereineVoteCounts').'</td>';
	print '<td>'.$langs->trans('VereineVoteMajority').'</td><td>'.$langs->trans('VereineVoteResult').'</td>';
	print '<td>'.$langs->trans('VereineMeetingDocsTitle').'</td></tr>';
	$votes = $meetings->votes($meeting['id']);
	if (!$votes) {
		print '<tr class="oddeven"><td colspan="6"><span class="opacitymedium">'.$langs->trans('VereineVotesNone').'</span></td></tr>';
	}
	foreach ($votes as $vote) {
		print '<tr class="oddeven" data-vote="'.$vote['id'].'" data-kind="'.$vote['kind'].'" data-passed="'.($vote['passed'] ? 1 : 0).'" data-applied="'.dol_escape_htmltag($vote['applied']).'">';
		print '<td>'.$vote['item'].'</td><td>'.dol_escape_htmltag($vote['title']).($vote['kind'] === VereineVoteRules::KIND_ELECTION && isset($catalogue[$vote['function_id']])
			? ' <span class="opacitymedium">('.dol_escape_htmltag($catalogue[$vote['function_id']]).')</span>' : '').($vote['secret'] ? ' '.dolGetBadge($langs->trans('VereineVoteSecret'), '', 'secondary') : '').'</td>';
		print '<td>'.$langs->trans('VereineVoteCountsText', $vote['yes'], $vote['no'], $vote['abstain']).'</td><td>'.$langs->trans('VereineStatuteMajority_'.$vote['majority']).'</td>';
		print '<td>'.dolGetBadge($langs->trans($vote['passed'] ? 'VereineVotePassed' : 'VereineVoteRejected'), '', $vote['passed'] ? 'success' : 'danger').'</td>';
		print '<td>';
		foreach ($docs->forVote($meeting['id'], $vote['id']) as $file) {
			print '<div data-vote-document="'.$file['id'].'"><a href="'.$_SERVER['PHP_SELF'].'?action=document&amp;document='.$file['id'].'&amp;token='.newToken().'">';
			print img_picto('', 'file').' '.dol_escape_htmltag($file['label'] !== '' ? $file['label'] : $file['filename']).'</a></div>';
		}
		if ($canWrite) {
			print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinemeetingdocs" name="vereinevotedoc'.$vote['id'].'" enctype="multipart/form-data">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<input type="hidden" name="action" value="updoc">';
			print '<input type="hidden" name="kind" value="'.VereineMeetingDocRules::KIND_VOTE.'">';
			print '<input type="hidden" name="object" value="'.$vote['id'].'">';
			print '<input type="text" name="label" class="width100" maxlength="255" placeholder="'.dol_escape_htmltag($langs->trans('VereineMeetingDocLabel')).'"> ';
			print '<input type="file" name="doc_file" accept="application/pdf,image/jpeg,image/png"> ';
			print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->trans('VereineMeetingDocUpload')).'">';
			print '</form>';
		}
		print '</td></tr>';
	}
	print '</table></div>';
	if ($canWrite) {
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'?id='.$meeting['id'].'#vereinevotes" name="vereinevote" class="paddingtop">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="savevote">';
		print '<table class="border centpercent">';
		print '<tr><td class="titlefieldcreate fieldrequired">'.$langs->trans('VereineVoteItem').'</td><td>';
		$votable = array();
		foreach ($meetings->items($meeting, $langs) as $candidate) {
			if (VereineMinutesRules::votes($candidate['kind'])) {
				$votable[] = $candidate;
			}
		}
		if ($votable) {
			print '<select name="item">';
			foreach ($votable as $candidate) {
				print '<option value="'.$candidate['item'].'" data-vote-item-kind="'.$candidate['kind'].'">'.$candidate['item'].'. '.dol_escape_htmltag($candidate['title']).'</option>';
			}
			print '</select>';
		} else {
			print '<span class="opacitymedium" data-vote-items="0">'.$langs->trans('VereineVoteNoDecisionItems').'</span>';
		}
		print '</td></tr>';
		print '<tr><td>'.$langs->trans('VereineVoteKind').'</td><td><select name="kind">';
		foreach (VereineVoteRules::KINDS as $kind) {
			print '<option value="'.$kind.'">'.$langs->trans('VereineVoteKind_'.$kind).'</option>';
		}
		print '</select>';
		$majorities = array();
		foreach (VereineVoteRules::KINDS as $kind) {
			$majorities[] = $langs->transnoentitiesnoconv('VereineVoteKind_'.$kind).': '
				.$langs->transnoentitiesnoconv('VereineStatuteMajority_'.VereineVoteRules::majority($kind, $rules));
		}
		print '<div class="opacitymedium small" data-vote-majorities="1">'.dol_escape_htmltag(implode(' | ', $majorities)).'</div>';
		print '</td></tr>';
		print '<tr><td class="fieldrequired">'.$langs->trans('VereineVoteTitle').'</td><td><input type="text" name="title" class="minwidth300" maxlength="255" value=""></td></tr>';
		print '<tr><td>'.$langs->trans('VereineVoteCounts').'</td><td>'.$langs->trans('VereineVoteYes').' <input type="number" min="0" name="yes" class="width50" value="0"> ';
		print $langs->trans('VereineVoteNo').' <input type="number" min="0" name="no" class="width50" value="0"> '.$langs->trans('VereineVoteAbstain');
		print ' <input type="number" min="0" name="abstain" class="width50" value="0"> <label><input type="checkbox" name="secret" value="1"> '.$langs->trans('VereineVoteSecret').'</label></td></tr>';
		print '<tr><td>'.$langs->trans('VereineVoteTime').'</td><td><input type="time" name="time" value=""> <span class="opacitymedium small">'.$langs->trans('VereineVoteTimeHelp').'</span></td></tr>';
		if ($meeting['kind'] === VereineMeetingRules::KIND_BOARD && !empty($rules['board_tie_chair'])) {
			print '<tr><td>'.$langs->trans('VereineVoteTie').'</td><td><select name="tie"><option value=""></option><option value="yes">'.$langs->trans('VereineVoteYes').'</option>';
			print '<option value="no">'.$langs->trans('VereineVoteNo').'</option></select></td></tr>';
		}
		print '<tr><td>'.$langs->trans('VereineVoteFunction').'</td><td><select name="function_id"><option value="0"></option>';
		foreach ($catalogue as $functionId => $label) {
			print '<option value="'.$functionId.'">'.dol_escape_htmltag($label).'</option>';
		}
		print '</select> '.$langs->trans('VereineVoteCandidate').' <select name="candidate_id"><option value="0"></option>';
		foreach ($meetings->members($meeting['day']) as $member) {
			if ($member['status'] === 1) {
				print '<option value="'.$member['id'].'">'.dol_escape_htmltag($member['name']).'</option>';
			}
		}
		print '</select> <span class="opacitymedium small">'.$langs->trans('VereineVoteElectionHelp').'</span></td></tr>';
		print '</table><div class="center"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('VereineVoteSave')).'"></div></form>';
	}

	if ($meeting['status'] !== VereineMeetingRules::STATUS_CANCELLED) {
		vereineMeetingDocuments($docs, $meetings, $meeting, $canWrite);
		vereineMeetingNotes($meetings, $meeting, $canWrite);
		vereineMeetingMinutes($minutes, $signatures, $meeting, $canWrite);
	}
	vereineMeetingChanges($meetings, $meeting, $changeEntered, $canWrite);
}

llxFooter();
$db->close();
