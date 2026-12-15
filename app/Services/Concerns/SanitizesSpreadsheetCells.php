<?php

namespace App\Services\Concerns;

trait SanitizesSpreadsheetCells
{
    /**
     * Neutralize spreadsheet formula triggers (=, +, -, @, tab, CR) on exported string cells.
     */
    private function sanitizeSpreadsheetCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
