<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $stockMax = $options['stock_max'];

        $builder
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité souhaitée',
                'attr'  => [
                    'min'   => 1,
                    'max'   => $stockMax,
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Positive(),
                    new Assert\LessThanOrEqual([
                        'value'   => $stockMax,
                        'message' => 'La quantité dépasse le stock disponible (' . $stockMax . ').',
                    ]),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Confirmer la réservation',
                'attr'  => ['class' => 'btn btn-success mt-3 w-100'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            'stock_max'  => 100,
        ]);
    }
}
