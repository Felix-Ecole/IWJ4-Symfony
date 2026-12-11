<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
	public function __construct(
		private readonly string $targetDirectory,
		private readonly SluggerInterface $slugger,
	) {
	}

	public function upload(UploadedFile $file): string
	{
		$originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
		$safeFilename = $this->slugger->slug($originalFilename)->lower()->toString();
		if ($safeFilename === '') {
			$safeFilename = 'illustration';
		}

		$extension = $file->guessExtension();
		if ($extension === null || !in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
			throw new FileException("Format d'image non supporté (PNG ou JPG uniquement).");
		}

		$fileName = sprintf('%s-%s.%s', $safeFilename, bin2hex(random_bytes(6)), $extension);

		if (!is_dir($this->targetDirectory)) {
			mkdir($this->targetDirectory, 0775, true);
		}

		$file->move($this->targetDirectory, $fileName);

		return $fileName;
	}

	public function remove(?string $filename): void
	{
		if ($filename === null || $filename === '' || str_starts_with($filename, '/')) {
			return;
		}

		$safeBasename = basename($filename);
		$fullPath = rtrim($this->targetDirectory, '/\\') . DIRECTORY_SEPARATOR . $safeBasename;
		if (is_file($fullPath)) {
			@unlink($fullPath);
		}
	}

	public function getTargetDirectory(): string
	{
		return $this->targetDirectory;
	}
}
