<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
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
                    new NotBlank(['message' => 'Veuillez saisir le nom sur la carte.']),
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
                    new NotBlank(['message' => 'Veuillez saisir le numéro de carte.']),
                    new Regex([
                        'pattern' => '/^[\d ]{16,19}$/',
                        'message' => 'Le numéro de carte doit contenir 16 chiffres.',
                    ]),
                ],
            ])
            ->add('dateExpiration', TextType::class, [
                'label' => 'Date d\'expiration',
                'attr'  => [
                    'placeholder' => 'MM/AA',
                    'maxlength'   => 5,
                    'class'       => 'form-control',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez saisir la date d\'expiration.']),
                    new Regex([
                        'pattern' => '/^(0[1-9]|1[0-2])\/\d{2}$/',
                        'message' => 'Format attendu : MM/AA (ex: 12/27).',
                    ]),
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
                    new NotBlank(['message' => 'Veuillez saisir le CVC.']),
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