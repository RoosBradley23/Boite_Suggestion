<?php

namespace App\Controller;

use App\Entity\Suggestion;
use App\Form\SuggestionType;
use App\Repository\SuggestionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/suggestion')]
final class SuggestionController extends AbstractController
{
    #[Route(name: 'app_suggestion_index', methods: ['GET'])]
    public function index(SuggestionRepository $suggestionRepository): Response
    {
        return $this->render('suggestion/index.html.twig', [
            'suggestions' => $suggestionRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_suggestion_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $suggestion = new Suggestion();
        $form = $this->createForm(SuggestionType::class, $suggestion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($suggestion);
            $entityManager->flush();

            return $this->redirectToRoute('app_suggestion_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('suggestion/new.html.twig', [
            'suggestion' => $suggestion,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_suggestion_show', methods: ['GET'])]
    public function show(Suggestion $suggestion): Response
    {
        return $this->render('suggestion/show.html.twig', [
            'suggestion' => $suggestion,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_suggestion_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Suggestion $suggestion, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SuggestionType::class, $suggestion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_suggestion_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('suggestion/edit.html.twig', [
            'suggestion' => $suggestion,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_suggestion_delete', methods: ['POST'])]
    public function delete(Request $request, Suggestion $suggestion, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$suggestion->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($suggestion);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_suggestion_index', [], Response::HTTP_SEE_OTHER);
    }
}
