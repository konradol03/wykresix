<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class GoalType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('startValue', NumberType::class, [
                'label' => 'Wartość początkowa',
                'scale' => 1,
                'invalid_message' => 'Wartość musi być liczbą',
                'attr' => ['step' => '0.1', 'min' => '0'],
                'constraints' => [
                    new NotBlank(message: 'Podaj wartość początkową'),
                    new PositiveOrZero(message: 'Wartość nie może być ujemna'),
                ],
            ])
            ->add('targetValue', NumberType::class, [
                'label' => 'Wartość docelowa',
                'scale' => 1,
                'invalid_message' => 'Wartość musi być liczbą',
                'attr' => ['step' => '0.1', 'min' => '0'],
                'constraints' => [
                    new NotBlank(message: 'Podaj wartość docelową'),
                    new PositiveOrZero(message: 'Wartość nie może być ujemna'),
                ],
            ]);
    }
}
