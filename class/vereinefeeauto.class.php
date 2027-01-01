<?php
/* Copyright (C) 2027 IT-Tabelander <https://it.tabelander.co.at>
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
 * \file    class/vereinefeeauto.class.php
 * \ingroup vereine
 * \brief   Scheduled job: renew memberships whose paid period is over, send the invoices, report to the association.
 *
 * The job only does what the fee run does, for members with exactly one open period after a paid one.
 * First fees, several open periods and everything incomplete stay for a person and are named in the report.
 */

require_once __DIR__.'/vereinefeerun.class.php';
require_once __DIR__.'/vereinefeemail.class.php';

/**
 * Automatic renewal of memberships.
 */
class VereineFeeAuto
{
	const CONST_ACTIVE = 'VEREINE_FEE_AUTO';
	const CONST_REPORT = 'VEREINE_FEE_AUTO_REPORT';
	/** Fingerprint of what the last report asked somebody to look at. */
	const CONST_REPORTED = 'VEREINE_FEE_AUTO_REPORTED';
	/** What was created while the report could not be sent; goes into the next one. */
	const CONST_UNSENT = 'VEREINE_FEE_AUTO_UNSENT';

	/**
	 * @var DoliDB Database handler
	 */
	public $db;

	/**
	 * @var string Last error
	 */
	public $error = '';

	/**
	 * @var string[] Language keys of the last refused input
	 */
	public $errors = array();

	/**
	 * @var string What the scheduled job did, shown in Dolibarr's list of scheduled jobs
	 */
	public $output = '';

	/**
	 * Constructor.
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * All settings of the section.
	 *
	 * @return array{active:bool,report:string,due:string,days:int,month:int,day:int,template:int}
	 */
	public static function setting()
	{
		return array('active' => getDolGlobalInt(self::CONST_ACTIVE) === 1, 'report' => getDolGlobalString(self::CONST_REPORT)) + VereineFeeMail::setting();
	}

	/**
	 * Store the settings.
	 *
	 * @param array<string,mixed> $data Values as in setting()
	 * @return int 1 if stored, 0 when refused (see $errors), <0 on error
	 */
	public function save(array $data)
	{
		global $conf;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

		$this->errors = VereineFeeAutoRules::validateDue($data['due'], $data['days'], $data['month'], $data['day']);
		$report = trim((string) $data['report']);
		if ($report !== '' && !isValidEmail($report)) {
			$this->errors[] = 'VereineFeeAutoErrorReport';
		}
		$template = (int) $data['template'];
		if ($template > 0 && !isset((new VereineFeeMail($this->db))->templates()[$template])) {
			$this->errors[] = 'VereineFeeAutoErrorTemplate';
		}
		if ($this->errors) {
			return 0;
		}
		$values = array(self::CONST_ACTIVE => empty($data['active']) ? '0' : '1', self::CONST_REPORT => $report, VereineFeeMail::CONST_DUE => $data['due'],
			VereineFeeMail::CONST_TEMPLATE => (string) $template);
		if ($data['due'] === VereineFeeAutoRules::DUE_DAYS) {
			$values[VereineFeeMail::CONST_DUE_DAYS] = (string) (int) $data['days'];
		} elseif ($data['due'] === VereineFeeAutoRules::DUE_DATE) {
			$values[VereineFeeMail::CONST_DUE_MONTH] = (string) (int) $data['month'];
			$values[VereineFeeMail::CONST_DUE_DAY] = (string) (int) $data['day'];
		}
		foreach ($values as $name => $value) {
			if (dolibarr_set_const($this->db, $name, $value, 'chaine', 0, '', $conf->entity) < 0) {
				$this->error = $this->db->lasterror();
				return -1;
			}
		}
		return 1;
	}

	/**
	 * What is open today: renewals the job creates, and what stays for a person with the reason.
	 *
	 * @param VereineFeeRun $feeRun Fee run
	 * @return array{renew:array<int,array<string,mixed>>,manual:array<int,array<string,mixed>>}
	 */
	public function open($feeRun)
	{
		$open = array('renew' => array(), 'manual' => array());
		foreach ($feeRun->preview(dol_print_date(dol_now(), '%Y-%m-%d', 'tzserver')) as $row) {
			$kind = VereineFeeAutoRules::classify($row['status'], $row['paid_until'], $row['backlog']);
			if ($kind === VereineFeeAutoRules::RENEW) {
				$open['renew'][] = $row;
			} else {
				$open['manual'][] = $row + array('why' => $kind);
			}
		}
		return $open;
	}

	/**
	 * Scheduled job: renew, send, report.
	 *
	 * @return int 0 if OK, the number of failures otherwise
	 */
	public function runDue()
	{
		global $langs, $user;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

		$langs->loadLangs(array('main', 'members', 'bills', 'vereine@vereine'));
		$mail = new VereineFeeMail($this->db);
		if (!self::setting()['active']) {
			// Invoices somebody wanted sent by the fee run are still delivered.
			$sent = $mail->sendWaiting($user);
			$this->output = 'automatic renewal is off; '.$sent['sent'].' e-mails sent, '.$sent['failed'].' failed';
			return $sent['failed'];
		}
		$feeRun = new VereineFeeRun($this->db);
		$feeRun->queueMail = true;
		$today = dol_print_date(dol_now(), '%Y-%m-%d', 'tzserver');
		$open = $this->open($feeRun);
		if ($feeRun->error !== '') {
			$this->error = $feeRun->error;
			$this->output = 'preview failed: '.$feeRun->error;
			return 1;
		}
		$result = array('created' => array(), 'skipped' => array(), 'failed' => array());
		if ($open['renew']) {
			$result = $feeRun->run($today, 0, array_column($open['renew'], 'key'), false, $user, VereineSepaStore::enabled());
		}
		$sent = $mail->sendWaiting($user);
		$reported = $this->report($result, $open['manual'], $mail);
		$this->output = count($result['created']).' renewed, '.count($result['failed']).' failed, '.count($open['manual']).' left for a person; '
			.$sent['sent'].' e-mails sent, '.$sent['failed'].' failed'.($reported === false ? '; report not sent: '.$this->error : '');
		return count($result['failed']) + $sent['failed'] + ($reported === false ? 1 : 0);
	}

	/**
	 * Tell the association what was created and what somebody has to look at.
	 *
	 * Without anything new nothing is sent: what only waits is told once, not every day.
	 *
	 * @param array<string,array<int,array<string,mixed>>> $result Result of the fee run
	 * @param array<int,array<string,mixed>>               $manual Rows left for a person
	 * @param VereineFeeMail                               $mail   E-mails of the invoices
	 * @return bool|null Whether the report went out, null when there was nothing to tell
	 */
	private function report(array $result, array $manual, $mail)
	{
		global $conf, $langs, $mysoc;

		require_once dirname(__DIR__).'/lib/vereine.lib.php';

		// What an earlier report that did not go out would have said, with the e-mails as they are now.
		$created = json_decode(getDolGlobalString(self::CONST_UNSENT, '[]'), true);
		$created = is_array($created) ? $created : array();
		foreach ($result['created'] as $row) {
			$created[] = array('invoice_id' => $row['invoice_id'], 'invoice_ref' => $row['invoice_ref'], 'name' => $row['name'],
				'start' => $row['fee']['start'], 'end' => $row['fee']['end'], 'total' => $row['fee']['total']);
		}
		$look = array();
		foreach ($result['failed'] as $row) {
			$look[] = $row['name'].': '.$langs->transnoentitiesnoconv('VereineFeeAutoFailed', $row['error']);
		}
		// One line per member, from the first open day to the last.
		$open = array();
		foreach ($manual as $row) {
			$id = $row['member_id'];
			if (!isset($open[$id])) {
				$open[$id] = $row;
			} elseif ($row['fee']) {
				$open[$id]['fee']['end'] = $row['fee']['end'];
			}
		}
		foreach ($open as $row) {
			$look[] = $row['name'].($row['fee'] ? ', '.vereineFormatDay($row['fee']['start']).' - '.vereineFormatDay($row['fee']['end']) : '').': '
				.$langs->transnoentitiesnoconv('VereineFeeAutoWhy_'.$row['why']);
		}
		foreach ($mail->problems() as $problem) {
			$look[] = $problem['ref'].': '.$langs->transnoentitiesnoconv('VereineFeeMailState_'.$problem['status']).($problem['error'] !== '' ? ' ('.$problem['error'].')' : '');
		}
		$fingerprint = $look ? hash('sha256', implode("\n", $look)) : '';
		$news = $fingerprint !== getDolGlobalString(self::CONST_REPORTED);
		if (!$created && !($look && $news)) {
			if ($news) {
				dolibarr_set_const($this->db, self::CONST_REPORTED, '', 'chaine', 0, '', $conf->entity);
			}
			return null;
		}

		$total = 0.0;
		$lines = array();
		$states = $mail->states(array_column($created, 'invoice_id'));
		foreach ($created as $row) {
			$total += $row['total'];
			$state = isset($states[$row['invoice_id']]) ? $langs->transnoentitiesnoconv('VereineFeeMailState_'.$states[$row['invoice_id']]['status'])
				: $langs->transnoentitiesnoconv('VereineFeeRunPeriodOnly');
			$lines[] = '- '.$row['name'].', '.vereineFormatDay($row['start']).' - '.vereineFormatDay($row['end']).', '
				.price($row['total'], 0, $langs, 1, -1, -1, $conf->currency).($row['invoice_ref'] !== '' ? ', '.$row['invoice_ref'] : '').': '.$state;
		}
		$body = array();
		if ($lines) {
			$body[] = $langs->transnoentitiesnoconv('VereineFeeAutoReportCreated', count($lines), price($total, 0, $langs, 1, -1, -1, $conf->currency))."\n".implode("\n", $lines);
		}
		if ($look) {
			$body[] = $langs->transnoentitiesnoconv('VereineFeeAutoReportLook')."\n- ".implode("\n- ", $look);
		}
		$body[] = $langs->transnoentitiesnoconv('VereineFeeAutoReportWhere', dol_buildpath('/vereine/fees_run.php', 2));
		$address = self::setting()['report'];
		$sender = new VereineMail($this->db);
		if (!$sender->send($langs->transnoentitiesnoconv('VereineFeeAutoReportSubject', (string) $mysoc->name, count($lines), count($look)),
			$address !== '' ? $address : VereineMail::sender(), implode("\n\n", $body), 'vereinefeeauto')) {
			$this->error = $sender->error;
			dolibarr_set_const($this->db, self::CONST_UNSENT, json_encode($created), 'chaine', 0, '', $conf->entity);
			return false;
		}
		dolibarr_set_const($this->db, self::CONST_UNSENT, '', 'chaine', 0, '', $conf->entity);
		dolibarr_set_const($this->db, self::CONST_REPORTED, $fingerprint, 'chaine', 0, '', $conf->entity);
		return true;
	}
}
