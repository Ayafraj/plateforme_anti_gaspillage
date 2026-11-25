<?php

namespace App\Form;

use App\Entity\Annonce;
use App\Entity\Product;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Doctrine\ORM\EntityRepository;

class AnnonceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $vendeur = $options['vendeur'];

        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre de l\'annonce',
                'attr'  => ['placeholder' => 'Ex : Promotion yaourts — 50% off', 'class' => 'form-control'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description de l\'annonce',
                'attr'  => ['rows' => 4, 'class' => 'form-control'],
            ])
            ->add('product', EntityType::class, [
                'class'         => Product::class,
                'choice_label'  => fn(Product $p) => $p->getNom() . ' (stock : ' . $p->getQuantite() . ')',
                'label'         => 'Produit lié',
                'placeholder'   => '-- Sélectionner un produit --',
                'attr'          => ['class' => 'form-select'],
                'query_builder' => function (EntityRepository $er) use ($vendeur) {
                    return $er->createQueryBuilder('p')
                        ->where('p.vendeur = :vendeur')
                        ->andWhere('p.quantite > 0')
                        ->setParameter('vendeur', $vendeur)
                        ->orderBy('p.dateExpiration', 'ASC');
                },
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Publier l\'annonce',
                'attr'  => ['class' => 'btn btn-success mt-3 w-100'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Annonce::class,
            'vendeur'    => null,
        ]);
    }
}
