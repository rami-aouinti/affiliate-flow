<script setup lang="ts">
type Node = { group: string; id: string; name: string; status: string; role: string; flow: string; stack: string; links: string[]; why: string; example: string; limit: string; story: string }
const nodes: Node[] = [
  {
    "group": "edge",
    "id": "frontend",
    "name": "Nuxt 4 / BFF",
    "status": "Disponible",
    "role": "Espace de travail web et proxy API côté serveur.",
    "flow": "Le navigateur appelle le BFF, qui transmet les requêtes autorisées à la passerelle API et gère les sessions OIDC.",
    "stack": "Nuxt 4, Vue, Vuetify",
    "links": [
      "gateway",
      "keycloak"
    ],
    "why": "Nuxt permet le rendu serveur et le BFF évite d'exposer les secrets côté navigateur. Vue rend les écrans réactifs et Vuetify fournit des composants cohérents.",
    "example": "Un publisher ouvre le catalogue : le BFF transmet la requête autorisée et affiche les résultats.",
    "limit": "Le BFF ne remplace pas les contrôles d'autorisation du backend.",
    "story": "J'ai développé le frontend pour réunir les espaces marchand, publisher et administrateur dans une seule interface. Le problème était d'offrir une expérience fluide sans exposer les secrets des services au navigateur. J'ai utilisé Nuxt et Vue pour construire une interface réactive, Vuetify pour les composants et un BFF pour relayer les requêtes vers le backend configuré. J'ai intégré OIDC pour les sessions et Mercure pour les signaux de rafraîchissement, avec polling en secours."
  },
  {
    "group": "edge",
    "id": "gateway",
    "name": "Traefik API Gateway",
    "status": "Disponible",
    "role": "Point d'entrée unique et routage explicite.",
    "flow": "Traefik conserve le backend historique par défaut. Le fichier dynamique optionnel route exactement les GET offers, search/advanced, compare et price-history vers Search. Les autres routes et les endpoints internes restent sur leur périmètre prévu. X-Affiliate-Backend identifie le backend choisi.",
    "stack": "Traefik, REST",
    "links": [
      "keycloak",
      "search"
    ],
    "why": "Traefik centralise le routage et permet une migration progressive sans changer les URL clientes.",
    "example": "Basculer les routes Search vers le service extrait, puis revenir au backend historique si nécessaire.",
    "limit": "Rollback explicite en restaurant le fichier dynamique ; pas de fallback silencieux. Le test browser/rollback est encore à confirmer. TLS et HA de production non démontrés.",
    "story": "J'ai intégré Traefik parce que je voulais un point d'entrée configurable pendant la migration Strangler Fig. Le problème était de déplacer les lectures Search sans casser les autres API. J'ai défini des routes HTTP GET explicites, conservé le backend historique par défaut et ajouté un marqueur X-Affiliate-Backend. Une expression régulière a été corrigée pour préserver son ancre de fin. Le rollback reste volontairement explicite, sans fallback silencieux."
  },
  {
    "group": "edge",
    "id": "keycloak",
    "name": "Keycloak",
    "status": "Profil optionnel",
    "role": "Gestion des identités et des accès.",
    "flow": "OIDC gère la connexion utilisateur ; OAuth2 client credentials fournit les jetons machine. Catalog vérifie notamment subject épinglé, azp affiliate-feed-service, rôle feed-service et scope catalog:import pour l'import shadow. Les autorisations marchand restent liées au tenant via le backend historique.",
    "stack": "OAuth2, OIDC, JWT",
    "links": [
      "frontend",
      "gateway"
    ],
    "why": "Séparer identité humaine et machine, scopes de lecture/écriture et moindre privilège. Les clés JWKS publiques permettent une vérification locale des JWT sans introspection systématique.",
    "example": "Un marchand se connecte et reçoit une session liée à ses droits.",
    "limit": "Les scopes optionnels requestables ne suffisent pas à autoriser un tenant. TLS et gestion de secrets nécessaires en production. Tests positifs marchand et négatifs rôle/scope encore incomplets.",
    "story": "J'ai intégré Keycloak pour centraliser l'identité des marchands, des publishers et des services. Au départ, Feed et Catalog communiquaient avec un secret partagé ; j'ai ajouté OAuth2 Client Credentials pour distinguer l'identité machine de l'identité utilisateur. Catalog vérifie le JWT, le subject épinglé, azp, le rôle feed-service et le scope catalog:import. J'ai aussi séparé les scopes marchand catalog:read/write et feeds:read/write. Le mode OAuth a été testé avec trois produits importés et le secret partagé refusé en HTTP 401."
  },
  {
    "group": "business",
    "id": "merchant",
    "name": "Merchant",
    "status": "Domaine du backend historique",
    "role": "Identité et profils des marchands annonceurs.",
    "flow": "L'API REST gère les données des marchands. L'appartenance au tenant détermine les offres et campagnes accessibles.",
    "stack": "Symfony, PostgreSQL",
    "links": [
      "catalog",
      "revenue"
    ],
    "why": "PostgreSQL convient aux profils structurés et aux contraintes d'intégrité. Symfony sépare API, application et domaine.",
    "example": "Créer un marchand et rattacher ses campagnes à son identité.",
    "limit": "La séparation physique du contexte reste à réaliser ; pas de jointures interservices dans la cible.",
    "story": "J'ai développé le domaine Merchant dans le backend Symfony historique parce qu'il fallait identifier les annonceurs, leurs campagnes et leurs offres. Le principal problème était l'isolation des tenants : un marchand ne doit jamais pouvoir accéder aux données d'un autre. J'ai utilisé PostgreSQL pour les identités et les contraintes, et des API REST pour les opérations. Pendant l'extraction de Catalog et Feed, j'ai conservé le mapping marchand dans l'autorité historique et ajouté une délégation d'autorisation. L'extraction indépendante de Merchant reste à faire."
  },
  {
    "group": "business",
    "id": "publisher",
    "name": "Publisher",
    "status": "Domaine du backend historique",
    "role": "Comptes des éditeurs (publishers) et clés API.",
    "flow": "Identifie les publishers et autorise leur accès aux offres, aux liens de tracking et aux revenus.",
    "stack": "Symfony, PostgreSQL",
    "links": [
      "tracking",
      "reporting"
    ],
    "why": "Symfony et PostgreSQL permettent de gérer des identités et permissions persistantes.",
    "example": "Un publisher autorisé crée un lien affilié pour une offre.",
    "limit": "Isoler les tenants et prévoir rotation/révocation des clés.",
    "story": "J'ai développé le domaine Publisher dans le backend historique pour gérer les éditeurs qui diffusent les offres et perçoivent une rémunération. Il fallait contrôler l'accès au catalogue, aux liens de tracking et aux statistiques. J'ai utilisé Symfony et PostgreSQL pour les comptes et les clés API, puis la vérification JWT et la délégation d'autorisation pour Search. Le service extrait n'accède pas directement aux tables des publishers. L'extraction du domaine reste prévue."
  },
  {
    "group": "business",
    "id": "catalog",
    "name": "Catalog",
    "status": "Service parallèle ; import réel préparé, désactivé",
    "role": "Offres, prix des produits et historique des prix.",
    "flow": "Possède affiliate_catalog, les offres, snapshots, Outbox et reçus d'import. Backfill cohérent depuis le backend historique, puis import synthétique par lots. L'API POST /api/v1/catalog/imports est implémentée mais refuse les écritures réelles tant que catalog_import_control n'est pas active. Le backend historique reste propriétaire. Un endpoint interne /internal/catalog/production-batch accepte l'identité OAuth machine épinglée et le marchand issu du job persisté ; les imports réels partagent les reçus et restent bloqués par le fence.",
    "stack": "Symfony, PostgreSQL, Outbox",
    "links": [
      "feed",
      "search",
      "rabbitmq"
    ],
    "why": "PostgreSQL et Doctrine DBAL assurent une transaction locale pour offres, historique, Outbox et reçu. Les verrous transactionnels et le hash du corps rendent les imports sûrs face aux retries. Le write fence prépare un transfert unique d'autorité sans dual-write incontrôlé.",
    "example": "Une offre passe de 799 à 749 euros ; conserver la version et produire OfferUpdated.",
    "limit": "Pas de bascule réelle : activation non exposée, routage gateway absent, référence marchand à synchroniser, tests actifs et réconciliation finale à terminer. Le client Feed est un délégué de confiance, pas un token exchange par job.",
    "story": "J'ai développé Catalog parce que le projet doit gérer les offres des marchands, leurs prix et leurs évolutions sans dépendre du service de recherche. Le problème était d'extraire les écritures du monolithe sans perdre les identifiants, les versions et l'historique. J'ai utilisé un snapshot repeatable-read, COPY et des parity checks pour transférer les données vers PostgreSQL. J'ai ajouté une Transactional Outbox pour publier les changements après le commit et un reçu d'import avec Idempotency-Key et hash SHA-256 pour neutraliser les retries. Le test distribué a confirmé un passage du prix de 49900 à 45900 centimes et de la version 1 à 2. J'ai ensuite préparé un Write Fence et une API d'import réelle avec isolation tenant. La propriété des écritures n'a pas encore été transférée : le contrôle reste paused et le backend historique demeure la référence."
  },
  {
    "group": "business",
    "id": "feed",
    "name": "Feed Import",
    "status": "Service parallèle (shadow)",
    "role": "Sources de catalogues, fichiers et tâches d'importation.",
    "flow": "Le fichier original est conservé dans RustFS ; PostgreSQL garde le job durable. Le dispatch publie seulement son UUID dans Messenger. Le worker verrouille le job, valide le CSV et transmet un lot déterministe à Catalog avec Idempotency-Key. OAuth2 client credentials est pris en charge et a été testé en mode oauth. La phase 3.8.5 ajoute POST/GET /api/v1/feeds et GET /api/v1/feeds/{id} sur le port 8103, avec autorisation marchand déléguée et gate FEED_PRODUCTION_ENABLED désactivée.",
    "stack": "Symfony Messenger, RabbitMQ, RustFS, PostgreSQL, OAuth2, Symfony HttpClient",
    "links": [
      "rustfs",
      "rabbitmq",
      "catalog"
    ],
    "why": "Le stockage S3 évite de placer les fichiers dans les messages. SKIP LOCKED permet à plusieurs dispatchers de réclamer des jobs sans attendre les mêmes lignes ; les confirms précèdent dispatched_at. Le client OAuth2 possède une identité dédiée plutôt qu'un secret partagé entre services.",
    "example": "Un CSV est stocké puis validé ; le worker envoie les lignes normalisées à Catalog.",
    "limit": "Le mode shared reste la valeur de configuration par défaut ; le mode oauth refuse le secret partagé. En cas d'épuisement des retries techniques, inspecter le failed transport ; ne pas effacer dispatched_at arbitrairement. Le flux réel vers Catalog n'est pas encore activé. Le routage public gateway n'est pas activé ; les tests du chemin réel restent à faire en base jetable.",
    "story": "J'ai développé Feed Import parce que les marchands doivent pouvoir fournir des catalogues volumineux sans bloquer les requêtes HTTP ni les autres services. J'ai choisi RustFS avec Flysystem pour conserver les fichiers originaux, PostgreSQL pour garder un état durable du job, et Symfony Messenger avec RabbitMQ pour traiter les imports en arrière-plan. Le risque était de perdre une tâche entre la sauvegarde et la publication, ou de répéter un import après une panne. J'ai donc utilisé SKIP LOCKED, Publisher Confirms, des verrous de job et une Idempotency-Key stable. J'ai ajouté OAuth2 Client Credentials pour les appels Catalog, avec renouvellement du jeton après un 401. Le flux shadow a importé trois produits sur trois. J'ai ensuite préparé les endpoints marchands et un dispatcher automatique ; FEED_PRODUCTION_ENABLED reste désactivé et le chemin réel n'est pas validé."
  },
  {
    "group": "business",
    "id": "search",
    "name": "Search",
    "status": "Service extrait / activation optionnelle",
    "role": "Recherche de produits, filtres et comparaison des prix.",
    "flow": "Service extrait avec base affiliate_search, projection SQL et worker AMQP. SearchProjection valide les UUID, le schéma et les versions, conserve les snapshots historiques, déduplique par Inbox et ne remplace une offre que par une version supérieure. Un backlog transactionnel synchronise Elasticsearch. Le routage public reste optionnel.",
    "stack": "Symfony, RoadRunner, PostgreSQL, Doctrine DBAL, RabbitMQ, Elasticsearch, CQRS",
    "links": [
      "catalog",
      "rabbitmq",
      "elastic"
    ],
    "why": "CQRS sépare les lectures des écritures. Doctrine DBAL et les contraintes SQL assurent l'intégrité de la projection. RoadRunner maintient deux processus PHP, mais recrée le kernel Symfony par requête pour limiter les fuites d'état. Elasticsearch optimise recherche floue, EAN, filtres et facettes.",
    "example": "Rechercher « smartfone » et comparer les offres par EAN.",
    "limit": "Les lectures Elasticsearch sont éventuellement cohérentes. Le service dépend encore de l'autorité partenaire historique pour les droits. Le rollback du gateway et les pannes d'autorisation restent à tester. Le benchmark local ne constitue pas un SLA.",
    "story": "J'ai extrait Search en premier parce que la recherche de produits est une charge de lecture indépendante du catalogue transactionnel. Le problème était de migrer sans interrompre les lectures, de reconstruire les offres existantes et de gérer les événements dupliqués ou désordonnés. J'ai choisi CQRS, une base PostgreSQL dédiée, RabbitMQ et une Transactional Inbox. J'ai ajouté une vérification de version monotone, un historique de prix et un backlog durable pour Elasticsearch. Ainsi une panne de l'index n'efface pas la projection SQL. J'ai corrigé le kernel Symfony indépendant, supprimé la configuration Messenger héritée et intégré RoadRunner avec renouvellement du kernel par requête. J'ai ensuite ajouté l'autorisation déléguée, OpenAPI, les métriques et k6. Quatre routes gateway ont répondu 200 ; la bascule est optionnelle et les tests de rollback restent à compléter."
  },
  {
    "group": "business",
    "id": "tracking",
    "name": "Tracking",
    "status": "Domaine du backend historique",
    "role": "Liens d'affiliation signés et enregistrement des clics.",
    "flow": "Vérifie le jeton de tracking, enregistre le clic et redirige le visiteur vers le marchand. Les traitements suivants sont asynchrones.",
    "stack": "Symfony, PostgreSQL",
    "links": [
      "fraud",
      "rabbitmq"
    ],
    "why": "Un lien signé empêche la modification arbitraire des paramètres ; PostgreSQL conserve un clic durable avant le traitement financier.",
    "example": "Un utilisateur clique sur un lien ; il est redirigé vers le marchand.",
    "limit": "Réduire la latence et empêcher les redirections ouvertes ; ne pas facturer deux fois.",
    "story": "J'ai développé le domaine Tracking pour que chaque clic puisse être attribué au bon publisher, marchand et produit. Le problème était d'enregistrer un clic fiable sans ralentir la redirection ni permettre la modification du lien. J'ai utilisé des liens signés et PostgreSQL pour la persistance, puis des événements pour découpler les traitements suivants. La validation antifraude et le règlement ne doivent pas être confondus avec la redirection. Ce domaine reste dans le backend historique ; son extraction et les tests de charge dédiés sont prévus."
  },
  {
    "group": "business",
    "id": "fraud",
    "name": "Fraud",
    "status": "Domaine du backend historique",
    "role": "Contrôle de la qualité des clics et décisions de validation.",
    "flow": "Analyse les signaux associés aux clics et décide de les valider ou de les rejeter avant le règlement financier.",
    "stack": "Symfony, PostgreSQL ; Redis optionnel",
    "links": [
      "tracking",
      "revenue",
      "temporal"
    ],
    "why": "PostgreSQL conserve la décision de validation ; Redis peut accélérer des compteurs temporaires sans devenir la source de vérité.",
    "example": "Un clic suspect est rejeté avant toute facturation.",
    "limit": "Les règles peuvent générer des faux positifs ; conserver le motif et permettre l'audit.",
    "story": "J'ai développé le domaine Fraud pour éviter de facturer des clics invalides. Le problème était de séparer la décision de validation de la logique financière et de garder une trace des motifs. J'ai ajouté une politique de risque configurable et versionnée, des décisions persistantes et des analyses shadow. PostgreSQL conserve les résultats et Redis peut accélérer des données temporaires sans devenir la référence. L'extraction indépendante reste à faire."
  },
  {
    "group": "business",
    "id": "revenue",
    "name": "Revenue",
    "status": "Domaine du backend historique",
    "role": "Budgets des campagnes, facturation des clics et registre comptable des publishers.",
    "flow": "Reconstruit l'état de la campagne à partir de ses événements, vérifie le budget et l'unicité du clic, puis enregistre atomiquement le règlement, les écritures comptables et l'Outbox. Les montants sont exprimés en unités monétaires entières, par exemple en centimes.",
    "stack": "PostgreSQL, Event Sourcing, CQRS",
    "links": [
      "fraud",
      "rabbitmq",
      "reporting"
    ],
    "why": "ACID protège le budget et le registre financier ; Event Sourcing permet de reconstruire les décisions ; CQRS sépare les consultations.",
    "example": "CPC de 30 centimes, part publisher de 20 centimes : marge brute de 10 centimes pour un clic valide et financé.",
    "limit": "Contrôler la concurrence et l'unicité des règlements ; aucun paiement réel dans la démo.",
    "story": "J'ai développé Revenue pour gérer les budgets des campagnes et le partage des revenus entre marchand, publisher et plateforme. Le problème essentiel était d'éviter une double facturation ou un solde incohérent quand plusieurs clics sont traités simultanément. J'ai utilisé PostgreSQL et les transactions ACID, Event Sourcing pour reconstruire les campagnes, CQRS pour les lectures et une Transactional Outbox pour publier les règlements. Les montants sont des centimes entiers et le règlement est idempotent. Ce domaine reste dans le backend historique ; aucun paiement réel n'est réalisé."
  },
  {
    "group": "business",
    "id": "reporting",
    "name": "Reporting",
    "status": "Domaine du backend historique",
    "role": "Rapports de performance, modèles de lecture et exports.",
    "flow": "Transforme les événements de clics et de règlement en statistiques. Les analyses de l'entrepôt de données peuvent utiliser ClickHouse.",
    "stack": "PostgreSQL, ClickHouse",
    "links": [
      "rabbitmq",
      "clickhouse"
    ],
    "why": "Les projections évitent de recalculer le registre à chaque lecture ; ClickHouse est adapté aux agrégations massives.",
    "example": "Afficher les clics validés et les revenus par jour.",
    "limit": "Les statistiques peuvent être en retard ; le ledger PostgreSQL reste la référence financière.",
    "story": "J'ai développé Reporting pour donner aux partenaires des statistiques de clics, de dépenses et de revenus sans recalculer le registre financier à chaque requête. J'ai utilisé des projections PostgreSQL et ajouté ClickHouse comme entrepôt analytique optionnel. J'ai intégré des exports XLSX et PDF et des signaux Mercure. Le problème de doublons dans l'entrepôt est traité par event_id et FINAL lors des agrégations. Les rapports peuvent être en retard et PostgreSQL reste la référence financière."
  },
  {
    "group": "business",
    "id": "webhook",
    "name": "Webhook",
    "status": "Domaine du backend historique",
    "role": "Notifications HTTP aux marchands et suivi des tentatives de livraison.",
    "flow": "Reçoit les événements liés aux règlements et gère les tentatives d'envoi signées. L'extraction en service indépendant est prévue.",
    "stack": "Symfony, PostgreSQL",
    "links": [
      "rabbitmq"
    ],
    "why": "HTTP permet aux partenaires de recevoir les événements ; HMAC protège l'intégrité et l'origine du message.",
    "example": "Notifier un marchand après ClickSettled.",
    "limit": "Livraison au moins une fois, déduplication et retries ; liste d'hôtes HTTPS autorisés.",
    "story": "J'ai développé le domaine Webhook pour prévenir les marchands lorsqu'un clic est réglé. Le problème était de livrer une notification même après une panne réseau sans exposer de secrets ni facturer à nouveau. J'ai utilisé des tentatives persistantes, un identifiant de livraison stable, HMAC-SHA256 et des retries avec backoff. J'ai limité les destinations à des hôtes HTTPS autorisés. La livraison reste at-least-once et l'extraction indépendante est prévue."
  },
  {
    "group": "business",
    "id": "conversion",
    "name": "Conversion",
    "status": "Architecture cible",
    "role": "Attribution des conversions CPA, CPS et CPL.",
    "flow": "Objectif : associer une conversion du marchand au tracking, éliminer les doublons et appliquer les règles financières avant le règlement.",
    "stack": "Symfony, PostgreSQL (cible)",
    "links": [
      "tracking",
      "revenue",
      "rabbitmq"
    ],
    "why": "PostgreSQL permet de dédupliquer les conversions et de protéger les montants ; événements pour découpler les consommateurs.",
    "example": "Une vente attribuée à un clic pourrait déclencher une commission CPS.",
    "limit": "Architecture cible : ne pas confondre avec la facturation CPC déjà existante.",
    "story": "J'ai prévu ce domaine pour étendre le modèle CPC à des conversions CPA, CPS et CPL. Il devra attribuer une vente ou une action à un clic et éviter de rémunérer plusieurs fois la même conversion. Je prévois PostgreSQL pour l'intégrité, une clé d'idempotence et des événements versionnés pour découpler attribution et règlement. Il s'agit d'une conception cible, pas d'un microservice déjà extrait ou validé."
  },
  {
    "group": "business",
    "id": "notification",
    "name": "Notification",
    "status": "Domaine cible",
    "role": "Notifications en temps réel propres à chaque tenant.",
    "flow": "À terme, un consommateur indépendant diffusera les mises à jour privées via Mercure. Les mises à jour en temps réel existent déjà dans le frontend.",
    "stack": "Mercure, Outbox durable (cible)",
    "links": [
      "rabbitmq",
      "mercure"
    ],
    "why": "Mercure utilise SSE pour diffuser des signaux sans polling permanent ; Outbox durable pour publier après commit.",
    "example": "Un publisher reçoit un signal et recharge ses statistiques.",
    "limit": "Le service indépendant reste une cible ; autoriser chaque topic privé.",
    "story": "J'ai prévu un domaine Notification indépendant pour isoler les signaux temps réel des opérations métier. J'ai déjà intégré Mercure et une Outbox durable dans le backend historique pour publier après commit et limiter chaque abonnement à son tenant. Le futur consommateur indépendant pourra recevoir les événements et les transformer en signaux. Le problème est d'éviter des mises à jour perdues ou visibles par un autre tenant."
  },
  {
    "group": "bus",
    "id": "rabbitmq",
    "name": "RabbitMQ Event Bus",
    "status": "Disponible",
    "role": "Communication asynchrone entre les domaines métier.",
    "flow": "Chaque consommateur dispose de sa propre file. L'Outbox avec confirmation de publication et la déduplication Inbox avant l'ACK permettent une livraison au moins une fois (at-least-once).",
    "stack": "AMQP, Symfony Messenger",
    "links": [
      "feed",
      "catalog",
      "search",
      "reporting"
    ],
    "why": "RabbitMQ découple producteurs et consommateurs ; les files permettent de lisser les pics et réessayer les messages.",
    "example": "OfferUpdated peut alimenter Search sans bloquer Catalog.",
    "limit": "At-least-once, pas exactly-once ; ACK après commit, déduplication et DLQ.",
    "story": "J'ai intégré RabbitMQ pour éviter que les services attendent tous la fin d'un traitement synchrone. Le problème était de distribuer les événements de catalogue et les jobs Feed sans perdre les tâches après un commit. J'ai utilisé AMQP, Transactional Outbox, Publisher Confirms et Transactional Inbox. J'ai isolé les queues live et shadow et ajouté des retries et une DLQ. RabbitMQ garantit ici une livraison at-least-once avec déduplication applicative, pas exactly-once."
  },
  {
    "group": "infra",
    "id": "postgres",
    "name": "PostgreSQL",
    "status": "Disponible",
    "role": "Stockage de référence des données structurées et des événements.",
    "flow": "L'instance locale peut héberger des bases et des rôles isolés. L'architecture cible interdit les jointures SQL entre services.",
    "stack": "SQL, ACID, JSONB",
    "links": [
      "catalog",
      "feed",
      "search",
      "revenue"
    ],
    "why": "Transactions ACID, contraintes uniques et JSONB pour événements structurés : particulièrement utiles pour le ledger.",
    "example": "Enregistrer règlement, ledger et Outbox dans une seule transaction locale.",
    "limit": "Chaque service cible possède sa base logique ; sauvegardes et restauration nécessaires.",
    "story": "J'ai choisi PostgreSQL parce que les offres, jobs, identités et écritures financières ont besoin de transactions fiables. J'ai utilisé ACID, des contraintes uniques, JSONB pour certains événements et des verrous SQL pour éviter les courses. Pour l'extraction, j'ai créé des bases logiques distinctes sur la même instance locale. J'ai utilisé repeatable-read pour le backfill, SKIP LOCKED pour le dispatch et FOR SHARE pour le Write Fence. Une seule instance locale n'est pas une architecture HA."
  },
  {
    "group": "infra",
    "id": "temporal",
    "name": "Temporal",
    "status": "Profil optionnel",
    "role": "Orchestration durable du traitement des clics.",
    "flow": "Un worker Go récupère les clics en attente via une API interne protégée et appelle les activités Symfony de règlement, qui sont idempotentes, avec des tentatives automatiques en cas d'échec.",
    "stack": "Temporal, Go SDK",
    "links": [
      "tracking",
      "fraud",
      "revenue"
    ],
    "why": "Temporal conserve l'état d'un workflow et gère retries et reprise ; Go SDK exécute les activités.",
    "example": "Reprendre le règlement après une erreur réseau sans refacturer un clic.",
    "limit": "Temporal ne remplace ni RabbitMQ ni le ledger ; les activités doivent être idempotentes.",
    "story": "J'ai intégré Temporal pour expérimenter une orchestration durable du règlement des clics. Le problème était de reprendre les activités après une panne ou une perte de réponse sans facturer deux fois. J'ai utilisé un worker Go avec un workflow ID stable et des activités Symfony idempotentes. Temporal conserve l'état du workflow et applique des retries ; PostgreSQL reste la référence financière. Le profil de développement n'est pas une installation de production HA."
  },
  {
    "group": "infra",
    "id": "redis",
    "name": "Redis",
    "status": "Profil optionnel",
    "role": "Cache rapide et données temporaires.",
    "flow": "Cache des clés publiques JWKS (pas des tokens ni décisions d'autorisation). TTL 300 s, cooldown 5 s, verrou de refresh 10 s, timeout 2 s ; après trois échecs, circuit breaker 30 s. En cas de panne Redis, accès direct au JWKS de confiance.",
    "stack": "Clé-valeur, TTL",
    "links": [
      "search",
      "catalog"
    ],
    "why": "Éviter une requête Keycloak par JWT et limiter les refresh storms lors de rotation de clés. Le circuit breaker protège une dépendance défaillante.",
    "example": "Mettre en cache des informations d'autorisation selon la configuration.",
    "limit": "Fail closed pour clé inconnue quand le refresh est bloqué ; aucune clé périmée après TTL. Révocation d'urgence peut nécessiter purge du cache. Fallback direct sans rate limiting distribué.",
    "story": "J'ai intégré Redis pour accélérer des lectures temporaires, notamment les clés publiques JWKS utilisées pour vérifier les JWT. Le problème était d'éviter de solliciter Keycloak à chaque requête et de limiter les refresh storms lors d'une rotation de clés. J'ai utilisé TTL, cooldown, un verrou de refresh et un Circuit Breaker. En cas de panne Redis, un accès direct au JWKS de confiance est possible. Je ne stocke pas les décisions d'autorisation ni le ledger dans ce cache."
  },
  {
    "group": "infra",
    "id": "rustfs",
    "name": "RustFS",
    "status": "Profil de déploiement",
    "role": "Stockage d'objets compatible avec Amazon S3.",
    "flow": "Le service Feed parallèle conserve les fichiers originaux dans le bucket affiliate-feed-shadow. Les workers peuvent récupérer ces objets sans dépendre d'un disque local partagé.",
    "stack": "API S3, stockage d'objets",
    "links": [
      "feed"
    ],
    "why": "L'API S3 rend le stockage indépendant des conteneurs et facilite une migration vers un autre fournisseur compatible.",
    "example": "Conserver le CSV original pour analyser ou rejouer un import.",
    "limit": "Le stockage local mono-instance ne garantit pas la redondance ; contrôler accès et rétention.",
    "story": "J'ai intégré RustFS parce que les fichiers CSV des marchands ne doivent pas être stockés dans RabbitMQ ni dépendre du disque d'un conteneur. J'ai utilisé l'API S3 et Flysystem pour conserver l'objet original et permettre à un worker de le relire avec sa clé. PostgreSQL conserve les informations du job et RabbitMQ transporte seulement son UUID. Cela permet de reprendre l'import après une panne et de changer plus facilement de stockage compatible S3. Le stockage local ne garantit pas la redondance."
  },
  {
    "group": "infra",
    "id": "clickhouse",
    "name": "ClickHouse",
    "status": "Profil optionnel",
    "role": "Entrepôt de données analytiques.",
    "flow": "Permet de calculer des statistiques agrégées sur de gros volumes de données de reporting, indépendamment du règlement transactionnel.",
    "stack": "OLAP colonnaire, SQL",
    "links": [
      "reporting"
    ],
    "why": "Le stockage colonnaire réduit le coût des scans analytiques et agrégations par période.",
    "example": "Compter les événements par type et par jour sur un grand volume.",
    "limit": "Dédupliquer les événements ; ne pas utiliser l'entrepôt comme source de vérité du budget.",
    "story": "J'ai ajouté ClickHouse parce que les analyses de nombreux clics et événements ne doivent pas ralentir les transactions financières. J'ai utilisé un entrepôt OLAP colonnaire et des insertions par lots depuis les Outbox existantes. Pour gérer les doublons après un crash, j'ai utilisé ReplacingMergeTree avec event_id et FINAL pour les agrégations exactes. ClickHouse est optionnel et ne remplace jamais le ledger PostgreSQL."
  },
  {
    "group": "infra",
    "id": "elastic",
    "name": "Elasticsearch",
    "status": "Profil optionnel",
    "role": "Index de recherche et agrégations.",
    "flow": "Search utilise un index dédié affiliate-search-offers-v1 et un alias ; le shadow Catalog/Search utilise affiliate-search-shadow-offers. Les mises à jour utilisent external_gte et un backlog durable. Si Elasticsearch est indisponible, la projection SQL reste disponible et les documents pending sont repris.",
    "stack": "Index de recherche, CQRS",
    "links": [
      "search"
    ],
    "why": "L'index inversé accélère la recherche textuelle et les facettes ; un index séparé évite de charger la base transactionnelle.",
    "example": "Filtrer des offres par marchand et prix avec tolérance aux fautes.",
    "limit": "Un shard, zéro réplica en local ; rebuild manuel --requeue-all après perte de données. Le test de panne du shadow a confirmé la reprise, pas une HA de production.",
    "story": "J'ai intégré Elasticsearch pour offrir une recherche plus riche que de simples filtres SQL : recherche floue, EAN, facettes et comparaison. J'ai isolé les index du backend historique, de Search et du shadow. Le problème était de ne pas perdre de mise à jour si Elasticsearch tombait : j'ai ajouté un backlog SQL et external_gte pour la synchronisation versionnée. La reprise après panne a été documentée sur le shadow. L'index est une projection reconstruisible et éventuellement cohérente."
  },
  {
    "group": "infra",
    "id": "mercure",
    "name": "Mercure",
    "status": "Profil optionnel",
    "role": "Mises à jour en temps réel envoyées par le serveur.",
    "flow": "Transmet les mises à jour propres à chaque tenant aux abonnés du frontend. Un rafraîchissement périodique reste disponible en secours.",
    "stack": "SSE, JWT",
    "links": [
      "frontend",
      "notification"
    ],
    "why": "SSE est adapté aux notifications unidirectionnelles serveur vers navigateur ; JWT limite les abonnements.",
    "example": "Recevoir un signal de mise à jour et relancer une requête de reporting.",
    "limit": "Prévoir reconnexion, expiration du jeton et fallback polling.",
    "story": "J'ai intégré Mercure pour actualiser les dashboards sans interroger les API en permanence. J'ai utilisé SSE et des topics privés avec JWT, puis des signaux de rafraîchissement publiés après commit. Le problème était de conserver l'isolation tenant et de pouvoir continuer même si la connexion temps réel tombe. J'ai donc conservé le polling comme fallback. Les événements servent à recharger les données autorisées, pas à exposer des données privées dans le signal."
  },
  {
    "group": "observability",
    "id": "observability",
    "name": "Prometheus · Grafana · Loki · Tempo · OpenTelemetry",
    "status": "Profil optionnel",
    "role": "Métriques, tableaux de bord, logs et traces distribuées.",
    "flow": "Collecte les signaux nécessaires pour diagnostiquer la latence, les erreurs et le retard des projections. Un déploiement local sur un seul nœud ne prouve pas la haute disponibilité.",
    "stack": "Métriques, logs, traces",
    "links": [
      "gateway",
      "search",
      "feed"
    ],
    "why": "Prometheus collecte les métriques, Grafana les visualise, Loki centralise les logs, Tempo stocke les traces et OpenTelemetry standardise l'instrumentation.",
    "example": "Suivre une requête lente du gateway au backend et corréler les erreurs.",
    "limit": "Ne pas journaliser de secrets ; mesurer avant de revendiquer une disponibilité ou capacité.",
    "story": "J'ai ajouté l'observabilité pour comprendre les erreurs, la latence et le retard des projections. Prometheus collecte les métriques, Grafana affiche les dashboards, Loki centralise les logs et Tempo stocke les traces. OpenTelemetry standardise l'export des signaux. J'ai ajouté des histogrammes de durée HTTP et des jauges Search ; les métriques et Grafana ont été vérifiés localement. La propagation distribuée complète et OTLP restent à confirmer."
  },
  {
    "group": "business",
    "id": "legacy",
    "name": "Backend Symfony historique",
    "status": "Autorité actuelle",
    "role": "Monolithe modulaire qui possède encore les données et les opérations réelles.",
    "flow": "Assure les API publiques restantes, les mappings tenant et les écritures métier. Migration 021 : les writers Catalog/Feed prennent FOR SHARE sur une ligne de contrôle ; le passage paused attend la fin des transactions.",
    "stack": "Symfony, PostgreSQL, Doctrine, Strangler Fig",
    "why": "Réduire le risque de migration : extraire un contexte à la fois, conserver la possibilité de rollback avant transfert d'autorité.",
    "example": "Un import est bloqué par le fence, puis reprend en mode legacy.",
    "limit": "Les anciens binaires et le SQL direct contournent le garde applicatif ; déployer tous les writers avant la pause.",
    "links": [
      "gateway",
      "catalog",
      "feed",
      "search",
      "postgres"
    ],
    "story": "J'ai commencé par un backend Symfony modulaire pour maîtriser la complexité et valider les règles métier. Ensuite j'ai choisi Strangler Fig pour extraire les contextes progressivement. Le problème était de protéger les écritures lors du transfert de responsabilité : j'ai ajouté un Write Fence transactionnel avec FOR SHARE et un mode paused. Le test local a bloqué l'import puis autorisé la reprise en mode legacy. Le backend reste la source de vérité tant que les gates de bascule ne sont pas validées."
  },
  {
    "group": "business",
    "id": "search-shadow",
    "name": "Search Shadow",
    "status": "Déploiement isolé testé",
    "role": "Projection indépendante pour les événements synthétiques Catalog.",
    "flow": "Même image que Search, port 8104, base affiliate_search_shadow, queue catalog.shadow.search et alias Elasticsearch distinct. Refuse les marchands non réservés.",
    "stack": "Symfony, PostgreSQL, AMQP, Elasticsearch",
    "why": "Tester les événements et les replays sans polluer le flux public.",
    "example": "Quatre événements traités, trois documents, replay de quatre doublons sans nouvelle indexation ; reprise après panne ES documentée.",
    "limit": "Pas de route gateway ni worker continu ; traitement manuel par lots pour économiser la RAM.",
    "links": [
      "catalog",
      "rabbitmq",
      "elastic",
      "postgres"
    ],
    "story": "J'ai créé Search Shadow pour tester les événements du Catalog extrait sans toucher aux offres publiques. J'ai réutilisé l'image Search mais séparé PostgreSQL, la queue RabbitMQ et l'alias Elasticsearch. Le problème était de vérifier le replay des événements dupliqués et désordonnés ; l'Inbox et la vérification monotone des versions empêchent les anciennes offres d'écraser les nouvelles. Quatre événements et trois documents ont été vérifiés, puis quatre doublons rejoués sans nouvelle indexation. La reprise du backlog après panne Elasticsearch a également été documentée."
  },
  {
    "group": "infra",
    "id": "feed-worker",
    "name": "Feed Shadow Worker",
    "status": "Déploiement parallèle",
    "role": "Consommateur asynchrone des tâches d'import.",
    "flow": "Messenger consomme affiliate.feed.shadow.validate ; verrouille le job, relit RustFS, valide et transmet les lots à Catalog. Trois retries exponentiels puis transport failed.",
    "stack": "Symfony Messenger, AMQP, RustFS, OAuth2",
    "why": "Découpler API et traitement coûteux et permettre reprise après incident.",
    "example": "Un job 3/3 est importé avec reçu Catalog.",
    "limit": "Épuisement des retries techniques : job SQL encore queued/dispatched ; inspection du transport failed nécessaire.",
    "links": [
      "feed",
      "rabbitmq",
      "rustfs",
      "catalog",
      "keycloak"
    ],
    "story": "J'ai séparé le Feed Shadow Worker de l'API parce que la validation d'un catalogue et les appels Catalog ne doivent pas bloquer l'upload. J'ai utilisé Symfony Messenger et RabbitMQ pour recevoir le job, RustFS pour relire le fichier et PostgreSQL pour verrouiller son état. En cas de problème technique, les retries sont exponentiels puis le message rejoint le failed transport. Un job terminal ne produit pas de nouveaux effets. Le worker appelle Catalog via OAuth2 et une Idempotency-Key stable."
  },
  {
    "group": "infra",
    "id": "search-worker",
    "name": "Search Worker",
    "status": "Déploiement extrait",
    "role": "Consommateur d'événements et synchronisation de l'index.",
    "flow": "Boucle CLI AMQP distincte du serveur HTTP ; projection transactionnelle, ACK après commit, retries puis dead queue ; commande ElasticSync pour le backlog.",
    "stack": "PHP ext-amqp, PostgreSQL, Elasticsearch",
    "why": "Faire évoluer indépendamment le débit de lecture HTTP et le débit des projections.",
    "example": "Une offre modifiée est projetée puis indexée sans bloquer Catalog.",
    "limit": "Surveiller lag et DLQ ; une file classique ne garantit pas une dead-letter transfer sans perte en toute panne broker.",
    "links": [
      "search",
      "rabbitmq",
      "elastic",
      "postgres"
    ],
    "story": "J'ai séparé le Search Worker du runtime HTTP pour pouvoir traiter les événements et l'indexation indépendamment des requêtes utilisateurs. J'ai utilisé ext-amqp, une Transactional Inbox et ACK après commit. Le problème était de gérer les erreurs et les doublons : j'ai ajouté trois retries, une dead queue et un backlog SQL pour Elasticsearch. La projection reste persistante même si l'index est momentanément indisponible."
  },
  {
    "group": "infra",
    "id": "core",
    "name": "Affiliate Core",
    "status": "Bibliothèque technique",
    "role": "Package Composer partagé entre services.",
    "flow": "Fournit notamment EventIdentifier pour la validation des identifiants ; les entités métier et credentials ne sont pas partagés.",
    "stack": "Composer, PHP",
    "why": "Réutiliser de petits contrats techniques sans coupler les domaines.",
    "example": "SearchProjection vérifie les UUID d'événement, offre et marchand.",
    "limit": "Ne pas présenter le package comme un bundle Symfony complet ni un service réseau.",
    "links": [
      "search",
      "catalog"
    ],
    "story": "J'ai créé Affiliate Core pour partager des éléments techniques entre services sans partager les entités métier. Le problème était d'éviter de dupliquer la validation des identifiants d'événements tout en gardant les domaines indépendants. J'ai utilisé une bibliothèque Composer locale et EventIdentifier. Ce package reste limité : ce n'est pas un microservice réseau ni un bundle Symfony complet."
  },
  {
    "group": "infra",
    "id": "delivery",
    "name": "CI/CD · Kubernetes · k6",
    "status": "Socle opérationnel",
    "role": "Qualité, déploiement et mesure de performance.",
    "flow": "Search CI indépendante, PHPUnit/PHPStan/PHP CS Fixer, manifests Deployment/ClusterIP/HPA, benchmark k6 et OpenAPI/Swagger optionnel.",
    "stack": "GitHub Actions, Kubernetes, k6, OpenAPI",
    "why": "Rendre les services testables et déployables indépendamment, mesurer avant de scaler.",
    "example": "Dry-run Kubernetes validé ; benchmark local 180 requêtes réussies.",
    "limit": "Déploiement cluster, couverture complète et validation CI finale non démontrés ; HPA 1–3 est une estimation.",
    "links": [
      "search",
      "observability"
    ],
    "story": "J'ai ajouté CI/CD pour vérifier indépendamment le service Search et préparer son déploiement. J'ai utilisé GitHub Actions, PHPUnit, PHPStan et PHP CS Fixer pour la qualité, OpenAPI et Swagger pour les contrats, Kubernetes avec Deployment, ClusterIP et HPA pour le socle de déploiement, et k6 pour mesurer la latence. J'ai corrigé les métadonnées Composer et l'attente de readiness Nuxt malgré des resets. Le dry-run Kubernetes et 180 requêtes de benchmark ont réussi ; le cluster réel et la CI finale restent à confirmer."
  },
  {
    "group": "infra",
    "id": "feed-dispatcher",
    "name": "Feed Dispatcher",
    "status": "Profil optionnel ; implémenté",
    "role": "Publication automatique des jobs durables.",
    "flow": "Boucle CLI app:feed:dispatch toutes les 5 secondes. Réclame les jobs SQL puis les publie dans RabbitMQ avec confirmation.",
    "stack": "PHP, Symfony Console, PostgreSQL, RabbitMQ",
    "why": "Séparer la réception du fichier de la publication et récupérer les jobs non dispatchés.",
    "example": "Un job en attente est publié au prochain cycle.",
    "limit": "FEED_PRODUCTION_ENABLED reste à 0 par défaut ; ne pas activer avant cutover.",
    "links": [
      "feed",
      "postgres",
      "rabbitmq",
      "feed-worker"
    ],
    "story": "J'ai ajouté le Feed Dispatcher parce que la publication manuelle des jobs SQL obligeait l'opérateur à lancer une commande. J'ai réutilisé app:feed:dispatch dans une boucle toutes les cinq secondes, avec SKIP LOCKED et Publisher Confirms pour publier les tâches en attente dans RabbitMQ. Le problème de crash entre publication et marquage SQL reste géré par l'idempotence du worker. Ce profil est optionnel et le flux de production demeure désactivé."
  }
]
const groups = [{"id":"edge","title":"Accès et identité"},{"id":"business","title":"Domaines métier (Bounded Contexts)"},{"id":"bus","title":"Intégration asynchrone"},{"id":"infra","title":"Données et infrastructure"},{"id":"observability","title":"Observabilité"}]
type Edge = { id: number; from: string; to: string; protocol: string; status: string; how: string; data: string; why: string }
const edges: Edge[] = [
  {
    "id": 0,
    "from": "frontend",
    "to": "gateway",
    "protocol": "HTTP / REST",
    "status": "Configuré",
    "how": "Le BFF relaie les appels API vers le backend configuré, éventuellement via Traefik.",
    "data": "Requête JSON, en-têtes d'autorisation ; réponse HTTP.",
    "why": "Centraliser le routage sans exposer de secrets au navigateur."
  },
  {
    "id": 1,
    "from": "frontend",
    "to": "keycloak",
    "protocol": "OIDC / HTTPS",
    "status": "Profil optionnel",
    "how": "Le BFF initie la connexion OIDC, traite le callback et gère la session.",
    "data": "Code d'autorisation et jetons OIDC.",
    "why": "Standardiser l'identité et séparer authentification et métier."
  },
  {
    "id": 2,
    "from": "gateway",
    "to": "search",
    "protocol": "HTTP / REST",
    "status": "Activation optionnelle",
    "how": "Traefik peut acheminer les routes de recherche vers le service extrait.",
    "data": "Requête de recherche, filtres, pagination ; réponse JSON.",
    "why": "Bascule progressive et rollback de routage."
  },
  {
    "id": 3,
    "from": "feed",
    "to": "rustfs",
    "protocol": "API S3 / HTTP",
    "status": "Shadow",
    "how": "Feed stocke et relit le fichier original via l'API S3.",
    "data": "Bucket affiliate-feed-shadow et clé objet.",
    "why": "Éviter le transfert de gros fichiers dans RabbitMQ."
  },
  {
    "id": 4,
    "from": "feed",
    "to": "rabbitmq",
    "protocol": "AMQP / Messenger",
    "status": "Shadow",
    "how": "app:feed:dispatch réclame jusqu'à 100 jobs par SKIP LOCKED, publie avec confirms, puis marque dispatched_at. Le handler accepte les doublons.",
    "data": "UUID du job ; échange affiliate.feed.shadow et queue affiliate.feed.shadow.validate ; transport affiliate.feed.shadow.failed.",
    "why": "Découpler réception et traitement, permettre les retries."
  },
  {
    "id": 5,
    "from": "feed",
    "to": "catalog",
    "protocol": "REST / OAuth2 + idempotence",
    "status": "Shadow ; OAuth testé",
    "how": "Le worker appelle POST /internal/catalog/shadow-batch. En mode oauth, Catalog vérifie JWT, subject, azp, rôle et scope ; aucun fallback vers secret partagé. Un 401 déclenche un renouvellement du token puis un seul retry.",
    "data": "JSON merchantId/rows, Idempotency-Key UUID, Authorization: Bearer ; mode shared seulement si explicitement configuré.",
    "why": "Reçu synchrone et déduplication par job/hash ; 409 si même clé avec corps différent. OAuth machine testé localement, pas de flux réel."
  },
  {
    "id": 6,
    "from": "catalog",
    "to": "rabbitmq",
    "protocol": "AMQP / Outbox",
    "status": "Historique + shadow isolé",
    "how": "Le catalogue historique publie ses événements ; le relais shadow utilise un circuit isolé.",
    "data": "OfferCreated / OfferUpdated.",
    "why": "Découpler les projections du catalogue ; pas de publication live du shadow."
  },
  {
    "id": 7,
    "from": "rabbitmq",
    "to": "search",
    "protocol": "AMQP / événements",
    "status": "Service extrait",
    "how": "Queue catalog.search.v2 liée à affiliate.catalog ; déclarée avant replay. Transaction locale, Inbox et ACK après commit. Trois retries via TTL de 10 s puis dead queue.",
    "data": "OfferCreated / OfferUpdated ; transaction locale, Inbox puis ACK.",
    "why": "Éviter les trous de replay/live ; versions monotones et déduplication protègent la projection."
  },
  {
    "id": 8,
    "from": "search",
    "to": "elastic",
    "protocol": "HTTP / JSON",
    "status": "Profil optionnel",
    "how": "Backlog search_index_pending ajouté dans la transaction de projection ; sync séparée, external_gte, conservation pending en cas d'erreur.",
    "data": "Documents produits et requêtes de recherche.",
    "why": "Reprendre après une panne ou perte de réponse sans perdre la projection SQL."
  },
  {
    "id": 9,
    "from": "tracking",
    "to": "rabbitmq",
    "protocol": "AMQP / Outbox",
    "status": "Backend historique",
    "how": "Les événements de tracking sont publiés pour les consommateurs.",
    "data": "ClickRecorded.",
    "why": "Découpler la redirection du traitement asynchrone."
  },
  {
    "id": 10,
    "from": "temporal",
    "to": "tracking",
    "protocol": "HTTP interne / polling",
    "status": "Profil optionnel",
    "how": "Le worker Go interroge les clics en attente via une API interne protégée.",
    "data": "UUID du clic ; workflow ID stable.",
    "why": "Orchestrer les clics sans dépendre d'un message unique."
  },
  {
    "id": 11,
    "from": "temporal",
    "to": "revenue",
    "protocol": "HTTP interne / activité",
    "status": "Profil optionnel",
    "how": "L'activité appelle Symfony pour traiter et régler le clic.",
    "data": "UUID du clic et résultat terminal.",
    "why": "Retry après perte de réponse sans double facturation."
  },
  {
    "id": 12,
    "from": "tracking",
    "to": "fraud",
    "protocol": "Événement métier",
    "status": "Cible / logique historique",
    "how": "Le clic enregistré est soumis à une évaluation ; extraction indépendante prévue.",
    "data": "ClickRecorded.",
    "why": "Séparer capture et validation."
  },
  {
    "id": 13,
    "from": "fraud",
    "to": "revenue",
    "protocol": "Événement métier",
    "status": "Cible / logique historique",
    "how": "Seuls les clics validés peuvent être réglés selon les règles financières.",
    "data": "ClickValidated / ClickRejected.",
    "why": "Séparer décision antifraude et ledger."
  },
  {
    "id": 14,
    "from": "revenue",
    "to": "rabbitmq",
    "protocol": "AMQP / Outbox",
    "status": "Backend historique",
    "how": "Les événements de règlement sont écrits avec le ledger puis publiés.",
    "data": "ClickSettled.",
    "why": "Éviter la perte d'événements après commit."
  },
  {
    "id": 15,
    "from": "rabbitmq",
    "to": "reporting",
    "protocol": "AMQP / projections",
    "status": "Architecture cible",
    "how": "Les consommateurs de reporting alimentent des modèles de lecture ; extraction indépendante prévue.",
    "data": "ClickRecorded, ClickValidated, ClickSettled.",
    "why": "Calculer les statistiques sans bloquer les transactions."
  },
  {
    "id": 16,
    "from": "revenue",
    "to": "webhook",
    "protocol": "Outbox / traitement interne",
    "status": "Backend historique",
    "how": "Le règlement crée atomiquement les livraisons webhook à traiter.",
    "data": "ClickSettled, identifiant stable ; HMAC-SHA256 pour envoi externe.",
    "why": "Retries et déduplication ; pas de replay historique."
  },
  {
    "id": 17,
    "from": "reporting",
    "to": "clickhouse",
    "protocol": "HTTP / SQL",
    "status": "Profil optionnel",
    "how": "La synchronisation lit les Outbox tracking et revenue et insère des lots dans ClickHouse.",
    "data": "Lots d'événements, event_id pour déduplication.",
    "why": "Isoler les analyses OLAP du ledger ; la liaison représente le domaine analytique, pas un appel direct du reporting."
  },
  {
    "id": 18,
    "from": "reporting",
    "to": "mercure",
    "protocol": "HTTP / publication SSE",
    "status": "Profil optionnel",
    "how": "Les projections écrivent des notifications et un worker publie les signaux après commit.",
    "data": "Topic privé et signal de rafraîchissement.",
    "why": "Éviter le polling permanent sans diffuser de données sensibles."
  },
  {
    "id": 19,
    "from": "mercure",
    "to": "frontend",
    "protocol": "SSE / HTTP",
    "status": "Profil optionnel",
    "how": "Le navigateur s'abonne à un topic autorisé et recharge les données au signal.",
    "data": "Événement SSE ; jeton d'abonnement.",
    "why": "Flux serveur vers client, reconnexion et polling en secours."
  },
  {
    "id": 20,
    "from": "conversion",
    "to": "rabbitmq",
    "protocol": "AMQP / événements",
    "status": "Architecture cible",
    "how": "Une conversion attribuée pourrait être publiée aux consommateurs.",
    "data": "ConversionRecorded.",
    "why": "Découpler attribution et traitement financier."
  },
  {
    "id": 21,
    "from": "rabbitmq",
    "to": "notification",
    "protocol": "AMQP / événements",
    "status": "Architecture cible",
    "how": "Un futur consommateur indépendant reçoit les événements pertinents.",
    "data": "Événements versionnés.",
    "why": "Isoler les notifications du traitement métier."
  },
  {
    "id": 22,
    "from": "notification",
    "to": "mercure",
    "protocol": "HTTP / publication",
    "status": "Architecture cible",
    "how": "Le consommateur diffuserait des signaux aux topics autorisés.",
    "data": "Signal privé par tenant.",
    "why": "Séparer transport temps réel et règles métier."
  },
  {
    "id": 23,
    "from": "merchant",
    "to": "revenue",
    "protocol": "Contrat métier",
    "status": "Architecture cible",
    "how": "Le service financier doit vérifier l'identité du marchand et son périmètre de campagne.",
    "data": "Identifiant marchand et autorisations ; contrat à finaliser.",
    "why": "Éviter les accès directs à la base d'un autre service."
  },
  {
    "id": 24,
    "from": "publisher",
    "to": "tracking",
    "protocol": "Contrat métier",
    "status": "Architecture cible",
    "how": "Tracking doit vérifier l'identité et les permissions du publisher.",
    "data": "Identifiant publisher, offre et campagne ; contrat à finaliser.",
    "why": "Respecter la séparation des responsabilités."
  },
  {
    "id": 25,
    "from": "catalog",
    "to": "postgres",
    "protocol": "SQL",
    "status": "Shadow",
    "how": "Catalog écrit ses offres, historiques et Outbox dans sa base isolée.",
    "data": "Transactions SQL.",
    "why": "Garantir l'intégrité des écritures."
  },
  {
    "id": 26,
    "from": "feed",
    "to": "postgres",
    "protocol": "SQL",
    "status": "Shadow",
    "how": "Feed conserve sources, jobs et état de traitement.",
    "data": "Transactions SQL.",
    "why": "Reprendre le traitement et tracer les imports."
  },
  {
    "id": 27,
    "from": "search",
    "to": "postgres",
    "protocol": "SQL",
    "status": "Service extrait",
    "how": "Search conserve projection et Inbox dans sa base dédiée.",
    "data": "Transactions SQL et contraintes uniques.",
    "why": "Déduplication et projection durable."
  },
  {
    "id": 28,
    "from": "revenue",
    "to": "postgres",
    "protocol": "SQL / ACID",
    "status": "Backend historique",
    "how": "Le ledger, événements et règlement sont persistés atomiquement.",
    "data": "Montants en centimes et versions d'agrégat.",
    "why": "Protéger les invariants financiers."
  },
  {
    "id": 29,
    "from": "search",
    "to": "redis",
    "protocol": "RESP / cache",
    "status": "Profil optionnel",
    "how": "Cache JWKS, cooldown, lease et circuit breaker ; fallback direct vers JWKS de confiance si Redis indisponible.",
    "data": "Clés publiques JWKS ; TTL 300 s. Pas de cache d'autorisation.",
    "why": "Réduire les lectures répétées sans rendre le cache autoritaire."
  },
  {
    "id": 30,
    "from": "search",
    "to": "observability",
    "protocol": "Métriques / OTLP",
    "status": "Profil optionnel",
    "how": "Instrumentation et collecte de signaux selon configuration.",
    "data": "Métriques et traces, sans secrets.",
    "why": "Diagnostiquer erreurs, latence et retard."
  },
  {
    "id": 31,
    "from": "feed",
    "to": "observability",
    "protocol": "Métriques / traces",
    "status": "Architecture cible",
    "how": "Instrumenter les traitements et corréler les jobs.",
    "data": "Identifiant de corrélation, métriques.",
    "why": "Observer les échecs et le débit."
  },
  {
    "id": 32,
    "from": "gateway",
    "to": "legacy",
    "protocol": "HTTP / REST",
    "status": "Historique",
    "how": "Le gateway conserve les routes publiques non extraites et les routes Search par défaut.",
    "data": "Requêtes HTTP autorisées.",
    "why": "Rollback explicite sans suppression de données."
  },
  {
    "id": 33,
    "from": "search",
    "to": "legacy",
    "protocol": "HTTP interne / autorisation",
    "status": "Implémenté",
    "how": "POST /internal/authorization/search vérifie clé API et tenant mapping ; secret dédié.",
    "data": "Identité et permission offers:read ; 401, 403 ou 503 selon échec.",
    "why": "Pas d'accès aux tables partenaires ni cache des décisions."
  },
  {
    "id": 34,
    "from": "catalog",
    "to": "legacy",
    "protocol": "HTTP interne / autorisation",
    "status": "Implémenté",
    "how": "POST /internal/authorization/catalog délègue le mapping marchand ; les droits JWT sont vérifiés localement.",
    "data": "catalog:read/write, feeds:read/write selon route ; clés API seulement pour lectures compatibles.",
    "why": "Préserver autorité tenant durant migration."
  },
  {
    "id": 35,
    "from": "feed-worker",
    "to": "keycloak",
    "protocol": "OAuth2 client credentials",
    "status": "Testé localement",
    "how": "Le client confidentiel affiliate-feed-service obtient un token court ; cache jusqu'à 15 s avant expiration, max 300 s.",
    "data": "scope catalog:import ; access token, aucun refresh token.",
    "why": "Identité machine dédiée et renouvellement contrôlé."
  },
  {
    "id": 36,
    "from": "feed-worker",
    "to": "catalog",
    "protocol": "REST / Bearer JWT",
    "status": "Shadow testé",
    "how": "CatalogClient envoie le lot au shadow-batch et vérifie que accepted + rejected correspond au nombre de lignes.",
    "data": "Idempotency-Key, JSON, JWT ; retry unique après 401.",
    "why": "Ne pas dupliquer les effets après perte de réponse."
  },
  {
    "id": 37,
    "from": "rabbitmq",
    "to": "feed-worker",
    "protocol": "AMQP / Messenger",
    "status": "Shadow testé",
    "how": "Le worker consomme la queue de validation avec retries exponentiels et failed transport.",
    "data": "UUID du job.",
    "why": "Job terminal = no-op ; distinguer erreur de données et panne technique."
  },
  {
    "id": 38,
    "from": "feed-worker",
    "to": "rustfs",
    "protocol": "API S3",
    "status": "Shadow testé",
    "how": "Relit le fichier original pour valider les lignes.",
    "data": "Bucket et clé objet.",
    "why": "Rejouer sans dépendre du disque du conteneur."
  },
  {
    "id": 39,
    "from": "rabbitmq",
    "to": "search-shadow",
    "protocol": "AMQP / shadow",
    "status": "Testé localement",
    "how": "catalog.shadow.search est liée uniquement à affiliate.catalog.shadow ; replay isolé.",
    "data": "OfferCreated/Updated synthétiques.",
    "why": "Éviter toute pollution de Search public."
  },
  {
    "id": 40,
    "from": "search-shadow",
    "to": "postgres",
    "protocol": "SQL",
    "status": "Testé localement",
    "how": "Projection dans affiliate_search_shadow ; Inbox, historique et pending index.",
    "data": "Transactions et versions.",
    "why": "Isolation de la base live."
  },
  {
    "id": 41,
    "from": "search-shadow",
    "to": "elastic",
    "protocol": "HTTP / index dédié",
    "status": "Testé localement",
    "how": "Synchronisation via alias affiliate-search-shadow-offers ; reprise du backlog après panne.",
    "data": "Documents synthétiques versionnés.",
    "why": "Isolation de l'index public."
  },
  {
    "id": 42,
    "from": "rabbitmq",
    "to": "search-worker",
    "protocol": "AMQP",
    "status": "Implémenté",
    "how": "Consommation par boucle CLI distincte.",
    "data": "Événements versionnés, ACK après commit.",
    "why": "Séparation du runtime HTTP."
  },
  {
    "id": 43,
    "from": "search-worker",
    "to": "elastic",
    "protocol": "HTTP / backlog",
    "status": "Implémenté",
    "how": "Commande app:search:elastic:sync synchronise les pending.",
    "data": "Document et version externe.",
    "why": "Reprise indépendante du broker."
  },
  {
    "id": 44,
    "from": "legacy",
    "to": "postgres",
    "protocol": "SQL / write fence",
    "status": "Testé localement",
    "how": "FOR SHARE sur la ligne de contrôle pour chaque transaction gardée ; passage paused attend les writers.",
    "data": "Mode legacy/paused et verrous SQL.",
    "why": "Prévenir les écritures concurrentes au moment de la migration."
  },
  {
    "id": 45,
    "from": "catalog",
    "to": "keycloak",
    "protocol": "JWT / JWKS",
    "status": "Implémenté",
    "how": "Vérification locale du token marchand ou machine avec clés publiques JWKS.",
    "data": "Signature, issuer, audience, expiration, scopes, rôle, subject.",
    "why": "Fail closed et séparation des droits."
  },
  {
    "id": 46,
    "from": "catalog",
    "to": "redis",
    "protocol": "RESP / JWKS",
    "status": "Implémenté",
    "how": "Cache de clés publiques pour validation locale.",
    "data": "TTL et verrou de refresh.",
    "why": "Limiter la charge Keycloak."
  },
  {
    "id": 47,
    "from": "feed-dispatcher",
    "to": "postgres",
    "protocol": "SQL / SKIP LOCKED",
    "status": "Implémenté",
    "how": "Réclame les jobs queued non dispatchés par lots.",
    "data": "UUID et état du job.",
    "why": "Éviter la concurrence entre dispatchers."
  },
  {
    "id": 48,
    "from": "feed-dispatcher",
    "to": "rabbitmq",
    "protocol": "AMQP / confirms",
    "status": "Implémenté",
    "how": "Publie le job puis marque dispatched_at ; boucle toutes les 5 secondes.",
    "data": "UUID du job.",
    "why": "La fenêtre crash peut produire un doublon, neutralisé par le handler."
  },
  {
    "id": 49,
    "from": "feed",
    "to": "legacy",
    "protocol": "HTTP interne / autorisation",
    "status": "Préparation ; gate fermée",
    "how": "Le backend historique valide JWT, marchand, scope et binding tenant pour les nouvelles API Feed.",
    "data": "Identité et permission feeds:read/write.",
    "why": "Éviter de faire confiance à un marchand fourni dans le corps."
  },
  {
    "id": 50,
    "from": "feed-worker",
    "to": "catalog",
    "protocol": "REST / OAuth2 production-batch",
    "status": "Préparation ; gate fermée",
    "how": "L'endpoint interne production-batch vérifie le client machine épinglé et utilise le marchand du job persisté. Les gates Feed et Catalog restent fermées.",
    "data": "JWT, tenant du job, lot normalisé et clé d'idempotence.",
    "why": "Préparer le flux réel sans transférer prématurément l'autorité."
  }
]
const evidence = [
  {
    "area": "Search",
    "node": "search",
    "title": "Isolation du service et projection",
    "mechanism": "Le kernel indépendant nécessitait DoctrineBundle ; la configuration Messenger Feed héritée a été retirée. Replay SQL corrigé avec heredoc littéral. Inbox, version supérieure et historique protègent contre doublons et désordre.",
    "result": "10 événements appliqués, 10 doublons ignorés ; comparaison et historique validés. Quatre routes gateway HTTP 200 avec marqueur Search.",
    "next": "Rollback navigateur et tests d'autorisation négatifs à compléter.",
    "source": "docs/microservices/migration-plan.md"
  },
  {
    "area": "Search",
    "node": "search",
    "title": "Indexation résistante aux pannes",
    "mechanism": "Backlog SQL transactionnel, external_gte et index/alias dédiés ; la projection ne dépend pas du succès immédiat d'Elasticsearch.",
    "result": "14 documents indexés et zéro pending sur Search ; panne ES shadow suivie d'une reprise documentée.",
    "next": "Rebuild manuel et HA non validée.",
    "source": "docs/microservices/search-elasticsearch.md"
  },
  {
    "area": "Search",
    "node": "search",
    "title": "Performance et exploitation",
    "mechanism": "RoadRunner : deux workers PHP, recyclage après 100 requêtes, kernel recréé par requête. Histogrammes HTTP, Grafana, k6 et HPA. Regex Traefik corrigée pour préserver l'ancre de fin.",
    "result": "Baseline locale P95 : legacy 95,41 ms ; Search SQL 228,32 ms ; avancé 248,16 ms ; gateway 1710 ms. 180 requêtes réussies.",
    "next": "Charge et concurrence différentes (gateway 1 VU, direct 2), faible échantillon ; pas de gain RoadRunner ni SLA démontré.",
    "source": "docs/microservices/search-benchmark.md"
  },
  {
    "area": "Catalog",
    "node": "catalog",
    "title": "Backfill et cohérence",
    "mechanism": "Snapshot repeatable-read, COPY temporaire, merge atomique ; conservation UUID, versions, timestamps et Outbox. Détection de conflits et exclusion du marchand réservé dans la parité.",
    "result": "Snapshot documenté : 13 marchands et 17 offres/historiques/Outbox ; contrôles de parité OK.",
    "next": "Pas de réplication continue ni synchronisation des suppressions.",
    "source": "docs/microservices/catalog-backfill.md"
  },
  {
    "area": "Feed / Catalog",
    "node": "feed",
    "title": "Import distribué et idempotence",
    "mechanism": "Job SQL durable, RustFS, SKIP LOCKED, confirms, verrou du job ; reçu atomique avec hash du corps. Un script de test a été corrigé pour mktemp compatible BusyBox.",
    "result": "Import 3/3 ; changement prix 49900 → 45900, version 1 → 2, deux snapshots, smoke test réussi.",
    "next": "Fault injection retries encore à réaliser.",
    "source": "docs/microservices/feed-catalog-update.md"
  },
  {
    "area": "Search Shadow",
    "node": "search-shadow",
    "title": "Replay isolé et désordre",
    "mechanism": "Base, queue et index dédiés ; replay décroissant en version, Inbox et règles monotones.",
    "result": "4 événements, 3 documents, prix 45900/version 2 ; replay 4 doublons, zéro nouvel index ; reprise après panne ES.",
    "next": "Pas de worker continu ni route publique.",
    "source": "docs/microservices/catalog-search-shadow.md"
  },
  {
    "area": "Sécurité",
    "node": "keycloak",
    "title": "OAuth2 machine et scopes marchand",
    "mechanism": "Client confidentiel dédié, subject épinglé, azp, rôle et scope. Token cache court et retry 401 ; mode oauth interdit fallback secret. Scopes catalogue et feeds séparés.",
    "result": "Mode oauth confirmé dans 3 conteneurs, import 3/3, secret refusé 401 ; 4 scopes provisionnés.",
    "next": "TLS, tests positifs marchand et négatifs rôle/scope à compléter.",
    "source": "docs/microservices/feed-oauth.md"
  },
  {
    "area": "Catalog",
    "node": "catalog",
    "title": "Préparation du transfert de propriété",
    "mechanism": "Fence historique transactionnel FOR SHARE ; API d'import réelle tenant-scoped avec contrôle paused/active, verrou marchand et reçu composite tenant/job.",
    "result": "Pause historique bloque CLI, reprise legacy et parité OK. Nouvelle API implémentée mais désactivée.",
    "next": "Pas de cutover réel ; test actif en base jetable, routing, réconciliation finale et relay live nécessaires.",
    "source": "docs/microservices/catalog-production-import.md"
  },
  {
    "area": "Redis",
    "node": "redis",
    "title": "Résilience JWKS",
    "mechanism": "TTL, cooldown, lease, circuit breaker et fallback direct réduisent refresh storms ; fail closed pour clé inconnue.",
    "result": "Mécanisme documenté ; pas de preuve de tous les tests de panne dans les documents examinés.",
    "next": "Tester panne Redis/JWKS et révocation d'urgence.",
    "source": "docs/jwks-resilience.md"
  },
  {
    "area": "CI/CD",
    "node": "delivery",
    "title": "Qualité et portabilité",
    "mechanism": "Correction Composer metadata, attente readiness Nuxt malgré resets, tests PHPUnit/PHPStan/fixer, OpenAPI Search, manifests HPA.",
    "result": "Dry-run Kubernetes de quatre ressources validé ; métriques HTTP et Grafana confirmés localement.",
    "next": "Exécution CI finale, cluster réel, OTLP de bout en bout à confirmer.",
    "source": "docs/microservices/search-operations.md"
  },
  {
    "area": "Feed / Catalog",
    "node": "feed-dispatcher",
    "title": "Préparation du flux marchand réel",
    "mechanism": "Endpoints Feed tenant-scoped et dispatcher optionnel toutes les cinq secondes ; production-batch interne avec identité OAuth machine. Double gate Feed/Catalog fermée.",
    "result": "Phase 3.8.5 implémentée ; phase 3.8.4 : migration 004, routes, tests négatifs et parité validés localement.",
    "next": "Tester le chemin actif sur bases jetables, migrer les jobs en attente, réconcilier puis définir le rollback. Aucune activation réelle.",
    "source": "docs/microservices/production-feed-routing.md"
  }
]

type Term = { term: string; version: string; definition: string; source: string }
const glossary: Term[] = [
  {
    "term": "PHP",
    "version": "8.4 (image et contrainte ^8.4)",
    "definition": "Langage serveur utilisé pour les API et les workers Symfony.",
    "source": "Dockerfile, composer.json"
  },
  {
    "term": "Symfony",
    "version": "7.4.*",
    "definition": "Framework PHP qui structure les contrôleurs, services, commandes et dépendances.",
    "source": "composer.json et services/*/composer.json"
  },
  {
    "term": "Symfony Console",
    "version": "7.4.*",
    "definition": "Composant qui exécute les commandes CLI de migration, dispatch et traitement.",
    "source": "composer.json"
  },
  {
    "term": "Symfony Messenger",
    "version": "7.4.*",
    "definition": "Bus de messages Symfony et transport asynchrone utilisé pour Feed.",
    "source": "services/feed-import-service/composer.json"
  },
  {
    "term": "Doctrine DBAL",
    "version": "^4.3",
    "definition": "Couche d'accès SQL avec transactions et requêtes paramétrées, sans imposer un ORM.",
    "source": "services/*/composer.json"
  },
  {
    "term": "DoctrineBundle",
    "version": "^2.18",
    "definition": "Intègre Doctrine à la configuration et au conteneur de Symfony.",
    "source": "services/*/composer.json"
  },
  {
    "term": "Nuxt",
    "version": "^4.0.0",
    "definition": "Framework Vue avec rendu serveur et routes serveur pour le BFF.",
    "source": "frontend/package.json"
  },
  {
    "term": "Vue",
    "version": "^3.5.0",
    "definition": "Framework réactif de composants d'interface.",
    "source": "frontend/package.json"
  },
  {
    "term": "Vuetify",
    "version": "^3.8.0",
    "definition": "Bibliothèque de composants Vue, utilisée aussi pour les modals et le thème.",
    "source": "frontend/package.json"
  },
  {
    "term": "Traefik",
    "version": "v3.3",
    "definition": "Reverse proxy et gateway qui dirige les requêtes vers les backends configurés.",
    "source": "compose.yaml"
  },
  {
    "term": "Keycloak",
    "version": "26.3.5",
    "definition": "Serveur d'identité qui émet les jetons et gère les clients, rôles et scopes.",
    "source": "compose.yaml"
  },
  {
    "term": "PostgreSQL",
    "version": "16-alpine",
    "definition": "Base relationnelle transactionnelle utilisée pour données, projections et ledger.",
    "source": "compose.yaml"
  },
  {
    "term": "RabbitMQ",
    "version": "4-alpine",
    "definition": "Broker AMQP qui distribue les messages via exchanges et queues.",
    "source": "compose.yaml"
  },
  {
    "term": "Redis",
    "version": "7-alpine",
    "definition": "Stockage clé-valeur en mémoire utilisé notamment pour le cache JWKS.",
    "source": "compose.yaml"
  },
  {
    "term": "RustFS",
    "version": "1.0.0-beta.9 (image par défaut)",
    "definition": "Stockage d'objets compatible S3 pour conserver les fichiers indépendamment des conteneurs.",
    "source": "compose.yaml"
  },
  {
    "term": "Flysystem",
    "version": "^3.0 (adaptateur AWS S3 v3)",
    "definition": "Abstraction PHP de stockage de fichiers, permettant de changer de backend compatible.",
    "source": "services/feed-import-service/composer.json"
  },
  {
    "term": "Elasticsearch",
    "version": "8.17.5",
    "definition": "Moteur de recherche et indexation de documents avec filtres, facettes et recherche floue.",
    "source": "compose.yaml"
  },
  {
    "term": "ClickHouse",
    "version": "25.8 (image par défaut)",
    "definition": "Base analytique colonnaire pour agrégations sur de gros volumes.",
    "source": "compose.yaml"
  },
  {
    "term": "Mercure",
    "version": "v0.18 (image par défaut)",
    "definition": "Hub de notifications serveur-vers-client basé sur SSE.",
    "source": "compose.yaml"
  },
  {
    "term": "Temporal",
    "version": "1.4.1 (image CLI/dev par défaut) ; SDK Go v1.33.0",
    "definition": "Moteur d'orchestration durable qui conserve l'état et relance les activités.",
    "source": "compose.yaml, workflow-worker/go.mod"
  },
  {
    "term": "Go",
    "version": "1.23.0 (directive go.mod)",
    "definition": "Langage compilé utilisé pour le worker Temporal.",
    "source": "workflow-worker/go.mod"
  },
  {
    "term": "RoadRunner",
    "version": "2025.1.5",
    "definition": "Serveur applicatif maintenant des processus PHP persistants ; ici le kernel est recréé par requête.",
    "source": "services/search-service/Dockerfile"
  },
  {
    "term": "Prometheus",
    "version": "v3.1.0",
    "definition": "Collecteur et base de métriques temporelles.",
    "source": "compose.yaml"
  },
  {
    "term": "Grafana",
    "version": "11.5.2",
    "definition": "Interface de visualisation des métriques et autres signaux.",
    "source": "compose.yaml"
  },
  {
    "term": "Loki",
    "version": "3.4.2",
    "definition": "Système de centralisation et recherche de logs.",
    "source": "compose.yaml"
  },
  {
    "term": "Tempo",
    "version": "2.7.2",
    "definition": "Backend de stockage des traces distribuées.",
    "source": "compose.yaml"
  },
  {
    "term": "OpenTelemetry",
    "version": "Collector contrib 0.120.0",
    "definition": "Standard d'instrumentation et transport de métriques, logs et traces.",
    "source": "compose.yaml"
  },
  {
    "term": "Composer",
    "version": "2 (image)",
    "definition": "Gestionnaire de dépendances PHP et autoload.",
    "source": "Dockerfile"
  },
  {
    "term": "PHPUnit",
    "version": "^12.0",
    "definition": "Framework de tests PHP.",
    "source": "services/search-service/composer.json"
  },
  {
    "term": "PHPStan",
    "version": "^2.1",
    "definition": "Analyse statique PHP sans exécuter le programme.",
    "source": "services/search-service/composer.json"
  },
  {
    "term": "PHP CS Fixer",
    "version": "^3.90",
    "definition": "Vérifie et corrige les conventions de style PHP.",
    "source": "services/search-service/composer.json"
  },
  {
    "term": "Swagger",
    "version": "UI v5.18.2",
    "definition": "Interface interactive pour consulter un contrat OpenAPI.",
    "source": "compose.microservices.yaml"
  },
  {
    "term": "k6",
    "version": "0.57.0 (benchmark documenté)",
    "definition": "Outil de tests de charge qui mesure latence, débit et erreurs.",
    "source": "docs/microservices/search-benchmark.md"
  },
  {
    "term": "Kubernetes",
    "version": "Version du cluster non vérifiée",
    "definition": "Orchestrateur de conteneurs avec déploiements, services et autoscaling.",
    "source": "infra/k8s/search.yaml"
  },
  {
    "term": "GitHub Actions",
    "version": "Pas de version globale",
    "definition": "Service de CI/CD exécutant les workflows de qualité et de build.",
    "source": ".github/workflows/"
  },
  {
    "term": "BFF",
    "version": "Concept architectural",
    "definition": "Backend for Frontend : serveur adapté aux besoins du client, qui relaie les appels et gère la session.",
    "source": "frontend/server/"
  },
  {
    "term": "Strangler Fig",
    "version": "Design pattern",
    "definition": "Extraction progressive d'un système historique par routage contrôlé et transfert de propriété.",
    "source": "docs/microservices/migration-plan.md"
  },
  {
    "term": "CQRS",
    "version": "Design pattern",
    "definition": "Séparation des commandes d'écriture et des modèles de lecture ; n'impose pas Event Sourcing.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "Event Sourcing",
    "version": "Design pattern",
    "definition": "Stockage d'événements métier comme historique faisant autorité pour reconstruire un agrégat.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "Transactional Outbox",
    "version": "Design pattern",
    "definition": "Persister l'événement dans la même transaction que les données métier, puis le publier séparément.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "Transactional Inbox",
    "version": "Design pattern",
    "definition": "Enregistrer l'identifiant consommé dans la transaction de projection pour neutraliser les doublons.",
    "source": "docs/microservices/search-live.md"
  },
  {
    "term": "Outbox",
    "version": "Design pattern",
    "definition": "Table durable des événements à publier après commit.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "Inbox",
    "version": "Design pattern",
    "definition": "Registre d'identifiants d'événements déjà consommés.",
    "source": "docs/microservices/search-live.md"
  },
  {
    "term": "Idempotency-Key",
    "version": "Contrat HTTP du projet",
    "definition": "Identifiant stable de requête ; un retry identique retourne le reçu existant sans dupliquer les effets.",
    "source": "docs/microservices/catalog-production-import.md"
  },
  {
    "term": "SHA-256",
    "version": "Standard cryptographique",
    "definition": "Fonction de hachage qui permet ici de comparer le corps exact d'une requête ; ce n'est pas un chiffrement.",
    "source": "docs/microservices/catalog-production-import.md"
  },
  {
    "term": "SKIP LOCKED",
    "version": "Fonction SQL PostgreSQL 16",
    "definition": "Ignore les lignes verrouillées par un autre dispatcher pour répartir les jobs concurrents.",
    "source": "docs/microservices/feed-messenger.md"
  },
  {
    "term": "FOR SHARE",
    "version": "Fonction SQL PostgreSQL 16",
    "definition": "Verrou partagé qui empêche la modification du contrôle de propriété avant la fin des transactions gardées.",
    "source": "docs/microservices/catalog-write-fence.md"
  },
  {
    "term": "Write Fence",
    "version": "Mécanisme applicatif",
    "definition": "Barrière transactionnelle qui bloque les écritures lors du transfert d'autorité ; ici pas une révocation SQL globale.",
    "source": "docs/microservices/catalog-write-fence.md"
  },
  {
    "term": "repeatable-read",
    "version": "Niveau d'isolation PostgreSQL",
    "definition": "Lecture d'un snapshot transactionnel cohérent malgré des modifications concurrentes.",
    "source": "docs/microservices/catalog-backfill.md"
  },
  {
    "term": "COPY",
    "version": "Commande PostgreSQL",
    "definition": "Transfert efficace de lignes vers ou depuis PostgreSQL.",
    "source": "docs/microservices/catalog-backfill.md"
  },
  {
    "term": "parity checks",
    "version": "Mécanisme de validation",
    "definition": "Comparaison des données anciennes et nouvelles pour détecter les écarts avant une bascule.",
    "source": "docs/microservices/migration-plan.md"
  },
  {
    "term": "OAuth2 Client Credentials",
    "version": "OAuth 2.0",
    "definition": "Flux de machine à machine dans lequel un client confidentiel obtient un access token sans utilisateur.",
    "source": "docs/microservices/feed-oauth.md"
  },
  {
    "term": "OAuth2",
    "version": "OAuth 2.0",
    "definition": "Cadre de délégation d'accès par jetons et scopes.",
    "source": "docs/microservices/feed-oauth.md"
  },
  {
    "term": "OIDC",
    "version": "OpenID Connect 1.0",
    "definition": "Couche d'identité sur OAuth 2.0, utilisée pour connecter les utilisateurs.",
    "source": "docs/frontend-oidc.md"
  },
  {
    "term": "JWT",
    "version": "RFC 7519 ; firebase/php-jwt ^7.2.2",
    "definition": "Jeton contenant des claims ; la signature, les dates, issuer et audience doivent être vérifiés.",
    "source": "services/catalog-service/composer.json"
  },
  {
    "term": "JWKS",
    "version": "RFC 7517",
    "definition": "Ensemble de clés publiques pour vérifier les signatures des JWT.",
    "source": "docs/jwks-resilience.md"
  },
  {
    "term": "scope",
    "version": "Concept OAuth2",
    "definition": "Permission demandée et vérifiée pour limiter les opérations autorisées.",
    "source": "docs/microservices/catalog-write-security.md"
  },
  {
    "term": "subject",
    "version": "Claim JWT sub",
    "definition": "Identifiant du sujet authentifié, épinglé pour le client machine Feed.",
    "source": "docs/microservices/feed-oauth.md"
  },
  {
    "term": "azp",
    "version": "Claim de partie autorisée",
    "definition": "Identifie le client autorisé ; vérifié ici avec le subject, rôle et scope.",
    "source": "docs/microservices/feed-oauth.md"
  },
  {
    "term": "tenant",
    "version": "Concept multi-tenant",
    "definition": "Périmètre de données d'un marchand ou publisher ; l'identité ne doit pas être prise dans un corps non fiable.",
    "source": "docs/microservices/catalog-write-security.md"
  },
  {
    "term": "Circuit Breaker",
    "version": "Design pattern",
    "definition": "Interrompt temporairement les appels à une dépendance défaillante puis autorise une tentative de reprise.",
    "source": "docs/jwks-resilience.md"
  },
  {
    "term": "TTL",
    "version": "Time To Live",
    "definition": "Durée de validité d'une donnée ou d'un cache ; JWKS 300 secondes dans le projet.",
    "source": "docs/jwks-resilience.md"
  },
  {
    "term": "cooldown",
    "version": "Mécanisme de limitation",
    "definition": "Délai minimal entre tentatives de refresh JWKS, ici cinq secondes.",
    "source": "docs/jwks-resilience.md"
  },
  {
    "term": "Publisher Confirms",
    "version": "Mécanisme RabbitMQ",
    "definition": "Confirmation du broker après publication ; ne garantit pas le traitement par un consommateur.",
    "source": "docs/microservices/feed-messenger.md"
  },
  {
    "term": "ACK",
    "version": "Acquittement AMQP",
    "definition": "Confirme au broker le traitement ; envoyé après commit pour éviter de perdre une mise à jour.",
    "source": "docs/microservices/search-live.md"
  },
  {
    "term": "AMQP",
    "version": "Protocole de messagerie",
    "definition": "Protocole utilisé par RabbitMQ pour publier et consommer des messages.",
    "source": "docs/microservices/search-live.md"
  },
  {
    "term": "DLQ",
    "version": "Dead Letter Queue",
    "definition": "File isolant les messages rejetés ou ayant épuisé leurs tentatives.",
    "source": "docs/microservices/search-live.md"
  },
  {
    "term": "dead queue",
    "version": "Dead Letter Queue",
    "definition": "File d'échec pour investigation et éventuelle reprise.",
    "source": "docs/microservices/search-live.md"
  },
  {
    "term": "failed transport",
    "version": "Mécanisme Symfony Messenger 7.4",
    "definition": "Transport qui conserve les messages ayant épuisé leurs retries.",
    "source": "docs/microservices/feed-messenger.md"
  },
  {
    "term": "backoff",
    "version": "Mécanisme de retry",
    "definition": "Délai croissant entre tentatives afin de ne pas saturer une dépendance en panne.",
    "source": "docs/microservices/feed-messenger.md"
  },
  {
    "term": "retry",
    "version": "Mécanisme de reprise",
    "definition": "Nouvelle tentative après un échec temporaire, avec limites et idempotence.",
    "source": "docs/microservices/feed-messenger.md"
  },
  {
    "term": "retries",
    "version": "Mécanisme de reprise",
    "definition": "Tentatives répétées et bornées après une erreur temporaire.",
    "source": "docs/microservices/feed-messenger.md"
  },
  {
    "term": "at-least-once",
    "version": "Garantie de livraison",
    "definition": "Un message peut être livré plusieurs fois ; le consommateur doit être idempotent.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "exactly-once",
    "version": "Garantie de livraison",
    "definition": "Traitement unique de bout en bout ; non revendiqué par ce projet.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "idempotence",
    "version": "Propriété applicative",
    "definition": "Répéter la même opération ne produit pas de nouvel effet métier.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "idempotent",
    "version": "Propriété applicative",
    "definition": "Une opération répétée conserve le même effet métier.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "ACID",
    "version": "Propriétés transactionnelles",
    "definition": "Atomicité, cohérence, isolation et durabilité des transactions.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "JSONB",
    "version": "Type PostgreSQL",
    "definition": "Stockage de documents JSON sous une forme binaire interrogeable.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "SQL",
    "version": "Langage de requête",
    "definition": "Langage de consultation et modification des bases relationnelles.",
    "source": "composer.json"
  },
  {
    "term": "S3",
    "version": "API de stockage d'objets",
    "definition": "Interface pour accéder aux objets par bucket et clé.",
    "source": "compose.yaml"
  },
  {
    "term": "SSE",
    "version": "Server-Sent Events",
    "definition": "Flux HTTP unidirectionnel du serveur vers le navigateur.",
    "source": "docs/realtime-warehouse.md"
  },
  {
    "term": "HTTP",
    "version": "Protocole web",
    "definition": "Transport de requêtes et réponses pour les API et intégrations.",
    "source": "docs/api.md"
  },
  {
    "term": "REST",
    "version": "Style architectural",
    "definition": "Interfaces orientées ressources utilisant les méthodes HTTP et leurs statuts.",
    "source": "docs/api.md"
  },
  {
    "term": "OpenAPI",
    "version": "Version exacte du document non vérifiée",
    "definition": "Contrat lisible par machine décrivant endpoints, paramètres, réponses et sécurité.",
    "source": "services/search-service/docs/openapi.yaml"
  },
  {
    "term": "external_gte",
    "version": "Versioning Elasticsearch 8.17.5",
    "definition": "Accepte une version externe supérieure ou égale à la version indexée, utile pour retry.",
    "source": "docs/microservices/search-elasticsearch.md"
  },
  {
    "term": "backlog",
    "version": "Mécanisme de persistance",
    "definition": "Liste durable des documents restant à indexer, indépendante de la réussite immédiate d'Elasticsearch.",
    "source": "docs/microservices/search-elasticsearch.md"
  },
  {
    "term": "projection",
    "version": "Concept CQRS",
    "definition": "Modèle de lecture dérivé des événements et pouvant être reconstruit.",
    "source": "docs/event-sourcing.md"
  },
  {
    "term": "replay",
    "version": "Mécanisme événementiel",
    "definition": "Rejouer les événements retenus pour reconstruire ou vérifier une projection.",
    "source": "docs/microservices/search-live.md"
  },
  {
    "term": "shadow",
    "version": "Stratégie de migration",
    "definition": "Déploiement isolé servant à tester sans transférer l'autorité de production.",
    "source": "docs/microservices/migration-plan.md"
  },
  {
    "term": "rollback",
    "version": "Stratégie de migration",
    "definition": "Retour contrôlé à l'ancien chemin ; après transfert d'écritures, une réconciliation peut être nécessaire.",
    "source": "docs/microservices/migration-plan.md"
  },
  {
    "term": "HPA",
    "version": "Kubernetes Horizontal Pod Autoscaler",
    "definition": "Ajuste les réplicas selon des métriques ; le manifeste Search prévoit 1 à 3.",
    "source": "infra/k8s/search.yaml"
  },
  {
    "term": "Deployment",
    "version": "Objet Kubernetes",
    "definition": "Déclare un ensemble de pods et leur stratégie de mise à jour.",
    "source": "infra/k8s/search.yaml"
  },
  {
    "term": "ClusterIP",
    "version": "Type de Service Kubernetes",
    "definition": "Adresse stable interne permettant d'atteindre les pods.",
    "source": "infra/k8s/search.yaml"
  },
  {
    "term": "CI/CD",
    "version": "Pratique d'ingénierie",
    "definition": "Automatisation de l'intégration, des contrôles et de la livraison.",
    "source": ".github/workflows/"
  },
  {
    "term": "HMAC-SHA256",
    "version": "Standard cryptographique",
    "definition": "Signature symétrique d'un message avec un secret, utilisée pour les webhooks.",
    "source": "docs/webhooks.md"
  },
  {
    "term": "ReplacingMergeTree",
    "version": "Moteur ClickHouse 25.8",
    "definition": "Moteur colonnaire permettant la consolidation de lignes portant une même clé.",
    "source": "docs/realtime-warehouse.md"
  },
  {
    "term": "FINAL",
    "version": "Clause ClickHouse",
    "definition": "Applique la consolidation logique à la lecture pour dédupliquer les résultats.",
    "source": "docs/realtime-warehouse.md"
  },
  {
    "term": "OLAP",
    "version": "Online Analytical Processing",
    "definition": "Analyses et agrégations sur des volumes importants, distinctes des transactions.",
    "source": "docs/realtime-warehouse.md"
  },
  {
    "term": "CPC",
    "version": "Cost per Click",
    "definition": "Modèle de rémunération au clic valide.",
    "source": "docs/business-domain.md"
  },
  {
    "term": "CPA",
    "version": "Cost per Action",
    "definition": "Rémunération liée à une action définie ; cible dans ce projet.",
    "source": "docs/microservices/architecture.md"
  },
  {
    "term": "CPS",
    "version": "Cost per Sale",
    "definition": "Rémunération liée à une vente ; cible dans ce projet.",
    "source": "docs/microservices/architecture.md"
  },
  {
    "term": "CPL",
    "version": "Cost per Lead",
    "definition": "Rémunération liée à un contact qualifié ; cible dans ce projet.",
    "source": "docs/microservices/architecture.md"
  },
  {
    "term": "polling",
    "version": "Technique d'intégration",
    "definition": "Interroger périodiquement une API pour obtenir les changements.",
    "source": "docs/realtime-warehouse.md"
  },
  {
    "term": "HA",
    "version": "High Availability",
    "definition": "Capacité à maintenir le service malgré certaines pannes ; non démontrée par les conteneurs locaux.",
    "source": "docs/architecture.md"
  },
  {
    "term": "OTLP",
    "version": "OpenTelemetry Protocol",
    "definition": "Protocole d'export des signaux de télémétrie.",
    "source": "docs/microservices/search-operations.md"
  },
  {
    "term": "P95",
    "version": "Statistique de latence",
    "definition": "95 % des observations sont inférieures ou égales à cette valeur.",
    "source": "docs/microservices/search-benchmark.md"
  },
  {
    "term": "XLSX",
    "version": "phpoffice/phpspreadsheet ^5.0",
    "definition": "Format de classeur utilisé pour les exports.",
    "source": "composer.json"
  },
  {
    "term": "PDF",
    "version": "dompdf/dompdf ^3.1",
    "definition": "Format de document utilisé pour les exports.",
    "source": "composer.json"
  },
  {
    "term": "EventIdentifier",
    "version": "Package affiliate-flow/core @dev",
    "definition": "Utilitaire partagé de validation des identifiants d'événements.",
    "source": "packages/affiliate-core-bundle/src/EventIdentifier.php"
  },
  {
    "term": "OAuth",
    "version": "OAuth 2.0",
    "definition": "Mode d'authentification machine avec jeton dans le projet.",
    "source": "docs/microservices/feed-oauth.md"
  },
  {
    "term": "UUID",
    "version": "Identifiant universel",
    "definition": "Identifiant utilisé pour les jobs et événements et leur déduplication.",
    "source": "docs/microservices/catalog-production-import.md"
  },
  {
    "term": "HTTP 401",
    "version": "Statut HTTP",
    "definition": "Authentification absente ou invalide ; le client Feed OAuth renouvelle une fois le token.",
    "source": "docs/microservices/feed-oauth.md"
  },
  {
    "term": "HTTP 409",
    "version": "Statut HTTP",
    "definition": "Conflit, par exemple même clé d'idempotence avec un contenu différent.",
    "source": "docs/microservices/catalog-production-import.md"
  },
  {
    "term": "HTTP 503",
    "version": "Statut HTTP",
    "definition": "Service indisponible ; utilisé notamment lorsque la propriété des écritures est inactive.",
    "source": "docs/microservices/catalog-production-import.md"
  }
]
const termOpen = ref(false)
const selectedTerm = ref<Term | null>(null)
function inspectTerm(term: Term) { selectedTerm.value = term; termOpen.value = true }
const termPattern = new RegExp('(^|[^\\p{L}\\p{N}_])(' + glossary.map(t=>t.term).sort((a,b)=>b.length-a.length).map(s=>s.replace(/[.*+?^${}()|[\]\\]/g, m=>'\\'+m)).join('|') + ')(?=$|[^\\p{L}\\p{N}_])','giu')
function richText(value: string) {
  const result: { text: string; term?: Term }[] = []
  let offset = 0
  for (const match of value.matchAll(termPattern)) {
    const start = (match.index ?? 0) + (match[1]?.length ?? 0)
    const word = match[2] ?? ''
    if (start > offset) result.push({text:value.slice(offset,start)})
    const term = glossary.find(t=>t.term.toLowerCase()===word.toLowerCase())
    result.push(term ? {text:word,term} : {text:word})
    offset = start + word.length
  }
  if(offset<value.length)result.push({text:value.slice(offset)})
  return result
}
function termsFor(node: Node) { return [...new Set(richText(node.story+' '+node.stack+' '+node.flow).flatMap(p=>p.term?[p.term]:[]))] }
const graphW = 1640
const nodeW = 222
const nodeH = 88
const layoutRows = [
 { title:'Accès et identité', ids:['frontend','gateway','keycloak'] },
 { title:'Domaines métier · autorité historique et extraction', ids:['legacy','merchant','publisher','catalog','feed','search'] },
 { title:'Domaines métier · traitement et revenus', ids:['tracking','fraud','revenue','reporting','webhook','conversion'] },
 { title:'Intégration asynchrone et workers', ids:['notification','feed-dispatcher','feed-worker','rabbitmq','search-worker','search-shadow'] },
 { title:'Données et infrastructure', ids:['rustfs','postgres','redis','elastic','clickhouse','temporal'] },
 { title:'Temps réel, bibliothèque et exploitation', ids:['mercure','core','delivery','observability'] }
]
const graphH = layoutRows.length*188+35
const positions = layoutRows.flatMap((row,ri)=>row.ids.map((id,i)=>({id,x:(graphW-row.ids.length*nodeW-(row.ids.length-1)*38)/2+i*(nodeW+38),y:ri*188+52,row:ri})))
const graphNodes = positions.flatMap(p=>{const node=nodes.find(n=>n.id===p.id);return node?[{...p,node}]:[]})
const graphEdges = computed(()=>shownEdges.value.flatMap(edge=>{
  const a=positions.find(p=>p.id===edge.from),b=positions.find(p=>p.id===edge.to)
  if(!a||!b)return []
  const same=a.row===b.row
  const down=b.y>a.y
  const ax=same?a.x+(b.x>a.x?nodeW:0):a.x+nodeW/2
  const ay=same?a.y+nodeH/2:a.y+(down?nodeH:0)
  const bx=same?b.x+(b.x>a.x?0:nodeW):b.x+nodeW/2
  const by=same?b.y+nodeH/2:b.y+(down?0:nodeH)
  const lane=(edge.id%7-3)*6
  const mid=(ay+by)/2+lane
  const path=same
    ? 'M '+ax+' '+ay+' C '+ax+' '+(ay-58-lane)+' '+bx+' '+(by-58-lane)+' '+bx+' '+by
    : 'M '+ax+' '+ay+' C '+ax+' '+mid+' '+bx+' '+mid+' '+bx+' '+by
  return [{edge,path,x:(ax+bx)/2,y:same?ay-44-lane*.75:mid}]
}))
const highlight = ref('')
function graphNodeActive(id:string){return !focus.value&&!query.value||shownEdges.value.some(e=>e.from===id||e.to===id)||visible.value.some(n=>n.id===id)&&!!query.value||focus.value===id}

const selectedEdge = ref<Edge | null>(null)
const edgeOpen = ref(false)
const focus = ref('')
function name(id: string) { return nodes.find(n => n.id === id)?.name ?? id }
function inspectEdge(edge: Edge) { open.value = false; selectedEdge.value = edge; edgeOpen.value = true }
function nodeEdges(id: string) { return edges.filter(e => e.from === id || e.to === id) }
const shownEdges = computed(() => edges.filter(e => (!focus.value || e.from === focus.value || e.to === focus.value) && (!query.value || visible.value.some(n => n.id === e.from || n.id === e.to))))
const selected = ref<Node | null>(null)
const open = ref(false)
const query = ref('')
const visible = computed(() => nodes.filter(n => [n.name,n.role,n.stack,n.status,n.story].join(' ').toLowerCase().includes(query.value.trim().toLowerCase())))
function inspect(node: Node) { edgeOpen.value = false; selected.value = node; open.value = true }
function related(node: Node) { const ids = new Set([...node.links,...nodeEdges(node.id).map(e=>e.from===node.id?e.to:e.from)]); return nodes.filter(n => ids.has(n.id)) }
const scenarios = [
 { title: 'Import shadow : dispatch et traitement', steps: ['feed','rabbitmq','feed-worker','catalog','rabbitmq','search-shadow','elastic'] },
 { title: 'Clic et règlement financier', steps: ['tracking','temporal','fraud','revenue','rabbitmq','reporting'] },
 { title: 'Reporting en temps réel', steps: ['revenue','rabbitmq','reporting','mercure','frontend'] }
]
function scenarioNodes(ids: string[]) { return ids.map(id => nodes.find(n => n.id === id)).filter((n): n is Node => !!n) }
</script>
<template>
  <section class="architecture">
    <section class="panel arch-intro">
      <div class="eyebrow">CONCEPTION DU SYSTÈME / STRANGLER FIG</div>
      <h2>Explorer l’architecture d’AffiliateFlow</h2>
      <p>Les marchands publient leurs offres et financent des campagnes CPC. Les publishers découvrent les offres et génèrent des liens d’affiliation. Les clics sont évalués, les clics valides sont réglés financièrement et les résultats sont intégrés aux rapports.</p>
      <p>Clique sur un composant pour découvrir son rôle, son fonctionnement, ses dépendances et son état de migration. Cette page présente l’architecture cible, et non l’état de santé en temps réel. Le backend historique reste la source de vérité tant que les conditions de bascule ne sont pas validées.</p>
      <v-text-field v-model="query" label="Rechercher un composant ou une technologie" clearable hide-details class="mt-4" @click:clear="query = ''"/>
      <div class="arch-legend"><v-chip size="small" color="success">Service extrait / activation optionnelle</v-chip><v-chip size="small" color="warning">Service parallèle (shadow)</v-chip><v-chip size="small">Domaine du backend historique</v-chip><v-chip size="small" color="info">Architecture cible</v-chip></div>
    </section>
    <section class="panel arch-map" aria-label="Architecture interactive du système">
      <h2>Architecture et communications</h2>
      <p class="muted">Clique sur un composant pour ouvrir sa présentation ou sur une flèche pour découvrir son protocole. Sélectionne un composant pour isoler ses liaisons. Les flèches en pointillés représentent des relations cibles ou préparées.</p>
      <v-select v-model="focus" :items="[{title:'Toutes les liaisons',value:''},...nodes.map(n=>({title:n.name,value:n.id}))]" label="Isoler les communications d’un composant" hide-details class="mt-4 mb-4"/>
      <div class="arch-canvas" tabindex="0" aria-label="Graphe défilable horizontalement">
        <svg :viewBox="'0 0 '+graphW+' '+graphH" :width="graphW" :height="graphH" class="arch-graph" xmlns="http://www.w3.org/2000/svg">
          <defs><marker id="arch-arrowhead" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 0L10 5L0 10Z" fill="context-stroke"/></marker></defs>
          <g v-for="(row,i) in layoutRows" :key="row.title"><rect x="12" :y="i*188+10" :width="graphW-24" height="152" rx="14" class="graph-lane"/><text x="32" :y="i*188+35" class="graph-lane-label">{{ row.title }}</text></g>
          <g v-for="item in graphEdges" :key="item.edge.id" :class="['graph-edge',{'graph-edge-hot':highlight===String(item.edge.id)}]" role="button" tabindex="0" :aria-label="name(item.edge.from)+' vers '+name(item.edge.to)+' : '+item.edge.protocol" @click="inspectEdge(item.edge)" @keydown.enter.prevent="inspectEdge(item.edge)" @keydown.space.prevent="inspectEdge(item.edge)" @mouseenter="highlight=String(item.edge.id)" @mouseleave="highlight=''" @focus="highlight=String(item.edge.id)" @blur="highlight=''">
            <title>{{ name(item.edge.from) }} → {{ name(item.edge.to) }} · {{ item.edge.protocol }}</title>
            <path :d="item.path" class="graph-edge-hit"/>
            <path :d="item.path" class="graph-edge-line" :stroke-dasharray="/cible|préparation/i.test(item.edge.status)?'6 5':undefined" marker-end="url(#arch-arrowhead)"/>
          </g>
          <g v-for="p in graphNodes" :key="p.id" :class="['graph-node',{'graph-muted':!graphNodeActive(p.id)}]" role="button" tabindex="0" :aria-label="'Ouvrir '+p.node.name" @click="inspect(p.node)" @keydown.enter.prevent="inspect(p.node)" @keydown.space.prevent="inspect(p.node)">
            <foreignObject :x="p.x" :y="p.y" :width="nodeW" :height="nodeH"><div xmlns="http://www.w3.org/1999/xhtml" class="graph-node-card"><strong>{{ p.node.name }}</strong><small>{{ p.node.status }}</small></div></foreignObject>
          </g>
          <g v-for="item in graphEdges" :key="'label-'+item.edge.id" v-show="!!focus || highlight===String(item.edge.id)" class="graph-edge-label" role="button" tabindex="0" :aria-label="name(item.edge.from)+' vers '+name(item.edge.to)" @click="inspectEdge(item.edge)" @keydown.enter.prevent="inspectEdge(item.edge)" @keydown.space.prevent="inspectEdge(item.edge)">
            <rect :x="item.x-89" :y="item.y-12" width="178" height="24" rx="7"/><text :x="item.x" :y="item.y+4" text-anchor="middle">{{ item.edge.protocol.length>28?item.edge.protocol.slice(0,27)+'…':item.edge.protocol }}</text>
          </g>
        </svg>
      </div>
      <div class="arch-steps mt-3" v-if="focus">
        <v-btn v-for="edge in shownEdges" :key="edge.id" size="small" variant="outlined" @click="inspectEdge(edge)">{{ name(edge.from) }} → {{ name(edge.to) }} · {{ edge.protocol }}</v-btn>
      </div>
      <p v-if="!shownEdges.length" class="muted">Aucune liaison correspondante.</p>
      <p class="muted small mt-3">Le schéma représente les relations documentées, pas des sondes de santé. Défile horizontalement sur petit écran ; les composants et flèches sont accessibles au clavier.</p>
    </section>
    <section class="panel">
      <div class="eyebrow">JOURNAL TECHNIQUE · 29 NOVEMBRE 2026</div>
      <h2>Évolution du projet, problèmes résolus et preuves</h2>
      <p class="muted mb-4">État documentaire de master incluant la phase 3.8.5. Les résultats locaux sont rapportés par le journal de migration ; ils ne sont pas des tests exécutés par cette page.</p>
      <v-expansion-panels variant="accordion">
        <v-expansion-panel v-for="item in evidence" :key="item.title" :title="item.area+' — '+item.title">
          <v-expansion-panel-text>
            <h4>Mécanisme et problème traité</h4><p class="mb-3"><template v-for="(part,i) in richText(item.mechanism)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
            <h4>Résultat documenté</h4><p class="mb-3"><template v-for="(part,i) in richText(item.result)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
            <h4>Reste à valider</h4><p class="mb-3"><template v-for="(part,i) in richText(item.next)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
            <p class="muted small">{{ item.source }}</p>
            <v-btn class="mt-3" size="small" variant="outlined" @click="inspect(nodes.find(n=>n.id===item.node)!)">Ouvrir {{ name(item.node) }}</v-btn>
          </v-expansion-panel-text>
        </v-expansion-panel>
      </v-expansion-panels>
    </section>
    <section class="panel">
      <h2>Scénarios métier</h2><p class="muted">Exemples de parcours dans l’architecture cible.</p>
      <div v-for="scenario in scenarios" :key="scenario.title" class="arch-scenario">
        <h3>{{ scenario.title }}</h3>
        <div class="arch-steps"><template v-for="(node,i) in scenarioNodes(scenario.steps)" :key="node.id+'-'+i"><span v-if="i" aria-hidden="true">→</span><v-btn size="small" variant="outlined" @click="inspect(node)">{{ node.name }}</v-btn></template></div>
      </div>
    </section>
    <v-dialog v-model="open" max-width="760" scrollable>
      <v-card v-if="selected" class="dialog-card">
        <div class="panel-heading"><div><div class="eyebrow">COMPOSANT DE L’ARCHITECTURE</div><h2>{{ selected.name }}</h2></div><v-btn variant="text" @click="open=false">Fermer</v-btn></div>
        <v-card-text class="pa-0">
          <v-chip class="mb-4">{{ selected.status }}</v-chip>
          <h3>Présentation technique</h3>
          <p class="arch-story mb-5"><template v-for="(part,i) in richText(selected.story)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
          <h3>Technologies et notions utilisées</h3><div class="arch-steps mb-5"><v-chip v-for="term in termsFor(selected)" :key="term.term" link @click="inspectTerm(term)">{{ term.term }}</v-chip></div>
          <h3>Exemple et limites</h3><p class="mb-3"><template v-for="(part,i) in richText(selected.example)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p><p class="mb-5"><template v-for="(part,i) in richText(selected.limit)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
          <template v-if="evidence.some(item=>item.node===selected?.id)">
            <h3>Historique technique et validation</h3>
            <div v-for="item in evidence.filter(item=>item.node===selected?.id)" :key="item.title" class="mb-5">
              <h4>{{ item.title }}</h4><p><template v-for="(part,i) in richText(item.mechanism)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
              <p class="mt-2"><strong>Résultat :</strong> <template v-for="(part,i) in richText(item.result)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
              <p><strong>À valider :</strong> <template v-for="(part,i) in richText(item.next)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
              <p class="muted small">{{ item.source }}</p>
            </div>
          </template>
          <h3>Liaisons documentées</h3><div class="arch-steps mb-5"><v-btn v-for="edge in nodeEdges(selected.id)" :key="edge.id" size="small" variant="outlined" @click="inspectEdge(edge)">{{ name(edge.from) }} → {{ name(edge.to) }}</v-btn></div>
          <h3>Composants associés</h3><div class="arch-steps mt-3"><v-btn v-for="node in related(selected)" :key="node.id" size="small" variant="outlined" @click="inspect(node)">{{ node.name }}</v-btn></div>
          <p class="muted small mt-5">Documentation de conception : docs/microservices/architecture.md et migration-plan.md. Le statut est descriptif et ne correspond pas à une sonde de santé.</p>
        </v-card-text>
      </v-card>
    </v-dialog>
    <v-dialog v-model="edgeOpen" max-width="760" scrollable>
      <v-card v-if="selectedEdge" class="dialog-card">
        <div class="panel-heading"><div><div class="eyebrow">COMMUNICATION</div><h2>{{ name(selectedEdge.from) }} → {{ name(selectedEdge.to) }}</h2></div><v-btn variant="text" @click="edgeOpen=false">Fermer</v-btn></div>
        <v-card-text class="pa-0">
          <v-chip class="mb-4">{{ selectedEdge.status }}</v-chip>
          <h3>Protocole</h3><p class="mb-5"><template v-for="(part,i) in richText(selectedEdge.protocol)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
          <h3>Comment communiquent-ils ?</h3><p class="mb-5"><template v-for="(part,i) in richText(selectedEdge.how)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
          <h3>Données échangées et contrat</h3><p class="mb-5"><template v-for="(part,i) in richText(selectedEdge.data)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
          <h3>Pourquoi cette communication ?</h3><p class="mb-5"><template v-for="(part,i) in richText(selectedEdge.why)" :key="i"><button v-if="part.term" type="button" class="arch-term" @click="inspectTerm(part.term)">{{ part.text }}</button><span v-else>{{ part.text }}</span></template></p>
          <p class="muted small">Les relations cibles ne sont pas des communications indépendantes déjà déployées.</p>
        </v-card-text>
      </v-card>
    </v-dialog>
    <v-dialog v-model="termOpen" max-width="560" scrollable>
      <v-card v-if="selectedTerm" class="dialog-card">
        <div class="panel-heading"><div><div class="eyebrow">GLOSSAIRE TECHNIQUE</div><h2>{{ selectedTerm.term }}</h2></div><v-btn variant="text" @click="termOpen=false">Fermer</v-btn></div>
        <v-card-text class="pa-0"><h3>Définition</h3><p class="mb-4">{{ selectedTerm.definition }}</p><h3>Version ou référence dans le projet</h3><p class="mb-4">{{ selectedTerm.version }}</p><p class="muted small">Source : {{ selectedTerm.source }}. Les contraintes Composer/npm et tags Docker ne prouvent pas la version exacte du conteneur installé.</p></v-card-text>
      </v-card>
    </v-dialog>
  </section>
</template>
<style scoped>
.architecture { display:grid; gap:20px; }
.arch-intro p { margin-top:10px; }
.arch-legend,.arch-steps { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-top:14px; }
.arch-map { overflow:hidden; }
.arch-layer { text-align:center; }
.arch-label { font-size:12px; text-transform:uppercase; letter-spacing:1.2px; opacity:.72; margin:12px 0; font-weight:700; }
.arch-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; }
.arch-bus,.arch-observability { grid-template-columns:1fr; }
.arch-node { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:5px; padding:16px 8px; min-height:94px; border:1px solid #7990a3; border-radius:12px; background:rgba(100,116,139,.06); color:inherit; cursor:pointer; overflow-wrap:anywhere; }
.arch-node:hover,.arch-node:focus-visible { outline:2px solid #087e70; outline-offset:2px; background:rgba(8,126,112,.12); }
.arch-node small { color:inherit; opacity:.8; font-size:12px; }
.arch-node span { font-size:11px; opacity:.7; }
.arch-edge .arch-node { border-color:#7960be; }
.arch-business .arch-node { border-color:#087e70; }
.arch-bus .arch-node { border-color:#c28736; }
.arch-infra .arch-node { border-color:#547eaf; }
.arch-arrow { font-size:23px; opacity:.6; margin-top:8px; }
.arch-scenario { margin-top:20px; }
@media(max-width:650px){ .arch-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .arch-bus,.arch-observability {grid-template-columns:1fr;} .arch-node{min-height:110px;} }
.arch-edge-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(0,1fr);align-items:center;gap:8px;margin-top:12px;padding:8px;border-bottom:1px solid rgba(120,140,160,.25)}
.arch-endpoint{border:1px solid #7990a3;border-radius:8px;padding:10px 6px;color:inherit;background:rgba(100,116,139,.08);overflow-wrap:anywhere;font-weight:650}
.arch-link{display:flex;flex-direction:column;align-items:center;gap:3px;color:rgb(var(--v-theme-primary));background:none;border:0;padding:6px;min-width:0;overflow-wrap:anywhere;font-size:12px}
.arch-link svg{width:100%;height:18px}.arch-link small{color:inherit;opacity:.8;font-size:10px}
.arch-link:hover,.arch-link:focus-visible,.arch-endpoint:hover,.arch-endpoint:focus-visible{outline:2px solid rgb(var(--v-theme-primary));outline-offset:2px;border-radius:8px}
@media(max-width:600px){.arch-edge-row{gap:4px;padding:4px}.arch-endpoint{font-size:11px}.arch-link{font-size:10px}}

.arch-canvas{overflow:auto;max-width:100%;border:1px solid rgba(120,140,160,.35);border-radius:12px;background:rgba(100,116,139,.035)}
.arch-graph{display:block;max-width:none;color:rgb(var(--v-theme-on-surface))}
.graph-lane{fill:rgba(100,116,139,.055);stroke:rgba(120,140,160,.3)}
.graph-lane-label{fill:currentColor;font-size:15px;font-weight:700}
.graph-node{cursor:pointer;outline:none}
.graph-node-card{box-sizing:border-box;width:100%;height:100%;border:1.5px solid #7990a3;border-radius:11px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface));display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:7px;gap:5px;font-size:13px;overflow-wrap:anywhere}
.graph-node-card small{font-size:11px;opacity:.8}
.graph-node:hover .graph-node-card,.graph-node:focus-visible .graph-node-card{border:3px solid rgb(var(--v-theme-primary))}
.graph-muted{opacity:.27}
.graph-edge{cursor:pointer;outline:none}
.graph-edge-hit{fill:none;stroke:transparent;stroke-width:16;pointer-events:stroke}
.graph-edge-line{fill:none;stroke:#718da8;stroke-width:1.7;pointer-events:none;opacity:.7}
.graph-edge-hot .graph-edge-line,.graph-edge:focus-visible .graph-edge-line{stroke:rgb(var(--v-theme-primary));stroke-width:3.5;opacity:1}
.graph-edge-label{cursor:pointer;outline:none}.graph-edge-label rect{fill:rgb(var(--v-theme-surface));stroke:rgb(var(--v-theme-primary))}.graph-edge-label text{fill:rgb(var(--v-theme-on-surface));font-size:10px;font-weight:650}
.arch-story{line-height:1.9;font-size:15px}
.arch-term{display:inline;padding:0;border:0;background:none;color:rgb(var(--v-theme-primary));font:inherit;font-weight:650;text-decoration:underline;text-underline-offset:3px;cursor:pointer}
.arch-term:focus-visible{outline:2px solid currentColor;outline-offset:2px}
</style>
