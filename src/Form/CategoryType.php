<?php

namespace App\Form;

use App\Entity\Category;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, [
                'label' => 'Nazwa',
                'constraints' => [
                    new NotBlank(message: 'Podaj nazwę'),
                    new Length(max: 255, maxMessage: 'Nazwa nie może przekraczać {{ limit }} znaków',),
                ],
            ])
            ->add('unit', null, [
                'label' => 'Jednostka',
                'constraints' => [
                    new NotBlank(message: 'Podaj jednostkę'),
                ],
            ])
            ->add('frequencyDays', null, [
                'label' => 'Częstotliwość (w dniach)',
                'attr' => ['min' => 1],
                'constraints' => [
                    new NotBlank(message: 'Podaj częstotliwość'),
                    new Positive(message: 'Częstotliwość musi być dodatnia'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
        ]);
    }
}
