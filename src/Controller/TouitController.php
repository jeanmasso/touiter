<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\TouitService;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/touits', name: 'api_touits_')]
class TouitController extends AbstractController
{
    public function __construct(
        private TouitService $touitService,
        private SerializerInterface $serializer,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        try {
            $touits = $this->touitService->getAllTouits();
            
            // Créer un contexte de sérialisation pour éviter les références circulaires
            $context = [
                'circular_reference_handler' => function ($object) {
                    return $object->getId();
                },
                'ignored_attributes' => ['user.touits'] // Ignorer la collection inverse
            ];
            
            return new JsonResponse(
                $this->serializer->serialize($touits, 'json', $context),
                Response::HTTP_OK,
                [],
                true
            );
        } catch (\Exception $e) {
            return new JsonResponse(
                ['error' => 'Erreur lors de la récupération des touits'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        try {
            $touit = $this->touitService->getTouitById($id);
            
            // Créer un contexte de sérialisation pour éviter les références circulaires
            $context = [
                'circular_reference_handler' => function ($object) {
                    return $object->getId();
                },
                'ignored_attributes' => ['user.touits'] // Ignorer la collection inverse
            ];
            
            return new JsonResponse(
                $this->serializer->serialize($touit, 'json', $context),
                Response::HTTP_OK,
                [],
                true
            );
        } catch (InvalidArgumentException $e) {
            return new JsonResponse(
                ['error' => $e->getMessage()],
                Response::HTTP_NOT_FOUND
            );
        } catch (\Exception $e) {
            return new JsonResponse(
                ['error' => 'Erreur lors de la récupération du touit'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function create(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data) {
                return new JsonResponse(
                    ['error' => 'Données JSON invalides'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Récupérer l'utilisateur connecté
            /** @var User $user */
            $user = $this->getUser();
            
            $contenu = $data['contenu'] ?? $data['content'] ?? '';
            
            // Vérifier si c'est l'ancien format (avec author) pour rétrocompatibilité
            if (isset($data['author'])) {
                // Mode legacy - utiliser l'author fourni mais associer à l'utilisateur connecté
                $touit = $this->touitService->createTouit($contenu, $data['author'], $user);
            } else {
                // Mode moderne avec utilisateur connecté uniquement
                $touit = $this->touitService->createTouit($contenu, null, $user);
            }
            
            return new JsonResponse(
                $this->serializer->serialize($touit, 'json', [
                    'circular_reference_handler' => function ($object) {
                        return $object->getId();
                    },
                    'ignored_attributes' => ['user.touits']
                ]),
                Response::HTTP_CREATED,
                [],
                true
            );
        } catch (InvalidArgumentException $e) {
            return new JsonResponse(
                ['error' => $e->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        } catch (\Exception $e) {
            return new JsonResponse(
                ['error' => 'Erreur lors de la création du touit'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function delete(int $id): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $this->getUser();
            
            // Utiliser la nouvelle méthode avec validation de propriété
            $this->touitService->deleteTouitByUser($id, $user);
            
            return new JsonResponse(
                null,
                Response::HTTP_NO_CONTENT
            );
        } catch (InvalidArgumentException $e) {
            // Distinguer les erreurs de touit non trouvé vs. accès refusé
            $statusCode = str_contains($e->getMessage(), 'non trouvé') 
                ? Response::HTTP_NOT_FOUND 
                : Response::HTTP_FORBIDDEN;
                
            return new JsonResponse(
                ['error' => $e->getMessage()],
                $statusCode
            );
        } catch (\Exception $e) {
            return new JsonResponse(
                ['error' => 'Erreur lors de la suppression du touit'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Endpoint pour récupérer les touits d'un utilisateur spécifique (accès public)
     */
    #[Route('/user/{id}', name: 'by_user', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getTouitsByUser(int $id): JsonResponse
    {
        try {
            $userRepository = $this->entityManager->getRepository(User::class);
            $user = $userRepository->find($id);
            
            if (!$user) {
                return new JsonResponse(
                    ['error' => 'Utilisateur non trouvé'],
                    Response::HTTP_NOT_FOUND
                );
            }
            
            $touits = $this->touitService->getTouitsByUser($user);
            $count = $this->touitService->countTouitsByUser($user);
            
            return new JsonResponse([
                'user' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'touits_count' => $count
                ],
                'touits' => json_decode($this->serializer->serialize($touits, 'json', [
                    'circular_reference_handler' => function ($object) {
                        return $object->getId();
                    },
                    'ignored_attributes' => ['user.touits']
                ]), true)
            ]);
        } catch (\Exception $e) {
            return new JsonResponse(
                ['error' => 'Erreur lors de la récupération des touits'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
