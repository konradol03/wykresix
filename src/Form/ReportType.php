<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;

class ReportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('from', DateType::class, [
                'label' => 'Od',
                'widget' => 'single_text',
            ])
            ->add('to', DateType::class, [
                'label' => 'Do',
                'widget' => 'single_text',
            ])
            ->add('format', ChoiceType::class, [
                'label' => 'Format',
                'expanded' => true,
                'data' => 'pdf',
                'choices' => [
                    'PDF' => 'pdf',
                    'CSV' => 'csv',
                ],
            ])
            ->add('image', HiddenType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Configure your form options here
        ]);
    }
}
