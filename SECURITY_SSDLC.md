# Sécurité du projet — mise en œuvre SSDLC

Ce document traduit les quatre phases SSDLC du support fourni en pratiques applicables à Clair Budget. Les contrôles indiqués comme « en place » sont ceux présents dans le dépôt; les actions de déploiement, pentest ou surveillance ne sont pas déclarées réalisées sans preuve d'exécution.

## 1. Définir et planifier

### En place

- Le modèle de menace [THREAT_MODEL.md](THREAT_MODEL.md) identifie les actifs financiers, acteurs, limites de confiance, risques STRIDE et tests requis.
- Les données protégées incluent les mots de passe, sessions, transactions, budgets, rapports, base SQLite et secrets d'application.

### À maintenir

- Mettre à jour le modèle de menace après l'ajout d'API, partage de données, téléversement de fichiers, rôles ou nouvelles intégrations.
- Faire approuver les exigences de sécurité et les risques résiduels avant mise en production.

## 2. Concevoir, coder et construire

### En place dans l'application

- Routes d'application protégées par authentification Laravel; routes de connexion/inscription limitées aux visiteurs.
- Limitation des tentatives de connexion, inscriptions et génération/téléchargement de rapports.
- Validation serveur et vérification de propriété pour les données liées à un utilisateur.
- Jetons CSRF, hashage du mot de passe, renouvellement/invalidation de session, échappement Blade.
- En-têtes `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` et `Permissions-Policy`.
- Réponses des routes Web privées marquées comme non stockables en cache.
- Le cookie de session devient `Secure` par défaut en environnement `production`; HTTPS reste requis.

### Contrôles automatisés

Le workflow [security.yml](.github/workflows/security.yml) s'exécute sur push, pull request et chaque semaine :

- CodeQL pour PHP et JavaScript/TypeScript (SAST).
- `composer audit` et `npm audit` pour les dépendances (SCA).
- Tests PHPUnit et construction des ressources frontend.

Les scans doivent être exécutés et les alertes corrigées ou acceptées explicitement avant la livraison.
La première analyse locale a détecté sept avis Laravel/Symfony; les dépendances ont été mises à jour et `composer audit` ne signale plus d'avis. `npm audit` ne signale aucune vulnérabilité connue.

## 3. Tester et vérifier

### Tests automatisés présents

Les tests de sécurité vérifient l'accès des visiteurs, les suppressions inter-comptes, le refus d'une catégorie appartenant à un autre compte, la limitation du login, les en-têtes HTTP et l'échappement HTML.

### À exécuter avant livraison

- Exécuter `vendor/bin/phpunit`, `composer check-platform-reqs`, `composer audit`, `npm audit --audit-level=low` et `npm run build`.
- Examiner les alertes CodeQL du workflow.
- Effectuer un scan DAST sur une instance de préproduction autorisée.
- Effectuer un pentest ciblé avant première mise en production et après tout changement majeur d'authentification ou d'autorisation.
- Documenter les résultats, les corrections et les risques acceptés.

Un outil IAST et un pentest ne sont pas configurés ni déclarés exécutés dans le dépôt courant.

## 4. Diffuser et maintenir

### Vérifications obligatoires de déploiement

- `APP_ENV=production`, `APP_DEBUG=false` et une `APP_KEY` unique, protégée et persistante.
- HTTPS obligatoire; configurer HSTS au niveau du serveur/proxy TLS. Garder `SESSION_SECURE_COOKIE` actif en production.
- Garder `.env`, la base SQLite, journaux et sauvegardes hors du répertoire public avec accès système restreint.
- Chiffrer et tester les sauvegardes; documenter la restauration.
- Vérifier l'intégrité de l'artefact de déploiement et restreindre les droits de déploiement.
- Surveiller les échecs de connexion, exports, erreurs et alertes de dépendances; ne jamais journaliser mots de passe, cookies ou jetons.

La signature d'artefacts et leur vérification cryptographique nécessitent une infrastructure de build et de déploiement qui n'est pas définie dans ce dépôt. Les intégrer au pipeline de production avant d'en faire une exigence bloquante.
