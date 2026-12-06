<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<User>
 */
class RegistrationFormType extends AbstractType
{
	public function buildForm(FormBuilderInterface $builder, array $options): void
	{
		$builder
			->add('email', EmailType::class, [
				'label' => 'Adresse e-mail',
			])
			->add('plainPassword', PasswordType::class, [
				'label' => 'Mot de passe',
				'mapped' => false,
				'constraints' => [
					new Assert\NotBlank(message: 'Veuillez saisir un mot de passe.'),
					new Assert\Length(
						min: 8,
						minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
						max: 4096,
					),
				],
			])
			->add('agreeTerms', CheckboxType::class, [
				'label' => 'Accepter la politique de confidentialité (RGPD)',
				'mapped' => false,
				'constraints' => [
					new Assert\IsTrue(message: 'Vous devez accepter la politique de confidentialité (RGPD) pour créer un compte.'),
				],
			]);
	}

	public function configureOptions(OptionsResolver $resolver): void
	{
		$resolver->setDefaults([
			'data_class' => User::class,
		]);
	}
}
