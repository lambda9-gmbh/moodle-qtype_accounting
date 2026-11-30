// This file is part of Moodle - https://moodle.org/ (GNU GPL v3 or later).

/**
 * Table enhancement of the standard Moodle correct-answer form controls.
 *
 * @module qtype_accounting/editform/entries
 * @copyright 2026 Hochschule Flensburg / lambda9
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Templates from 'core/templates';
import Pending from 'core/pending';

const SIDES = ['debit', 'credit'];
const FIELDS = ['account', 'amount', 'weight_account', 'weight_amount'];

/**
 * Enhance the repeated groups without duplicate display inputs or hidden-value synchronisation.
 *
 * @param {HTMLFormElement} form The question form.
 */
export const init = async form => {
    const pending = new Pending('qtype_accounting/editform:entries');
    try {
        const groups = [...form.querySelectorAll('.fitem[id^="fgroup_id_entry_"]')];
        if (!groups.length) {
            return;
        }
        const wrapper = document.createElement('div');
        wrapper.className = 'qtype_accounting-editor-table';
        wrapper.innerHTML = await Templates.render('qtype_accounting/edit_entries', {});
        groups[0].before(wrapper);
        const table = wrapper.querySelector('table');
        const template = wrapper.querySelector('template');
        const tbody = table.tBodies[0];
        const name = (side, field) => field.startsWith('weight_') ? `weight_${side}${field.slice(7)}` : side + field;
        const rows = groups.map(group => {
            const index = group.id.match(/_(\d+)$/)[1];
            const fragment = template.content.cloneNode(true);
            const row = fragment.querySelector('.qtype_accounting-edit-data-row');
            row.dataset.entryIndex = index;
            const weights = fragment.querySelector('.qtype_accounting-edit-weights-row');
            const errors = fragment.querySelector('.qtype_accounting-edit-errors');
            const fields = {};
            fragment.querySelectorAll('[data-field]').forEach(cell => {
                const field = group.querySelector(`[data-accounting-field="${cell.dataset.field}"]`);
                fields[cell.dataset.field] = field;
                cell.appendChild(field.closest('.fitem'));
            });
            const feedback = group.querySelector('.felement > .invalid-feedback');
            if (feedback) {
                errors.firstElementChild.appendChild(feedback);
            }
            tbody.appendChild(fragment);
            group.hidden = true;
            const flags = Object.fromEntries(SIDES.map(side => [side, form.elements[`${side}deleted[${index}]`]]));
            return {row, weights, errors, fields, flags};
        });
        const removed = (row, side) => row.flags[side].value === '1';
        const setRemoved = (row, side, value) => {
            row.flags[side].value = value ? '1' : '0';
        };
        const refresh = () => {
            const showWeights = form.elements.gradingmode.value !== 'points' && !form.elements.allornothinggrading.checked;
            rows.forEach(item => {
                item.row.hidden = SIDES.every(side => removed(item, side));
                item.weights.hidden = item.row.hidden || !showWeights;
                item.errors.hidden = !item.errors.textContent.trim();
                SIDES.forEach(side => {
                    FIELDS.forEach(field => {
                        const control = item.fields[name(side, field)];
                        control.closest('td').classList.toggle('qtype_accounting-side-deleted', removed(item, side));
                        control.disabled = removed(item, side) || (field !== 'account' && !item.fields[side + 'account'].value);
                    });
                    const button = item.row.querySelector(`[data-delete="${side}"]`);
                    button.disabled = rows.filter(row => !removed(row, side)).length <= 1;
                    button.closest('td').classList.toggle('qtype_accounting-side-deleted', removed(item, side));
                });
            });
        };
        // Pack the requested sides, preserving account, amount and both weights as one tuple.
        const compact = (sides = SIDES, removeEmpty = true) => {
            const values = Object.fromEntries(sides.map(side => [side, rows.filter(row => !removed(row, side))
                .filter(row => !removeEmpty || row.fields[side + 'account'].value || row.fields[side + 'amount'].value.trim())
                .map(row => FIELDS.map(field => row.fields[name(side, field)].value))]));
            sides.forEach(side => rows.forEach((row, index) => {
                const tuple = values[side][index];
                setRemoved(row, side, !tuple && (index > 0 || values[side].length > 0));
                FIELDS.forEach((field, column) => {
                    row.fields[name(side, field)].value = tuple ? tuple[column] : (field.startsWith('weight_') ? '1' : '');
                });
            }));
            refresh();
        };
        rows.forEach(item => SIDES.forEach(side => {
            item.row.querySelector(`[data-delete="${side}"]`).addEventListener('click', () => {
                if (rows.filter(row => !removed(row, side)).length <= 1) {
                    return;
                }
                setRemoved(item, side, true);
                compact([side], false);
            });
        }));
        const add = form.elements.addentries;
        add.hidden = true;
        table.querySelectorAll('[data-add]').forEach(button => button.addEventListener('click', () => {
            const side = button.dataset.add;
            const free = rows.find(row => removed(row, side));
            if (free) {
                setRemoved(free, side, false);
                refresh();
            } else {
                form.elements.accountingaddside.value = side;
                // Moodle's no-submit button click also bypasses unrelated required-field validation.
                add.click();
            }
        }));
        form.addEventListener('change', refresh);
        form.addEventListener('submit', event => {
            if (!event.submitter?.hasAttribute('data-no-submit') && event.submitter?.name !== 'cancel') {
                compact();
            }
        });
        // Existing one-sided answers should not acquire an empty opposite entry when opened.
        rows.forEach(item => {
            const has = SIDES.map(side => !!item.fields[side + 'account'].value);
            if (has[0] !== has[1]) {
                SIDES.forEach((side, i) => setRemoved(item, side, !has[i]));
            }
        });
        refresh();
    } finally {
        pending.resolve();
    }
};
