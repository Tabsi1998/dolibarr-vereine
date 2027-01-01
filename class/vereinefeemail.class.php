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
 * \file    class/vereinefeemail.class.php
 * \ingroup vereine
 * \brief   Due day of fee invoices and their way to the member: PDF, e-mail template, one e-mail per invoice.
 *
 * An invoice that is to be sent gets a row in llx_vereine_fee_mail in the transaction that creates it.
 * Whoever sends it takes the row first, so an invoice never goes out twice. A row that stays in
 * "sending" means the run broke off and nobody knows whether the e-mail left: it is shown, not repeated.
 */

require_once __DIR__.'/vereinefeeautorules.class.php';
require_once __DIR__.'/vereinemail.class.php';
require_once __DIR__.'/vereinelog.class.php';

/**
 * Sending fee invoices.
 */
class VereineFeeMail
{
	const CONST_DUE = 'VEREINE_FEE_DUE';
	const CONST_DUE_DAYS = 'VEREINE_FEE_DUE_DAYS';
	const CONST_DUE_MONTH = 'VEREINE_FEE_DUE_MONTH';
	const CONST_DUE_DAY = 'VEREINE_FEE_DUE_DAY';
	const CONST_TEMPLATE = 'VEREINE_FEE_MAIL_TEMPLATE';

	/** Waits to be sent. */
	const PENDING = 'pending';
	/** Taken by a run that has not finished with it. */
	const SENDING = 'sending';
	/** Went out. */
	const SENT = 'sent';
	/** The mail server or the PDF failed; tried again until MAX_TRIES. */
	const FAILED = 'failed';
	/** Nobody to send it to. */
	const NO_ADDRESS = 'no_address';
	/** Paid, abandoned or deleted before it went out. */
	const OBSOLETE = 'obsolete';

	/**
	 * @var DoliDB Database handler
	 */
	public $db;

	/**
	 * @var string Last error
	 */
	public $error = '';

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
	 * Due day rule and e-mail template.
	 *
	 * @return array{due:string,days:int,month:int,day:int,template:int}
	 */
	public static function setting()
	{
		$due = getDolGlobalString(self::CONST_DUE, VereineFeeAutoRules::DUE_PARTNER);
		return array(
			'due' => in_array($due, VereineFeeAutoRules::DUES, true) ? $due : VereineFeeAutoRules::DUE_PARTNER,
			'days' => getDolGlobalInt(self::CONST_DUE_DAYS, 30),
			'month' => getDolGlobalInt(self::CONST_DUE_MONTH, 3),
			'day' => getDolGlobalInt(self::CONST_DUE_DAY, 31),
			'template' => getDolGlobalInt(self::CONST_TEMPLATE),
		);
	}

	/**
	 * Due day of an invoice written today.
	 *
	 * @param string $start First day of the earliest period on the invoice, YYYY-MM-DD
	 * @return string YYYY-MM-DD, empty for the payment terms of the third party
	 */
	public static function dueDay($start)
	{
		$rule = self::setting();
		return VereineFeeAutoRules::dueDay($rule['due'], $rule['days'], $rule['month'], $rule['day'], dol_print_date(dol_now(), '%Y-%m-%d', 'tzserver'), $start);
	}

	/**
	 * Whether a user may send invoices by e-mail.
	 *
	 * @param User $user User
	 * @return bool
	 */
	public static function maySend($user)
	{
		return (bool) (getDolGlobalString('MAIN_USE_ADVANCED_PERMS') ? $user->hasRight('facture', 'invoice_advance', 'send') : $user->hasRight('facture', 'lire'));
	}

	/**
	 * Dolibarr's public e-mail templates for invoices, by id.
	 *
	 * @return array<int,string>
	 */
	public function templates()
	{
		$templates = array();
		$sql = "SELECT rowid, label FROM ".MAIN_DB_PREFIX."c_email_templates WHERE type_template = 'facture_send' AND active = 1 AND private = 0";
		$sql .= " AND entity IN (".getEntity('c_email_templates').") ORDER BY label, rowid";
		$resql = $this->db->query($sql);
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			$templates[(int) $obj->rowid] = (string) $obj->label;
		}
		return $templates;
	}

	/**
	 * Note that an invoice is to be sent, inside the transaction that creates it.
	 *
	 * @param int $invoiceId Invoice
	 * @return bool
	 */
	public function enqueue($invoiceId)
	{
		global $conf;

		$sql = "INSERT INTO ".MAIN_DB_PREFIX."vereine_fee_mail (entity, fk_facture, status, tries, datec)";
		$sql .= " VALUES (".((int) $conf->entity).", ".((int) $invoiceId).", '".self::PENDING."', 0, '".$this->db->idate(dol_now())."')";
		if (!$this->db->query($sql)) {
			$this->error = $this->db->lasterror();
			return false;
		}
		return true;
	}

	/**
	 * State of the e-mails of invoices.
	 *
	 * @param int[] $invoiceIds Invoices
	 * @return array<int,array{status:string,sent_on:string,error:string,tries:int}> By invoice
	 */
	public function states(array $invoiceIds)
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', $invoiceIds))));
		if (!$ids) {
			return array();
		}
		$states = array();
		// The table exists only after the module was enabled with 1.11.0; without it nothing was sent.
		$resql = $this->db->query("SELECT fk_facture, status, date_sent, last_error, tries FROM ".MAIN_DB_PREFIX."vereine_fee_mail WHERE fk_facture IN (".implode(', ', $ids).")");
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			$states[(int) $obj->fk_facture] = array('status' => (string) $obj->status, 'sent_on' => $obj->date_sent ? substr((string) $obj->date_sent, 0, 10) : '',
				'error' => (string) $obj->last_error, 'tries' => (int) $obj->tries);
		}
		return $states;
	}

	/**
	 * Send every invoice that waits or failed before.
	 *
	 * @param User $user User
	 * @return array{sent:int,failed:int}
	 */
	public function sendWaiting($user)
	{
		global $conf;

		$ids = array();
		// An invoice without an address is looked at every day: once the address is entered it goes out.
		$resql = $this->db->query("SELECT fk_facture FROM ".MAIN_DB_PREFIX."vereine_fee_mail WHERE entity = ".((int) $conf->entity)
			." AND (status IN ('".self::PENDING."', '".self::NO_ADDRESS."') OR (status = '".self::FAILED."' AND tries < ".VereineFeeAutoRules::MAX_TRIES.")) ORDER BY rowid");
		if (!$resql) {
			$this->error = $this->db->lasterror();
			return array('sent' => 0, 'failed' => 1);
		}
		while (($obj = $this->db->fetch_object($resql))) {
			$ids[] = (int) $obj->fk_facture;
		}
		$result = array('sent' => 0, 'failed' => 0);
		foreach ($ids as $id) {
			$status = $this->send($id, $user);
			if ($status === self::SENT) {
				$result['sent']++;
			} elseif ($status === self::FAILED) {
				$result['failed']++;
			}
		}
		return $result;
	}

	/**
	 * E-mails somebody has to look at: no address, given up, or broken off while sending.
	 *
	 * @return array<int,array{invoice_id:int,ref:string,status:string,error:string}>
	 */
	public function problems()
	{
		global $conf;

		$problems = array();
		$sql = "SELECT m.fk_facture, m.status, m.last_error, f.ref FROM ".MAIN_DB_PREFIX."vereine_fee_mail as m";
		$sql .= " INNER JOIN ".MAIN_DB_PREFIX."facture as f ON f.rowid = m.fk_facture";
		$sql .= " WHERE m.entity = ".((int) $conf->entity)." AND f.fk_statut = 1";
		$sql .= " AND (m.status IN ('".self::SENDING."', '".self::NO_ADDRESS."') OR (m.status = '".self::FAILED."' AND m.tries >= ".VereineFeeAutoRules::MAX_TRIES."))";
		$sql .= " ORDER BY m.rowid";
		$resql = $this->db->query($sql);
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			$problems[] = array('invoice_id' => (int) $obj->fk_facture, 'ref' => (string) $obj->ref, 'status' => (string) $obj->status, 'error' => (string) $obj->last_error);
		}
		return $problems;
	}

	/**
	 * Send one waiting invoice as PDF. Also what failed for good or had no address, when somebody asks for it.
	 *
	 * @param int  $invoiceId Invoice
	 * @param User $user      User
	 * @return string New state, empty when the invoice does not wait for an e-mail
	 */
	public function send($invoiceId, $user)
	{
		require_once DOL_DOCUMENT_ROOT.'/compta/facture/class/facture.class.php';

		$this->error = '';
		// Take the row first: of two runs at the same time only one gets it.
		$resql = $this->db->query("UPDATE ".MAIN_DB_PREFIX."vereine_fee_mail SET status = '".self::SENDING."', tries = tries + 1 WHERE fk_facture = ".((int) $invoiceId)
			." AND status IN ('".self::PENDING."', '".self::FAILED."', '".self::NO_ADDRESS."')");
		if (!$resql || (int) $this->db->affected_rows($resql) !== 1) {
			return '';
		}
		$invoice = new Facture($this->db);
		if ($invoice->fetch((int) $invoiceId) <= 0 || (int) $invoice->status !== Facture::STATUS_VALIDATED) {
			return $this->finish($invoiceId, self::OBSOLETE);
		}
		$to = $this->recipient($invoice);
		if ($to === '') {
			return $this->finish($invoiceId, self::NO_ADDRESS);
		}
		$langs = $this->languageOf($invoice);
		$file = $this->pdf($invoice, $langs);
		if ($file === '') {
			VereineLog::add($this->db, $user, VereineLog::FEE_MAIL_ERROR, 0, (int) $invoice->socid, $invoice->ref.' / PDF: '.$this->error);
			return $this->finish($invoiceId, self::FAILED, 'PDF: '.$this->error);
		}
		$text = $this->text($invoice, $langs, $user);
		$mail = new VereineMail($this->db);
		if (!$mail->send($text['subject'], $to, $text['body'], 'inv'.$invoice->id, array($file), array('application/pdf'), array(basename($file)), dol_textishtml($text['body']))) {
			$this->error = $mail->error;
			VereineLog::add($this->db, $user, VereineLog::FEE_MAIL_ERROR, 0, (int) $invoice->socid, $invoice->ref.' / '.$mail->error);
			return $this->finish($invoiceId, self::FAILED, $mail->error);
		}
		$this->finish($invoiceId, self::SENT);
		VereineLog::add($this->db, $user, VereineLog::FEE_MAIL, 0, (int) $invoice->socid, $invoice->ref);
		$this->note($invoice, $to, $text['subject'], $file, $langs, $user);
		return self::SENT;
	}

	/**
	 * Store what became of an e-mail.
	 *
	 * @param int    $invoiceId Invoice
	 * @param string $status    New state
	 * @param string $error     What went wrong
	 * @return string The state
	 */
	private function finish($invoiceId, $status, $error = '')
	{
		$sql = "UPDATE ".MAIN_DB_PREFIX."vereine_fee_mail SET status = '".$this->db->escape($status)."'";
		$sql .= ", last_error = ".($error !== '' ? "'".$this->db->escape(dol_trunc($error, 250, 'right', 'UTF-8', 1))."'" : 'NULL');
		$sql .= ", date_sent = ".($status === self::SENT ? "'".$this->db->idate(dol_now())."'" : 'NULL')." WHERE fk_facture = ".((int) $invoiceId);
		$this->db->query($sql);
		return $status;
	}

	/**
	 * Address of an invoice: the third party's, else the address of its one member.
	 *
	 * @param Facture $invoice Invoice
	 * @return string Empty when there is none
	 */
	private function recipient($invoice)
	{
		$invoice->fetch_thirdparty();
		$email = trim((string) $invoice->thirdparty->email);
		if (isValidEmail($email)) {
			return $email;
		}
		// With several members at the third party nobody knows whose address it is: then none.
		$sql = "SELECT MAX(email) as email, COUNT(*) as members FROM ".MAIN_DB_PREFIX."adherent WHERE fk_soc = ".((int) $invoice->socid)." AND statut = 1";
		$resql = $this->db->query($sql);
		$obj = $resql ? $this->db->fetch_object($resql) : null;
		return $obj && (int) $obj->members === 1 && isValidEmail(trim((string) $obj->email)) ? trim((string) $obj->email) : '';
	}

	/**
	 * Language of the third party, else of the association.
	 *
	 * @param Facture $invoice Invoice with its third party
	 * @return Translate
	 */
	private function languageOf($invoice)
	{
		global $conf, $langs;

		$code = (string) $invoice->thirdparty->default_lang;
		$output = new Translate('', $conf);
		$output->setDefaultLang($code !== '' ? $code : getDolGlobalString('MAIN_LANG_DEFAULT', $langs->defaultlang));
		$output->loadLangs(array('main', 'bills', 'members', 'companies', 'products', 'vereine@vereine'));
		return $output;
	}

	/**
	 * The PDF of an invoice, built anew.
	 *
	 * @param Facture   $invoice Invoice
	 * @param Translate $langs   Language
	 * @return string Path, empty on error
	 */
	private function pdf($invoice, $langs)
	{
		global $conf;

		if ($invoice->generateDocument('', $langs) <= 0) {
			$this->error = trim($invoice->error.' '.implode(' | ', (array) $invoice->errors));
			return '';
		}
		$ref = dol_sanitizeFileName($invoice->ref);
		$file = $conf->facture->multidir_output[$invoice->entity].'/'.$ref.'/'.$ref.'.pdf';
		if (!is_readable($file)) {
			$this->error = $ref.'.pdf';
			return '';
		}
		return $file;
	}

	/**
	 * Subject and text: the chosen template, else the text of the module.
	 *
	 * @param Facture   $invoice Invoice
	 * @param Translate $langs   Language
	 * @param User      $user    User
	 * @return array{subject:string,body:string}
	 */
	private function text($invoice, $langs, $user)
	{
		global $conf, $mysoc;

		$templateId = self::setting()['template'];
		if ($templateId > 0 && isset($this->templates()[$templateId])) {
			$resql = $this->db->query("SELECT topic, content FROM ".MAIN_DB_PREFIX."c_email_templates WHERE rowid = ".((int) $templateId));
			$template = $resql ? $this->db->fetch_object($resql) : null;
			if ($template && trim((string) $template->content) !== '') {
				$values = getCommonSubstitutionArray($langs, 0, null, $invoice);
				complete_substitutions_array($values, $langs, $invoice);
				$values['__SENDEREMAIL_SIGNATURE__'] = (string) $user->signature;
				return array('subject' => make_substitutions((string) $template->topic, $values, $langs), 'body' => make_substitutions((string) $template->content, $values, $langs));
			}
		}
		return array(
			'subject' => $langs->transnoentitiesnoconv('VereineFeeMailSubject', (string) $mysoc->name, $invoice->ref),
			'body' => $langs->transnoentitiesnoconv('VereineFeeMailBody', $invoice->thirdparty->name, $invoice->ref,
				price($invoice->total_ttc, 0, $langs, 1, -1, -1, $conf->currency), dol_print_date($invoice->date_lim_reglement, 'day', 'tzserver', $langs))
				."\n\n".$mysoc->name,
		);
	}

	/**
	 * Leave the same trace as Dolibarr's own "send by e-mail" on the invoice card.
	 *
	 * @param Facture   $invoice Invoice
	 * @param string    $to      Recipient
	 * @param string    $subject Subject
	 * @param string    $file    Attached PDF
	 * @param Translate $langs   Language
	 * @param User      $user    User
	 * @return void
	 */
	private function note($invoice, $to, $subject, $file, $langs, $user)
	{
		$from = VereineMail::sender();
		$invoice->sendtoid = array();
		$invoice->actiontypecode = 'AC_OTH_AUTO';
		$invoice->actionmsg2 = $langs->transnoentities('MailSentByTo', $from, $to);
		$invoice->actionmsg = $invoice->actionmsg2."\n".$subject;
		$invoice->trackid = 'inv'.$invoice->id;
		$invoice->fk_element = $invoice->id;
		$invoice->elementtype = $invoice->element;
		$invoice->attachedfiles = array('paths' => array($file), 'names' => array(basename($file)), 'mimes' => array('application/pdf'));
		$invoice->email_from = $from;
		$invoice->email_subject = $subject;
		$invoice->email_to = $to;
		$this->db->begin();
		// Dolibarr counts sent invoices since version 23.
		if (property_exists($invoice, 'email_sent_counter')) {
			$this->db->query("UPDATE ".MAIN_DB_PREFIX."facture SET email_sent_counter = email_sent_counter + 1 WHERE rowid = ".((int) $invoice->id));
		}
		if ($invoice->call_trigger('BILL_SENTBYMAIL', $user) < 0) {
			$this->db->rollback();
			return;
		}
		$this->db->commit();
	}
}
