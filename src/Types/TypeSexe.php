<?php

namespace App\Types;

class TypeSexe {

    const MASCULIN = "M";
    
    const FEMININ = "F";

    const MASCULIN_LONG = "MASCULIN";
    
    const FEMININ_LONG = "FEMININ";

    const arraySexe = [
        "M" => "MASCULIN",
        "F" => "FEMININ",
    ];

    public function getConstantValue($str)
    {
        return constant("self::$str");
    }
}
