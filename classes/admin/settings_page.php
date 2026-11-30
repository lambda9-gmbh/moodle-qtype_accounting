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

/**
 * Shared settings page for the Buchungssatz question type.
 *
 * @package    qtype_accounting
 * @copyright  2026 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_accounting\admin;

use admin_setting_configcheckbox;
use admin_setting_configselect;
use admin_setting_configtext;
use admin_setting_heading;

/**
 * One settings page for plugin configuration and site-wide chart templates.
 *
 * @package    qtype_accounting
 * @copyright  2026 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings_page extends \admin_settingpage {
    /** @var string Permission shared by settings and all template-management actions. */
    public const CAPABILITY = 'qtype/accounting:config';

    /**
     * Build the native Moodle settings, also used to install their defaults.
     *
     * @param bool $fulltree Whether to include the individual settings.
     */
    public function __construct(bool $fulltree) {
        parent::__construct('qtypesettingaccounting', get_string('pluginname', 'qtype_accounting'), self::CAPABILITY);
        if (!$fulltree) {
            return;
        }
        $this->add(new admin_setting_heading(
            'qtype_accounting/gradingheading',
            get_string('settings_grading', 'qtype_accounting'),
            ''
        ));

        $this->add(new admin_setting_configselect(
            'qtype_accounting/defaultgradingmode',
            get_string('defaultgradingmode', 'qtype_accounting'),
            get_string('defaultgradingmode_desc', 'qtype_accounting'),
            \qtype_accounting\scorer::GRADINGMODE_PERCENT,
            [
                \qtype_accounting\scorer::GRADINGMODE_PERCENT => get_string('gradingmode_percent', 'qtype_accounting'),
                \qtype_accounting\scorer::GRADINGMODE_POINTS => get_string('gradingmode_points', 'qtype_accounting'),
            ]
        ));

        $this->add(new admin_setting_configcheckbox(
            'qtype_accounting/strictpairs',
            get_string('strictpairs', 'qtype_accounting'),
            get_string('strictpairs_desc', 'qtype_accounting'),
            1
        ));

        $this->add(new admin_setting_configcheckbox(
            'qtype_accounting/accountsonlyexception',
            get_string('accountsonlyexception', 'qtype_accounting'),
            get_string('accountsonlyexception_desc', 'qtype_accounting'),
            0
        ));

        $this->add(new admin_setting_heading(
            'qtype_accounting/displayheading',
            get_string('settings_display', 'qtype_accounting'),
            ''
        ));

        $this->add(new admin_setting_configcheckbox(
            'qtype_accounting/showpercolumn',
            get_string('showpercolumn', 'qtype_accounting'),
            get_string('showpercolumn_desc', 'qtype_accounting'),
            1
        ));

        $this->add(new admin_setting_configtext(
            'qtype_accounting/amountminwidth',
            get_string('amountminwidth', 'qtype_accounting'),
            get_string('amountminwidth_desc', 'qtype_accounting'),
            \qtype_accounting\amount_helper::DEFAULT_MIN_WIDTH,
            PARAM_INT,
            5
        ));

        $this->add(new admin_setting_configcheckbox(
            'qtype_accounting/showaccountsindropdown',
            get_string('showaccountsindropdown', 'qtype_accounting'),
            get_string('showaccountsindropdown_desc', 'qtype_accounting'),
            1
        ));

        $this->add(new admin_setting_configselect(
            'qtype_accounting/defaultcurrency',
            get_string('defaultcurrency', 'qtype_accounting'),
            get_string('defaultcurrency_desc', 'qtype_accounting'),
            \qtype_accounting\currency_helper::DEFAULT_CURRENCY,
            \qtype_accounting\currency_helper::get_options()
        ));

        $this->add(new admin_setting_heading(
            'qtype_accounting/sitechartsheading',
            get_string('sitecharts', 'qtype_accounting'),
            get_string('sitecharts_desc', 'qtype_accounting')
        ));
        $this->add(new \qtype_accounting\admin\setting_sitecharts());
    }

    /**
     * Get the settings URL, independent of Moodle's general question-type configuration permission.
     *
     * @return \moodle_url The shared settings page.
     */
    public function get_settings_page_url(): \moodle_url {
        return new \moodle_url('/question/type/accounting/manage_settings.php');
    }

    /**
     * Register the pages when Moodle skips question-type settings for a delegated user.
     *
     * @param \admin_root $root The administration tree.
     */
    public static function register(\admin_root $root): void {
        if (!$root->locate('qtypesettings')) {
            $root->add('modules', new \admin_category('qtypesettings', get_string('questiontypes', 'admin')));
        }
        if (!$root->locate('qtypesettingaccounting')) {
            $root->add('qtypesettings', new self($root->fulltree));
        }
        if (!$root->locate('qtype_accounting_sitecharts')) {
            $root->add('qtypesettings', new \admin_externalpage(
                'qtype_accounting_sitecharts',
                get_string('sitecharts', 'qtype_accounting'),
                new \moodle_url('/question/type/accounting/manage_charts.php'),
                self::CAPABILITY,
                true
            ));
        }
    }
}
