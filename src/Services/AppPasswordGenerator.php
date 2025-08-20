<?php

namespace App\Services;

use Hackzilla\PasswordGenerator\Generator\ComputerPasswordGenerator;

class AppPasswordGenerator
{
    public function generate()
    {
        $generator = new ComputerPasswordGenerator();
        $generator
            ->setOptionValue(ComputerPasswordGenerator::OPTION_UPPER_CASE, true)
            ->setOptionValue(ComputerPasswordGenerator::OPTION_LOWER_CASE, true)
            ->setOptionValue(ComputerPasswordGenerator::OPTION_NUMBERS, true)
            ->setOptionValue(ComputerPasswordGenerator::OPTION_SYMBOLS, false)
            ->setOptionValue(ComputerPasswordGenerator::OPTION_LENGTH, 20);
        $password = $generator->generatePassword();
        return $password;
    }
}
