<?php

namespace App\Form;

use App\Entity\Event;
use App\Entity\Speaker;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichImageType;

class SpeakerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom complet',
                'attr' => ['placeholder' => 'Ex. Dr. Amira Ben Salem'],
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Biographie',
                'attr' => ['rows' => 4, 'placeholder' => 'Parcours, spécialité, expérience...'],
            ])
            ->add('photoFile', VichImageType::class, [
                'label' => 'Photo (JPG, PNG, WebP - max 2 Mo)',
                'required' => false,
                'allow_delete' => true,
                'delete_label' => 'Supprimer la photo actuelle',
                'download_uri' => false,
                'image_uri' => true,
            ])
            ->add('events', EntityType::class, [
                'label' => 'Événements associés',
                'class' => Event::class,
                'choice_label' => 'title',
                'multiple' => true,
                'expanded' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Speaker::class,
        ]);
    }
}
