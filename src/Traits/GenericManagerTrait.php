<?php

namespace App\Traits;

use ReflectionMethod;
use ReflectionProperty;

trait GenericManagerTrait
{
    public function __get($property)
    {
        $method = 'get' . ucfirst($property); //camelCase() method name
        if (method_exists($this, $method)) {
            $reflection = new ReflectionMethod($this, $method);
            if (!$reflection->isPublic())
                throw new \RuntimeException("The called method is not public.");
        }

        if (property_exists($this, $property)){
            return $this->{$property};
        }
    }

    public function __set($property, $value)
    {
        if(property_exists($this, $property)){
        //if(!in_array($property, ['actif', 'createdAt', 'updatedAt', 'deletedAt'])){
            $propertyType = new ReflectionProperty($this, $property);
            if ($propertyType->getType()->getName() == 'DateTimeInterface' && $value != null) {
                //$value = $value->format('d/m/Y');
                $value = \DateTime::createFromFormat("d/m/Y", $value);
            }
            if ($propertyType->getType()->getName() == 'float' && $value != null) {
                $value = str_replace(',' , '', $value);
            }
            $method = 'set' . ucfirst($property); //camelCase() method name
            if (method_exists($this, $method)) {
                $reflection = new ReflectionMethod($this, $method);
                if (!$reflection->isPublic())
                    throw new \RuntimeException("The called method is not public.");
            }
            if ($value != null){
                $this->$property = $value;
            }
        //}
        }
    }
}
