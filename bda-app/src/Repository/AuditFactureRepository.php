<?php

namespace App\Repository;

use App\Entity\AuditFacture;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditFacture>
 */
class AuditFactureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditFacture::class);
    }

    /**
     * Get statistics by action type
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('a');
        
        $qb->select('a.type_action as action, COUNT(a.id) as count')
           ->groupBy('a.type_action');
        
        $results = $qb->getQuery()->getArrayResult();
        
        $stats = [
            'insertions' => 0,
            'modifications' => 0,
            'suppressions' => 0,
            'total' => 0
        ];
        
        foreach ($results as $result) {
            $action = $result['action'];
            $count = (int) $result['count'];
            
            if ($action === 'INSERT') {
                $stats['insertions'] = $count;
            } elseif ($action === 'UPDATE') {
                $stats['modifications'] = $count;
            } elseif ($action === 'DELETE') {
                $stats['suppressions'] = $count;
            }
            
            $stats['total'] += $count;
        }
        
        return $stats;
    }

    /**
     * Find audits with filters
     */
    public function findWithFilters(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('a')
                   ->orderBy('a.date_mise_a_jour', 'DESC');
        
        if (!empty($filters['type_action'])) {
            $qb->andWhere('a.type_action = :type_action')
               ->setParameter('type_action', $filters['type_action']);
        }
        
        if (!empty($filters['date_debut'])) {
            $qb->andWhere('a.date_mise_a_jour >= :date_debut')
               ->setParameter('date_debut', $filters['date_debut']);
        }
        
        if (!empty($filters['date_fin'])) {
            $qb->andWhere('a.date_mise_a_jour <= :date_fin')
               ->setParameter('date_fin', $filters['date_fin']);
        }
        
        if (!empty($filters['utilisateur'])) {
            $qb->andWhere('a.user LIKE :utilisateur')
               ->setParameter('utilisateur', '%' . $filters['utilisateur'] . '%');
        }
        
        return $qb->getQuery()->getResult();
    }
}
