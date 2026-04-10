<?php

namespace App\Repository;

use App\Entity\CommentRating;
use App\Entity\Comment;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommentRating>
 */
class CommentRatingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommentRating::class);
    }

    public function findByUserAndComment(User $user, Comment $comment): ?CommentRating
    {
        return $this->findOneBy(['rater' => $user, 'comment' => $comment]);
    }
}
