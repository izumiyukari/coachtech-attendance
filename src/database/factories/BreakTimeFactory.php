<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BreakTimeFactory extends Factory
{
    public function definition()
    {
        return [
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ];
    }
}
