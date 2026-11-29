<script setup lang="ts">
type Node = { group: string; id: string; name: string; status: string; role: string; flow: string; stack: string; links: string[] }
const nodes: Node[] = [
  {
    "group": "edge",
    "id": "frontend",
    "name": "Nuxt 4 / BFF",
    "status": "Runtime",
    "role": "Web workspace and server-side API proxy.",
    "flow": "Browser calls the BFF; it forwards authorized requests to the gateway and manages OIDC sessions.",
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
    "status": "Runtime",
    "role": "Single entry point and explicit routing.",
    "flow": "Routes public HTTP requests to the legacy API or opt-in extracted Search backend. Internal endpoints stay private.",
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
    "status": "Optional runtime",
    "role": "Identity and access management.",
    "flow": "OIDC login and token issuance; receiving APIs validate JWT claims and tenant permissions.",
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
    "status": "Legacy context",
    "role": "Advertiser identity and profiles.",
    "flow": "REST manages merchant data; tenant ownership constrains offers and campaigns.",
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
    "status": "Legacy context",
    "role": "Publisher accounts and API keys.",
    "flow": "Identifies publishers and authorizes access to offers, tracking links and earnings.",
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
    "status": "Shadow deployable",
    "role": "Offers, product prices and price history.",
    "flow": "Shadow database accepts isolated batches and records outbox events; legacy remains authoritative until write cutover.",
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
    "status": "Shadow deployable",
    "role": "Feed sources, files and import jobs.",
    "flow": "Stores CSV in RustFS, dispatches Messenger validation and sends shadow batches to Catalog. Legacy import remains authoritative.",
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
    "status": "Extracted / opt-in",
    "role": "Product discovery, filters and comparison.",
    "flow": "Consumes catalog events into a separate read model and optionally indexes Elasticsearch; gateway cutover is configurable.",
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
    "status": "Legacy context",
    "role": "Signed affiliate links and click records.",
    "flow": "Validates tracking token, records a click and redirects to the merchant; downstream processing is asynchronous.",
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
    "status": "Legacy context",
    "role": "Click quality and validation decisions.",
    "flow": "Evaluates click signals and produces validation or rejection decisions before settlement.",
    "stack": "Symfony, PostgreSQL; Redis optional",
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
    "status": "Legacy context",
    "role": "Campaign budgets, click charges and publisher ledger.",
    "flow": "Rehydrates campaign events, checks budget and uniqueness, and atomically appends settlement, ledger and outbox records. Money uses integer minor units.",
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
    "status": "Legacy context",
    "role": "Performance reports, read models and exports.",
    "flow": "Projects click and settlement events into statistics; warehouse analytics can use ClickHouse.",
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
    "status": "Legacy context",
    "role": "Merchant callbacks and delivery attempts.",
    "flow": "Receives settlement-related events and manages signed delivery attempts; independent extraction is planned.",
    "stack": "Symfony, PostgreSQL",
    "links": [
      "rabbitmq"
    ]
  },
  {
    "group": "business",
    "id": "conversion",
    "name": "Conversion",
    "status": "Target design",
    "role": "CPA/CPS/CPL conversion attribution.",
    "flow": "Target: attribute merchant conversion to tracking, deduplicate and apply financial invariants before settlement.",
    "stack": "Symfony, PostgreSQL (target)",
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
    "status": "Target context",
    "role": "Tenant-specific live signals.",
    "flow": "Target independent consumer distributes private updates through Mercure; live updates already exist in the frontend.",
    "stack": "Mercure, durable outbox (target)",
    "links": [
      "rabbitmq",
      "mercure"
    ]
  },
  {
    "group": "bus",
    "id": "rabbitmq",
    "name": "RabbitMQ Event Bus",
    "status": "Runtime",
    "role": "Asynchronous integration between contexts.",
    "flow": "Separate queues per consumer; outbox with publisher confirms and inbox deduplication before ACK support at-least-once delivery.",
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
    "status": "Runtime",
    "role": "Authoritative structured data and event storage.",
    "flow": "Local instance can host isolated databases and roles; target ownership prohibits cross-service SQL joins.",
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
    "status": "Optional runtime",
    "role": "Durable click orchestration.",
    "flow": "Go worker polls pending clicks through a protected internal API and invokes idempotent Symfony settlement activities with retries.",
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
    "status": "Optional runtime",
    "role": "Fast cache and transient data.",
    "flow": "Supports low-latency lookups; cache is not the authoritative financial ledger.",
    "stack": "Key-value, TTL",
    "links": [
      "search",
      "catalog"
    ]
  },
  {
    "group": "infra",
    "id": "rustfs",
    "name": "RustFS",
    "status": "Runtime profile",
    "role": "S3-compatible object storage.",
    "flow": "Feed shadow service stores original files in affiliate-feed-shadow; workers can retrieve objects independently of local disk.",
    "stack": "S3 API, Object Storage",
    "links": [
      "feed"
    ]
  },
  {
    "group": "infra",
    "id": "clickhouse",
    "name": "ClickHouse",
    "status": "Optional runtime",
    "role": "Analytical warehouse.",
    "flow": "Supports aggregate analytics over high-volume reporting data, separate from transactional settlement.",
    "stack": "Columnar OLAP, SQL",
    "links": [
      "reporting"
    ]
  },
  {
    "group": "infra",
    "id": "elastic",
    "name": "Elasticsearch",
    "status": "Optional runtime",
    "role": "Search index and aggregations.",
    "flow": "Rebuildable search projection supports fuzzy matching, filtering and facets.",
    "stack": "Search index, CQRS",
    "links": [
      "search"
    ]
  },
  {
    "group": "infra",
    "id": "mercure",
    "name": "Mercure",
    "status": "Optional runtime",
    "role": "Server-sent live updates.",
    "flow": "Delivers tenant-scoped updates to frontend subscribers; periodic refresh remains a fallback.",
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
    "status": "Optional runtime",
    "role": "Metrics, dashboards, logs and distributed tracing.",
    "flow": "Collect signals to diagnose latency, failures and projection lag. Local single-node deployment does not demonstrate HA.",
    "stack": "Metrics, logs, traces",
    "links": [
      "gateway",
      "search",
      "feed"
    ]
  }
]
const groups = [{"id":"edge","title":"Access & identity"},{"id":"business","title":"Business bounded contexts"},{"id":"bus","title":"Asynchronous integration"},{"id":"infra","title":"Data & infrastructure"},{"id":"observability","title":"Observability"}]
const selected = ref<Node | null>(null)
const open = ref(false)
const query = ref('')
const visible = computed(() => nodes.filter(n => [n.name,n.role,n.stack,n.status].join(' ').toLowerCase().includes(query.value.trim().toLowerCase())))
function inspect(node: Node) { selected.value = node; open.value = true }
function related(node: Node) { return nodes.filter(n => node.links.includes(n.id)) }
const scenarios = [
 { title: 'Product feed', steps: ['feed','rustfs','rabbitmq','catalog','search','elastic'] },
 { title: 'Click and settlement', steps: ['tracking','temporal','fraud','revenue','rabbitmq','reporting'] },
 { title: 'Live reporting', steps: ['revenue','rabbitmq','reporting','mercure','frontend'] }
]
function scenarioNodes(ids: string[]) { return ids.map(id => nodes.find(n => n.id === id)).filter((n): n is Node => !!n) }
</script>
<template>
  <section class="architecture">
    <section class="panel arch-intro">
      <div class="eyebrow">SYSTEM DESIGN / STRANGLER FIG</div>
      <h2>Explore the AffiliateFlow architecture</h2>
      <p>Merchants publish offers and fund CPC campaigns. Publishers discover offers and generate tracked links. Valid clicks are assessed, settled and reported.</p>
      <p>Click any component to inspect its responsibility, implementation, dependencies and migration status. This is the target architecture, not a live health dashboard. Legacy contexts remain authoritative until their cutover gates pass.</p>
      <v-text-field v-model="query" label="Find a component or technology" clearable hide-details class="mt-4" @click:clear="query = ''"/>
      <div class="arch-legend"><v-chip size="small" color="success">Extracted / opt-in</v-chip><v-chip size="small" color="warning">Shadow deployable</v-chip><v-chip size="small">Legacy context</v-chip><v-chip size="small" color="info">Target design</v-chip></div>
    </section>
    <section class="panel arch-map" aria-label="Interactive system architecture">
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
      <p v-if="!visible.length">No matching components.</p>
      <p class="muted small">Layers show conceptual grouping, not direct connections between every node. Select a component or a workflow for specific relationships.</p>
    </section>
    <section class="panel">
      <h2>Business workflows</h2><p class="muted">Illustrative paths through the target architecture.</p>
      <div v-for="scenario in scenarios" :key="scenario.title" class="arch-scenario">
        <h3>{{ scenario.title }}</h3>
        <div class="arch-steps"><template v-for="(node,i) in scenarioNodes(scenario.steps)" :key="node.id"><span v-if="i" aria-hidden="true">→</span><v-btn size="small" variant="outlined" @click="inspect(node)">{{ node.name }}</v-btn></template></div>
      </div>
    </section>
    <v-dialog v-model="open" max-width="760" scrollable>
      <v-card v-if="selected" class="dialog-card">
        <div class="panel-heading"><div><div class="eyebrow">ARCHITECTURE COMPONENT</div><h2>{{ selected.name }}</h2></div><v-btn variant="text" @click="open=false">Close</v-btn></div>
        <v-card-text class="pa-0">
          <v-chip class="mb-4">{{ selected.status }}</v-chip>
          <h3>What does it do?</h3><p class="mb-5">{{ selected.role }}</p>
          <h3>How does it work?</h3><p class="mb-5">{{ selected.flow }}</p>
          <h3>Technologies & patterns</h3><p class="mb-5">{{ selected.stack }}</p>
          <h3>Related components</h3><div class="arch-steps mt-3"><v-btn v-for="node in related(selected)" :key="node.id" size="small" variant="outlined" @click="inspect(node)">{{ node.name }}</v-btn></div>
          <p class="muted small mt-5">Design documentation: docs/microservices/architecture.md and migration-plan.md. Status is descriptive, not a runtime probe.</p>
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
