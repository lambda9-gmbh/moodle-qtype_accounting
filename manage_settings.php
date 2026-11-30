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
 * Plugin settings accessible with the dedicated Accounting Entry permission.
 *
 * @package    qtype_accounting
 * @copyright  2026 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use qtype_accounting\admin\settings_page;

require_login(null, false);
require_capability(settings_page::CAPABILITY, context_system::instance());
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/question/type/accounting/manage_settings.php');
$PAGE->set_pagelayout('admin');
$PAGE->set_pagetype('admin-setting-qtypesettingaccounting');
$PAGE->set_title(get_string('pluginname', 'qtype_accounting'));
$PAGE->set_heading($SITE->fullname);

$adminroot = admin_get_root();
settings_page::register($adminroot);
navigation_node::require_admin_tree();

if ($data = data_submitted()) {
    require_sesskey();
    // Only this plugin's settings may be changed through this page.
    $settings = $adminroot->locate('qtypesettingaccounting');
    $allowed = array_fill_keys(array_map(fn($setting) => $setting->get_full_name(), (array)$settings->settings), true);
    admin_write_settings((object)array_intersect_key((array)$data, $allowed));
    // Moodle rebuilds the tree after writing, skipping this question type for delegated users.
    settings_page::register($adminroot);
    if (!$adminroot->errors) {
        redirect($PAGE->url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$settings = $adminroot->locate('qtypesettingaccounting', true);
echo $OUTPUT->header();
if ($adminroot->errors) {
    echo $OUTPUT->notification(get_string('errorwithsettings', 'admin'));
}
echo $OUTPUT->render_from_template('core_admin/settings', [
    'actionurl' => $PAGE->url->out(false),
    'params' => [],
    'sesskey' => sesskey(),
    'return' => '',
    'title' => $settings->visiblename,
    'settings' => $settings->output_html(),
    'showsave' => $settings->show_save(),
]);
$PAGE->requires->js_call_amd('core_form/changechecker', 'watchFormById', ['adminsettings']);
echo $OUTPUT->footer();
