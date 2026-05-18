<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class PaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomCarte', TextType::class, [
                'label' => 'Nom sur la carte',
                'attr'  => [
                    'placeholder' => 'ex: AHMED BEN ALI',
                    'class'       => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Remplir le champ de Nom sur la carte.']),
                ],
            ])
            ->add('numeroCarte', TextType::class, [
                'label' => 'Numéro de carte',
                'attr'  => [
                    'placeholder' => '1234 5678 9012 3456',
                    'maxlength'   => 19,
                    'class'       => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Remplir le champ de Numéro de carte.']),
                    new Regex([
                        'pattern' => '/^[\d ]{16,19}$/',
                        'message' => 'Le numéro de carte doit contenir 16 chiffres.',
                    ]),
                ],
            ])
            ->add('dateExpiration', DateType::class, [
                'label' => 'Date d\'expiration',
                'widget' => 'single_text',
                'html5' => true,
                'attr'  => [
                    'class'       => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Remplir le champ de Date d\'expiration.']),
                ],
            ])
            ->add('cvc', TextType::class, [
                'label' => 'CVC',
                'attr'  => [
                    'placeholder' => '123',
                    'maxlength'   => 3,
                    'class'       => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Remplir le champ de CVC.']),
                    new Length([
                        'min'        => 3,
                        'max'        => 3,
                        'exactMessage' => 'Le CVC doit contenir exactement 3 chiffres.',
                    ]),
                    new Regex([
                        'pattern' => '/^\d{3}$/',
                        'message' => 'Le CVC doit contenir uniquement des chiffres.',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
