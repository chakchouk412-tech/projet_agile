# Clair Budget : Présentation sécurité et SSDLC

> Durée cible : 10 minutes
>
> Support : 8 à 10 diapositives

---

## Diapositive 1 — Titre (0:00-0:30)

# De quoi sera sécurisée notre application ?

## Clair Budget

- Application Laravel de gestion financière personnelle
- Budget mensuel, transactions, catégories et rapports PDF
- Base SQLite
- Présentation de l'intégration de la sécurité dans le SDLC

**Objectif : présenter ce que nous avons sécurisé, les risques restants et les prochaines actions.**

---

## Diapositive 2 — Le projet et son périmètre (0:30-1:30)

# Une application personnelle contenant des données financières

## Fonctionnalités

- Inscription, connexion et déconnexion
- Création de catégories
- Ajout et suppression de transactions
- Définition d'un budget et d'un objectif d'épargne
- Prévisualisation, archivage et téléchargement de rapports PDF

## Flux principal

```text
Navigateur
  -> Routes Laravel protégées
  -> Contrôleurs et validation
  -> Base SQLite
  -> Pages Blade / rapport PDF
```

## Actifs à protéger

- Mot de passe et jetons de session
- Comptes et adresses électroniques
- Revenus, dépenses, soldes et budgets
- Rapports sauvegardés
- Fichier SQLite, sauvegardes et clé applicative

---

## Diapositive 3 — Approche SSDLC (1:30-2:30)

# Security SDLC : intégrer la sécurité à chaque phase

| Phase | Question principale | Livraison sécurité |
|---|---|---|
| 1. Définir et planifier | Que devons-nous protéger ? | Exigences, menace, architecture |
| 2. Concevoir, coder et construire | Comment empêcher les risques ? | Revues sûres, SAST, SCA |
| 3. Tester et vérifier | Est-ce que les protections fonctionnent ? | DAST, IAST, tests négatifs, pentest |
| 4. Diffuser et maintenir | Peut-on diffuser et surveiller en sécurité ? | Signature, intégrité, pentest, monitoring |

**Principe :** la sécurité n'est pas une dernière vérification avant la mise en production. Elle doit produire des contrôles et des preuves à chaque étape.

---

## Phase 1 — Définir et planifier (2:30-4:00)

# Ce qui est déjà implanté

- Toutes les routes métier utilisent le middleware `auth`
- Inscription et connexion utilisent le middleware `guest`
- Le mot de passe est hashé par Laravel
- La session est régénérée après connexion ou inscription
- La déconnexion invalide la session et régénère le jeton CSRF
- Les cookies utilisent `HttpOnly=true` et `SameSite=Lax`
- Les montants, dates, textes et périodes sont validés côté serveur
- Les relations SQLite utilisent des clés étrangères

# Ce que nous avons modélisé

Nous avons produit [THREAT_MODEL.md](THREAT_MODEL.md), qui identifie :

- Les actifs et limites de confiance
- Les acteurs et points d'entrée
- Les menaces selon STRIDE
- Les contrôles existants
- Les tests d'autorisation nécessaires
- Les recommandations prioritaires

## À planifier

- Exigences de sécurité formelles
- Politique de mots de passe et récupération de compte
- Règles de journalisation et d'audit
- Procédure de sauvegarde et de récupération
- Classification des données financières

---

## Phase 1 — Menaces prioritaires (4:00-4:30)

# Nos cinq risques prioritaires

1. **Prise de compte** : credential stuffing ou vol de session
2. **Accès inter-utilisateurs** : modification ou lecture des données d'un autre compte
3. **Mauvaise configuration de production** : `APP_DEBUG=true`, HTTP ou clé faible
4. **Exposition de la base SQLite** : fichier accessible, copie non chiffrée ou sauvegarde mal protégée
5. **Abus / déni de service** : connexion répétée ou génération excessive de PDF

## Décision

Le risque le plus critique reste **une défaillance d'autorisation** : elle pourrait exposer directement les données financières.

---

## Phase 2 — Concevoir, coder et construire (4:30-6:00)

# Ce qui est déjà sécurisé dans le code

## Accès aux données

- Les catégories sont vérifiées avec `user_id === $request->user()->id`
- Les transactions sont vérifiées avant suppression
- Les catégories ajoutées à une transaction doivent appartenir à l'utilisateur
- Les requêtes de budgets, rapports, catégories et transactions sont limitées à l'utilisateur courant
- Les connexions, inscriptions et générations/téléchargements de rapports sont limités
- Les réponses Web sont protégées par des en-têtes HTTP et des règles anti-cache
- Le cookie de session devient `Secure` par défaut en environnement production

## Formes et données

- Les formulaires Blade utilisent des jetons CSRF
- Les valeurs utilisateur sont rendues avec l'échappement Blade normal
- Les contrôleurs ont des listes `fillable` limitées
- Les montants sont strictement positifs ou plafonnés selon la ressource

## Base de données

- Un utilisateur possède ses catégories, transactions, budgets et rapports
- Les clés étrangères sont définies
- Les suppressions en cascade sont utilisées pour les relations appropriées
- Les doublons mensuels et les noms de catégorie par utilisateur sont contrôlés

# Ce qu'il faut améliorer

- Centraliser l'autorisation avec des Policies
- Étendre les tests négatifs à chaque nouvelle ressource et opération
- Vérifier `APP_DEBUG=false`, HTTPS et `SESSION_SECURE_COOKIE=true` au déploiement
- Ajouter CSP et HSTS lorsqu'ils sont compatibles avec l'hébergement
- Ajouter audit des changements financiers et protection des sauvegardes

---

## Phase 2 — Pratique SAST/SCA (6:00-6:30)

# Automatiser les contrôles dès la construction

Le dépôt contient maintenant un workflow GitHub Actions sur push, pull request et exécution hebdomadaire. Il configure CodeQL, les audits Composer/npm, les tests PHPUnit et la compilation frontend. Les audits locaux ont trouvé zéro vulnérabilité connue après la mise à jour des dépendances. L'exécution du workflow GitHub et ses résultats CodeQL restent à vérifier une fois le projet publié sur GitHub.

## SAST

- **Configuré dans le workflow :** CodeQL pour PHP et JavaScript/TypeScript
- Examiner les alertes et faire valider les changements par une revue humaine

## SCA

- **Configuré et vérifié localement :** `composer audit` et `npm audit`
- Sept avis Laravel/Symfony ont été corrigés; les audits actuels n'en signalent plus
- Bloquer la livraison en cas d'avis détecté jusqu'à correction ou acceptation documentée

## Aide par l'IA

L'IA peut suggérer une règle de scan ou une liste de contrôles, mais les conclusions doivent être validées par une revue humaine et par des tests reproductibles.

---

## Phase 3 — Tester et vérifier (6:30-8:00)

# Tests de sécurité présents et à compléter

## Déjà testés (11 tests passent, 83 assertions)

- Les routes privées redirigent les visiteurs non connectés
- Un utilisateur ne peut pas supprimer les catégories ou transactions d'un autre
- Une transaction ne peut pas utiliser la catégorie d'un autre utilisateur
- Les rapports n'incluent pas les transactions d'un autre compte
- Les tentatives de connexion, inscription et rapport sont limitées
- Les réponses contiennent les en-têtes de sécurité et interdisent la mise en cache
- Les noms de catégories contenant du HTML sont échappés

## À tester ensuite

- Cas de CSRF invalide et vérification approfondie de l'invalidation de session
- Toutes les mutations et nouvelles ressources avec des identifiants d'un autre utilisateur
- Valeurs invalides, dates, limites numériques et catégories de type incorrect
- Tests DAST autorisés sur une préproduction
- Pentest ciblé avant mise en production

## DAST

- **Pas encore exécuté :** tester l'application depuis le navigateur avec ZAP ou un outil équivalent
- Vérifier l'authentification, les cookies, les redirections et les réponses
- Vérifier les droits sur les routes `/categories`, `/transactions`, `/budgets` et `/reports`

## IAST et pentest

- **Pas encore configuré/exécuté :** ajouter IAST si l'environnement le permet
- Réaliser un pentest ciblé avant la première mise en production
- Vérifier les liens, les PDF, les sessions et les accès concurrentiels

---

## Phase 3 — Critères d'acceptation (8:00-8:30)

# Une version est sécurisée seulement si

- Aucun utilisateur ne peut lire ou modifier les données d'un autre utilisateur
- Aucune donnée sensible n'apparaît dans les erreurs ou les logs
- `APP_DEBUG=false` en production
- HTTPS est actif avec des cookies sécurisés
- Les tentatives de connexion sont limitées
- Les dépendances critiques sont corrigées
- Les exports PDF ne sont pas abusables
- Les sauvegardes SQLite sont testées et protégées

---

## Phase 4 — Diffuser et maintenir (8:30-9:30)

# Ce qui doit être prévu avant la diffusion

- Génération d'une clé unique `APP_KEY`
- Configuration `APP_ENV=production`
- Désactivation complète du mode debug
- `SESSION_SECURE_COOKIE=true` et HTTPS
- Restriction des accès au fichier `.env`
- Stockage du fichier SQLite hors du répertoire public
- Sauvegarde chiffrée avec droits limités
- Limitation du réseau et du serveur web
- HSTS au niveau TLS et CSP selon les besoins du frontend
- Vérification de l'intégrité du déploiement
- Signature ou checksum des artefacts si l'environnement le permet

# Maintien en condition sécurisée

- Surveillance des échecs de connexion
- Journalisation des changements financiers et des exports
- Surveillance des erreurs SQLite et de l'occupation disque
- Mise à jour des dépendances
- Revue périodique du modèle de menace
- Pentest après chaque changement majeur

---

## Conclusion — Ce que nous avons implanté / ce qui reste à envisager (9:30-10:00)

# Synthèse

| Question | Réponse |
|---|---|
| Qu'est-ce qui est implanté ? | Authentification, CSRF, hashage, contrôles d'accès, validation, limitation de requêtes, en-têtes de sécurité, réponses non cachées, tests et workflow SAST/SCA |
| Qu'est-ce qui reste à envisager ? | Audit métier, Policies, CSP/HSTS au déploiement, sauvegardes protégées, DAST, pentest, vérification des résultats CodeQL |
| Où placer la sécurité ? | Dans chacune des quatre phases du SSDLC |
| Quelle est la priorité ? | Prouver l'isolation des données de chaque compte |
| Comment prouver la sécurité ? | Tests automatisés, scans réussis, revue humaine et rapports conservés |

## Message final

Clair Budget possède maintenant des contrôles applicatifs testés et une chaîne de vérification configurée. La mise en production sécurisée exige encore les contrôles de déploiement, la surveillance et des tests DAST/pentest réalisés dans un environnement autorisé.
