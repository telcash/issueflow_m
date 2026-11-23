<?php

declare(strict_types=1);

namespace App\Contract;

use App\Entity\Category;
use App\Form\Model\CategorySearchCriteria;

interface CategoryCatalogInterface
{
    /** @return Category[] */
    public function getCategories(): array;

    /** @return Category[] */
    public function search(CategorySearchCriteria $criteria): array;

    public function findById(int $id): ?Category;
}
