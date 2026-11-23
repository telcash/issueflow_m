<?php

declare(strict_types=1);

namespace App\Form\Model;

final class CategorySearchCriteria
{
    public ?string $name = '';

    public function normalizedName(): ?string
    {
        $name = trim($this->name ?? '');

        return $name === '' ? null : $name;
    }
}
