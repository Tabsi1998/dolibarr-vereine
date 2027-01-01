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
 * \file    core/modules/modVereine.class.php
 * \ingroup vereine
 * \brief   Descriptor of the Vereine module: associations under Austrian law.
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Descriptor of the Vereine module.
 */
class modVereine extends DolibarrModules
{
	/**
	 * Constructor.
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs;

		$this->db = $db;

		// Taken from the editors' range of https://wiki.dolibarr.org/index.php?title=List_of_modules_id
		// (492100 - 492109, free when chosen; the reservation is issue #2). Permission ids
		// derive from it, so it must never change.
		$this->numero = 492100;
		$this->rights_class = 'vereine';
		// Next to the Members module, which this module extends.
		$this->family = 'hr';
		$this->module_position = '07';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'ModuleVereineDesc';
		$this->descriptionlong = 'ModuleVereineDescLong';
		$this->editor_name = 'IT-Tabelander';
		$this->editor_url = 'https://it.tabelander.co.at';
		$this->version = '1.11.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'fa-landmark';

		$this->module_parts = array(
			'triggers' => 1,
			'login' => 0,
			// core/substitutions/functions_vereine.lib.php: __VEREINE_ZVR__ and the like in Dolibarr's e-mail templates.
			'substitutions' => 1,
			'menus' => 0,
			'tpl' => 0,
			'barcode' => 0,
			// core/modules/member/doc/pdf_vereineantrag.class.php: the application on Dolibarr's member card.
			'models' => 1,
			'printing' => 0,
			'theme' => 0,
			'css' => array(),
			'js' => array('/vereine/js/waiting.js'),
			// class/actions_vereine.class.php: the member card links third parties without a trigger;
			// invoice cards report lines whose VAT rate differs from their tax profile; invoice PDFs
			// get the tax profile notes and the register number; the e-mail template editor knows the module's types;
			// Dolibarr's web portal (23 and later) gets the page of the association and its menu entry (#25).
			'hooks' => array('data' => array('membercard', 'invoicecard', 'invoicesuppliercard', 'pdfgeneration', 'emailtemplates', 'webportaldao', 'webportal', 'toprightmenu'), 'entity' => '0'),
			'moduleforexternal' => 0,
		);

		$this->dirs = array('/vereine/temp');
		$this->config_page_url = array('setup.php@vereine');
		$this->hidden = false;
		// Members, third parties and categories are Dolibarr's; the module links them.
		$this->depends = array('modAdherent', 'modSociete', 'modCategorie');
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('vereine@vereine');
		$this->phpmin = array(7, 4);
		$this->need_dolibarr_version = array(22, 0);
		$this->need_javascript_ajax = 0;
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		// The association data lives in constants written by the setup page. The
		// country profile gets its default in init(), from the company's country.
		// Defaults below are written once and never overwrite a saved choice.
		$this->const = array(
			array('VEREINE_PARTNER_AUTOCREATE', 'chaine', '0', 'Create a third party when a member is validated', 0, 'current', 0),
			array('VEREINE_PARTNER_CATEGORIES', 'chaine', '1', 'Keep the member categories of third parties in line with the member status', 0, 'current', 0),
			array('VEREINE_PARTNER_CATEGORY_PER_TYPE', 'chaine', '0', 'Add a sub-category per member type', 0, 'current', 0),
			array('VEREINE_PARTNER_TYPENT_NATURAL', 'chaine', 'TE_PRIVATE', 'Customer type for natural persons, set only when empty', 0, 'current', 0),
			array('VEREINE_PARTNER_TYPENT_LEGAL', 'chaine', '', 'Customer type for legal entities, set only when empty', 0, 'current', 0),
			array('VEREINE_PDF_TAX_NOTES', 'chaine', '1', 'Print the invoice notes of the tax profiles on invoice PDFs', 0, 'current', 0),
			array('VEREINE_PDF_REGISTER', 'chaine', '1', 'Print the register number (ZVR) on invoice PDFs', 0, 'current', 0),
		);

		$this->tabs = array();
		$this->tabs[] = array('data' => 'thirdparty:+vereinemembership:VereineTabMembership:vereine@vereine:$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire"):/vereine/partner_membership.php?socid=__ID__');
		$this->tabs[] = array('data' => 'member:+vereineassociation:VereineTabAssociation:vereine@vereine:$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire") && $user->hasRight("societe", "lire"):/vereine/member_association.php?id=__ID__');
		// Kinds of participations and of honours, extended by the association in Dolibarr's dictionaries (#273, #274).
		$this->dictionaries = array(
			'langs' => 'vereine@vereine',
			'tabname' => array('c_vereine_participation_kind', 'c_vereine_honour_kind'),
			'tablib' => array('VereineDictParticipationKinds', 'VereineDictHonourKinds'),
			'tabsql' => array(
				'SELECT t.rowid as rowid, t.code, t.label, t.position, t.active FROM '.MAIN_DB_PREFIX.'c_vereine_participation_kind as t WHERE t.entity IN ('.getEntity('c_vereine_participation_kind').')',
				'SELECT t.rowid as rowid, t.code, t.label, t.position, t.active FROM '.MAIN_DB_PREFIX.'c_vereine_honour_kind as t WHERE t.entity IN ('.getEntity('c_vereine_honour_kind').')',
			),
			'tabsqlsort' => array('position ASC, label ASC', 'position ASC, label ASC'),
			'tabfield' => array('code,label,position', 'code,label,position'),
			'tabfieldvalue' => array('code,label,position', 'code,label,position'),
			'tabfieldinsert' => array('code,label,position,entity', 'code,label,position,entity'),
			'tabrowid' => array('rowid', 'rowid'),
			'tabcond' => array(isModEnabled('vereine'), isModEnabled('vereine')),
		);
		// Thresholds of the current year on the home page, for users who may read invoices.
		$this->boxes = array(
			0 => array('file' => 'box_vereine_thresholds.php@vereine', 'note' => '', 'enabledbydefaulton' => 'Home'),
			1 => array('file' => 'box_vereine_waiting.php@vereine', 'note' => '', 'enabledbydefaulton' => 'Home'),
		);
		// Planned exits take effect on their last day; needs Dolibarr's module Scheduled jobs.
		$this->cronjobs = array(
			0 => array(
				'label' => 'VereineCronExits',
				'jobtype' => 'method',
				'class' => '/vereine/class/vereineexits.class.php',
				'objectname' => 'VereineExits',
				'method' => 'runDue',
				'parameters' => '',
				'comment' => 'VereineCronExitsHelp',
				'frequency' => 1,
				'unitfrequency' => 86400,
				'status' => 1,
				'test' => 'isModEnabled("vereine")',
				'priority' => 50,
			),
			1 => array(
				'label' => 'VereineCronHooks',
				'jobtype' => 'method',
				'class' => '/vereine/class/vereinehooks.class.php',
				'objectname' => 'VereineHooks',
				'method' => 'runDue',
				'parameters' => '',
				'comment' => 'VereineCronHooksHelp',
				'frequency' => 5,
				'unitfrequency' => 60,
				'status' => 1,
				'test' => 'isModEnabled("vereine")',
				'priority' => 50,
			),
			// Late loans of equipment: a reminder to the borrower once a week (#26).
			2 => array(
				'label' => 'VereineCronLoans',
				'jobtype' => 'method',
				'class' => '/vereine/class/vereineloans.class.php',
				'objectname' => 'VereineLoans',
				'method' => 'runDue',
				'parameters' => '',
				'comment' => 'VereineCronLoansHelp',
				'frequency' => 1,
				'unitfrequency' => 86400,
				'status' => 1,
				'test' => 'isModEnabled("vereine")',
				'priority' => 60,
			),
			// Memberships whose paid period is over (#302); does nothing until it is switched on in the fee setup.
			3 => array(
				'label' => 'VereineCronFees',
				'jobtype' => 'method',
				'class' => '/vereine/class/vereinefeeauto.class.php',
				'objectname' => 'VereineFeeAuto',
				'method' => 'runDue',
				'parameters' => '',
				'comment' => 'VereineCronFeesHelp',
				'frequency' => 1,
				'unitfrequency' => 86400,
				'status' => 1,
				'test' => 'isModEnabled("vereine")',
				'priority' => 55,
			),
		);

		$this->rights = array();
		$r = 0;
		$this->rights[$r][0] = $this->numero.'01';
		$this->rights[$r][1] = 'Read the association overview and its data (also through the API)';
		$this->rights[$r][4] = 'association';
		$this->rights[$r][5] = 'read';
		$r++;
		$this->rights[$r][0] = $this->numero.'02';
		$this->rights[$r][1] = 'Link members and third parties and bring them in line';
		$this->rights[$r][4] = 'partner';
		$this->rights[$r][5] = 'write';
		$r++;
		$this->rights[$r][0] = $this->numero.'03';
		$this->rights[$r][1] = 'Read member summaries for a website through the API: membership, fee and open invoices';
		$this->rights[$r][4] = 'website';
		$this->rights[$r][5] = 'read';
		$r++;
		$this->rights[$r][0] = $this->numero.'04';
		$this->rights[$r][1] = 'Send membership applications through the API: members in draft with consents';
		$this->rights[$r][4] = 'application';
		$this->rights[$r][5] = 'write';
		$r++;
		// A service that synchronises follows the change feed; that is not the same as reading a member's own data.
		$this->rights[$r][0] = $this->numero.'05';
		$this->rights[$r][1] = 'Follow the change feed of the association for a service that synchronises';
		$this->rights[$r][4] = 'sync';
		$this->rights[$r][5] = 'read';
		$r++;
		// Acting for a person is not the same as synchronising, and not the same as reading summaries.
		$this->rights[$r][0] = $this->numero.'06';
		$this->rights[$r][1] = 'Act through the API for people a client vouches for, within their own bindings';
		$this->rights[$r][4] = 'identity';
		$this->rights[$r][5] = 'use';
		$r++;
		// Dates of birth and tax identifiers of donors: only for whoever prepares the report (#6).
		$this->rights[$r][0] = $this->numero.'07';
		$this->rights[$r][1] = 'Prepare the donation report to the tax office: donors with date of birth, vbPK, XML';
		$this->rights[$r][4] = 'donation';
		$this->rights[$r][5] = 'write';
		$r++;
		// A website or app that knows its members itself acts for them by member id, without a binding (#264).
		$this->rights[$r][0] = $this->numero.'08';
		$this->rights[$r][1] = 'Act through the API for any member by member id: own data, documents, invoices, meetings, events, accounts, consents';
		$this->rights[$r][4] = 'members';
		$this->rights[$r][5] = 'act';
		$r++;
		// Voting for a member is a right of its own, so an association decides it on purpose.
		$this->rights[$r][0] = $this->numero.'09';
		$this->rights[$r][1] = 'Vote through the API for any member by member id';
		$this->rights[$r][4] = 'members';
		$this->rights[$r][5] = 'vote';
		$r++;
		// Checking members in at a general assembly through an application, in the name of the board (#272).
		$this->rights[$r][0] = $this->numero.'10';
		$this->rights[$r][1] = 'Check members in at a general assembly through the API, in the name of a board member';
		$this->rights[$r][4] = 'attendance';
		$this->rights[$r][5] = 'write';
		$r++;
		// Recording what members took part in, such as a competition an application ran (#273).
		$this->rights[$r][0] = $this->numero.'11';
		$this->rights[$r][1] = 'Record and read participations of members through the API: events, competitions, helper services';
		$this->rights[$r][4] = 'participation';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->menu = array();
		$r = 0;
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members',
			'type' => 'left',
			'titre' => 'VereineMenuAssociation',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle paddingright"'),
			'mainmenu' => 'members',
			'leftmenu' => 'vereine',
			'url' => '/vereine/vereineindex.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuPartners',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_partners',
			'url' => '/vereine/partners.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire") && $user->hasRight("societe", "lire")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuFeeRun',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_feerun',
			'url' => '/vereine/fees_run.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuFunctions',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_functions',
			'url' => '/vereine/functions.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuMeetings',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_meetings',
			'url' => '/vereine/meetings.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuResolutions',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_resolutions',
			'url' => '/vereine/resolutions.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuCirculars',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_circulars',
			'url' => '/vereine/circulars.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuLetters',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_authority',
			'url' => '/vereine/authority.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		// Membership applications that came in over the website.
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuApplications',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_applications',
			'url' => '/vereine/applications.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// The declaration of consent to print.
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuConsentForm',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_consentform',
			'url' => '/vereine/consents.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// The blank application for membership, one per member type.
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuApplication',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_application',
			'url' => '/vereine/application.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// Volunteer allowances with their limits and the list for the reports (#7).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuVolunteers',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_volunteers',
			'url' => '/vereine/volunteer.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// The files of the association: finished documents with their codes, and the export (#123).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuArchive',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_archive',
			'url' => '/vereine/archive.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// Honours, jubilees and birthdays (#27), and the member statistics for federations (#28).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuHonours',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_honours',
			'url' => '/vereine/honours.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		// What members took part in, recorded for several at once, and who was active in a year (#273).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuParticipations',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_participations',
			'url' => '/vereine/participations.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuStatistics',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_statistics',
			'url' => '/vereine/statistics.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		// The association's equipment and who has it (#26).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuInventory',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_inventory',
			'url' => '/vereine/inventory.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("adherent", "lire")',
			'target' => '',
			'user' => 0,
		);
		// The donation report to the tax office (#6).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuDonations',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_donations',
			'url' => '/vereine/donations.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("vereine", "donation", "write")',
			'target' => '',
			'user' => 0,
		);
		// Invoices paid over their total, and what becomes of the excess (#54).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuOverpayments',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_overpayments',
			'url' => '/vereine/overpayments.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read") && $user->hasRight("facture", "lire")',
			'target' => '',
			'user' => 0,
		);
		// The way through a general assembly: before, on the day, afterwards (#127).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuAssembly',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_assembly',
			'url' => '/vereine/assembly.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// Events of the association from templates: one project of Dolibarr per event (#23).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuEvents',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_events',
			'url' => '/vereine/events.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// What the association has to do again and again, with its days (#24).
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuDuties',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_duties',
			'url' => '/vereine/duties.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// The income and expenditure account with the statement of assets.
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuAccount',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_account',
			'url' => '/vereine/account.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// The audit of the auditors: they get the module's read right through the group of their function.
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuAudit',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_audit',
			'url' => '/vereine/audit.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->hasRight("vereine", "association", "read")',
			'target' => '',
			'user' => 0,
		);
		// The same setup page as in the module list, for administrators who work in Members.
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=members,fk_leftmenu=vereine',
			'type' => 'left',
			'titre' => 'VereineMenuPartnerSetup',
			'mainmenu' => 'members',
			'leftmenu' => 'vereine_partnersetup',
			'url' => '/vereine/admin/partners.php',
			'langs' => 'vereine@vereine',
			'position' => 1100 + $r,
			'enabled' => 'isModEnabled("vereine")',
			'perms' => '$user->admin',
			'target' => '',
			'user' => 0,
		);
	}

	/**
	 * Enable the module: register constants, rights and menus.
	 *
	 * @param string $options Options when enabling the module ('', 'noboxes')
	 * @return int<-1,1> 1 if OK, <=0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $user, $langs;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

		// Tables are created once and kept when the module is disabled, so an
		// update or a re-activation never loses the log.
		$result = $this->_load_tables('/vereine/sql/');
		if ($result < 0) {
			return -1;
		}

		$this->remove($options);

		$sql = array();
		$result = $this->_init($sql, $options);
		if ($result <= 0) {
			return $result;
		}

		// Not gated on isModEnabled(): the Third parties and Categories modules this
		// module depends on are enabled in the same request, and $conf does not show
		// them yet. Their tables belong to every Dolibarr installation.
		dol_include_once('/vereine/class/vereinepartnerservice.class.php');
		$service = new VereinePartnerService($this->db);
		if ($service->ensureCategories($user, $langs) < 0) {
			$this->error = $service->error;
			dol_syslog('modVereine::init '.$service->error, LOG_ERR);
		}

		// Standard tax profiles arrive as suggestions; a profile the association
		// changed keeps its code, so it is never replaced.
		dol_include_once('/vereine/class/vereinetaxprofiles.class.php');
		$langs->load('vereine@vereine');
		$taxProfiles = new VereineTaxProfiles($this->db);
		if ($taxProfiles->ensureStandard($langs, $user) < 0) {
			$this->error = $taxProfiles->error;
			dol_syslog('modVereine::init '.$taxProfiles->error, LOG_ERR);
		}
		// The extra field "tax profile" on products and invoice lines; kept when the module is disabled.
		dol_include_once('/vereine/class/vereinetaxassign.class.php');
		$assign = new VereineTaxAssign($this->db);
		if ($assign->ensureFields() < 0) {
			$this->error = $assign->error;
			dol_syslog('modVereine::init '.$assign->error, LOG_ERR);
		}
		// The fee model as extra fields on Dolibarr's member type; kept when the module is disabled.
		dol_include_once('/vereine/class/vereinefeemodel.class.php');
		$feeModel = new VereineFeeModel($this->db);
		if ($feeModel->ensureFields() < 0) {
			$this->error = $feeModel->error;
			dol_syslog('modVereine::init '.$feeModel->error, LOG_ERR);
		}
		// Member fields for fee exemption and proof of a discount; kept when the module is disabled.
		dol_include_once('/vereine/class/vereinefeediscountstore.class.php');
		$discountStore = new VereineFeeDiscountStore($this->db);
		if ($discountStore->ensureFields() < 0) {
			$this->error = $discountStore->error;
			dol_syslog('modVereine::init '.$discountStore->error, LOG_ERR);
		}
		// The functions suggested for Austria; changed or switched off ones stay as the association left them.
		dol_include_once('/vereine/class/vereinefunctions.class.php');
		$functions = new VereineFunctions($this->db);
		if ($functions->ensureStandard() < 0 || $functions->ensureFields() < 0) {
			$this->error = $functions->error;
			dol_syslog('modVereine::init '.$functions->error, LOG_ERR);
		}
		// Member field for the third party that pays the fees of a family; kept when the module is disabled.
		dol_include_once('/vereine/class/vereinefeefamilystore.class.php');
		$familyStore = new VereineFeeFamilyStore($this->db);
		if ($familyStore->ensureFields() < 0) {
			$this->error = $familyStore->error;
			dol_syslog('modVereine::init '.$familyStore->error, LOG_ERR);
		}
		// The slim event for website webhooks, so a webhook target can choose it.
		dol_include_once('/vereine/class/vereinewebsiteevents.class.php');
		if (VereineWebsiteEvents::ensureTriggerCode($this->db) < 0) {
			dol_syslog('modVereine::init adding '.VereineWebsiteEvents::TRIGGER_CODE.': '.$this->db->lasterror(), LOG_ERR);
		}

		// The website profiles of 1.1.0 become fields of the member the association keeps like any other (#260).
		dol_include_once('/vereine/class/vereinewebsiteprofiles.class.php');
		$websiteProfiles = new VereineWebsiteProfiles($this->db);
		$taken = $websiteProfiles->migrate($user);
		if ($taken != 0) {
			dol_syslog('modVereine::init website profiles of 1.1.0: '.($taken < 0 ? $websiteProfiles->error : $taken.' members taken over'), $taken < 0 ? LOG_ERR : LOG_INFO);
		}

		// Line breaks stored as \n by the text areas before 0.5.3 become real line breaks.
		dol_include_once('/vereine/class/vereinetextrepair.class.php');
		$repaired = VereineTextRepair::run($this->db);
		if ($repaired != 0) {
			dol_syslog('modVereine::init repaired line breaks in '.$repaired.' values', $repaired < 0 ? LOG_ERR : LOG_INFO);
		}

		// Votes of earlier versions get their entry in the register of resolutions.
		dol_include_once('/vereine/class/vereineresolutions.class.php');
		$register = new VereineResolutions($this->db);
		$written = $register->backfill($user);
		if ($written > 0) {
			dol_syslog('modVereine::init wrote '.$written.' entries in the register of resolutions', LOG_INFO);
		}

		// The suggested event templates, so a first event has a checklist to start from (#23).
		dol_include_once('/vereine/class/vereineevents.class.php');
		$events = new VereineEvents($this->db);
		if ($events->ensureStandard() < 0) {
			$this->error = $events->error;
			dol_syslog('modVereine::init '.$events->error, LOG_ERR);
		}

		// What Austrian law asks of every association goes into the catalogue of duties (#24).
		dol_include_once('/vereine/class/vereineduties.class.php');
		$duties = new VereineDuties($this->db);
		if ($duties->ensureStandard() < 0) {
			$this->error = $duties->error;
			dol_syslog('modVereine::init '.$duties->error, LOG_ERR);
		}

		// The suggested kinds of participations and honours in their dictionaries (#273, #274).
		dol_include_once('/vereine/class/vereineparticipations.class.php');
		dol_include_once('/vereine/class/vereinehonours.class.php');
		$participations = new VereineParticipations($this->db);
		$honourStore = new VereineHonours($this->db);
		if ($participations->ensureStandard() < 0 || $honourStore->ensureStandard() < 0) {
			$this->error = $participations->error !== '' ? $participations->error : $honourStore->error;
			dol_syslog('modVereine::init '.$this->error, LOG_ERR);
		}
		// Networks Dolibarr's dictionary lacks, such as TikTok and Linktree, for channels and accounts.
		dol_include_once('/vereine/class/vereinesocial.class.php');
		$socialStore = new VereineSocial($this->db);
		if ($socialStore->ensureStandard() < 0) {
			$this->error = $socialStore->error;
			dol_syslog('modVereine::init '.$socialStore->error, LOG_ERR);
		}

		// The e-mails of the module as Dolibarr templates, with the text they always had.
		dol_include_once('/vereine/class/vereinemailtemplates.class.php');
		$mailTemplates = new VereineMailTemplates($this->db);
		if ($mailTemplates->ensureDefaults($langs) < 0) {
			$this->error = $mailTemplates->error;
			dol_syslog('modVereine::init '.$mailTemplates->error, LOG_ERR);
		}

		// Earlier entries about members and third parties become events in Dolibarr's agenda, once (#112).
		// Without the agenda they wait for a later activation.
		if (isModEnabled('agenda')) {
			dol_include_once('/vereine/class/vereinelog.class.php');
			VereineLog::migrateToEvents($this->db);
		}

		// The application for membership as a document template of Dolibarr's member card.
		$langs->load('vereine@vereine');
		// Without a description: Dolibarr reads that field as the name of a constant with directories to scan.
		addDocumentModel('vereineantrag', 'member', $langs->trans('VereineApplicationTemplate'));

		// The module serves Austrian associations only; the country profile of earlier versions is gone.
		foreach (array('VEREINE_COUNTRY_PROFILE', 'VEREINE_REGISTER_COURT') as $obsolete) {
			dolibarr_del_const($this->db, $obsolete, $conf->entity);
		}

		return $result;
	}

	/**
	 * Disable the module. Association data stays, so a re-activation finds it again.
	 *
	 * @param string $options Options when disabling the module ('', 'noboxes')
	 * @return int<-1,1> 1 if OK, <=0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
