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
 * \file    class/vereinefeeautorules.class.php
 * \ingroup vereine
 * \brief   When a fee invoice is due and which fees may be created without anybody looking.
 *
 * Plain PHP without Dolibarr, tested in tests/run.php.
 */

require_once __DIR__.'/vereinefeerules.class.php';

/**
 * Rules of the automatic renewal of memberships.
 */
class VereineFeeAutoRules
{
	/** Due as the payment terms of the third party say. */
	const DUE_PARTNER = 'partner';
	/** Due a number of days after the invoice date. */
	const DUE_DAYS = 'days';
	/** Due on a fixed day of the year. */
	const DUE_DATE = 'date';
	/** Kinds of due days. */
	const DUES = array(self::DUE_PARTNER, self::DUE_DAYS, self::DUE_DATE);

	/** Most days between invoice and due day. */
	const MAX_DAYS = 365;
	/** Days a member has at least when the fixed day is near or past. */
	const MIN_DAYS = 14;
	/** Times an e-mail is tried before somebody has to look. */
	const MAX_TRIES = 3;

	/** The fee renews a membership and may be created automatically. */
	const RENEW = 'renew';
	/** The member never had a fee period: the first fee is decided by a person. */
	const FIRST_FEE = 'first_fee';
	/** More than one period is open: somebody has to look. */
	const BACKLOG = 'backlog';

	/**
	 * Language keys of what is wrong with a rule for the due day.
	 *
	 * @param mixed $due   One of DUES
	 * @param mixed $days  Days after the invoice date
	 * @param mixed $month Month of the fixed day
	 * @param mixed $day   Fixed day
	 * @return string[]
	 */
	public static function validateDue($due, $days, $month, $day)
	{
		if (!in_array($due, self::DUES, true)) {
			return array('VereineFeeAutoErrorDue');
		}
		if ($due === self::DUE_DAYS && (!preg_match('/^\d{1,3}$/', trim((string) $days)) || (int) $days < 1 || (int) $days > self::MAX_DAYS)) {
			return array('VereineFeeAutoErrorDays');
		}
		if ($due === self::DUE_DATE && ((int) $month < 1 || (int) $day < 1 || !checkdate((int) $month, (int) $day, 2024))) {
			return array('VereineFeeAutoErrorDate');
		}
		return array();
	}

	/**
	 * Due day of a fee invoice.
	 *
	 * A fixed day is taken in the year the period starts, or the invoice is written when that is later.
	 * When it is less than MIN_DAYS away or past, the member gets MIN_DAYS.
	 *
	 * @param string $due     One of DUES
	 * @param int    $days    Days after the invoice date
	 * @param int    $month   Month of the fixed day
	 * @param int    $day     Fixed day
	 * @param string $today   Invoice date, YYYY-MM-DD
	 * @param string $start   First day of the earliest period on the invoice, YYYY-MM-DD
	 * @return string YYYY-MM-DD, empty for the payment terms of the third party
	 */
	public static function dueDay($due, $days, $month, $day, $today, $start)
	{
		if (self::validateDue($due, $days, $month, $day) || $due === self::DUE_PARTNER) {
			return '';
		}
		if ($due === self::DUE_DAYS) {
			return VereineFeeRules::addDays($today, (int) $days);
		}
		$year = (int) substr(max($today, $start), 0, 4);
		$last = (int) gmdate('t', gmmktime(0, 0, 0, (int) $month, 1, $year));
		return max(sprintf('%04d-%02d-%02d', $year, (int) $month, min((int) $day, $last)), VereineFeeRules::addDays($today, self::MIN_DAYS));
	}

	/**
	 * Whether a previewed fee may be created without anybody looking.
	 *
	 * @param string $status    Status of the row in the preview
	 * @param string $paidUntil End of the last period, empty when there is none
	 * @param int    $backlog   Periods open for the member
	 * @return string RENEW, FIRST_FEE, BACKLOG or the status that stands in the way
	 */
	public static function classify($status, $paidUntil, $backlog)
	{
		if ($status !== 'ready') {
			return (string) $status;
		}
		if ((string) $paidUntil === '') {
			return self::FIRST_FEE;
		}
		return (int) $backlog === 1 ? self::RENEW : self::BACKLOG;
	}
}
