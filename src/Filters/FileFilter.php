<?php

namespace App\Filters;

/**  Define a Read Filter class implementing \PhpOffice\PhpSpreadsheet\Reader\IReadFilter  */
class FileFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
    public function readCell($column, $row, $worksheetName = '') {
        if (in_array($column,range('A','Z'))) {
            return true;
        }
        return false;
    }
}
