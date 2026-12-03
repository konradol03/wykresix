<?php

namespace App\Form;

use App\Entity\Measurement;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\NumberType;

class MeasurementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', null, [
                'label' => 'Data',
                'widget' => 'single_text',
                'constraints' => [
                    new NotBlank(message: 'Podaj datę'),
                    new LessThanOrEqual('today', message: 'Data nie może być z przyszłości'),
                ],
            ])
            ->add('value', NumberType::class, [
                'label' => 'Wartość',
                'scale' => 1,
                'invalid_message' => 'Wartość musi być liczbą',
                'attr' => ['step' => '0.1', 'min' => '0'],
                'constraints' => [
                    new NotBlank(message: 'Podaj wartość'),
                    new PositiveOrZero(message: 'Wartość nie może być ujemna'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Measurement::class,
        ]);
    }
}
