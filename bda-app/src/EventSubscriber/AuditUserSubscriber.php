<?php

namespace App\EventSubscriber;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class AuditUserSubscriber implements EventSubscriberInterface
{
    private Security $security;
    private EntityManagerInterface $entityManager;

    public function __construct(Security $security, EntityManagerInterface $entityManager)
    {
        $this->security = $security;
        $this->entityManager = $entityManager;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['setDatabaseUser', 1],
        ];
    }

    public function setDatabaseUser(RequestEvent $event): void
    {
        // Only process for main requests (not sub-requests)
        if (!$event->isMainRequest()) {
            return;
        }

        // Get the current user
        $user = $this->security->getUser();
        
        if ($user) {
            // Set the MySQL session variable with the username
            $connection = $this->entityManager->getConnection();
            $username = $user->getUserIdentifier();
            
            try {
                $connection->executeStatement('SET @current_user = ?', [$username]);
            } catch (\Exception $e) {
                // Log the error but don't break the application
                error_log('Failed to set database user: ' . $e->getMessage());
            }
        }
    }
}
