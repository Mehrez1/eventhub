<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom complet',
                'constraints' => [
                    new Assert\NotBlank(message: 'Votre nom est obligatoire.'),
                    new Assert\Length(min: 2, max: 100),
                ],
                'attr' => ['placeholder' => 'Votre nom et prénom'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse email',
                'constraints' => [
                    new Assert\NotBlank(message: 'Votre email est obligatoire.'),
                    new Assert\Email(message: 'Adresse email invalide.'),
                ],
                'attr' => ['placeholder' => 'vous@exemple.com'],
            ])
            ->add('subject', ChoiceType::class, [
                'label' => 'Sujet',
                'placeholder' => 'Choisissez un sujet',
                'choices' => [
                    'Réservation' => 'Réservation',
                    'Partenariat' => 'Partenariat',
                    'Problème technique' => 'Problème technique',
                    'Autre' => 'Autre',
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Veuillez sélectionner un sujet.'),
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Message',
                'constraints' => [
                    new Assert\NotBlank(message: 'Le message est obligatoire.'),
                    new Assert\Length(min: 10, max: 2000),
                ],
                'attr' => [
                    'rows' => 5,
                    'maxlength' => 2000,
                    'placeholder' => 'Décrivez votre demande (10 à 2000 caractères)...',
                ],
            ])
            ->add('website', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => false,
                'attr' => [
                    'tabindex' => '-1',
                    'autocomplete' => 'off',
                    'class' => 'd-none',
                    'aria-hidden' => 'true',
                ],
            ]);
    }
}
