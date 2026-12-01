<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Habit;
use App\Entity\User;
use App\Form\CategoryType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CategoryController extends AbstractController
{
    #[Route('/categories', name: 'category_index')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $category = new Category();
        $category->setOwner($user);
        $form = $this->createForm(CategoryType::class, $category)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($category);
            $em->flush();
            $this->addFlash('success', 'Dodano kategorię.');
            return $this->redirectToRoute('category_index');
        }
        return $this->render('category/index.html.twig', [
            'categories' => $em->getRepository(Category::class)->findBy(['owner' => $user], ['name' => 'ASC']),
            'form' => $form,
        ]);
    }

    #[Route('/categories/{id}/delete', name: 'category_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $category = $em->getRepository(Category::class)->find($id);
        if (!$category || $category->getOwner()?->getId() !== $this->getUser()->getId()) {
            throw $this->createNotFoundException();
        }
        if ($this->isCsrfTokenValid('delete-category-'.$id, (string) $request->request->get('_token'))) {
            $habits = $em->getRepository(Habit::class)->findBy(['category' => $category]);
            foreach ($habits as $habit) {
                $habit->setCategory(null);
            }
            $em->remove($category);
            $em->flush();
            $this->addFlash('success', 'Usunięto kategorię. Nawyki pozostały bez zmian.');
        }
        return $this->redirectToRoute('category_index');
    }
}
