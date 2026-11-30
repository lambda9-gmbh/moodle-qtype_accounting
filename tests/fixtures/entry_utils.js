// Executed by Behat in Moodle's browser, using the production AMD module.
window.accountingNumberChecks = null;
require(['qtype_accounting/entry_utils'], function(utilities) {
    const assert = {
        equal(actual, expected) {
            if (actual !== expected) {
                throw new Error(String(actual) + ' does not equal ' + String(expected));
            }
        },
    };
    try {
        const {parseNumber, formatNumber, parseCents, formatCents} = utilities;
        assert.equal(parseNumber('1.000', 'de'), '1000');
        assert.equal(parseNumber('1.234,56', 'de'), '1234.56');
        assert.equal(formatNumber('1.000', 'de', 2), '1.000,00');
        assert.equal(parseNumber('1,000', 'us'), '1000');
        assert.equal(parseNumber('1,234.56', 'us'), '1234.56');
        assert.equal(formatNumber('1.000', 'us', 2), '1.00');
        assert.equal(formatNumber('1.000', 'de', 2), '1.000,00');
        assert.equal(formatNumber(1000.5, 'de', 2), '1.000,50');
        assert.equal(formatNumber(1000.5, 'us', 2), '1,000.50');
        assert.equal(parseNumber('', 'de'), '');
        assert.equal(formatNumber('', 'de', 2), '');
        assert.equal(formatNumber(0, 'de', 2), '0,00');
        for (const format of ['de', 'us']) {
            const decimal = value => value.replace('.', format === 'de' ? ',' : '.');
            assert.equal(parseCents(decimal('0.10'), format) + parseCents(decimal('0.20'), format), 30n);
            assert.equal(parseCents(decimal('1.005'), format), 101n);
            assert.equal(parseCents(decimal('-1.005'), format), -101n);
            assert.equal(parseCents(decimal('9.995'), format), 1000n);
            assert.equal(parseCents('', format), null);
            assert.equal(parseCents('invalid', format), null);
            const maximum = 999999999999999n;
            const display = formatCents(maximum, format);
            assert.equal(parseCents(display, format), maximum);
            assert.equal(formatNumber(display, format), display);
            assert.equal(parseCents(display, format) * 100n, 99999999999999900n);
            assert.equal(formatNumber(decimal('1.005'), format), decimal('1.01'));
        }
        window.accountingNumberChecks = '';
    } catch (error) {
        window.accountingNumberChecks = error.message;
    }
}, function(error) {
    window.accountingNumberChecks = String(error);
});
