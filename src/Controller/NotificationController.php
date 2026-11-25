<?php

namespace App\Controller;

use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'list_notifications')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function index(NotificationRepository $repo): Response
    {
        $notifications = $repo->findBy(
            ['user' => $this->getUser()],
            ['dateEnvoi' => 'DESC']
        );

        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    #[Route('/notifications/{id}/read', name: 'mark_notification_read', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function markRead(int $id, NotificationRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $notif = $repo->find($id);
        if ($notif && $notif->getUser() === $this->getUser()) {
            $notif->setIsRead(true);
            $em->flush();
        }

        return new JsonResponse(['success' => true]);
    }

    #[Route('/notifications/read-all', name: 'mark_all_notifications_read', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function markAllRead(NotificationRepository $repo, EntityManagerInterface $em): Response
    {
        $notifs = $repo->findBy(['user' => $this->getUser(), 'isRead' => false]);
        foreach ($notifs as $notif) {
            $notif->setIsRead(true);
        }
        $em->flush();

        $this->addFlash('success', 'Toutes les notifications ont été marquées comme lues.');
        return $this->redirectToRoute('list_notifications');
    }
}
