# 🐦 Touiter - API REST avec Symfony

Une API REST moderne développée avec Symfony 7, implémentant un système de microblogging similaire à Twitter avec authentification JWT et gestion des refresh tokens.

## 🚀 Fonctionnalités

- ✅ **Authentification JWT** avec refresh tokens
- ✅ **API REST complète** pour la gestion des touits
- ✅ **Profils utilisateur** avec gestion des rôles
- ✅ **Architecture propre** (Services, DTOs, Controllers)
- ✅ **Gestion d'erreurs** cohérente
- ✅ **Documentation complète** des tests

## 🛠 Technologies Utilisées

- **Framework** : Symfony 7.3.2
- **Base de données** : MySQL
- **Authentification** : LexikJWTAuthenticationBundle
- **Refresh Tokens** : GesdinetJWTRefreshTokenBundle (adapté pour Symfony 7)
- **ORM** : Doctrine
- **Sérialization** : Symfony Serializer

## 📋 Prérequis

- PHP 8.2+
- Composer
- MySQL/MariaDB
- Symfony CLI (optionnel mais recommandé)

## 🔧 Installation

### 1. Cloner le projet
```bash
git clone <url-du-repo>
cd touiter
```

### 2. Installer les dépendances
```bash
composer install
```

### 3. Configuration de la base de données
```bash
# Copier le fichier d'environnement
cp .env .env.local

# Éditer .env.local avec vos paramètres de base de données
# DATABASE_URL="mysql://root:root@127.0.0.1:8889/touiter"
```

### 4. Créer la base de données
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### 5. Générer les clés JWT
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

### 6. Charger les données de test
```bash
php bin/console doctrine:fixtures:load
```

### 7. Démarrer le serveur
```bash
symfony server:start
# ou
php -S localhost:8000 -t public/
```

## 🏗 Architecture du Projet

```
src/
├── Controller/          # Controllers REST (couche présentation)
│   ├── AuthController.php
│   ├── TouitController.php
│   └── TokenRefreshController.php
├── Entity/              # Entités Doctrine (couche données)
│   ├── User.php
│   ├── Touit.php
│   └── RefreshToken.php
├── Service/             # Services métier (couche logique)
│   ├── UserService.php
│   └── TouitService.php
├── DTO/                 # Data Transfer Objects
│   └── UserProfileDTO.php
└── DataFixtures/        # Données de test
    └── AppFixtures.php
```

### Principes d'Architecture

- **Séparation des responsabilités** : Controllers techniques vs Services métier
- **DTOs** pour la sérialisation des données
- **Services** pour la logique métier
- **Repositories** pour l'accès aux données
- **Gestion d'erreurs** centralisée et cohérente

## 🔐 Authentification JWT

### Configuration JWT
- **Algorithme** : RS256 (clés RSA)
- **Durée de vie JWT** : 1 heure
- **Durée de vie Refresh Token** : 30 jours
- **Headers requis** : `Authorization: Bearer <token>`

### Flux d'authentification
1. **Login** : `POST /api/login_check` → JWT + Refresh Token
2. **Utilisation** : Header `Authorization: Bearer <jwt>`
3. **Renouvellement** : `POST /api/token/refresh` → Nouveau JWT + Refresh Token
4. **Expiration** : Automatique après 1h (JWT) ou 30j (Refresh Token)

## 📊 API Endpoints

### Authentification
| Méthode | Endpoint | Description | Auth |
|---------|----------|-------------|------|
| POST | `/api/login_check` | Connexion utilisateur | ❌ |
| POST | `/api/token/refresh` | Renouvellement JWT | ❌ |
| GET | `/api/profile` | Profil utilisateur | ✅ |

### Touits
| Méthode | Endpoint | Description | Auth |
|---------|----------|-------------|------|
| GET | `/api/touits` | Liste des touits | ❌ |
| GET | `/api/touits/{id}` | Afficher un touit | ❌ |
| POST | `/api/touits` | Créer un touit | ✅ |
| DELETE | `/api/touits/{id}` | Supprimer un touit | ✅ |

## 🧪 Tests

Consultez le fichier [tests.md](./tests.md) pour la documentation complète des tests avec exemples curl et résultats attendus.

### Exécution rapide des tests

```bash
# Test de connexion
curl -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{"username": "user@example.com", "password": "password"}'

# Test du profil (remplacer TOKEN par le JWT obtenu)
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Authorization: Bearer TOKEN"

# Test de la liste des touits
curl -X GET http://127.0.0.1:8000/api/touits
```

## 🗄 Base de Données

### Entités principales

#### User
- `id` : Identifiant unique
- `email` : Email de connexion (unique)
- `password` : Mot de passe hashé
- `roles` : Rôles utilisateur (JSON)

#### Touit
- `id` : Identifiant unique
- `content` : Contenu du touit (max 280 caractères)
- `createdAt` : Date de création
- `author_id` : Référence vers l'utilisateur

#### RefreshToken
- `id` : Identifiant unique
- `username` : Nom d'utilisateur associé
- `refreshToken` : Token de renouvellement
- `valid` : Date d'expiration

## 🔒 Sécurité

### Configuration Security.yaml
```yaml
firewalls:
  login:                    # Endpoint de connexion
    pattern: ^/api/login
    stateless: true
    json_login: ~
    
  api:                      # Endpoints protégés
    pattern: ^/api
    stateless: true
    jwt: ~

access_control:
  - { path: ^/api/login, roles: PUBLIC_ACCESS }
  - { path: ^/api/token/refresh, roles: PUBLIC_ACCESS }
  - { path: ^/api/touits$, methods: [GET], roles: PUBLIC_ACCESS }
  - { path: ^/api/touits/\d+$, methods: [GET], roles: PUBLIC_ACCESS }
  - { path: ^/api, roles: IS_AUTHENTICATED_FULLY }
```

### Bonnes pratiques implémentées
- ✅ Tokens JWT avec expiration courte
- ✅ Refresh tokens avec rotation automatique
- ✅ Endpoints publics limités (lecture seule)
- ✅ Validation des autorisations (propriété des touits)
- ✅ Hashage sécurisé des mots de passe
- ✅ Headers CORS appropriés

## 🚨 Gestion d'Erreurs

### Codes de statut HTTP
- `200 OK` : Succès avec données
- `201 Created` : Ressource créée
- `204 No Content` : Succès sans données
- `400 Bad Request` : Requête malformée
- `401 Unauthorized` : Authentification requise
- `403 Forbidden` : Accès refusé
- `404 Not Found` : Ressource introuvable
- `500 Internal Server Error` : Erreur serveur

### Format des réponses d'erreur
```json
{
    "code": 400,
    "message": "Description de l'erreur"
}
```

## 🔧 Configuration

### Variables d'environnement (.env.local)
```bash
# Base de données
DATABASE_URL="mysql://username:password@127.0.0.1:3306/touiter"

# JWT
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=your_passphrase_here
JWT_TTL=3600
```

### Packages principaux
```json
{
    "lexik/jwt-authentication-bundle": "^3.1",
    "gesdinet/jwt-refresh-token-bundle": "^1.5",
    "doctrine/doctrine-bundle": "^2.12",
    "doctrine/doctrine-migrations-bundle": "^3.3",
    "doctrine/doctrine-fixtures-bundle": "^3.6"
}
```

## 🐛 Problèmes Connus et Solutions

### Erreur "AbstractGuardAuthenticator not found"
**Cause** : Le bundle gesdinet v1.5.0 utilise l'ancien système Guard, supprimé dans Symfony 7.

**Solution** : Implémentation d'un controller personnalisé `TokenRefreshController` utilisant les interfaces modernes.

### Erreur de clés JWT
**Cause** : Clés JWT manquantes ou mal configurées.

**Solution** :
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

## 👥 Utilisateurs de Test

Les fixtures créent automatiquement ces utilisateurs :

| Email | Mot de passe | Rôles |
|-------|--------------|-------|
| user@example.com | password | ROLE_USER |
| admin@touiter.com | password | ROLE_ADMIN, ROLE_USER |

## 📈 Améliorations Futures

- [ ] Système de suivi (followers/following)
- [ ] Upload d'images pour les touits
- [ ] Système de likes et retouits
- [ ] Notifications en temps réel
- [ ] Pagination des résultats
- [ ] Rate limiting
- [ ] Cache Redis
- [ ] Tests unitaires et fonctionnels

## 📝 Licence

Ce projet est développé à des fins éducatives dans le cadre du cours "Architecture distribuée & Web services".

---

**Auteur** : Développé avec ❤️ et Symfony 7
