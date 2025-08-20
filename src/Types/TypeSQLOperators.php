<?php

namespace App\Types;

class TypeSQLOperators {

    const EQUAL = "=";
    
    const LIKE = "LIKE";

    const NULL = "NULL";

    const IN = "IN";

    const IS = "IS";

    public function getConstantValue($str)
    {
        return constant("self::$str");
    }
}
