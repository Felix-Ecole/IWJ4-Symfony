<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ThematicController extends AbstractController
{
	#[Route('/', name: 'app_home', methods: ['GET'])]
	public function index(): Response
	{
		return new Response('<html><body><h1>AgoraVote</h1></body></html>');
	}

	#[Route('/thematiques/nouvelle', name: 'app_thematic_new', methods: ['GET', 'POST'])]
	public function newPlaceholder(): Response
	{
		return new Response('En construction', Response::HTTP_NOT_IMPLEMENTED);
	}
}
