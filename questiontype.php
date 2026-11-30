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
 * Question type class for the Buchungssatz question type.
 *
 * @package    qtype_accounting
 * @copyright  2024 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * The Buchungssatz question type.
 *
 * @package    qtype_accounting
 * @copyright  2024 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_accounting extends question_type {
    /**
     * Whether this question type can be used for random questions.
     *
     * @return bool
     */
    public function is_usable_by_random(): bool {
        return true;
    }

    /**
     * Load the options offered by the interactive hint editor.
     *
     * @param object $hint Stored hint record.
     * @return question_hint_with_parts Hint supporting clear-wrong and part-count options.
     */
    protected function make_hint($hint) {
        return question_hint_with_parts::load_from_record($hint);
    }

    /**
     * Move files from the old area to the new.
     *
     * @param int $questionid The question ID.
     * @param int $oldcontextid The old context ID.
     * @param int $newcontextid The new context ID.
     */
    public function move_files($questionid, $oldcontextid, $newcontextid): void {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    /**
     * Delete the files used by this question.
     *
     * @param int $questionid The question ID.
     * @param int $contextid The context ID.
     */
    protected function delete_files($questionid, $contextid): void {
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    /**
     * Save a question; in points mode the default mark is derived from the correct answer.
     *
     * @param object $question The question being saved.
     * @param object $form The submitted form data.
     * @return object The saved question.
     */
    public function save_question($question, $form) {
        $gradingmode = \qtype_accounting\scorer::normalise_grading_mode($form->gradingmode ?? null);
        if ($gradingmode === \qtype_accounting\scorer::GRADINGMODE_POINTS) {
            $points = $this->count_points($form);
            if ($points > 0) {
                $form->defaultmark = $points;
            }
        }
        return parent::save_question($question, $form);
    }

    /**
     * Count the points a fully correct answer earns, based on submitted entry arrays.
     *
     * @param object $form The submitted form data.
     * @return int The maximum points.
     */
    protected function count_points($form): int {
        $arrays = $this->normalize_entry_arrays($form);
        $entries = [];
        foreach (array_keys($arrays['debitaccount'] + $arrays['creditaccount']) as $i) {
            $entries[] = [
                'debitaccountid' => (int)($arrays['debitaccount'][$i] ?? 0),
                'debitamount' => (string)($arrays['debitamount'][$i] ?? '0'),
                'creditaccountid' => (int)($arrays['creditaccount'][$i] ?? 0),
                'creditamount' => (string)($arrays['creditamount'][$i] ?? '0'),
            ];
        }
        $scorer = new \qtype_accounting\scorer(null, false, 'us', \qtype_accounting\scorer::GRADINGMODE_POINTS);
        return $scorer->max_points($entries);
    }

    /**
     * Save the question-type specific options.
     *
     * @param object $question The question being saved.
     * @return bool True on success.
     */
    public function save_question_options($question) {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        try {
            $optionsquestion = clone $question;
            foreach ((array)$this->build_options_record($question) as $field => $value) {
                $optionsquestion->$field = $value;
            }
            parent::save_question_options($optionsquestion);
            $this->save_accounts($question);
            $DB->delete_records('qtype_accounting_entries', ['questionid' => $question->id]);

            $arrays = $this->normalize_entry_arrays($question);
            $this->save_entries($question->id, $arrays);

            $this->save_hints($question, true);
            $transaction->allow_commit();
        } catch (\Exception $exception) {
            $transaction->rollback($exception);
        }

        return true;
    }

    /**
     * Save the question's account list.
     *
     * The list comes from the editor as text with one account per line, as a list of names, or as the
     * account records of a loaded question. Names known from the edited version (accountkeys, keyed by
     * name) keep their key.
     *
     * @param object $question The question being saved.
     */
    protected function save_accounts($question): void {
        $list = $question->accounts ?? ($question->options->accounts ?? '');
        if (is_array($list) && $list && is_object(reset($list))) {
            $question->accountkeys = \qtype_accounting\question_accounts::keys_by_name($list);
            $list = array_column($list, 'accountname');
        }
        $knownkeys = $question->accountkeys ?? [];
        if (is_string($knownkeys)) {
            $knownkeys = json_decode($knownkeys, true) ?: [];
        }
        $knownkeys = array_filter((array)$knownkeys, 'is_numeric');
        $names = \qtype_accounting\question_accounts::parse_names($list);
        \qtype_accounting\question_accounts::save(
            (int)$question->id,
            \qtype_accounting\question_accounts::assign_keys($names, $knownkeys)
        );
    }

    /**
     * Build the qtype_accounting_options DB record from the submitted question form data.
     *
     * @param object $question The question being saved.
     * @return \stdClass Record ready for $DB->insert_record.
     */
    protected function build_options_record($question): \stdClass {
        $options = new stdClass();
        $options->questionid = $question->id;
        $options->accountsindropdown = $question->accountsindropdown ?? -1;
        $options->numberformat = $question->numberformat ?? 'de';
        $options->extraentrydeduction = $question->extraentrydeduction ?? null;
        $options->allornothinggrading = $question->allornothinggrading ?? 0;
        $options->allowmultipleentries = $question->allowmultipleentries ?? 1;
        $options->maxentries = $question->maxentries ?? 5;
        $options->gradingmode = \qtype_accounting\scorer::normalise_grading_mode($question->gradingmode ?? null);
        $points = $options->gradingmode === \qtype_accounting\scorer::GRADINGMODE_POINTS;
        if ($points && isset($question->extraentrydeductionpoints)) {
            // The edit form offers the deduction in points in points mode; XML import uses extraentrydeduction.
            $options->extraentrydeduction = $question->extraentrydeductionpoints;
        }
        $options->currency = \qtype_accounting\currency_helper::normalise($question->currency ?? null);
        return $options;
    }

    /**
     * Normalise the 8 entry-form arrays (account/amount + weights) into actual arrays.
     *
     * Behat submissions sometimes send scalar values instead of arrays; this coerces those
     * back so the indexed lookups below work uniformly.
     *
     * @param object $question The question being saved.
     * @return array Keyed by field name (debitaccount, debitamount, ..., weight_creditamount).
     */
    protected function normalize_entry_arrays($question): array {
        $fields = [
            'debitaccount', 'debitamount', 'creditaccount', 'creditamount',
            'weight_debitaccount', 'weight_debitamount', 'weight_creditaccount', 'weight_creditamount',
        ];
        $arrays = [];
        foreach ($fields as $field) {
            $value = $question->$field ?? [];
            $arrays[$field] = is_array($value) ? $value : [$value];
        }
        return $arrays;
    }

    /**
     * Save the correct-answer entry rows for a question.
     *
     * Iterates the union of indices across debitaccount and creditaccount, skipping rows where
     * both account fields are empty, and inserts one record per remaining row.
     *
     * @param int $questionid The question ID.
     * @param array $arrays Normalised entry-field arrays (output of normalize_entry_arrays()).
     */
    protected function save_entries(int $questionid, array $arrays): void {
        global $DB;
        $allindices = array_unique(array_merge(array_keys($arrays['debitaccount']), array_keys($arrays['creditaccount'])));
        sort($allindices);
        $sortorder = 0;
        foreach ($allindices as $i) {
            $debitaccountid = intval($arrays['debitaccount'][$i] ?? 0);
            $creditaccountid = intval($arrays['creditaccount'][$i] ?? 0);
            if (empty($debitaccountid) && empty($creditaccountid)) {
                continue;
            }
            $record = new stdClass();
            $record->questionid = $questionid;
            $record->sortorder = $sortorder++;
            $record->debitaccountid = $debitaccountid ?: null;
            $record->debitamount = \qtype_accounting\amount_helper::decimal_amount(
                \qtype_accounting\amount_helper::parse_cents((string)($arrays['debitamount'][$i] ?? 0), 'us')
            );
            $record->creditaccountid = $creditaccountid ?: null;
            $record->creditamount = \qtype_accounting\amount_helper::decimal_amount(
                \qtype_accounting\amount_helper::parse_cents((string)($arrays['creditamount'][$i] ?? 0), 'us')
            );
            $record->weight_debitaccount = intval($arrays['weight_debitaccount'][$i] ?? 1);
            $record->weight_debitamount = intval($arrays['weight_debitamount'][$i] ?? 1);
            $record->weight_creditaccount = intval($arrays['weight_creditaccount'][$i] ?? 1);
            $record->weight_creditamount = intval($arrays['weight_creditamount'][$i] ?? 1);
            $record->explanation = '';
            $DB->insert_record('qtype_accounting_entries', $record);
        }
    }

    /**
     * Get the question options.
     *
     * @param object $question The question object to populate.
     * @return bool True on success.
     */
    public function get_question_options($question): bool {
        global $DB;

        parent::get_question_options($question);
        $defaults = $this->build_options_record((object)['id' => $question->id]);
        $question->options = (object)((array)$question->options + (array)$defaults);

        $question->options->accounts = \qtype_accounting\question_accounts::get((int)$question->id);
        $question->options->entries = $DB->get_records(
            'qtype_accounting_entries',
            ['questionid' => $question->id],
            'sortorder ASC'
        );

        return true;
    }

    /**
     * Initialise the common question_definition fields.
     *
     * @param question_definition $question The question definition to initialise.
     * @param object $questiondata The question data from the database.
     */
    protected function initialise_question_instance(question_definition $question, $questiondata): void {
        parent::initialise_question_instance($question, $questiondata);

        $question->accountsindropdown = $questiondata->options->accountsindropdown ?? -1;
        $question->numberformat = $questiondata->options->numberformat ?? 'de';
        $question->extraentrydeduction = $questiondata->options->extraentrydeduction ?? null;
        $question->allornothinggrading = $questiondata->options->allornothinggrading ?? 0;
        $question->allowmultipleentries = $questiondata->options->allowmultipleentries ?? 1;
        $question->maxentries = $questiondata->options->maxentries ?? 5;
        $question->gradingmode = \qtype_accounting\scorer::normalise_grading_mode($questiondata->options->gradingmode ?? null);
        $question->strictpairs = (bool)get_config('qtype_accounting', 'strictpairs');
        $question->accountsonlyexception = (bool)get_config('qtype_accounting', 'accountsonlyexception');
        $question->currency = \qtype_accounting\currency_helper::normalise($questiondata->options->currency ?? null);
        $question->entries = [];

        if (!empty($questiondata->options->entries)) {
            foreach ($questiondata->options->entries as $entry) {
                $question->entries[] = [
                    'debitaccountid' => $entry->debitaccountid ? (int) $entry->debitaccountid : null,
                    'debitamount' => $entry->debitamount,
                    'creditaccountid' => $entry->creditaccountid ? (int) $entry->creditaccountid : null,
                    'creditamount' => $entry->creditamount,
                    'weight_debitaccount' => $entry->weight_debitaccount ?? 1,
                    'weight_debitamount' => $entry->weight_debitamount ?? 1,
                    'weight_creditaccount' => $entry->weight_creditaccount ?? 1,
                    'weight_creditamount' => $entry->weight_creditamount ?? 1,
                    'explanation' => $entry->explanation ?? '',
                ];
            }
        }

        $accounts = $questiondata->options->accounts ?? \qtype_accounting\question_accounts::get((int)$questiondata->id);
        $question->accounts = \qtype_accounting\question_accounts::as_options($accounts);
        $question->accountsmap = [];
        foreach ($question->accounts as $key => $account) {
            $question->accountsmap[$key] = $account->accountname;
        }
    }

    /**
     * Delete a question from the database.
     *
     * @param int $questionid The question ID.
     * @param int $contextid The context ID.
     */
    public function delete_question($questionid, $contextid): void {
        global $DB;

        $DB->delete_records('qtype_accounting_entries', ['questionid' => $questionid]);
        \qtype_accounting\question_accounts::delete((int)$questionid);

        parent::delete_question($questionid, $contextid);
    }

    /**
     * Get the random guess score.
     *
     * @param object $questiondata The question data.
     * @return float|null The random guess score.
     */
    public function get_random_guess_score($questiondata): ?float {
        return 0;
    }

    /**
     * Get possible responses for reporting.
     *
     * @param object $questiondata The question data.
     * @return array The possible responses.
     */
    public function get_possible_responses($questiondata): array {
        return [$questiondata->id => [
            1 => new question_possible_response(get_string('correct', 'question'), 1),
            // The class covers every partial grade; the classified responses carry the actual fraction.
            2 => new question_possible_response(get_string('partiallycorrect', 'question'), 0.5),
            0 => new question_possible_response(get_string('incorrect', 'question'), 0),
            null => question_possible_response::no_response(),
        ]];
    }

    /**
     * Define extra columns needed in the question bank.
     *
     * @return array The extra question fields.
     */
    public function extra_question_fields(): array {
        return ['qtype_accounting_options', 'accountsindropdown', 'numberformat',
            'extraentrydeduction', 'allornothinggrading',
            'allowmultipleentries', 'maxentries', 'gradingmode', 'currency'];
    }

    /**
     * Export this question to the Moodle XML format.
     *
     * Appends the correct answer entries and the question's accounts
     * to the auto-exported options fields from extra_question_fields().
     *
     * @param object $question The question data to export.
     * @param qformat_xml $format The XML format helper.
     * @param mixed $extra Any additional format specific data.
     * @return string The XML fragment for this question type.
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $expout = parent::export_to_xml($question, $format, $extra);
        $handler = new \qtype_accounting\xml_handler();
        $accounts = $question->options->accounts ?? [];
        if (!empty($question->options->entries)) {
            $expout .= $handler->export_entries($question->options->entries, $accounts, $format);
        }
        if ($accounts) {
            $expout .= $handler->export_accounts((string)($question->name ?? ''), $accounts, $format);
        }
        return $expout;
    }

    /**
     * Import a question from the Moodle XML format.
     *
     * @param array $data The XML data for this question.
     * @param object $question The default question object.
     * @param qformat_xml $format The XML format helper.
     * @param mixed $extra Any additional format specific data.
     * @return object|false The question object, or false if not this type.
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        $qtype = $data['@']['type'];
        if ($qtype != $this->name()) {
            return false;
        }
        $handler = new \qtype_accounting\xml_handler();
        $extraquestionfields = $this->extra_question_fields();
        array_shift($extraquestionfields); // Remove table name.
        $qo = $handler->import_options($data, $format, $qtype, $extraquestionfields);
        $handler->import_entries($data, $format, $qo);
        $format->import_hints($qo, $data, true, false, $format->get_format($qo->questiontextformat));
        $handler->import_accounts($data, $format, $qo);
        return $qo;
    }
}
