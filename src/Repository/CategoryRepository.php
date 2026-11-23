<?php

declare(strict_types=1);

namespace App\Repository;

use App\Contract\CategoryCatalogInterface;
use App\Entity\Category;
use App\Form\Model\CategorySearchCriteria;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(CategoryCatalogInterface::class)]
final class CategoryRepository extends ServiceEntityRepository implements CategoryCatalogInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    public function getCategories(): array
    {
        return $this->findBy([], ['name' => 'ASC', 'id' => 'ASC']);
    }

    public function search(CategorySearchCriteria $criteria): array
    {
        $name = $criteria->normalizedName();
        if ($name === null) {
            return $this->getCategories();
        }

        return $this->createQueryBuilder('category')
            ->andWhere('LOWER(category.name) LIKE :name')
            ->setParameter('name', '%'.strtolower($name).'%')
            ->orderBy('category.name', 'ASC')
            ->addOrderBy('category.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findById(int $id): ?Category
    {
        return $this->find($id);
    }
}
