<?php

namespace App\Types;

class TypeSens {

    const DEBIT = "D";
    
    const CREDIT = "C";

    const arraySens = [
        "D" => "DEBIT",
        "C" => "CREDIT",
    ];

    public function getConstantValue($str)
    {
        return constant("self::$str");
    }
}
