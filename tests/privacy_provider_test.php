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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;
use qtype_accounting\privacy\provider;

/**
 * Tests the export of chart template audit data.
 *
 * @package    qtype_accounting
 * @copyright  2026 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_accounting\privacy\provider
 */
final class privacy_provider_test extends \advanced_testcase {
    /**
     * Only charts last modified by the requesting user are exported.
     */
    public function test_export_user_data(): void {
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(1700000000);
        $context = \context_system::instance();
        $user = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();

        $this->setUser($user);
        chart_manager::create_chart('My chart', $context->id);
        $sharedchart = chart_manager::create_chart('Edited by someone else', $context->id);
        $this->setUser($otheruser);
        chart_manager::update_chart($sharedchart, 'Edited by someone else');

        provider::export_user_data(new approved_contextlist($user, 'qtype_accounting', [$context->id]));

        $path = [get_string('chartofaccounts_section', 'qtype_accounting')];
        $charts = writer::with_context($context)->get_data($path)->charts;
        $this->assertCount(1, $charts);
        $this->assertSame('My chart', $charts[0]->name);
        $this->assertSame(transform::datetime(1700000000), $charts[0]->timemodified);
    }
}
