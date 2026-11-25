<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Repository\ProductRepository;
use App\Repository\ReservationRepository;
use App\Repository\AnnonceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/admin/users', name: 'admin_users')]
    public function users(UserRepository $repo): Response
    {
        return $this->render('Admin/users.html.twig', [
            'users' => $repo->findAll(),
        ]);
    }

    #[Route('/admin/users/{id}/delete', name: 'admin_delete_user', methods: ['POST'])]
public function deleteUser(
    int $id,
    UserRepository $repo,
    ReservationRepository $reservationRepo,
    EntityManagerInterface $em,
    Request $request
): Response {
    $user = $repo->find($id);

    if (!$user) {
        throw $this->createNotFoundException('Utilisateur introuvable.');
    }

    if (!$this->isCsrfTokenValid(
        'delete_user_' . $id,
        $request->request->get('_token')
    )) {
        $this->addFlash('danger', 'Token de sécurité invalide.');
        return $this->redirectToRoute('admin_users');
    }

    // Vérifier les réservations de cet acheteur
    $reservations = $reservationRepo->count([
        'acheteur' => $user
    ]);

    if ($reservations > 0) {
        $this->addFlash(
            'danger',
            'Impossible de supprimer cet utilisateur : il possède des réservations.'
        );

        return $this->redirectToRoute('admin_users');
    }

    $em->remove($user);
    $em->flush();

    $this->addFlash('success', 'Utilisateur supprimé avec succès.');

    return $this->redirectToRoute('admin_users');
}

    #[Route('/admin/stats', name: 'admin_stats')]
    public function stats(
        UserRepository $userRepo,
        ProductRepository $productRepo,
        ReservationRepository $reservationRepo,
        AnnonceRepository $annonceRepo
    ): Response {
        $totalUsers        = count($userRepo->findAll());
        $totalProducts     = count($productRepo->findAll());
        $totalAnnonces     = count($annonceRepo->findAll());
        $totalReservations = count($reservationRepo->findAll());

        $reservationsConfirmees = count($reservationRepo->findBy(['status' => 'Confirmée']));
        $reservationsEnAttente  = count($reservationRepo->findBy(['status' => 'En attente']));
        $reservationsAnnulees   = count($reservationRepo->findBy(['status' => 'Annulée']));

        $topProducts = $productRepo->findTopReserved(5);
        $activeUsers = $userRepo->findActiveUsers();

        return $this->render('Admin/stats.html.twig', [
            'totalUsers'              => $totalUsers,
            'totalProducts'           => $totalProducts,
            'totalAnnonces'           => $totalAnnonces,
            'totalReservations'       => $totalReservations,
            'reservationsConfirmees'  => $reservationsConfirmees,
            'reservationsEnAttente'   => $reservationsEnAttente,
            'reservationsAnnulees'    => $reservationsAnnulees,
            'topProducts'             => $topProducts,
            'activeUsers'             => $activeUsers,
        ]);
    }
}
