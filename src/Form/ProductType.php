<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Categorie;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom du produit',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le nom est obligatoire.',
                    ]),
                    new Assert\Length([
                        'max' => 150,
                        'maxMessage' => 'Le nom ne doit pas dépasser 150 caractères.',
                    ]),
                ],
            ])

            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'La description est obligatoire.',
                    ]),
                ],
            ])

            ->add('prixNormal', MoneyType::class, [
                'label' => 'Prix normal (TND)',
                'currency' => 'TND',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le prix normal est obligatoire.',
                    ]),
                    new Assert\Positive([
                        'message' => 'Le prix normal doit être supérieur à zéro.',
                    ]),
                ],
            ])

            ->add('prixReduit', MoneyType::class, [
                'label' => 'Prix réduit (TND)',
                'currency' => 'TND',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le prix réduit est obligatoire.',
                    ]),
                    new Assert\Positive([
                        'message' => 'Le prix réduit doit être supérieur à zéro.',
                    ]),
                ],
            ])

            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité',
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'La quantité est obligatoire.',
                    ]),
                    new Assert\Positive([
                        'message' => 'La quantité doit être supérieure à zéro.',
                    ]),
                ],
            ])

            ->add('dateExpiration', DateType::class, [
                'label' => 'Date d’expiration',
                'widget' => 'single_text',
                'constraints' => [
                    new Assert\NotNull([
                        'message' => 'La date d’expiration est obligatoire.',
                    ]),
                    new Assert\GreaterThanOrEqual([
                        'value' => 'today',
                        'message' => 'La date d’expiration doit être aujourd’hui ou une date future.',
                    ]),
                ],
            ])

            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'libelle',
                'placeholder' => 'Choisir une catégorie',
                'label' => 'Catégorie',
            ])

            ->add('imageFile', FileType::class, [
                'label' => 'Image du produit',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Assert\File([
                        'maxSize' => '2M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez choisir une image JPG, PNG ou WEBP.',
                    ]),
                ],
            ])

            ->add('submit', SubmitType::class, [
                'label' => 'Enregistrer',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
