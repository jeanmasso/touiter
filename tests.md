# Guide de Tests API - Touiter

Ce document présente tous les tests pour l'API Touiter avec les commandes curl et les résultats attendus.

## Prérequis

- Serveur Symfony démarré : `symfony server:start`
- Base de données configurée avec des fixtures
- URL de base : `http://127.0.0.1:8000`

## Utilisateurs de Test

Les fixtures créent automatiquement ces utilisateurs :

| Email | Mot de passe | Rôles |
|-------|--------------|-------|
| admin@touiter.com | admin123 | ROLE_ADMIN, ROLE_USER |
| user@touiter.com | user123 | ROLE_USER |

## 1. Tests d'Authentification JWT

### 1.1 Connexion réussie - Admin
```bash
curl -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{"username": "admin@touiter.com", "password": "admin123"}'
```

**Résultat attendu (200 OK):**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "refresh_token": "def502004d6f..."
}
```

### 1.2 Connexion réussie - User
```bash
curl -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{"username": "user@touiter.com", "password": "user123"}'
```

**Résultat attendu (200 OK):**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "refresh_token": "def502004d6f..."
}
```

### 1.3 Connexion échouée - Mauvais identifiants
```bash
curl -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{"username": "wrong@email.com", "password": "wrongpassword"}'
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "Invalid credentials."
}
```

### 1.4 Connexion échouée - Données manquantes
```bash
curl -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{}'
```

**Résultat attendu (400 Bad Request):**
```json
{
    "code": 400,
    "message": "Missing credentials."
}
```

## 2. Tests du Refresh Token

### 2.1 Refresh token valide
```bash
curl -X POST http://127.0.0.1:8000/api/token/refresh \
  -H "Content-Type: application/json" \
  -d '{"refresh_token": "VOTRE_REFRESH_TOKEN_ICI"}'
```

**Résultat attendu (200 OK):**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "refresh_token": "def502004d6f..."
}
```

### 2.2 Refresh token invalide
```bash
curl -X POST http://127.0.0.1:8000/api/token/refresh \
  -H "Content-Type: application/json" \
  -d '{"refresh_token": "invalid_token"}'
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "JWT Refresh Token Not Found"
}
```

## 3. Tests du Profil Utilisateur

### 3.1 Profil avec token valide
```bash
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Authorization: Bearer VOTRE_TOKEN_JWT_ICI" \
  -H "Content-Type: application/json"
```

**Résultat attendu (200 OK):**
```json
{
    "id": 3,
    "email": "admin@touiter.com",
    "roles": [
        "ROLE_ADMIN",
        "ROLE_USER"
    ]
}
```

### 3.2 Profil sans token
```bash
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Content-Type: application/json"
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "JWT Token not found"
}
```

## 4. Tests des Touits

### 4.1 Liste des touits (accès public)
```bash
curl -X GET http://127.0.0.1:8000/api/touits \
  -H "Content-Type: application/json"
```

**Résultat attendu (200 OK):**
```json
[
    {
        "id": 3,
        "contenu": "Il fait beau aujourd'hui, parfait pour coder dehors ☀️",
        "author": "Charlie",
        "createdAt": "2025-08-29T14:30:00+02:00"
    },
    {
        "id": 2,
        "contenu": "Les API REST avec Symfony c'est vraiment génial ! #dev #symfony",
        "author": "Bob",
        "createdAt": "2025-08-29T12:15:00+02:00"
    },
    {
        "id": 1,
        "contenu": "Bonjour tout le monde ! Premier touit sur Touiter 🎉",
        "author": "Alice",
        "createdAt": "2025-08-29T10:30:00+02:00"
    }
]
```

### 4.2 Affichage d'un touit spécifique (accès public)
```bash
curl -X GET http://127.0.0.1:8000/api/touits/1 \
  -H "Content-Type: application/json"
```

**Résultat attendu (200 OK):**
```json
{
    "id": 1,
    "contenu": "Bonjour tout le monde ! Premier touit sur Touiter 🎉",
    "author": "Alice",
    "createdAt": "2025-08-29T10:30:00+02:00"
}
```

### 4.3 Touit inexistant
```bash
curl -X GET http://127.0.0.1:8000/api/touits/999 \
  -H "Content-Type: application/json"
```

**Résultat attendu (404 Not Found):**
```json
{
    "error": "Touit non trouvé"
}
```

### 4.4 Création d'un touit sans authentification (accès refusé)
```bash
curl -X POST http://127.0.0.1:8000/api/touits \
  -H "Content-Type: application/json" \
  -d '{"content": "Tentative sans auth"}'
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "JWT Token not found"
}
```

### 4.5 Création d'un touit avec authentification (succès)
```bash
# D'abord, récupérer un token via login
# Puis utiliser le token dans cette requête :

curl -X POST http://127.0.0.1:8000/api/touits \
  -H "Authorization: Bearer VOTRE_TOKEN_JWT_ICI" \
  -H "Content-Type: application/json" \
  -d '{"content": "Mon nouveau touit depuis l'API!"}'
```

**Résultat attendu (201 Created):**
```json
{
    "id": 4,
    "contenu": "Mon nouveau touit depuis l'API!",
    "author": "admin@touiter.com",
    "createdAt": "2025-08-29T15:45:00+02:00"
}
```

### 4.6 Création d'un touit avec contenu vide
```bash
curl -X POST http://127.0.0.1:8000/api/touits \
  -H "Authorization: Bearer VOTRE_TOKEN_JWT_ICI" \
  -H "Content-Type: application/json" \
  -d '{"content": ""}'
```

**Résultat attendu (400 Bad Request):**
```json
{
    "error": "Le contenu du touit ne peut pas être vide"
}
```

### 4.7 Suppression d'un touit sans authentification
```bash
curl -X DELETE http://127.0.0.1:8000/api/touits/1 \
  -H "Content-Type: application/json"
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "JWT Token not found"
}
```

### 4.8 Suppression d'un touit avec authentification
```bash
curl -X DELETE http://127.0.0.1:8000/api/touits/4 \
  -H "Authorization: Bearer VOTRE_TOKEN_JWT_ICI" \
  -H "Content-Type: application/json"
```

**Résultat attendu (204 No Content):**
```
(Pas de contenu, juste le code 204)
```

### 4.9 Suppression d'un touit inexistant
```bash
curl -X DELETE http://127.0.0.1:8000/api/touits/999 \
  -H "Authorization: Bearer VOTRE_TOKEN_JWT_ICI" \
  -H "Content-Type: application/json"
```

**Résultat attendu (404 Not Found):**
```json
{
    "error": "Touit non trouvé"
}
```

## 5. Tests de Cas Limites et Sécurité

### 5.1 Token JWT expiré
```bash
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Authorization: Bearer TOKEN_EXPIRE_ICI" \
  -H "Content-Type: application/json"
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "Expired JWT Token"
}
```

### 5.2 Token JWT malformé
```bash
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Authorization: Bearer invalid_token_format" \
  -H "Content-Type: application/json"
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "Invalid JWT Token"
}
```

### 5.3 Tentative de création avec token invalide
```bash
curl -X POST http://127.0.0.1:8000/api/touits \
  -H "Authorization: Bearer fake_token" \
  -H "Content-Type: application/json" \
  -d '{"content": "Test avec faux token"}'
```

**Résultat attendu (401 Unauthorized):**
```json
{
    "code": 401,
    "message": "Invalid JWT Token"
}
```

### 5.4 Requête avec mauvais Content-Type
```bash
curl -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: text/plain" \
  -d 'username=admin@touiter.com&password=admin123'
```

**Résultat attendu (400 Bad Request):**
```json
{
    "code": 400,
    "message": "Invalid JSON"
}
```

## 6. Codes de Statut HTTP Utilisés

- **200 OK** : Requête réussie avec données
- **201 Created** : Ressource créée avec succès  
- **204 No Content** : Requête réussie sans données de retour
- **400 Bad Request** : Données de requête invalides
- **401 Unauthorized** : Authentification requise ou échec
- **404 Not Found** : Ressource non trouvée
- **500 Internal Server Error** : Erreur serveur

## 7. Scénario Complet d'Utilisation

### Workflow typique d'un utilisateur :

#### Étape 1 : Connexion
```bash
curl -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{"username": "admin@touiter.com", "password": "admin123"}'
```

#### Étape 2 : Sauvegarder le token (remplacer TOKEN par le token reçu)
```bash
TOKEN="eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..."
REFRESH_TOKEN="def502004d6f..."
```

#### Étape 3 : Consulter son profil
```bash
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json"
```

#### Étape 4 : Lire les touits
```bash
curl -X GET http://127.0.0.1:8000/api/touits \
  -H "Content-Type: application/json"
```

#### Étape 5 : Créer un touit
```bash
curl -X POST http://127.0.0.1:8000/api/touits \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"content": "Mon premier touit via API! 🚀"}'
```

#### Étape 6 : Renouveler le token (si expiré)
```bash
curl -X POST http://127.0.0.1:8000/api/token/refresh \
  -H "Content-Type: application/json" \
  -d "{\"refresh_token\": \"$REFRESH_TOKEN\"}"
```

## 8. Headers HTTP Importants

### Requêtes
- `Content-Type: application/json` : Pour toutes les requêtes avec body JSON
- `Authorization: Bearer <token>` : Pour les endpoints protégés

### Réponses
- `Content-Type: application/json` : Toutes les réponses sont en JSON
- `Access-Control-Allow-Origin` : Headers CORS si configurés

## 9. Notes Importantes

1. **Remplacez les tokens** : Les valeurs `VOTRE_TOKEN_JWT_ICI` et `VOTRE_REFRESH_TOKEN_ICI` doivent être remplacées par les vrais tokens obtenus lors de la connexion.

2. **Durée de vie des tokens** : 
   - JWT : 1 heure
   - Refresh Token : 30 jours

3. **Sécurité** : Tous les endpoints modifiants nécessitent une authentification JWT.

4. **Format des dates** : ISO 8601 avec timezone (ex: `2025-08-29T15:45:00+02:00`)

5. **Limitations** : 
   - Contenu des touits : 160 caractères maximum
   - Rate limiting : Non implémenté (à ajouter en production)

---

*Ce guide de tests couvre tous les cas d'usage de l'API Touiter. Pour toute question, consultez le README.md.*
]
```

## 2. Afficher un touit spécifique
```bash
curl -X GET http://localhost:8000/api/touits/1
```

**Résultat attendu (200) :**
```json
{
    "id": 1,
    "contenu": "Bonjour tout le monde ! Premier touit sur Touiter 🎉",
    "author": "Alice",
    "createdAt": "2025-08-29T14:28:00+02:00"
}
```

## 3. Afficher un touit inexistant
```bash
curl -X GET http://localhost:8000/api/touits/999
```

**Résultat attendu (404) :**
```json
{
    "error": "Touit avec l'ID 999 non trouvé"
}
```

## 4. Créer un nouveau touit
```bash
curl -X POST http://localhost:8000/api/touits \
  -H "Content-Type: application/json" \
  -d '{
    "contenu": "Mon premier touit via API !",
    "author": "Dave"
  }'
```

**Résultat attendu (201) :**
```json
{
    "id": 4,
    "contenu": "Mon premier touit via API !",
    "author": "Dave",
    "createdAt": "2025-08-29T15:00:00+02:00"
}
```

## 5. Créer un touit avec contenu trop long
```bash
curl -X POST http://localhost:8000/api/touits \
  -H "Content-Type: application/json" \
  -d '{
    "contenu": "Ce touit est beaucoup trop long pour être accepté par notre système car il dépasse largement la limite de 160 caractères imposée par notre règle métier stricte.",
    "author": "Eve"
  }'
```

**Résultat attendu (400) :**
```json
{
    "error": "Le contenu ne peut pas dépasser 160 caractères"
}
```

## 6. Créer un touit sans contenu
```bash
curl -X POST http://localhost:8000/api/touits \
  -H "Content-Type: application/json" \
  -d '{
    "contenu": "",
    "author": "Frank"
  }'
```

**Résultat attendu (400) :**
```json
{
    "error": "Le contenu ne peut pas être vide"
}
```

## 7. Créer un touit sans auteur
```bash
curl -X POST http://localhost:8000/api/touits \
  -H "Content-Type: application/json" \
  -d '{
    "contenu": "Touit sans auteur",
    "author": ""
  }'
```

**Résultat attendu (400) :**
```json
{
    "error": "L'auteur ne peut pas être vide"
}
```

## 8. Supprimer un touit
```bash
curl -X DELETE http://localhost:8000/api/touits/1
```

**Résultat attendu (200) :**
```json
{
    "message": "Touit supprimé avec succès"
}
```

## 9. Supprimer un touit inexistant
```bash
curl -X DELETE http://localhost:8000/api/touits/999
```

**Résultat attendu (404) :**
```json
{
    "error": "Touit avec l'ID 999 non trouvé"
}
```

## 10. Envoyer des données JSON invalides
```bash
curl -X POST http://localhost:8000/api/touits \
  -H "Content-Type: application/json" \
  -d '{"contenu": "Test", "author": "Test"'
```

**Résultat attendu (400) :**
```json
{
    "error": "Données JSON invalides"
}
```

## Commandes pour tester l'API

### Démarrer le serveur de développement
```bash
php bin/console server:run
# ou
symfony serve
```

### Créer et exécuter les migrations
```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Charger les fixtures
```bash
php bin/console doctrine:fixtures:load
```
