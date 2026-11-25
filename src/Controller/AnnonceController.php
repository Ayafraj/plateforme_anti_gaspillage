<?php

namespace App\Controller;

use App\Entity\Annonce;
use App\Form\AnnonceType;
use App\Repository\AnnonceRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AnnonceController extends AbstractController
{
    #[Route('/annonces', name: 'list_annonces')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function index(AnnonceRepository $repo): Response
    {
        $annonces = $repo->findBy([], ['datePublication' => 'DESC']);

        return $this->render('annonce/index.html.twig', [
            'annonces' => $annonces,
        ]);
    }

    #[Route('/annonce/new', name: 'add_annonce')]
    #[IsGranted('ROLE_VENDEUR')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $annonce = new Annonce();
        $form = $this->createForm(AnnonceType::class, $annonce, [
            'vendeur' => $this->getUser(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $annonce->setVendeur($this->getUser());
            $annonce->setDatePublication(new \DateTime());
            $em->persist($annonce);
            $em->flush();

            $this->addFlash('success', 'Annonce publiée avec succès !');
            return $this->redirectToRoute('list_annonces');
        }

        return $this->render('annonce/form.html.twig', [
            'form'  => $form->createView(),
            'title' => 'Publier une annonce',
        ]);
    }

    #[Route('/annonce/{id}/edit', name: 'edit_annonce')]
    #[IsGranted('ROLE_VENDEUR')]
    public function edit(Annonce $annonce, Request $request, EntityManagerInterface $em): Response
    {
        if ($annonce->getVendeur() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas modifier cette annonce.');
        }

        $form = $this->createForm(AnnonceType::class, $annonce, [
            'vendeur' => $this->getUser(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Annonce modifiée.');
            return $this->redirectToRoute('list_annonces');
        }

        return $this->render('annonce/form.html.twig', [
            'form'    => $form->createView(),
            'title'   => 'Modifier l\'annonce',
            'annonce' => $annonce,
        ]);
    }

    #[Route('/annonce/{id}/delete', name: 'delete_annonce', methods: ['POST'])]
    #[IsGranted('ROLE_VENDEUR')]
    public function delete(
        Annonce $annonce,
        Request $request,
        EntityManagerInterface $em,
        ReservationRepository $reservationRepo
    ): Response {
        if ($annonce->getVendeur() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete_' . $annonce->getId(), $request->request->get('_token'))) {
            // AN-25 : refuser la suppression si des réservations existent
            if ($reservationRepo->count(['annonce' => $annonce]) > 0) {
                $this->addFlash('danger', 'Impossible de supprimer cette annonce : des réservations existent.');
                return $this->redirectToRoute('list_annonces');
            }

            $em->remove($annonce);
            $em->flush();
            $this->addFlash('success', 'Annonce supprimée.');
        }

        return $this->redirectToRoute('list_annonces');
    }
}
