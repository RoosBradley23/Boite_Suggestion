<?php

namespace App\Types;

class TypeAction {

    public const CREATE = "CREATE";

    public const UPDATE = "UPDATE";

    public function getConstantValue($str)
    {
        return constant("self::$str");
    }
}
