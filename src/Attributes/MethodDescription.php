<?php

namespace App\Attributes;

#[\Attribute(\Attribute::TARGET_METHOD)]
class MethodDescription
{
    public function __construct(
        private $name,
        private $description
    )
    {

    }
}