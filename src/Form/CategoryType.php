<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Model\CategoryCreateData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nombre', 'trim' => true, 'empty_data' => '', 'attr' => ['maxlength' => 120]])
            ->add('save', SubmitType::class, ['label' => 'Crear categoría']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CategoryCreateData::class]);
    }
}
