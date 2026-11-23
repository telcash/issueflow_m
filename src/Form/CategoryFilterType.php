<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Model\CategorySearchCriteria;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CategoryFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', SearchType::class, ['label' => 'Buscar por nombre', 'required' => false, 'attr' => ['placeholder' => 'Nombre de categoría']])
            ->add('filter', SubmitType::class, ['label' => 'Filtrar']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CategorySearchCriteria::class,
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }
}
