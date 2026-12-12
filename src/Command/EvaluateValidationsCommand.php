<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\ThematicValidationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
	name: 'app:thematics:evaluate-validations',
	description: 'Évalue les thématiques dont la période de validation communautaire (7 jours) est échue.',
)]
class EvaluateValidationsCommand extends Command
{
	public function __construct(
		private readonly ThematicValidationService $validationService,
	) {
		parent::__construct();
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$io = new SymfonyStyle($input, $output);
		$updated = $this->validationService->evaluateAllExpired();

		$io->success(sprintf('%d thématique(s) évaluée(s) et mise(s) à jour.', $updated));

		return Command::SUCCESS;
	}
}
