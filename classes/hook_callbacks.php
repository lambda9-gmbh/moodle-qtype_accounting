<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace qtype_accounting;

/**
 * Make delegated plugin settings discoverable without extra Moodle permissions.
 *
 * @package    qtype_accounting
 * @copyright  2026 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Add a direct settings link when the normal site-administration menu is unavailable.
     *
     * @param \core\hook\navigation\primary_extend $hook The primary navigation hook.
     */
    public static function extend_primary_navigation(\core\hook\navigation\primary_extend $hook): void {
        $context = \context_system::instance();
        if (
            !has_capability('qtype/accounting:config', $context) ||
            has_capability('moodle/site:configview', $context)
        ) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('accountingsettings', 'qtype_accounting'),
            new \moodle_url('/question/type/accounting/manage_settings.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'qtype_accounting_settings'
        );
    }
}
