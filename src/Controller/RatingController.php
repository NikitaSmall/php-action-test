<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\CommentRating;
use App\Repository\CommentRatingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class RatingController extends AbstractController
{
    #[Route('/comment/{id}/rate', name: 'app_comment_rate', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function rate(
        Comment $comment,
        Request $request,
        CommentRatingRepository $ratingRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        $user = $this->getUser();

        if ($comment->getAuthor() === $user) {
            return new JsonResponse(['error' => 'You cannot rate your own comment'], 403);
        }

        $value = (int) $request->request->get('value');
        if ($value < 1 || $value > 5) {
            return new JsonResponse(['error' => 'Rating must be between 1 and 5'], 400);
        }

        $existing = $ratingRepository->findByUserAndComment($user, $comment);

        if ($existing) {
            $existing->setValue($value);
        } else {
            $rating = new CommentRating();
            $rating->setRater($user);
            $rating->setComment($comment);
            $rating->setValue($value);
            $em->persist($rating);
        }

        $em->flush();

        // Recalculate average
        $em->refresh($comment);

        return new JsonResponse([
            'average' => $comment->getAverageRating(),
            'count' => $comment->getRatings()->count(),
            'userRating' => $value,
        ]);
    }
}
