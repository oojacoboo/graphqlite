<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
    #[Query]
    public function puppy(Puppy $puppy): string
    {
        return $puppy->sound;
    }

    #[Query]
    public function quietPuppy(QuietPuppy $quietPuppy): string
    {
        return $quietPuppy->sound;
    }

    #[Query]
    public function loudPuppy(LoudPuppy $loudPuppy): string
    {
        return $loudPuppy->sound;
    }

    #[Query]
    public function kitten(Kitten $kitten): string
    {
        return $kitten->color;
    }

    #[Query]
    public function blackKitten(BlackKitten $blackKitten): string
    {
        return $blackKitten->color;
    }

    #[Query]
    public function chick(Chick $chick): string
    {
        return $chick->ring;
    }

    #[Query]
    public function foal(Foal $foal): string
    {
        return $foal->microchip;
    }

    #[Query]
    public function fry(Fry $fry): string
    {
        return $fry->tag;
    }

    #[Query]
    public function youngLizard(YoungLizard $youngLizard): string
    {
        return $youngLizard->tag;
    }

    #[Query]
    public function tadpole(Tadpole $tadpole): string
    {
        return $tadpole->tag;
    }

    #[Query]
    public function youngSnake(YoungSnake $youngSnake): string
    {
        return $youngSnake->tag;
    }

    #[Query]
    public function stripedKitten(StripedKitten $stripedKitten): string
    {
        return $stripedKitten->color;
    }

    #[Query]
    public function lamb(Lamb $lamb): string
    {
        return $lamb->tag;
    }

    #[Query]
    public function kid(Kid $kid): string
    {
        return $kid->ring;
    }

    #[Query]
    public function hatchling(Hatchling $hatchling): string
    {
        return $hatchling->tag;
    }
}
