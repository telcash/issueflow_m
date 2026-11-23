<?php

declare(strict_types=1);

namespace App\Form\Model;

use App\Entity\Category;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(
    fields: ['name'],
    entityClass: Category::class,
    message: 'Ya existe una categoría con este nombre.',
    errorPath: 'name',
)]
final class CategoryCreateData
{
    #[Assert\NotBlank(message: 'El nombre es obligatorio.', normalizer: 'trim')]
    #[Assert\Length(max: 120, maxMessage: 'El nombre no puede superar los 120 caracteres.', normalizer: 'trim')]
    public string $name = '';

    public function mapToCategory(): Category
    {
        return new Category($this->name);
    }
}
