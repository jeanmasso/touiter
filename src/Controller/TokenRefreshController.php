<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Doctrine\ORM\EntityManagerInterface;

class TokenRefreshController extends AbstractController
{
    private $jwtManager;
    private $refreshTokenManager;
    private $userProvider;
    private $entityManager;
    private $ttl;

    public function __construct(
        JWTTokenManagerInterface $jwtManager,
        RefreshTokenManagerInterface $refreshTokenManager,
        UserProviderInterface $userProvider,
        EntityManagerInterface $entityManager,
        int $ttl = 2592000 // 30 jours par défaut
    ) {
        $this->jwtManager = $jwtManager;
        $this->refreshTokenManager = $refreshTokenManager;
        $this->userProvider = $userProvider;
        $this->entityManager = $entityManager;
        $this->ttl = $ttl;
    }

    #[Route('/api/token/refresh', name: 'app_refresh_token', methods: ['POST'])]
    public function refresh(Request $request): Response
    {
        // Récupérer le refresh token depuis la requête
        $data = json_decode($request->getContent(), true);
        $refreshToken = $data['refresh_token'] ?? $request->request->get('refresh_token');
        
        if (!$refreshToken) {
            return $this->json([
                'code' => 400,
                'message' => 'Parameter "refresh_token" is missing'
            ], Response::HTTP_BAD_REQUEST);
        }
        
        // Chercher le refresh token dans la base de données
        $refreshTokenObject = $this->refreshTokenManager->get($refreshToken);
        
        if (null === $refreshTokenObject) {
            return $this->json([
                'code' => 401,
                'message' => 'JWT Refresh Token Not Found'
            ], Response::HTTP_UNAUTHORIZED);
        }
        
        // Vérifier si le token est valide
        if (!$refreshTokenObject->isValid()) {
            return $this->json([
                'code' => 401,
                'message' => 'Refresh token expired'
            ], Response::HTTP_UNAUTHORIZED);
        }
        
        try {
            // Charger l'utilisateur
            $username = $refreshTokenObject->getUsername();
            $user = $this->userProvider->loadUserByIdentifier($username);
            
            // Créer un nouveau JWT
            $jwt = $this->jwtManager->create($user);
            
            // Optionnel : régénérer un nouveau refresh token
            $this->refreshTokenManager->delete($refreshTokenObject);
            $newRefreshToken = $this->refreshTokenManager->create();
            $newRefreshToken->setUsername($username);
            $newRefreshToken->setRefreshToken();
            $newRefreshToken->setValid((new \DateTime())->modify('+' . $this->ttl . ' seconds'));
            $this->refreshTokenManager->save($newRefreshToken);
            
            return $this->json([
                'token' => $jwt,
                'refresh_token' => $newRefreshToken->getRefreshToken()
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'code' => 401,
                'message' => 'Unable to refresh token: ' . $e->getMessage()
            ], Response::HTTP_UNAUTHORIZED);
        }
    }
}
