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
 * Helper class for importing chart of accounts from text or ODS files.
 *
 * Each non-empty line is one account name (verbatim, the whole line is the name).
 *
 * @package    qtype_accounting
 * @copyright  2024 Hochschule Flensburg / lambda9
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_helper {
    /** @var int Maximum upload size in bytes. */
    public const MAX_FILE_SIZE = 2097152;

    /** @var int Maximum number of distinct accounts in one import. */
    private const MAX_ACCOUNTS = 10000;

    /** @var int Maximum uncompressed ODS content size (16 MiB). */
    private const MAX_ODS_SIZE = 16777216;

    /** @var int Maximum markup delimiters before constructing the ODS document tree. */
    private const MAX_ODS_MARKUP = 250000;

    /**
     * Parse an uploaded chart, selecting the reader by its filename.
     *
     * @param string $data Raw file content.
     * @param string $filename Original filename.
     * @return array Chart name and accounts.
     */
    public static function parse_file(string $data, string $filename = ''): array {
        if (strlen($data) > self::MAX_FILE_SIZE) {
            throw new \moodle_exception('csvfiletoolarge', 'qtype_accounting');
        }
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'ods') {
            return self::parse_ods($data, $filename);
        }
        return self::parse_csv($data, $filename);
    }

    /**
     * Read column A of the first worksheet without extracting archive entries.
     *
     * Repeated rows need only be read once because account names are deduplicated.
     * Formulas are never evaluated; only their saved display text is read.
     *
     * @param string $data Raw ODS content.
     * @param string $filename Original filename.
     * @return array Chart name and accounts.
     * @throws \moodle_exception If the spreadsheet is invalid or too large.
     */
    private static function parse_ods(string $data, string $filename): array {
        $xml = self::read_ods_content($data);
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            // Do not load DTDs or substitute entities from an uploaded document.
            if (
                $xml === '' || substr_count($xml, '<') > self::MAX_ODS_MARKUP
                || !$document->loadXML($xml, LIBXML_NONET) || $document->doctype !== null
            ) {
                throw new \moodle_exception('odsinvalid', 'qtype_accounting');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('office', 'urn:oasis:names:tc:opendocument:xmlns:office:1.0');
        $xpath->registerNamespace('table', 'urn:oasis:names:tc:opendocument:xmlns:table:1.0');
        $xpath->registerNamespace('text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');
        $sheet = $xpath->query('/office:document-content/office:body/office:spreadsheet/table:table[1]')->item(0);
        if (!$sheet) {
            throw new \moodle_exception('odsinvalid', 'qtype_accounting');
        }
        return self::parse_lines(self::read_ods_rows($xpath, $sheet), $filename);
    }

    /**
     * Read the first cell of each worksheet row.
     *
     * @param \DOMXPath $xpath Namespace-aware query helper.
     * @param \DOMElement $sheet First worksheet.
     * @return \Generator The displayed account names.
     */
    private static function read_ods_rows(\DOMXPath $xpath, \DOMElement $sheet): \Generator {
        foreach ($xpath->query('.//table:table-row', $sheet) as $row) {
            $cell = $xpath->query('./table:table-cell | ./table:covered-table-cell', $row)->item(0);
            if (!$cell || $cell->localName === 'covered-table-cell') {
                continue;
            }
            yield self::read_ods_cell($xpath, $cell);
        }
    }

    /**
     * Read bounded XML content from an ODS archive, cleaning up the temporary file.
     *
     * @param string $data Raw archive bytes.
     * @return string Content XML.
     * @throws \moodle_exception If the archive cannot be read.
     */
    private static function read_ods_content(string $data): string {
        $path = make_request_directory() . '/chart.ods';
        file_put_contents($path, $data);
        $zip = new \ZipArchive();
        try {
            if ($zip->open($path) !== true) {
                throw new \moodle_exception('odsinvalid', 'qtype_accounting');
            }
            try {
                $entry = $zip->statName('content.xml');
                if (!$entry || $entry['size'] > self::MAX_ODS_SIZE) {
                    throw new \moodle_exception('odsinvalid', 'qtype_accounting');
                }
                $xml = $zip->getFromName('content.xml', self::MAX_ODS_SIZE + 1);
                if ($xml === false || strlen($xml) > self::MAX_ODS_SIZE) {
                    throw new \moodle_exception('odsinvalid', 'qtype_accounting');
                }
            } finally {
                $zip->close();
            }
        } finally {
            unlink($path);
        }

        return $xml;
    }

    /**
     * Read one ODF cell, expanding whitespace only within its account name.
     *
     * @param \DOMXPath $xpath Namespace-aware query helper.
     * @param \DOMElement $cell First cell in a worksheet row.
     * @return string The displayed account name.
     */
    private static function read_ods_cell(\DOMXPath $xpath, \DOMElement $cell): string {
        $name = '';
        $limit = question_accounts::MAX_NAME_LENGTH;
        foreach ($xpath->query('./text:p', $cell) as $paragraph) {
            if ($name !== '') {
                $name .= ' ';
            }
            foreach ($xpath->query('.//text() | .//text:s | .//text:tab | .//text:line-break', $paragraph) as $node) {
                if ($node instanceof \DOMText) {
                    $name .= $node->data;
                } else {
                    $count = $node->localName === 's' ? (int)$node->getAttributeNS(
                        'urn:oasis:names:tc:opendocument:xmlns:text:1.0',
                        'c'
                    ) : 1;
                    $name .= str_repeat(' ', max(1, min($count, $limit + 1)));
                }
                // Bound the bytes before measuring Unicode characters below.
                if (strlen($name) > 4 * $limit) {
                    throw new \moodle_exception('err_accountnametoolong', 'qtype_accounting', '', $limit);
                }
            }
        }
        $name = trim(preg_replace('/\R/u', ' ', $name));
        if (\core_text::strlen($name) > $limit) {
            throw new \moodle_exception('err_accountnametoolong', 'qtype_accounting', '', $limit);
        }
        return $name;
    }

    /** @var array Known header keywords to skip (lowercase). User-supplied CSV headers
     *             may be in English or German — list both to remain language-agnostic. */
    public const HEADER_KEYWORDS = [
        'accountname',
        'account name',
        'account',
        'name',
        'kontoname',
        'kontenname',
        'konto',
        'bezeichnung',
    ];

    /**
     * Parse text data into chart information.
     *
     * Each non-empty line = one account name (verbatim). A name enclosed in double quotes is read
     * as a CSV field, so names with commas, quotes or line breaks survive an export and re-import.
     * Duplicate names are skipped (first occurrence kept).
     * If the first non-empty line matches a known header keyword, it is skipped.
     *
     * @param string $data Raw text data.
     * @param string $filename Optional original filename (used as chart name, without extension).
     * @return array Array with 'chartname' and 'accounts' keys.
     * @throws \Exception If data is empty or has no valid accounts.
     */
    public static function parse_csv(string $data, string $filename = ''): array {
        $data = self::normalize_encoding($data);
        return self::parse_lines(self::read_lines(trim($data)), $filename);
    }

    /**
     * Validate and deduplicate account names from either file reader.
     *
     * @param iterable $lines The account names in file order.
     * @param string $filename The original filename.
     * @return array Chart name and account records.
     */
    private static function parse_lines(iterable $lines, string $filename): array {
        // Use filename (without extension) as chart name, or fall back to auto-generated name.
        if (!empty($filename)) {
            $chartname = pathinfo($filename, PATHINFO_FILENAME);
        } else {
            $chartname = 'Imported Chart ' . date('Y-m-d H:i');
        }

        $accounts = [];
        $sortorder = 0;
        $firstnonemptyseen = false;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Skip the first non-empty line if it matches a known header keyword.
            if (!$firstnonemptyseen) {
                $firstnonemptyseen = true;
                if (in_array(strtolower($line), self::HEADER_KEYWORDS)) {
                    continue;
                }
            }

            // Skip duplicates (keep first occurrence).
            if (isset($accounts[$line])) {
                continue;
            }
            if ($sortorder >= self::MAX_ACCOUNTS) {
                throw new \moodle_exception('csvaccountlimit', 'qtype_accounting', '', self::MAX_ACCOUNTS);
            }

            $accounts[$line] = [
                'accountname' => $line,
                'sortorder' => $sortorder++,
            ];
        }

        if (empty($accounts)) {
            throw new \Exception(get_string($firstnonemptyseen ? 'csvnoentries' : 'csvempty', 'qtype_accounting'));
        }

        return [
            'chartname' => $chartname,
            'accounts' => $accounts,
        ];
    }

    /**
     * Split text into lines, reading lines that start with a double quote as quoted CSV fields.
     *
     * Only the double quote is special: commas and semicolons stay part of the name, as in earlier exports.
     *
     * @param string $data UTF-8 text.
     * @return \Generator The lines, with quoted fields unquoted.
     */
    private static function read_lines(string $data): \Generator {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, preg_replace('/\r\n?/', "\n", $data));
        rewind($handle);
        try {
            // The unit separator never occurs in names, so every line is read as one field.
            while (($row = fgetcsv($handle, null, "\x1F", '"', '')) !== false) {
                yield (string)($row[0] ?? '');
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Normalize encoding of input data to UTF-8.
     *
     * Strips UTF-8 BOM if present and converts Windows-1252 encoded data to UTF-8.
     * This ensures compatibility with CSV files exported from Excel.
     *
     * @param string $data Raw input data.
     * @return string UTF-8 encoded data.
     */
    private static function normalize_encoding(string $data): string {
        // Strip UTF-8 BOM if present.
        if (substr($data, 0, 3) === "\xEF\xBB\xBF") {
            $data = substr($data, 3);
        }

        // If not valid UTF-8, assume Windows-1252 (common Excel export encoding).
        if (!mb_check_encoding($data, 'UTF-8')) {
            $data = mb_convert_encoding($data, 'UTF-8', 'Windows-1252');
        }

        return $data;
    }
}
