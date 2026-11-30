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
 * Behat steps for qtype_accounting.
 *
 * @package    qtype_accounting
 * @copyright  2024 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\DriverException;
use Behat\Mink\Exception\ExpectationException;
use Behat\Gherkin\Node\TableNode;

/**
 * Behat steps for the Buchungssatz question type.
 *
 * @package    qtype_accounting
 * @copyright  2024 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_qtype_accounting extends behat_base {
    /**
     * Check names and label references after Moodle controls have moved into the editor table.
     *
     * @Then /^the accounting editor controls have accessible names$/
     */
    public function accounting_editor_accessible_names(): void {
        $errors = $this->getSession()->evaluateScript(<<<'JS'
            return Array.from(document.querySelectorAll(`.qtype_accounting-editor-table input,
                .qtype_accounting-editor-table select, .qtype_accounting-editor-table button`))
                .filter(control => control.getClientRects().length && control.type !== 'hidden')
                .filter(control => {
                    const labels = Array.from(control.labels || []).map(label => label.textContent).join(' ');
                    const references = (control.getAttribute('aria-labelledby') || '').split(/\s+/)
                        .map(id => document.getElementById(id)?.textContent || '').join(' ');
                    const name = control.getAttribute('aria-label') || references.trim() || labels.trim()
                        || (control.tagName === 'BUTTON' ? control.textContent.trim() : '');
                    return !name || control.tabIndex < 0;
                }).map(control => control.name || control.outerHTML);
            JS);
        if ($errors) {
            throw new ExpectationException(
                'Unnamed or unfocusable editor controls: ' . implode(', ', $errors),
                $this->getSession()
            );
        }
        if (!$this->getSession()->getPage()->find('css', '.qtype_accounting-editor-table select')) {
            throw new ExpectationException('The enhanced editor table was not built.', $this->getSession());
        }
    }

    /**
     * Check the result of a real browser Tab key press.
     *
     * @Then /^the focused accounting field is "([^"]*)"$/
     * @param string $name Expected form field name.
     */
    public function accounting_focused_field(string $name): void {
        $actual = $this->getSession()->evaluateScript('return document.activeElement.name;');
        if ($actual !== $name) {
            throw new ExpectationException('Expected focus on ' . $name . ', got ' . $actual, $this->getSession());
        }
    }

    /**
     * Run the number-helper regressions against Moodle's real AMD module.
     *
     * @Then /^the accounting number helpers pass their regression checks$/
     */
    public function accounting_number_helpers_pass(): void {
        $this->getSession()->executeScript(file_get_contents(__DIR__ . '/../fixtures/entry_utils.js'));
        $completed = $this->getSession()->wait(
            self::get_timeout() * 1000,
            'window.accountingNumberChecks !== null'
        );
        $error = $this->getSession()->evaluateScript('return window.accountingNumberChecks;');
        if (!$completed || $error !== '') {
            throw new ExpectationException(
                'Accounting number checks failed: ' . ($error ?? 'AMD module did not load.'),
                $this->getSession()
            );
        }
    }

    /**
     * Resize the browser and wait for the question's responsive layout.
     *
     * @When /^I view the accounting question in a "(wide|narrow)" window$/
     * @param string $layout Requested layout.
     */
    public function accounting_window_layout(string $layout): void {
        $narrow = $layout === 'narrow';
        $this->getSession()->resizeWindow($narrow ? 480 : 1920, 1000);
        $active = $narrow ? 'true' : 'false';
        $ready = $this->getSession()->wait(
            self::get_timeout() * 1000,
            "document.querySelector('.qtype_accounting-question-container')" .
                ".classList.contains('qtype_accounting-mobile-active') === " . $active
        );
        if (!$ready) {
            throw new ExpectationException('Accounting layout did not change to ' . $layout, $this->getSession());
        }
    }

    /**
     * Create questions with their own account list.
     *
     * Every question offers the accounts 1200, 8400, 9998 and 9999 and the accounts of its answer.
     *
     * @Given /^the following accounting questions exist:$/
     * @param TableNode $table Question data, including account names and amounts.
     */
    public function accounting_questions_exist(TableNode $table): void {
        global $DB;
        $generator = testing_util::get_data_generator()->get_plugin_generator('core_question');
        foreach ($table->getHash() as $data) {
            $category = $DB->get_record('question_categories', ['name' => $data['questioncategory']], '*', MUST_EXIST);
            $names = array_values(array_unique(
                ['1200', '8400', '9998', '9999', $data['debitaccount'] ?? '1200', $data['creditaccount'] ?? '8400']
            ));
            $keys = \qtype_accounting\question_accounts::assign_keys($names, []);
            $data['category'] = $category->id;
            $data['accounts'] = $names;
            $data['accountkeys'] = $keys;
            $data['numberformat'] = $data['numberformat'] ?? 'de';
            if (isset($data['questiontext'])) {
                $data['questiontext'] = ['text' => $data['questiontext'], 'format' => FORMAT_HTML];
            }
            foreach (['debit', 'credit'] as $side) {
                $name = $data[$side . 'account'] ?? ($side === 'debit' ? '1200' : '8400');
                $data[$side . 'account'] = [$keys[$name]];
                $data[$side . 'amount'] = [(float)($data[$side . 'amount'] ?? 1000)];
            }
            unset($data['questioncategory'], $data['qtype']);
            $generator->create_question('accounting', null, $data);
        }
    }

    /**
     * Check filled answers through visible controls, including the localised amounts.
     *
     * @Then /^the accounting response has debit "([^"]*)" amount "([^"]*)" and credit "([^"]*)" amount "([^"]*)"$/
     * @param string $debit Debit account label.
     * @param string $debitamount Debit amount.
     * @param string $credit Credit account label.
     * @param string $creditamount Credit amount.
     */
    public function accounting_response_matches(string $debit, string $debitamount, string $credit, string $creditamount): void {
        foreach (['debit' => [$debit, $debitamount], 'credit' => [$credit, $creditamount]] as $side => [$account, $amount]) {
            $select = $this->find('xpath', '//select[contains(@name,"' . $side . 'account_0")]');
            $selected = $select->find('css', 'option[value="' . $select->getValue() . '"]');
            $input = $this->find('xpath', '//input[contains(@name,"' . $side . 'amount_0")]');
            if (!$selected || $selected->getText() !== $account || $input->getValue() !== $amount) {
                throw new ExpectationException(
                    'Accounting response differs from the expected accounts or amounts.',
                    $this->getSession()
                );
            }
        }
    }

    /**
     * Create a site-wide chart of accounts template.
     *
     * @Given /^the accounting chart template "([^"]*)" with accounts "([^"]*)" exists$/
     * @param string $name Template name.
     * @param string $accounts Comma-separated account names.
     */
    public function accounting_chart_template_exists(string $name, string $accounts): void {
        $chartid = \qtype_accounting\chart_manager::create_chart($name, \context_system::instance()->id);
        foreach (explode(',', $accounts) as $sortorder => $account) {
            \qtype_accounting\account_manager::add($chartid, trim($account), $sortorder);
        }
    }
}
