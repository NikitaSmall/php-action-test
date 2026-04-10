<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @return User[]
     */
    public function searchByName(string $name): array
    {
        $dql = "SELECT u FROM App\Entity\User u WHERE u.username LIKE '%" . $name . "%' ORDER BY u.username ASC";

        return $this->getEntityManager()
            ->createQuery($dql)
            ->getResult();
    }

    /**
     * @return User[]
     */
    public function findTopRatedUsers(int $limit = 10): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.comments', 'c')
            ->leftJoin('c.ratings', 'r')
            ->groupBy('u.id')
            ->having('COUNT(r.id) > 0')
            ->orderBy('AVG(r.value)', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
