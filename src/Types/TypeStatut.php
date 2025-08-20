<?php

namespace App\Types;

class TypeStatut {

    public const CHARGE = "CHARGE";

    public const ATTENTE = "ATTENTE";

    public const VALIDER = "VALIDER";

    public const REJETER = "REJETER";

    public const ENREGISTRE = "ENREGISTRE";

    public const OUVERT = "OUVERT";

    public const CLOTURE = "CLOTURE";

    const arrayStatutsOperations = [
        "ATTENTE" => "ATTENTE",
        "VALIDER" => "VALIDER",
        "REJETER" => "REJETER",
    ];

    public function getConstantValue($str)
    {
        return constant("self::$str");
    }
}
