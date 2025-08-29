<?php

namespace App\Controller;

use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api', name: 'api_auth_')]
class AuthController extends AbstractController
{
    public function __construct(
        private UserService $userService
    ) {
    }

    #[Route('/profile', name: 'profile', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function profile(): JsonResponse
    {
        try {
            // Récupération de l'utilisateur connecté
            $user = $this->getUser();
            
            if (!$user) {
                return new JsonResponse(
                    ['error' => 'Utilisateur non authentifié'],
                    Response::HTTP_UNAUTHORIZED
                );
            }

            // Utilisation du service pour récupérer le profil
            $userProfile = $this->userService->getUserProfile($user->getUserIdentifier());
            
            return new JsonResponse(
                $userProfile->toArray(),
                Response::HTTP_OK
            );
        } catch (UserNotFoundException $e) {
            return new JsonResponse(
                ['error' => 'Profil utilisateur non trouvé'],
                Response::HTTP_NOT_FOUND
            );
        } catch (\Exception $e) {
            return new JsonResponse(
                ['error' => 'Erreur lors de la récupération du profil'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
