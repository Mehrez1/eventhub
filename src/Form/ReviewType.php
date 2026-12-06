<?php

namespace App\Form;

use App\Entity\Review;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rating', ChoiceType::class, [
                'label' => 'Note',
                'choices' => [
                    '5 / 5 — Excellent' => 5,
                    '4 / 5 — Très bien' => 4,
                    '3 / 5 — Bien' => 3,
                    '2 / 5 — Moyen' => 2,
                    '1 / 5 — Décevant' => 1,
                ],
                'placeholder' => 'Choisissez une note',
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Votre avis',
                'attr' => [
                    'rows' => 4,
                    'maxlength' => 1000,
                    'placeholder' => 'Partagez votre expérience (5 à 1000 caractères)...',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Review::class,
        ]);
    }
}
