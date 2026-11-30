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
 * Buchungssatz question type upgrade code.
 *
 * @package    qtype_accounting
 * @copyright  2024 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the qtype_accounting plugin.
 *
 * Moodle's upgrade API requires a single function with one
 * `if ($oldversion < N) { ... savepoint }` block per version step.
 *
 * @param int $oldversion The old version of the plugin.
 * @return bool True on success.
 */
function xmldb_qtype_accounting_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2024010107) {
        // Add explanation field to qtype_accounting_entries table.
        $table = new xmldb_table('qtype_accounting_entries');
        $field = new xmldb_field('explanation', XMLDB_TYPE_TEXT, null, null, null, null, null, 'fraction');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010107, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010108) {
        // Schema change: Replace accounttype with accountclass, remove description.

        // Step 1: Add accountclass field to accounts table.
        $table = new xmldb_table('qtype_accounting_accounts');
        $field = new xmldb_field('accountclass', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'accountname');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Step 2: Migrate accounttype to accountclass (derive from first digit of account number).
        // Since data can be discarded, we just infer from accountnumber.
        $accounts = $DB->get_records('qtype_accounting_accounts');
        foreach ($accounts as $account) {
            $firstdigit = substr($account->accountnumber, 0, 1);
            $accountclass = is_numeric($firstdigit) ? (int)$firstdigit : 0;
            // Clamp to 0-5 range.
            if ($accountclass > 5) {
                $accountclass = 0;
            }
            $DB->set_field('qtype_accounting_accounts', 'accountclass', $accountclass, ['id' => $account->id]);
        }

        // Step 3: Drop accounttype field from accounts table.
        $field = new xmldb_field('accounttype');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Step 4: Drop description field from charts table.
        $table = new xmldb_table('qtype_accounting_charts');
        $field = new xmldb_field('description');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010108, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010109) {
        // Add accountsindropdown field to options table.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field(
            'accountsindropdown',
            XMLDB_TYPE_INTEGER,
            '5',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'chartofaccountsid'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010109, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010110) {
        // Add numberformat field to options table.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('numberformat', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'de', 'accountsindropdown');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010110, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010111) {
        // Add currency_symbol field to options table.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('currency_symbol', XMLDB_TYPE_CHAR, '5', null, null, null, '€', 'numberformat');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010111, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010112) {
        // Add decimalplaces field to options table.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('decimalplaces', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '2', 'currency_symbol');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010112, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010114) {
        // Add extraentrydeduction field to options table.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('extraentrydeduction', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null, 'decimalplaces');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010114, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010115) {
        // Add allornothinggrading field to options table.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field(
            'allornothinggrading',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'extraentrydeduction'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010115, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010116) {
        // Replace single fraction field with 4 weight fields for granular grading.
        $table = new xmldb_table('qtype_accounting_entries');

        // Add weight_debitaccount field.
        $field = new xmldb_field('weight_debitaccount', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '1', 'creditamount');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add weight_debitamount field.
        $field = new xmldb_field(
            'weight_debitamount',
            XMLDB_TYPE_INTEGER,
            '5',
            null,
            XMLDB_NOTNULL,
            null,
            '1',
            'weight_debitaccount'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add weight_creditaccount field.
        $field = new xmldb_field(
            'weight_creditaccount',
            XMLDB_TYPE_INTEGER,
            '5',
            null,
            XMLDB_NOTNULL,
            null,
            '1',
            'weight_debitamount'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add weight_creditamount field.
        $field = new xmldb_field(
            'weight_creditamount',
            XMLDB_TYPE_INTEGER,
            '5',
            null,
            XMLDB_NOTNULL,
            null,
            '1',
            'weight_creditaccount'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Drop the old fraction field.
        $field = new xmldb_field('fraction');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010116, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010119) {
        $table = new xmldb_table('qtype_accounting_accounts');
        $field = new xmldb_field('accountclass', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'accountname');
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010119, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010121) {
        $table = new xmldb_table('qtype_accounting_accounts');
        $field = new xmldb_field('accountclass', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field, 10);
        }

        upgrade_plugin_savepoint(true, 2024010121, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010126) {
        // Remove accountnumber and accountclass from accounts table, simplify to name-only.

        $table = new xmldb_table('qtype_accounting_accounts');

        // Step 1: Drop the old unique index on chartid-accountnumber.
        $index = new xmldb_index('chartid-accountnumber', XMLDB_INDEX_UNIQUE, ['chartid', 'accountnumber']);
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Step 2: Bake accountnumber into accountname for existing data (e.g. "1200" + "Bank" => "1200 Bank").
        $accounts = $DB->get_records('qtype_accounting_accounts');
        foreach ($accounts as $account) {
            if (!empty($account->accountnumber) && $account->accountnumber !== $account->accountname) {
                $newname = $account->accountnumber . ' ' . $account->accountname;
                $DB->set_field('qtype_accounting_accounts', 'accountname', $newname, ['id' => $account->id]);
            }
        }

        // Step 3: Drop accountnumber column.
        $field = new xmldb_field('accountnumber');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Step 4: Drop accountclass column.
        $field = new xmldb_field('accountclass');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Step 5: Add unique index on chartid-accountname.
        $index = new xmldb_index('chartid-accountname', XMLDB_INDEX_UNIQUE, ['chartid', 'accountname']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Step 6: Widen debitaccount and creditaccount in entries table to char(255).
        $table = new xmldb_table('qtype_accounting_entries');

        $field = new xmldb_field('debitaccount', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'sortorder');
        $dbman->change_field_precision($table, $field);

        $field = new xmldb_field('creditaccount', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'debitamount');
        $dbman->change_field_precision($table, $field);

        upgrade_plugin_savepoint(true, 2024010126, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010127) {
        // Convert extraentrydeduction from percentage (0-100) to fraction (0.0-1.0).
        $DB->execute(
            "UPDATE {qtype_accounting_options} SET extraentrydeduction = extraentrydeduction / 100 WHERE extraentrydeduction > 1"
        );

        // Increase precision to support fractional values like 0.1666667.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('extraentrydeduction', XMLDB_TYPE_NUMBER, '10, 7', null, null, null, null, 'currency_symbol');
        $dbman->change_field_precision($table, $field);

        upgrade_plugin_savepoint(true, 2024010127, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010128) {
        // Remove decimalplaces field - always use 2 decimal places.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('decimalplaces');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010128, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010129) {
        // Remove currency_symbol field.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('currency_symbol');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010129, 'qtype', 'accounting');
    }

    if ($oldversion < 2024010130) {
        // Refactor: Replace name-based account references with ID-based references.
        $table = new xmldb_table('qtype_accounting_entries');

        // Step 1: Add new integer ID columns.
        $field = new xmldb_field('debitaccountid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'sortorder');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('creditaccountid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'debitamount');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Step 2: Migrate existing name-based data to IDs.
        $entries = $DB->get_records_sql(
            "SELECT e.*, d.id AS mappeddebitid, c.id AS mappedcreditid
               FROM {qtype_accounting_entries} e
               LEFT JOIN {qtype_accounting_options} o ON o.questionid = e.questionid
               LEFT JOIN {qtype_accounting_accounts} d ON d.chartid = o.chartofaccountsid
                    AND d.accountname = e.debitaccount
               LEFT JOIN {qtype_accounting_accounts} c ON c.chartid = o.chartofaccountsid
                    AND c.accountname = e.creditaccount"
        );
        foreach ($entries as $entry) {
            if (!empty($entry->debitaccount) && $entry->mappeddebitid) {
                $entry->debitaccountid = $entry->mappeddebitid;
            }
            if (!empty($entry->creditaccount) && $entry->mappedcreditid) {
                $entry->creditaccountid = $entry->mappedcreditid;
            }
            unset($entry->mappeddebitid, $entry->mappedcreditid);
            $DB->update_record('qtype_accounting_entries', $entry);
        }

        // Step 3: Drop old name-based columns.
        $field = new xmldb_field('debitaccount');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        $field = new xmldb_field('creditaccount');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2024010130, 'qtype', 'accounting');
    }

    if ($oldversion < 2026112200) {
        // Existing questions keep the weighted percentage grading.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('gradingmode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'percent', 'maxentries');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026112200, 'qtype', 'accounting');
    }

    if ($oldversion < 2026112205) {
        // Existing questions keep an empty currency and show the symbol of the site default.
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('currency', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'gradingmode');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026112205, 'qtype', 'accounting');
    }

    // Steps 2026112206 and 2026112207 moved charts of accounts between contexts during development.
    // They are superseded by 2026112300, which copies the accounts into the questions.
    if ($oldversion < 2026112207) {
        upgrade_plugin_savepoint(true, 2026112207, 'qtype', 'accounting');
    }

    if ($oldversion < 2026112300) {
        // Each question gets its own copy of the accounts of its chart.
        $table = new xmldb_table('qtype_accounting_qaccounts');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('questionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('accountkey', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('accountname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('questionid', XMLDB_KEY_FOREIGN, ['questionid'], 'question', ['id']);
        $table->add_index('questionid-accountkey', XMLDB_INDEX_UNIQUE, ['questionid', 'accountkey']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // The account key is the former account ID, so the correct entries and all saved
        // responses, which store these IDs, keep referring to the same accounts.
        $DB->execute(
            "INSERT INTO {qtype_accounting_qaccounts} (questionid, accountkey, accountname, sortorder)
             SELECT o.questionid, a.id, a.accountname, a.sortorder
               FROM {qtype_accounting_options} o
               JOIN {qtype_accounting_accounts} a ON a.chartid = o.chartofaccountsid
              WHERE NOT EXISTS (SELECT 1 FROM {qtype_accounting_qaccounts} q WHERE q.questionid = o.questionid)"
        );

        // Only site-wide charts remain, as templates; course charts are no longer offered.
        $syscontextid = context_system::instance()->id;
        $DB->execute(
            "DELETE FROM {qtype_accounting_accounts}
              WHERE chartid IN (SELECT id FROM {qtype_accounting_charts} WHERE contextid <> ?)",
            [$syscontextid]
        );
        $DB->delete_records_select('qtype_accounting_charts', 'contextid <> ?', [$syscontextid]);

        $table = new xmldb_table('qtype_accounting_options');
        $key = new xmldb_key('chartofaccountsid', XMLDB_KEY_FOREIGN, ['chartofaccountsid'], 'qtype_accounting_charts', ['id']);
        $dbman->drop_key($table, $key);
        $field = new xmldb_field('chartofaccountsid');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        $table = new xmldb_table('qtype_accounting_entries');
        foreach (['debitaccountid', 'creditaccountid'] as $name) {
            $dbman->drop_key($table, new xmldb_key($name, XMLDB_KEY_FOREIGN, [$name], 'qtype_accounting_accounts', ['id']));
        }

        upgrade_plugin_savepoint(true, 2026112300, 'qtype', 'accounting');
    }

    if ($oldversion < 2026113000) {
        // Moodle registers the shared plugin-configuration permission from db/access.php.
        upgrade_plugin_savepoint(true, 2026113000, 'qtype', 'accounting');
    }

    if ($oldversion < 2026113001) {
        // Preserve the full chart for questions previously saved with All (stored as zero).
        $DB->set_field('qtype_accounting_options', 'accountsindropdown', -1, ['accountsindropdown' => 0]);
        $table = new xmldb_table('qtype_accounting_options');
        $field = new xmldb_field('accountsindropdown', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '-1');
        $dbman->change_field_default($table, $field);
        upgrade_plugin_savepoint(true, 2026113001, 'qtype', 'accounting');
    }

    return true;
}
