<?php

declare(strict_types=1);

namespace App\Controller;

use App\Contract\CategoryCatalogInterface;
use App\Form\CategoryDeleteType;
use App\Form\CategoryEditType;
use App\Form\CategoryFilterType;
use App\Form\CategoryType;
use App\Form\Model\CategoryCreateData;
use App\Form\Model\CategoryEditData;
use App\Form\Model\CategorySearchCriteria;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CategoryController extends AbstractController
{
    public function __construct(
        private readonly CategoryCatalogInterface $categoryCatalog,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/categories', name: 'app_category_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request): Response
    {
        $criteria = new CategorySearchCriteria();
        $filterForm = $this->createForm(CategoryFilterType::class, $criteria, [
            'action' => $this->generateUrl('app_category_index'),
        ]);
        $filterForm->handleRequest($request);

        return $this->render('category/index.html.twig', [
            'categories' => $this->categoryCatalog->search($criteria),
            'filterForm' => $filterForm,
            'deleteForm' => $this->createForm(CategoryDeleteType::class),
        ]);
    }

    #[Route('/categories/new', name: 'app_category_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_AGENT', message: 'Necesitas permisos de agente para crear categorías.')]
    public function new(Request $request): Response
    {
        $data = new CategoryCreateData();
        $form = $this->createForm(CategoryType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($data->mapToCategory());
            $this->entityManager->flush();
            $this->addFlash('success', 'Categoría creada correctamente.');

            return $this->redirectToRoute('app_category_index');
        }

        return $this->render('category/new.html.twig', ['form' => $form]);
    }

    #[Route('/categories/{id<\\d+>}/edit', name: 'app_category_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_AGENT', message: 'Necesitas permisos de agente para modificar categorías.')]
    public function edit(int $id, Request $request): Response
    {
        $category = $this->categoryCatalog->findById($id);
        if ($category === null) {
            throw $this->createNotFoundException('No existe la categoría.');
        }

        $data = CategoryEditData::fromCategory($category);
        $form = $this->createForm(CategoryEditType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data->applyToCategory($category);
            $this->entityManager->flush();
            $this->addFlash('success', 'Categoría actualizada correctamente.');

            return $this->redirectToRoute('app_category_index');
        }

        return $this->render('category/edit.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/categories/{id<\\d+>}/delete', name: 'app_category_delete', methods: ['POST'])]
    #[IsGranted('ROLE_AGENT', message: 'Necesitas permisos de agente para eliminar categorías.')]
    public function delete(int $id, Request $request): Response
    {
        $category = $this->categoryCatalog->findById($id);
        if ($category === null) {
            throw $this->createNotFoundException('No existe la categoría.');
        }

        $form = $this->createForm(CategoryDeleteType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            throw $this->createAccessDeniedException('Formulario de eliminación no válido.');
        }

        foreach ($category->getTickets()->toArray() as $ticket) {
            $category->removeTicket($ticket);
        }

        $this->entityManager->remove($category);
        $this->entityManager->flush();
        $this->addFlash('success', 'Categoría eliminada correctamente.');

        return $this->redirectToRoute('app_category_index');
    }
}
