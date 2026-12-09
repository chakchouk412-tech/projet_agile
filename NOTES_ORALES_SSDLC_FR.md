# Notes orales — Clair Budget et la sécurité SSDLC

**Durée cible : 10 minutes**  
**Support :** [PRESENTATION_SECURITE_SSDLC_CLAIR_BUDGET_FR.pptx](PRESENTATION_SECURITE_SSDLC_CLAIR_BUDGET_FR.pptx)  
**Référence :** les quatre phases du schéma SSDLC fourni.

> Les contrôles sont décrits selon l’état vérifié du dépôt. Le workflow GitHub est configuré, mais son exécution sur GitHub n’a pas été confirmée. DAST, pentest, HTTPS/HSTS, sauvegardes chiffrées et surveillance de production restent des actions à réaliser.

---

## Diapositive 1 — Introduction (0:00–0:30)

Bonjour. Nous allons présenter comment la sécurité est intégrée au cycle de développement de Clair Budget, notre application de gestion financière personnelle. L’objectif est de répondre à deux questions : qu’avons-nous déjà implanté dans le projet et que devons-nous encore envisager pour sécuriser une mise en production ? Nous suivrons les quatre phases SSDLC du document fourni.

**À retenir simplement :** nous allons comparer les protections déjà présentes avec celles qu’il reste à mettre en place.

**Exemple / fichiers :** [README.md](README.md) présente Clair Budget; [SECURITY_SSDLC.md](SECURITY_SSDLC.md) résume les quatre phases appliquées au projet.

## Diapositive 2 — L’application et ses données (0:30–1:20)

Clair Budget permet de gérer des comptes, des catégories, des transactions, des budgets mensuels et des rapports téléchargeables en PDF. Il s’agit donc de données personnelles et financières sensibles. Notre objectif principal est la confidentialité : un utilisateur ne doit accéder qu’à ses propres données. Nous protégeons aussi leur intégrité, pour empêcher les modifications non autorisées, et leur disponibilité, pour que l’application et ses rapports restent accessibles.

**À retenir simplement :** l’application contient des informations privées; la priorité est que chaque compte reste isolé.

**Exemple / fichiers :**
- [routes/web.php](routes/web.php) liste les pages et actions de l’application.
- [app/Http/Controllers/TransactionController.php](app/Http/Controllers/TransactionController.php) gère les transactions.
- [app/Http/Controllers/BudgetController.php](app/Http/Controllers/BudgetController.php) gère les budgets.
- [app/Http/Controllers/ReportController.php](app/Http/Controllers/ReportController.php) gère les rapports PDF.
- [database/migrations/2026_11_20_000000_create_expense_management_tables.php](database/migrations/2026_11_20_000000_create_expense_management_tables.php) définit les principales tables.

## Diapositive 3 — Les quatre phases et le rôle de l’IA (1:20–2:10)

Le SSDLC répartit les pratiques de sécurité en quatre phases : définir et planifier, concevoir et construire, tester et vérifier, puis diffuser et maintenir. Le schéma propose aussi un rôle possible pour l’IA à chaque phase : aider à rédiger le modèle de menace, repérer des problèmes de code, proposer des cas de test, puis trier des alertes. Ce sont des usages envisagés, pas des capacités que nous prétendons avoir déjà intégrées. Les suggestions doivent être vérifiées par une personne; les tests générés restent dans un environnement autorisé.

**À retenir simplement :** la sécurité commence avant le code et continue après la livraison. L’IA est une aide proposée par le schéma, pas un outil de sécurité déjà branché dans Clair Budget.

**Exemple / fichiers :**
- [SECURITY_SSDLC.md](SECURITY_SSDLC.md) présente l’état des quatre phases.
- [.github/workflows/security.yml](.github/workflows/security.yml) automatise certains contrôles de construction et de test.

## Diapositive 4 — Phase 1 : définir et planifier (2:10–3:20)

Pour la première phase, nous avons produit un modèle de menace adapté à Clair Budget. Il recense les données sensibles, les frontières entre le navigateur, Laravel et SQLite, ainsi que les principales menaces. Nous avons notamment étudié la prise de compte, l’accès aux données d’un autre utilisateur, l’exposition de la base et l’abus des exports PDF. La suite à formaliser comprend la récupération de compte, les journaux d’audit des changements financiers, les règles de conservation des données et la procédure de sauvegarde et de réponse à incident.

**À retenir simplement :** nous avons identifié ce qu’il faut protéger et ce qui pourrait mal se passer; cette analyse aide à choisir les protections prioritaires.

**Exemple / fichiers :**
- [THREAT_MODEL.md](THREAT_MODEL.md) contient les actifs, frontières de confiance, risques STRIDE et recommandations.
- [routes/web.php](routes/web.php) montre les points d’entrée de l’application.
- Dans [app/Http/Controllers](app/Http/Controllers), les contrôleurs montrent les opérations exposées aux utilisateurs.

## Diapositive 5 — Phase 2 : concevoir et construire (3:20–4:40)

Plusieurs protections sont maintenant dans l’application. Les routes privées demandent une authentification; les mots de passe sont hashés; la session est renouvelée à la connexion et invalidée à la déconnexion. Les contrôleurs vérifient la propriété des catégories et transactions, et les rapports sont calculés à partir des données de l’utilisateur concerné. Les entrées sont validées et les formulaires utilisent CSRF. Nous avons ajouté une limitation des tentatives de connexion, des inscriptions et des exports de rapports. Les réponses ont des en-têtes de sécurité et des règles empêchant leur mise en cache. Cela réduit les risques, mais ne remplace pas une revue continue des autorisations.

**À retenir simplement :** les contrôles sont appliqués par le serveur; changer un identifiant dans une requête ne doit pas donner accès aux données d’un autre compte.

**Exemples / fichiers :**
- [routes/web.php](routes/web.php) : groupe `auth`, et `throttle` sur connexion, inscription et rapports.
- [app/Http/Controllers/AuthController.php](app/Http/Controllers/AuthController.php) : validation, connexion, renouvellement de session et déconnexion.
- [app/Models/User.php](app/Models/User.php) : mot de passe hashé et champs secrets masqués.
- [app/Http/Controllers/CategoryController.php](app/Http/Controllers/CategoryController.php) et [app/Http/Controllers/TransactionController.php](app/Http/Controllers/TransactionController.php) : vérifications de propriété.
- [app/Services/ReportGenerator.php](app/Services/ReportGenerator.php) : rapports calculés avec l’identifiant du propriétaire.
- [app/Http/Middleware/SecurityHeaders.php](app/Http/Middleware/SecurityHeaders.php), enregistré dans [bootstrap/app.php](bootstrap/app.php) : en-têtes et règles anti-cache.
- [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php) : limites de requêtes.

## Diapositive 6 — Automatiser SAST et SCA (4:40–5:40)

Pour la construction, un workflow GitHub Actions est configuré pour lancer CodeQL, les audits de dépendances, les tests et la compilation, lors des changements et chaque semaine. Nous ne présentons pas les résultats CodeQL comme déjà examinés : le dépôt doit être publié et le workflow exécuté pour confirmer ces résultats. Les audits locaux ont révélé sept avis Laravel et Symfony; les versions concernées ont été corrigées. Les audits Composer et npm ne signalent maintenant plus de vulnérabilité connue. Si l’IA assiste cette analyse, ses propositions ne doivent pas être appliquées sans vérification et ne doivent pas exposer de secrets.

**À retenir simplement :** SAST examine le code; SCA examine les bibliothèques. Le workflow est écrit, mais les résultats CodeQL sur GitHub doivent encore être examinés.

**Exemple / fichiers :**
- [.github/workflows/security.yml](.github/workflows/security.yml) définit CodeQL, les audits, PHPUnit et la compilation.
- [composer.json](composer.json) et [composer.lock](composer.lock) listent les dépendances PHP; les avis repérés ont été corrigés dans le fichier de verrouillage.
- [package.json](package.json) et [package-lock.json](package-lock.json) listent les dépendances JavaScript.
- [SECURITY_SSDLC.md](SECURITY_SSDLC.md) précise ce qui a été exécuté et ce qui reste à vérifier.

## Diapositive 7 — Phase 3 : résultats des tests (5:40–7:10)

Nous avons ajouté des tests qui vérifient que les visiteurs sont refusés sur les routes privées, qu’un utilisateur ne peut pas supprimer les données d’un autre et qu’il ne peut pas associer une transaction à une catégorie étrangère. Un autre test vérifie que le rapport d’un compte n’inclut pas les transactions d’un autre compte. Nous testons aussi les limites de requêtes, les en-têtes, le cache et l’échappement HTML. L’ensemble du projet compte onze tests réussis et 83 assertions. C’est une preuve automatisée utile, mais elle ne garantit pas à elle seule l’absence de vulnérabilité.

**À retenir simplement :** les tests vérifient des scénarios précis et empêchent les protections déjà codées de régresser.

**Exemples / fichiers :**
- [tests/Feature/SecurityControlsTest.php](tests/Feature/SecurityControlsTest.php) contient les tests d’accès privé, d’isolation, de limitation et d’échappement.
- [tests/Feature/SignUpTest.php](tests/Feature/SignUpTest.php) vérifie l’inscription et la validation.
- Exemples de méthodes : `test_user_cannot_delete_another_users_category_or_transaction` et `test_report_preview_excludes_another_users_transactions`.

## Diapositive 8 — Vérifications indépendantes à réaliser (7:10–8:00)

Les scans DAST et le pentest ne sont pas encore réalisés. Avant production, nous devons tester une instance de préproduction autorisée, par exemple avec OWASP ZAP, puis faire un pentest ciblé. Il reste aussi à compléter les tests CSRF, de session et d’autorisation pour chaque nouvelle opération. L’IA peut proposer des entrées de test malformées, mais uniquement contre notre environnement isolé, jamais contre un site tiers ou une cible réelle sans autorisation.

**À retenir simplement :** les tests actuels sont surtout des tests automatisés du code; DAST et pentest testent l’application en fonctionnement et restent à planifier.

**Exemple / fichiers :**
- [tests/Feature/SecurityControlsTest.php](tests/Feature/SecurityControlsTest.php) montre les scénarios automatisés déjà présents.
- [SECURITY_SSDLC.md](SECURITY_SSDLC.md) liste DAST et pentest comme activités restantes; aucun rapport DAST ou pentest n’est encore dans le projet.

## Diapositive 9 — Phase 4 : diffuser et maintenir (8:00–9:20)

Dans le code, le cookie de session devient sécurisé par défaut en environnement production; les réponses ont des en-têtes et ne sont pas mises en cache. Cependant, le dépôt ne configure pas à lui seul le serveur de production. Il faudra activer HTTPS, désactiver le mode debug, protéger la clé applicative, placer SQLite et le fichier d’environnement hors de l’accès public, puis chiffrer et tester les sauvegardes. HSTS doit être configuré au niveau du serveur ou du proxy TLS. Après le déploiement, il faudra surveiller les connexions échouées, les exports et les alertes, sans journaliser de mots de passe ou de jetons. L’IA peut aider à trier des alertes, mais un responsable doit décider des corrections.

**À retenir simplement :** quelques protections sont dans le dépôt, mais TLS, les permissions du serveur, les sauvegardes et la surveillance dépendent de l’environnement d’hébergement.

**Exemples / fichiers :**
- [config/session.php](config/session.php) active le cookie `Secure` par défaut si `APP_ENV=production`.
- [app/Http/Middleware/SecurityHeaders.php](app/Http/Middleware/SecurityHeaders.php) définit les en-têtes ajoutés aux réponses Web.
- [.env.example](.env.example) est une configuration de développement, pas une configuration de production à copier telle quelle.
- [README.md](README.md) rappelle les exigences de production; HSTS et les sauvegardes doivent être configurés hors du code applicatif.

## Diapositive 10 — Conclusion (9:20–10:00)

En résumé, nous avons implanté et testé des protections applicatives et nous avons configuré des contrôles automatisés de code et de dépendances. Les priorités restantes sont l’exécution et la revue du workflow, les tests DAST et le pentest, ainsi que la configuration sécurisée de la production et des sauvegardes. Notre priorité de sécurité reste de garantir et de prouver qu’aucun utilisateur ne peut accéder aux données d’un autre. Merci.

**À retenir simplement :** la sécurité progresse, mais nous ne devons pas confondre « configuré dans le dépôt » avec « testé ou déployé en production ».

**Fichiers récapitulatifs :** [SECURITY_SSDLC.md](SECURITY_SSDLC.md), [THREAT_MODEL.md](THREAT_MODEL.md) et [.github/workflows/security.yml](.github/workflows/security.yml).

---

## Réponse courte à la question du professeur

- **Déjà implanté :** authentification, hashage, CSRF, validation, séparation des données par utilisateur, limitation de requêtes, en-têtes de sécurité, protection anti-cache, tests et workflow de scans.
- **Déjà corrigé :** sept avis connus dans les dépendances Laravel/Symfony; audits Composer et npm locaux actuellement sans vulnérabilité connue.
- **À envisager / réaliser :** revue des alertes CodeQL après exécution sur GitHub, DAST, pentest, audit des opérations, HTTPS/HSTS, configuration de production, sauvegardes chiffrées et surveillance.
- **Place dans le SSDLC :** exigences et menaces dès la planification, protections dans le code, tests avant livraison, puis surveillance et mises à jour en exploitation.
