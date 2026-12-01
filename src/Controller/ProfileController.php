<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'profile')]
    public function edit(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfileType::class, $user)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $password = $form->get('newPassword')->getData();
            if ($password) {
                $user->setPassword($hasher->hashPassword($user, $password));
            }
            $user->touch();
            $em->flush();
            $this->addFlash('success', 'Zapisano dane profilu.');
            return $this->redirectToRoute('profile');
        }
        return $this->render('profile/edit.html.twig', ['form' => $form]);
    }
}
