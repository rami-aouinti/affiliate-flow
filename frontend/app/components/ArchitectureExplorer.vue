<script setup lang="ts">
type Node = { group: string; id: string; name: string; status: string; role: string; flow: string; stack: string; links: string[]; why: string; example: string; limit: string }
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
    "limit": "Le BFF ne remplace pas les contrôles d'autorisation du backend."
  },
  {
    "group": "edge",
    "id": "gateway",
    "name": "Traefik API Gateway",
    "status": "Disponible",
    "role": "Point d'entrée unique et routage explicite.",
    "flow": "Redirige les requêtes HTTP publiques vers l'API historique ou vers le service Search indépendant, selon la configuration. Les endpoints internes restent privés.",
    "stack": "Traefik, REST",
    "links": [
      "keycloak",
      "search"
    ],
    "why": "Traefik centralise le routage et permet une migration progressive sans changer les URL clientes.",
    "example": "Basculer les routes Search vers le service extrait, puis revenir au backend historique si nécessaire.",
    "limit": "Un gateway seul ne garantit pas la haute disponibilité ; prévoir des réplicas et des contrôles de santé."
  },
  {
    "group": "edge",
    "id": "keycloak",
    "name": "Keycloak",
    "status": "Profil optionnel",
    "role": "Gestion des identités et des accès.",
    "flow": "Authentification OIDC et émission des jetons. Les API destinataires vérifient les claims JWT et les permissions du tenant.",
    "stack": "OAuth2, OIDC, JWT",
    "links": [
      "frontend",
      "gateway"
    ],
    "why": "OIDC standardise la connexion, OAuth2 la délégation d'accès et JWT transporte des claims vérifiables.",
    "example": "Un marchand se connecte et reçoit une session liée à ses droits.",
    "limit": "Vérifier signature, issuer, audience, expiration et permissions ; ne jamais faire confiance au seul frontend."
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
    "limit": "La séparation physique du contexte reste à réaliser ; pas de jointures interservices dans la cible."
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
    "limit": "Isoler les tenants et prévoir rotation/révocation des clés."
  },
  {
    "group": "business",
    "id": "catalog",
    "name": "Catalog",
    "status": "Service parallèle (shadow)",
    "role": "Offres, prix des produits et historique des prix.",
    "flow": "La base parallèle (shadow) reçoit des lots isolés et enregistre les événements Outbox. Le backend historique reste la source de vérité jusqu'à la bascule des écritures.",
    "stack": "Symfony, PostgreSQL, Outbox",
    "links": [
      "feed",
      "search",
      "rabbitmq"
    ],
    "why": "PostgreSQL garantit une mise à jour atomique des offres, historiques et Outbox. L'Outbox évite de perdre un événement entre commit SQL et publication.",
    "example": "Une offre passe de 799 à 749 euros ; conserver la version et produire OfferUpdated.",
    "limit": "Le service shadow ne possède pas encore les écritures de production."
  },
  {
    "group": "business",
    "id": "feed",
    "name": "Feed Import",
    "status": "Service parallèle (shadow)",
    "role": "Sources de catalogues, fichiers et tâches d'importation.",
    "flow": "Stocke les CSV dans RustFS, déclenche leur validation via Symfony Messenger et transmet les lots au service Catalog parallèle. L'import historique reste la source de vérité.",
    "stack": "Symfony Messenger, RustFS, PostgreSQL",
    "links": [
      "rustfs",
      "rabbitmq",
      "catalog"
    ],
    "why": "RustFS sépare les fichiers volumineux des données métier ; Messenger et RabbitMQ découplent upload et traitement ; PostgreSQL conserve l'état du job.",
    "example": "Un CSV est stocké puis validé ; le worker envoie les lignes normalisées à Catalog.",
    "limit": "Les retries exigent un identifiant stable ; limiter tailles de fichiers et lots."
  },
  {
    "group": "business",
    "id": "search",
    "name": "Search",
    "status": "Service extrait / activation optionnelle",
    "role": "Recherche de produits, filtres et comparaison des prix.",
    "flow": "Consomme les événements du catalogue pour alimenter un modèle de lecture indépendant et, éventuellement, indexer les données dans Elasticsearch. La bascule via la passerelle est configurable.",
    "stack": "Symfony, PostgreSQL, Elasticsearch, CQRS",
    "links": [
      "catalog",
      "rabbitmq",
      "elastic"
    ],
    "why": "CQRS permet d'optimiser les lectures indépendamment des écritures. Elasticsearch apporte recherche floue, filtres et facettes ; PostgreSQL conserve la projection structurée.",
    "example": "Rechercher « smartfone » et comparer les offres par EAN.",
    "limit": "La projection peut être en retard ; elle doit être reconstruisible et les consommateurs idempotents."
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
    "limit": "Réduire la latence et empêcher les redirections ouvertes ; ne pas facturer deux fois."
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
    "limit": "Les règles peuvent générer des faux positifs ; conserver le motif et permettre l'audit."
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
    "limit": "Contrôler la concurrence et l'unicité des règlements ; aucun paiement réel dans la démo."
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
    "limit": "Les statistiques peuvent être en retard ; le ledger PostgreSQL reste la référence financière."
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
    "limit": "Livraison au moins une fois, déduplication et retries ; liste d'hôtes HTTPS autorisés."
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
    "limit": "Architecture cible : ne pas confondre avec la facturation CPC déjà existante."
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
    "limit": "Le service indépendant reste une cible ; autoriser chaque topic privé."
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
    "limit": "At-least-once, pas exactly-once ; ACK après commit, déduplication et DLQ."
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
    "limit": "Chaque service cible possède sa base logique ; sauvegardes et restauration nécessaires."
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
    "limit": "Temporal ne remplace ni RabbitMQ ni le ledger ; les activités doivent être idempotentes."
  },
  {
    "group": "infra",
    "id": "redis",
    "name": "Redis",
    "status": "Profil optionnel",
    "role": "Cache rapide et données temporaires.",
    "flow": "Permet des lectures à faible latence. Le cache ne constitue pas le registre financier de référence.",
    "stack": "Clé-valeur, TTL",
    "links": [
      "search",
      "catalog"
    ],
    "why": "Les données en mémoire et TTL rendent Redis adapté aux accès fréquents et temporaires.",
    "example": "Mettre en cache des informations d'autorisation selon la configuration.",
    "limit": "Prévoir invalidation et comportement en cas de panne ; jamais comme registre financier."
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
    "limit": "Le stockage local mono-instance ne garantit pas la redondance ; contrôler accès et rétention."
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
    "limit": "Dédupliquer les événements ; ne pas utiliser l'entrepôt comme source de vérité du budget."
  },
  {
    "group": "infra",
    "id": "elastic",
    "name": "Elasticsearch",
    "status": "Profil optionnel",
    "role": "Index de recherche et agrégations.",
    "flow": "La projection de recherche, reconstruisible, permet la recherche approximative, les filtres et les facettes.",
    "stack": "Index de recherche, CQRS",
    "links": [
      "search"
    ],
    "why": "L'index inversé accélère la recherche textuelle et les facettes ; un index séparé évite de charger la base transactionnelle.",
    "example": "Filtrer des offres par marchand et prix avec tolérance aux fautes.",
    "limit": "Index reconstruisible ; surveiller le retard d'indexation et les erreurs."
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
    "limit": "Prévoir reconnexion, expiration du jeton et fallback polling."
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
    "limit": "Ne pas journaliser de secrets ; mesurer avant de revendiquer une disponibilité ou capacité."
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
    "how": "Le relais publie une tâche ; le worker valide le fichier et poursuit l'import.",
    "data": "Identifiant du job ; le worker retrouve le fichier.",
    "why": "Découpler réception et traitement, permettre les retries."
  },
  {
    "id": 5,
    "from": "feed",
    "to": "catalog",
    "protocol": "HTTP / REST",
    "status": "Shadow",
    "how": "Le worker transmet un lot normalisé à POST /internal/catalog/shadow-batch.",
    "data": "JSON merchantId/rows, Idempotency-Key UUID et X-Feed-Catalog-Secret.",
    "why": "Obtenir un reçu synchrone ; même job et même corps renvoient le résultat stocké, corps différent : 409. Secret local, pas une sécurité de production."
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
    "how": "Search consomme catalog.search.v2, liée à affiliate.catalog.",
    "data": "OfferCreated / OfferUpdated ; transaction locale, Inbox puis ACK.",
    "why": "Relecture idempotente et projection indépendante ; retries puis DLQ."
  },
  {
    "id": 8,
    "from": "search",
    "to": "elastic",
    "protocol": "HTTP / JSON",
    "status": "Profil optionnel",
    "how": "Le worker synchronise la projection vers Elasticsearch via un backlog durable.",
    "data": "Documents produits et requêtes de recherche.",
    "why": "Recherche floue et facettes sans charger les écritures métier."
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
    "how": "Le service peut mettre en cache des informations d'autorisation selon configuration.",
    "data": "Clés temporaires et TTL.",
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
  }
]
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
const visible = computed(() => nodes.filter(n => [n.name,n.role,n.stack,n.status].join(' ').toLowerCase().includes(query.value.trim().toLowerCase())))
function inspect(node: Node) { edgeOpen.value = false; selected.value = node; open.value = true }
function related(node: Node) { return nodes.filter(n => node.links.includes(n.id)) }
const scenarios = [
 { title: 'Import du catalogue produits', steps: ['feed','rustfs','rabbitmq','catalog','search','elastic'] },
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
      <template v-for="group in groups" :key="group.id">
        <div v-if="visible.some(n => n.group === group.id)" class="arch-layer">
          <div class="arch-label">{{ group.title }}</div>
          <div :class="['arch-grid', 'arch-'+group.id]">
            <button v-for="node in visible.filter(n => n.group === group.id)" :key="node.id" type="button" class="arch-node" @click="inspect(node)">
              <strong>{{ node.name }}</strong><small>{{ node.status }}</small><span>{{ node.stack }}</span>
            </button>
          </div>
          
        </div>
      </template>
      <p v-if="!visible.length">Aucun composant trouvé.</p>
      <p class="muted small">Les couches représentent des regroupements conceptuels, et non des connexions directes entre tous les composants. Sélectionne un composant ou un scénario pour découvrir les relations spécifiques.</p>
    </section>
    <section class="panel arch-connections">
      <h2>Communications entre composants</h2>
      <p class="muted">Chaque flèche représente une relation directionnelle documentée ou cible. Clique sur la liaison pour afficher le protocole, les données, le fonctionnement et sa justification.</p>
      <v-select v-model="focus" :items="[{title:'Tous les composants',value:''},...nodes.map(n=>({title:n.name,value:n.id}))]" label="Filtrer les liaisons par composant" hide-details class="mt-4"/>
      <div v-for="edge in shownEdges" :key="edge.id" class="arch-edge-row">
        <button type="button" class="arch-endpoint" @click="inspect(nodes.find(n=>n.id===edge.from)!)">{{ name(edge.from) }}</button>
        <button type="button" class="arch-link" :aria-label="'Communication '+name(edge.from)+' vers '+name(edge.to)" @click="inspectEdge(edge)">
          <span>{{ edge.protocol }}</span><svg viewBox="0 0 160 18" aria-hidden="true"><path d="M2 9H151 M143 2L152 9L143 16" fill="none" stroke="currentColor" stroke-width="2" :stroke-dasharray="edge.status.includes('cible') ? '5 4' : undefined"/></svg><small>{{ edge.status }}</small>
        </button>
        <button type="button" class="arch-endpoint" @click="inspect(nodes.find(n=>n.id===edge.to)!)">{{ name(edge.to) }}</button>
      </div>
      <p v-if="!shownEdges.length" class="muted">Aucune liaison correspondante.</p>
    </section>
    <section class="panel">
      <h2>Scénarios métier</h2><p class="muted">Exemples de parcours dans l’architecture cible.</p>
      <div v-for="scenario in scenarios" :key="scenario.title" class="arch-scenario">
        <h3>{{ scenario.title }}</h3>
        <div class="arch-steps"><template v-for="(node,i) in scenarioNodes(scenario.steps)" :key="node.id"><span v-if="i" aria-hidden="true">→</span><v-btn size="small" variant="outlined" @click="inspect(node)">{{ node.name }}</v-btn></template></div>
      </div>
    </section>
    <v-dialog v-model="open" max-width="760" scrollable>
      <v-card v-if="selected" class="dialog-card">
        <div class="panel-heading"><div><div class="eyebrow">COMPOSANT DE L’ARCHITECTURE</div><h2>{{ selected.name }}</h2></div><v-btn variant="text" @click="open=false">Fermer</v-btn></div>
        <v-card-text class="pa-0">
          <v-chip class="mb-4">{{ selected.status }}</v-chip>
          <h3>Quel est son rôle ?</h3><p class="mb-5">{{ selected.role }}</p>
          <h3>Comment fonctionne-t-il ?</h3><p class="mb-5">{{ selected.flow }}</p>
          <h3>Technologies et design patterns</h3><p class="mb-5">{{ selected.stack }}</p>
          <h3>Pourquoi ces technologies ?</h3><p class="mb-5">{{ selected.why }}</p>
          <h3>Exemple concret</h3><p class="mb-5">{{ selected.example }}</p>
          <h3>Limites et points de vigilance</h3><p class="mb-5">{{ selected.limit }}</p>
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
          <h3>Protocole</h3><p class="mb-5">{{ selectedEdge.protocol }}</p>
          <h3>Comment communiquent-ils ?</h3><p class="mb-5">{{ selectedEdge.how }}</p>
          <h3>Données échangées et contrat</h3><p class="mb-5">{{ selectedEdge.data }}</p>
          <h3>Pourquoi cette communication ?</h3><p class="mb-5">{{ selectedEdge.why }}</p>
          <p class="muted small">Les relations cibles ne sont pas des communications indépendantes déjà déployées.</p>
        </v-card-text>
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
</style>
