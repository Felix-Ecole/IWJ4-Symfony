<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Thematic;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<Thematic>
 */
class ThematicType extends AbstractType
{
	public function buildForm(FormBuilderInterface $builder, array $options): void
	{
		$builder
			->add('title', TextType::class, [
				'label' => 'Titre',
			])
			->add('description', TextareaType::class, [
				'label' => 'Description',
			])
			->add('imageFile', FileType::class, [
				'label' => "Image d'illustration",
				'mapped' => false,
				'required' => false,
				'constraints' => [
					new Assert\Image(
						maxSize: '5M',
						maxSizeMessage: "L'image ne doit pas dépasser 5 Mo.",
						mimeTypes: ['image/jpeg', 'image/png'],
						mimeTypesMessage: 'Veuillez téléverser une image valide au format PNG ou JPG.',
					),
				],
			])
			->add('voteOptions', CollectionType::class, [
				'entry_type' => VoteOptionType::class,
				'entry_options' => ['label' => false],
				'allow_add' => true,
				'allow_delete' => true,
				'by_reference' => false,
				'prototype' => true,
				'label' => false,
			]);
	}

	public function configureOptions(OptionsResolver $resolver): void
	{
		$resolver->setDefaults([
			'data_class' => Thematic::class,
		]);
	}
}
