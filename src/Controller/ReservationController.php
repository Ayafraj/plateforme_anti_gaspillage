<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Notification;
use App\Form\ReservationType;
use App\Repository\AnnonceRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReservationController extends AbstractController
{
    #[Route('/reservations', name: 'list_reservations')]
    #[IsGranted('ROLE_VENDEUR')]
    public function index(ReservationRepository $repo): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            $reservations = $repo->findBy([], ['dateReservation' => 'DESC']);
        } else {
            $reservations = $repo->findByVendeur($this->getUser());
        }

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/reservation/new/{annonceId}', name: 'add_reservation')]
    #[IsGranted('ROLE_ACHETEUR')]
    public function new(
        int $annonceId,
        Request $request,
        EntityManagerInterface $em,
        AnnonceRepository $annonceRepo
    ): Response {
        $annonce = $annonceRepo->find($annonceId);
        if (!$annonce) {
            throw $this->createNotFoundException('Annonce introuvable.');
        }

        $product = $annonce->getProduct();

        // AN-23 : produit expiré (expire aujourd'hui = encore réservable)
        if ($product->getDateExpiration() < new \DateTime('today')) {
            $this->addFlash('danger', 'Ce produit est expiré : la réservation est impossible.');
            return $this->redirectToRoute('list_annonces');
        }

        // Rupture de stock
        if ($product->getQuantite() <= 0) {
            $this->addFlash('danger', 'Ce produit est en rupture de stock.');
            return $this->redirectToRoute('list_annonces');
        }

        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation, [
            'stock_max' => $product->getQuantite(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Contrôle côté serveur (ne pas se fier à l'attribut HTML max)
            if ($reservation->getQuantite() <= 0) {
                $this->addFlash('danger', 'La quantité doit être supérieure à 0.');
                return $this->redirectToRoute('add_reservation', ['annonceId' => $annonceId]);
            }
            if ($reservation->getQuantite() > $product->getQuantite()) {
                $this->addFlash('danger', 'Stock insuffisant. Quantité disponible : ' . $product->getQuantite());
                return $this->redirectToRoute('add_reservation', ['annonceId' => $annonceId]);
            }

            $reservation->setAnnonce($annonce);
            $reservation->setAcheteur($this->getUser());
            $reservation->setDateReservation(new \DateTime());
            $reservation->setStatus('En attente');

            // Décrémentation du stock
            $product->setQuantite($product->getQuantite() - $reservation->getQuantite());

            // Notification au vendeur
            $notif = new Notification();
            $notif->setType('reservation');
            $notif->setMessage('Nouvelle réservation pour votre annonce "' . $annonce->getTitre() . '".');
            $notif->setDateEnvoi(new \DateTime());
            $notif->setIsRead(false);
            $notif->setUser($annonce->getVendeur());

            $em->persist($notif);
            $em->persist($reservation);
            $em->flush();

            $this->addFlash('success', 'Réservation effectuée avec succès !');
            return $this->redirectToRoute('list_reservations_acheteur');
        }

        return $this->render('reservation/form.html.twig', [
            'form'    => $form->createView(),
            'annonce' => $annonce,
            'product' => $product,
        ]);
    }

    #[Route('/mes-reservations', name: 'list_reservations_acheteur')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function mesReservations(ReservationRepository $repo): Response
    {
        $reservations = $repo->findBy(
            ['acheteur' => $this->getUser()],
            ['dateReservation' => 'DESC']
        );

        return $this->render('reservation/mes_reservations.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/reservation/{id}/annuler', name: 'cancel_reservation', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function cancel(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        if ($reservation->getAcheteur() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('cancel_' . $reservation->getId(), $request->request->get('_token'))) {
            if ($reservation->getStatus() === 'En attente') {
                // Restitution du stock
                $product = $reservation->getAnnonce()->getProduct();
                $product->setQuantite($product->getQuantite() + $reservation->getQuantite());

                $reservation->setStatus('Annulée');

                // Notification au vendeur
                $notif = new Notification();
                $notif->setType('annulation');
                $notif->setMessage('Une réservation pour "' . $reservation->getAnnonce()->getTitre() . '" a été annulée.');
                $notif->setDateEnvoi(new \DateTime());
                $notif->setIsRead(false);
                $notif->setUser($reservation->getAnnonce()->getVendeur());

                $em->persist($notif);
                $em->flush();

                $this->addFlash('success', 'Réservation annulée. Le stock a été restitué.');
            } else {
                $this->addFlash('warning', 'Cette réservation ne peut plus être annulée.');
            }
        }

        return $this->redirectToRoute('list_reservations_acheteur');
    }

    #[Route('/reservation/{id}/confirmer', name: 'confirm_reservation', methods: ['POST'])]
    #[IsGranted('ROLE_VENDEUR')]
    public function confirm(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        // AN-02 : seul le vendeur propriétaire de l'annonce (ou admin) peut confirmer
        if ($reservation->getAnnonce()->getVendeur() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('confirm_' . $reservation->getId(), $request->request->get('_token'))) {
            // AN-01 : seule une réservation "En attente" peut être confirmée
            if ($reservation->getStatus() !== 'En attente') {
                $this->addFlash('warning', 'Cette réservation ne peut plus être confirmée.');
                return $this->redirectToRoute('list_reservations');
            }

            $reservation->setStatus('Confirmée');

            // Notification à l'acheteur
            $notif = new Notification();
            $notif->setType('confirmation');
            $notif->setMessage('Votre réservation pour "' . $reservation->getAnnonce()->getTitre() . '" a été confirmée !');
            $notif->setDateEnvoi(new \DateTime());
            $notif->setIsRead(false);
            $notif->setUser($reservation->getAcheteur());

            $em->persist($notif);
            $em->flush();

            $this->addFlash('success', 'Réservation confirmée.');
        }

        return $this->redirectToRoute('list_reservations');
    }
}
