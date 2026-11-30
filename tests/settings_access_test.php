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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/question/type/accounting/lib.php');

use qtype_accounting\admin\settings_page;

#[\PHPUnit\Framework\Attributes\CoversClass(settings_page::class)]
/**
 * Delegated settings and template management share one system-level permission.
 *
 * @package    qtype_accounting
 * @copyright  2026 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_accounting\admin\settings_page
 */
final class settings_access_test extends \advanced_testcase {
    /**
     * The plugin permission alone exposes all settings and template pages.
     */
    public function test_plugin_permission_is_sufficient(): void {
        $this->resetAfterTest();
        $context = \context_system::instance();
        $user = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability(settings_page::CAPABILITY, CAP_ALLOW, $role, $context->id);
        role_assign($role, $user->id, $context->id);
        $this->setUser($user);

        $this->assertFalse(has_capability('moodle/site:config', $context));
        $this->assertFalse(has_capability('moodle/question:config', $context));
        admin_get_root(true);
        qtype_accounting_after_require_login();
        $root = admin_get_root();
        $page = $root->locate('qtypesettingaccounting');
        $this->assertInstanceOf(settings_page::class, $page);
        $this->assertTrue($page->check_access());
        $this->assertTrue($root->locate('qtype_accounting_sitecharts')->check_access());
        $this->assertCount(11, (array)$page->settings);
        $expectedurl = new \moodle_url('/question/type/accounting/manage_settings.php');
        $this->assertTrue($page->get_settings_page_url()->compare($expectedurl));

        // Rebuilding after a save must not lose access to the settings or template pages.
        settings_page::register(admin_get_root(true));
        $this->assertTrue(admin_get_root()->locate('qtypesettingaccounting')->check_access());
        $this->assertTrue(admin_get_root()->locate('qtype_accounting_sitecharts')->check_access());
    }

    /**
     * General question-type configuration does not bypass the plugin permission.
     */
    public function test_general_question_permission_is_insufficient(): void {
        $this->resetAfterTest();
        $context = \context_system::instance();
        $user = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('moodle/question:config', CAP_ALLOW, $role, $context->id);
        role_assign($role, $user->id, $context->id);
        $this->setUser($user);
        $root = admin_get_root(true);

        $this->assertFalse($root->locate('qtypesettingaccounting')->check_access());
        $this->assertFalse($root->locate('qtype_accounting_sitecharts')->check_access());
    }

    /**
     * A course assignment does not grant access to site-wide plugin settings.
     */
    public function test_course_assignment_does_not_grant_access(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_system::instance();
        assign_capability(settings_page::CAPABILITY, CAP_ALLOW, $role, $context->id);
        role_assign($role, $user->id, \context_course::instance($course->id)->id);
        $this->setUser($user);

        $this->assertFalse(has_capability(settings_page::CAPABILITY, $context));
        $this->assertFalse((new settings_page(true))->check_access());
    }

    /**
     * Administrators retain access without an explicit role assignment.
     */
    public function test_administrator_retains_access(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $root = admin_get_root(true);
        $this->assertTrue($root->locate('qtypesettingaccounting')->check_access());
        $this->assertTrue($root->locate('qtype_accounting_sitecharts')->check_access());
    }
}
