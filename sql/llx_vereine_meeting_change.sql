-- Copyright (C) 2026 IT-Tabelander <https://it.tabelander.co.at>
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see https://www.gnu.org/licenses/.

-- A change of the title, the day or the time of a meeting, old and new, and whether those invited were told (#290).
CREATE TABLE llx_vereine_meeting_change(
	rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
	entity INTEGER DEFAULT 1 NOT NULL,
	fk_meeting INTEGER NOT NULL,
	status VARCHAR(16) NOT NULL,
	old_title VARCHAR(255) NOT NULL,
	new_title VARCHAR(255) NOT NULL,
	old_day DATE NOT NULL,
	new_day DATE NOT NULL,
	old_time VARCHAR(5) NOT NULL,
	new_time VARCHAR(5) NOT NULL,
	notified INTEGER DEFAULT 0 NOT NULL,
	failed INTEGER DEFAULT 0 NOT NULL,
	letters INTEGER DEFAULT 0 NOT NULL,
	fk_user INTEGER,
	datec DATETIME NOT NULL
) ENGINE=innodb;
