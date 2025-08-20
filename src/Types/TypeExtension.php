<?php

namespace App\Types;

class TypeExtension {

    const ExcelExtensions = [
        "xlsx", "xls"
    ];

    public function getConstantValue($str)
    {
        return constant("self::$str");
    }
}
