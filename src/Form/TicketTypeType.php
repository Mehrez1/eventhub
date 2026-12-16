<?php

namespace App\Form;

use App\Entity\Event;
use App\Entity\TicketType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TicketTypeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('event', EntityType::class, [
                'label' => 'Événement',
                'class' => Event::class,
                'choice_label' => 'title',
            ])
            ->add('name', TextType::class, [
                'label' => 'Nom du billet',
                'attr' => ['placeholder' => 'Standard, VIP, Étudiant...'],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Prix (DT)',
                'currency' => false,
            ])
            ->add('quantityAvailable', IntegerType::class, [
                'label' => 'Quantité disponible',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TicketType::class,
        ]);
    }
}
