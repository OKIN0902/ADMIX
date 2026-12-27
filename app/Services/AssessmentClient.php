<?php

namespace App\Services;

interface AssessmentClient
{
    public function evaluate(string $system, string $userJson, array $schema): array;
}
