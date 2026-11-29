<script setup lang="ts">
type Node = { group: string; id: string; name: string; status: string; role: string; flow: string; stack: string; links: string[] }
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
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
    ]
  }
]
const groups = [{"id":"edge","title":"Accès et identité"},{"id":"business","title":"Domaines métier (Bounded Contexts)"},{"id":"bus","title":"Intégration asynchrone"},{"id":"infra","title":"Données et infrastructure"},{"id":"observability","title":"Observabilité"}]
const selected = ref<Node | null>(null)
const open = ref(false)
const query = ref('')
const visible = computed(() => nodes.filter(n => [n.name,n.role,n.stack,n.status].join(' ').toLowerCase().includes(query.value.trim().toLowerCase())))
function inspect(node: Node) { selected.value = node; open.value = true }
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
      <template v-for="(group,index) in groups" :key="group.id">
        <div v-if="visible.some(n => n.group === group.id)" class="arch-layer">
          <div class="arch-label">{{ group.title }}</div>
          <div :class="['arch-grid', 'arch-'+group.id]">
            <button v-for="node in visible.filter(n => n.group === group.id)" :key="node.id" type="button" class="arch-node" @click="inspect(node)">
              <strong>{{ node.name }}</strong><small>{{ node.status }}</small><span>{{ node.stack }}</span>
            </button>
          </div>
          <div v-if="!query && index < groups.length-1" class="arch-arrow" aria-hidden="true">↓</div>
        </div>
      </template>
      <p v-if="!visible.length">Aucun composant trouvé.</p>
      <p class="muted small">Les couches représentent des regroupements conceptuels, et non des connexions directes entre tous les composants. Sélectionne un composant ou un scénario pour découvrir les relations spécifiques.</p>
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
          <h3>Composants associés</h3><div class="arch-steps mt-3"><v-btn v-for="node in related(selected)" :key="node.id" size="small" variant="outlined" @click="inspect(node)">{{ node.name }}</v-btn></div>
          <p class="muted small mt-5">Documentation de conception : docs/microservices/architecture.md et migration-plan.md. Le statut est descriptif et ne correspond pas à une sonde de santé.</p>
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
</style>
