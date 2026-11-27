<?php

namespace App\Controller;

use App\Entity\Reclamation;
use App\Entity\Reservation;
use App\Repository\ReclamationRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReclamationController extends AbstractController
{
    // Acheteur : créer une réclamation
    #[Route('/reclamation/new/{id}', name: 'reclamation_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ACHETEUR')]
    public function new(
        int $id,
        Request $request,
        ReservationRepository $reservationRepo,
        EntityManagerInterface $em
    ): Response {
        $reservation = $reservationRepo->find($id);

        if (!$reservation) {
            throw $this->createNotFoundException('Réservation introuvable.');
        }

        // Vérifier que la réservation appartient à l'acheteur connecté
        if ($reservation->getAcheteur() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Une réservation annulée ne peut pas faire l'objet d'une réclamation
        if ($reservation->getStatus() === 'Annulée') {
            $this->addFlash('warning', 'Impossible de réclamer sur une réservation annulée.');
            return $this->redirectToRoute('list_reservations_acheteur');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'create_reclamation_' . $id,
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException('Token CSRF invalide.');
            }

            $description = trim((string) $request->request->get('description'));

            if (strlen($description) < 10 || strlen($description) > 5000) {
                $this->addFlash(
                    'danger',
                    'La description doit contenir entre 10 et 5000 caractères.'
                );

                return $this->redirectToRoute('reclamation_new', ['id' => $id]);
            }

            // Empêcher plusieurs réclamations ouvertes pour la même réservation
            $existing = $em->getRepository(Reclamation::class)
    ->createQueryBuilder('r')
    ->where('r.reservation = :reservation')
    ->andWhere('r.auteur = :auteur')
    ->andWhere('r.statut IN (:statuts)')
    ->setParameter('reservation', $reservation)
    ->setParameter('auteur', $this->getUser())
    ->setParameter('statuts', [
        Reclamation::NOUVELLE,
        Reclamation::EN_COURS,
    ])
    ->getQuery()
    ->getOneOrNullResult();

            if ($existing) {
                $this->addFlash('warning', 'Une réclamation est déjà en cours pour cette réservation.');
                return $this->redirectToRoute('reclamation_mes');
            }

            $reclamation = new Reclamation();
            $reclamation->setDescription($description);
            $reclamation->setReservation($reservation);
            $reclamation->setAuteur($this->getUser());

            $em->persist($reclamation);
            $em->flush();

            $this->addFlash('success', 'Votre réclamation a été créée avec succès.');

            return $this->redirectToRoute('reclamation_mes');
        }

        return $this->render('reclamation/new.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    // Acheteur : consulter ses réclamations
    #[Route('/mes-reclamations', name: 'reclamation_mes', methods: ['GET'])]
    #[IsGranted('ROLE_ACHETEUR')]
    public function mesReclamations(ReclamationRepository $repo): Response
    {
        $reclamations = $repo->findByAuteur($this->getUser());

        return $this->render('reclamation/mes_reclamations.html.twig', [
            'reclamations' => $reclamations,
        ]);
    }

    // Admin : consulter toutes les réclamations
    #[Route('/admin/reclamations', name: 'admin_reclamations', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(ReclamationRepository $repo): Response
    {
        return $this->render('reclamation/admin_index.html.twig', [
            'reclamations' => $repo->findAllOrdered(),
        ]);
    }

    // Admin : modifier le statut
    #[Route('/admin/reclamation/{id}/statut', name: 'admin_reclamation_statut', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function changerStatut(
        Reclamation $reclamation,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid(
            'reclamation_statut_' . $reclamation->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $nouveauStatut = (string) $request->request->get('statut');

        try {
            $reclamation->changerStatut($nouveauStatut);
            $em->flush();

            $this->addFlash('success', 'Le statut de la réclamation a été modifié.');
        } catch (\DomainException|\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_reclamations');
    }
}
