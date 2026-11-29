<script setup lang="ts">
const darkMode = ref(false)
onMounted(() => { try { const saved = localStorage.getItem("affiliate-theme"); darkMode.value = saved ? saved === "dark" : window.matchMedia("(prefers-color-scheme: dark)").matches } catch {} })
function toggleTheme() { darkMode.value = !darkMode.value; try { localStorage.setItem("affiliate-theme", darkMode.value ? "dark" : "light") } catch {} }

type Offer = { offer_id: string; merchant_id: string; title: string; ean: string | null; price_minor: number; currency: string }
type Campaign = { id: string; name: string; status: string; balance_minor: number | string; cpc_minor: number; publisher_minor: number; stream_version: number }
type Daily = { day: string; recorded: string; validated: string; rejected: string; settled: string; unfunded: string; amount_minor: string }
const tab = ref('catalog')
const drawer = ref(false)
const credentials = ref(false)
const session = ref<{authenticated:boolean;roles:string[]}>({authenticated:false,roles:[]})
const publisherAccess = computed(()=>session.value.authenticated?session.value.roles.includes('publisher'):!!publisherKey.value)
const merchantAccess = computed(()=>session.value.authenticated?session.value.roles.includes('merchant'):!!merchantKey.value)
const adminAccess = computed(()=>session.value.authenticated&&session.value.roles.includes('platform-admin'))
onMounted(async()=>{try{session.value=await $fetch('/api/auth/session');if(adminAccess.value){tab.value='admin';await loadAdmin()}else if(session.value.authenticated&&!publisherAccess.value&&merchantAccess.value)tab.value='merchant'}catch{}})
type AdminAnalytics = {daily: {day:string;recorded:string;validated:string;rejected:string;settled:string;unfunded:string;charge_minor:string;publisher_minor:string;platform_minor:string}[];fraud:{weekday:number;hour:number;assessed:string;flagged:string}[];campaigns:{status:string;count:string;balance_minor:string}[];feeds:{status:string;count:string}[]}
const adminAnalytics=ref<AdminAnalytics|null>(null)
const reportLoaded=ref({publisher:false,merchant:false})
const adminOverview = ref<Record<string,string|number>>({})
const adminRows = ref<Record<string,unknown>[]>([])
const adminSection = ref('merchants')
const adminSections = ['merchants','publishers','campaigns','catalog','fraud','finance','audit']
const adminMetrics = computed(()=>[{label:'Merchants',value:adminOverview.value.merchants},{label:'Publishers',value:adminOverview.value.publishers},{label:'Catalog offers',value:adminOverview.value.offers},{label:'Active campaigns',value:adminOverview.value.active_campaigns},{label:'Recorded clicks',value:adminOverview.value.clicks},{label:'Settled clicks',value:adminOverview.value.settled},{label:'Rejected clicks',value:adminOverview.value.rejected},{label:'Gross platform revenue',value:adminOverview.value.platform_minor===undefined?'—':money(adminOverview.value.platform_minor)}])
const adminColumns = computed(()=>Object.keys(adminRows.value[0]||{}))
function loadAdmin(){return run(async()=>{adminOverview.value=await api<Record<string,string|number>>('admin/overview','');adminAnalytics.value=await api<AdminAnalytics>('admin/analytics','');adminRows.value=(await api<{items:Record<string,unknown>[]}>('admin/'+adminSection.value,'')).items})}
function selectAdmin(section:string){adminSection.value=section;adminRows.value=[];return loadAdmin()}
function displayAdmin(key:string,value:unknown){if(value===null)return '—';if(key.endsWith('_minor')&&(typeof value==='number'||typeof value==='string'))return money(value);return typeof value==='object'?JSON.stringify(value):String(value)}

function login(){window.location.assign('/api/auth/login')}
async function logout(){const result=await $fetch<{url:string}>('/api/auth/logout',{method:'POST'});window.location.assign(result.url)}
const advanced = ref(false)
const merchantFilter = ref('')
const searched = ref(false)
type CompareOffer = Offer & { merchant_name: string }
type Comparison = { ean: string; merchantCount: number; minPriceMinor: number | null; maxPriceMinor: number | null; items: CompareOffer[] }
type History = { offer_id: string; merchant_id: string; merchant_name: string; version: number; price_minor: number; observed_at: string }
const comparison = ref<Comparison | null>(null)
const history = ref<History[]>([])
const detailOpen = ref(false)
const merchantFacets = ref<{ key: string; doc_count: number }[]>([])
const nav = [{id:'catalog',icon:'◈',title:'Discover offers',sub:'Product intelligence'},{id:'publisher',icon:'↗',title:'Publisher analytics',sub:'Revenue & traffic'},{id:'merchant',icon:'▤',title:'Merchant studio',sub:'Campaign management'},{id:'feeds',icon:'⇧',title:'Feed management',sub:'Catalog imports'},{id:'admin',icon:'▦',title:'Platform administration',sub:'Operations & oversight'},{id:'architecture',icon:'◇',title:'Conception / Architecture',sub:'Conception interactive du système'}]
const page = computed(() => nav.find(n => n.id === tab.value) || nav[0]!)
const metrics = computed(() => [{label:'Recorded clicks',value:total(publisherReport.value,'recorded')},{label:'Validated clicks',value:total(publisherReport.value,'validated')},{label:'Settled clicks',value:total(publisherReport.value,'settled')},{label:'Publisher revenue',value:money(total(publisherReport.value,'amount_minor'))}])
const historyGroups = computed(() => {
  const groups = new Map<string, History[]>()
  for (const item of history.value) { const group = groups.get(item.offer_id) || []; group.push(item); groups.set(item.offer_id, group) }
  return [...groups.values()].map(group => group.slice().sort((a,b) => a.version-b.version))
})
const historyMax = computed(() => Math.max(1,...history.value.map(h => Number(h.price_minor))))
function navigate(id: string) { tab.value = id; drawer.value = false; error.value = ''; success.value = ''; if(id==='admin')void loadAdmin(); else if(id==='publisher'&&publisherAccess.value)void report('publisher');else if(id==='merchant'&&merchantAccess.value)void report('merchant') }
function compare(offer: Offer) { if (!offer.ean) return; return run(async () => {
  const ean = offer.ean!
  const [result, prices] = await Promise.all([api<Comparison>('products/'+ean+'/compare',publisherKey.value),api<{items:History[]}>('products/'+ean+'/price-history',publisherKey.value)])
  comparison.value = result; history.value = prices.items; detailOpen.value = true
}) }
const publisherKey = ref('')
const merchantKey = ref('')
const query = ref('')
const maxPrice = ref('')
const offers = ref<Offer[]>([])
const campaignId = ref('')
const campaigns = ref<Campaign[]>([])
const campaign = ref<Campaign | null>(null)
const publisherReport = ref<Daily[]>([])
const merchantReport = ref<Daily[]>([])
const links = ref<Record<string, string>>({})
const busy = ref(false)
const error = ref('')
const success = ref('')
const name = ref('Demo campaign')
const cpc = ref('30')
const share = ref('20')
const deposit = ref('100000')
const depositKey = ref('')
const offset = ref(0)
const money = (minor: number | string) => new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' }).format(Number(minor) / 100)
const total = (rows: Daily[], field: keyof Daily) => rows.reduce((sum, row) => sum + Number(row[field]), 0)
function api<T>(path: string, key: string, options: { method?: 'GET' | 'POST'; body?: Record<string, unknown>; query?: Record<string, string | number>; headers?: Record<string, string> } = {}) {
  return $fetch<T>('/api/backend/' + path, { ...options, headers: { 'X-Api-Key': key, ...options.headers } })
}
async function run(action: () => Promise<void>) {
  busy.value = true; error.value = ''; success.value = ''
  try { await action() } catch (e) {
    const err = e as { data?: { data?: { detail?: string }; detail?: string }; message?: string }
    error.value = err.data?.data?.detail || err.data?.detail || err.message || 'Request failed'
  } finally { busy.value = false }
}
function search(start = 0) { return run(async () => {
  const filters: Record<string, string | number> = { q: query.value, offset: start, limit: 20 }
  if (maxPrice.value !== '') filters.maxPriceMinor = Math.round(Number(maxPrice.value) * 100)
  if (merchantFilter.value) filters.merchantId = merchantFilter.value
  const result = await api<{ items: Offer[]; facets?: { merchants?: { buckets: {key:string;doc_count:number}[] } } }>(advanced.value ? 'search/advanced' : 'offers', publisherKey.value, { query: filters })
  offers.value = result.items; offset.value = start; links.value = {}; searched.value = true
  if (!merchantFilter.value) merchantFacets.value = result.facets?.merchants?.buckets || []
}) }
function generate(offer: Offer) { return run(async () => {
  const result = await api<{ path: string }>('tracking-links', publisherKey.value, { method: 'POST', body: { offerId: offer.offer_id, campaignId: campaignId.value } })
  links.value[offer.offer_id] = result.path
}) }
function report(role: 'publisher' | 'merchant') { return run(async () => {
  const result = await api<{ items: Daily[] }>('reports/daily', role === 'publisher' ? publisherKey.value : merchantKey.value, { query: { role } })
  if (role === 'publisher') publisherReport.value = result.items
  else merchantReport.value = result.items
  reportLoaded.value[role]=true
}) }
function listCampaigns() { return run(async () => { campaigns.value = (await api<{ items: Campaign[] }>('campaigns', merchantKey.value)).items }) }
function loadCampaign() { return run(async () => { campaign.value = await api<Campaign>('campaigns/' + campaignId.value, merchantKey.value) }) }
function createCampaign() { return run(async () => {
  const result = await api<{ id: string }>('campaigns', merchantKey.value, { method: 'POST', body: { name: name.value, cpcMinor: Number(cpc.value), publisherMinor: Number(share.value) } })
  campaignId.value = result.id; success.value = 'Campaign created'
  campaign.value = await api<Campaign>('campaigns/' + result.id, merchantKey.value)
}) }
function fund() { return run(async () => {
  if (!depositKey.value) depositKey.value = crypto.randomUUID()
  campaign.value = await api<Campaign>('campaigns/' + campaignId.value + '/deposits', merchantKey.value, { method: 'POST', body: { amountMinor: Number(deposit.value) }, headers: { 'Idempotency-Key': depositKey.value } })
  depositKey.value = ''; success.value = 'Demo budget funded'
}) }
function changeStatus(status: string) { return run(async () => {
  campaign.value = await api<Campaign>('campaigns/' + campaignId.value + '/status', merchantKey.value, { method: 'POST', body: { status } })
}) }
const publisherLive=useLiveUpdates('publisher',()=>publisherKey.value,()=>tab.value==='publisher'&&publisherAccess.value,()=>{if(!busy.value)void report('publisher')})
const merchantLive=useLiveUpdates('merchant',()=>merchantKey.value,()=>tab.value==='merchant'&&merchantAccess.value,()=>{if(!busy.value)void report('merchant')})
let reportTimer:ReturnType<typeof setInterval>|undefined
onMounted(()=>{reportTimer=setInterval(()=>{if(busy.value)return;if(tab.value==='publisher'&&publisherAccess.value)void report('publisher');if(tab.value==='merchant'&&merchantAccess.value)void report('merchant')},15000)})
onUnmounted(()=>{if(reportTimer)clearInterval(reportTimer)})
watch(publisherKey, () => { reportLoaded.value.publisher=false; offers.value = []; publisherReport.value = []; links.value = {}; comparison.value = null; history.value = []; detailOpen.value = false; searched.value = false; merchantFacets.value = []; merchantFilter.value = '' })
watch(merchantKey, () => { reportLoaded.value.merchant=false; campaigns.value = []; campaign.value = null; merchantReport.value = []; depositKey.value = '' })
watch(campaignId, () => { links.value = {}; campaign.value = null; depositKey.value = '' })
</script>
<template>
  <v-app :theme="darkMode ? 'dark' : 'light'">
    <div class="workspace">
      <aside :class="['sidebar', {open:drawer}]">
        <div class="brand"><div class="brand-mark">A<span>↗</span></div><div>affiliate<span class="brand-accent">flow</span><small>PARTNER PLATFORM</small></div></div>
        <div class="workspace-label"><span class="workspace-avatar">AF</span><div>Demo workspace<small>Local environment</small></div><span class="live-dot"></span></div>
        <div class="nav-caption">WORKSPACE</div>
        <button v-for="item in nav.filter(n=>n.id==='architecture'?true:n.id==='admin'?adminAccess:(!session.authenticated||((n.id==='merchant'||n.id==='feeds')?merchantAccess:publisherAccess)))" :key="item.id" :class="['nav-item',{selected:tab===item.id}]" @click="navigate(item.id)"><span class="nav-icon">{{ item.icon }}</span><span>{{ item.title }}<small>{{ item.sub }}</small></span></button>
        <div class="side-bottom"><div class="nav-caption">CONNECTION</div><button class="nav-item" @click="credentials=true; drawer=false"><span class="nav-icon">⚿</span><span>API credentials<small>{{ publisherKey || merchantKey ? 'Configured in this session' : 'Connect your workspace' }}</small></span></button><div class="side-note"><span class="live-dot"></span> Synthetic data only<br><small>AffiliateFlow · Engineering demo</small></div></div>
      </aside>
      <div v-if="drawer" class="mobile-overlay" @click="drawer=false"></div>
      <main class="main-shell">
        <header class="topbar"><button class="menu-button" aria-label="Toggle navigation" @click="drawer=!drawer">☰</button><div class="breadcrumbs">Workspace <span>/</span> <strong>{{ page.title }}</strong></div><div class="top-actions"><v-btn class="theme-toggle" variant="text" size="small" :aria-label="darkMode ? 'Activer le mode clair' : 'Activer le mode sombre'" :aria-pressed="darkMode" @click="toggleTheme">{{ darkMode ? '☀' : '☾' }}</v-btn><span class="environment"><span class="live-dot"></span> Local demo</span><v-btn v-if="session.authenticated" variant="outlined" size="small" @click="logout">Sign out</v-btn><v-btn v-else color="primary" size="small" @click="login">Sign in with SSO</v-btn><v-btn v-if="!session.authenticated" variant="text" size="small" @click="credentials=true">API key</v-btn><span class="profile-avatar">AF</span></div></header>
        <div class="content">
          <div class="page-heading"><div><div class="eyebrow">AFFILIATEFLOW / {{ tab.toUpperCase() }}</div><h1>{{ page.title }}</h1><p>{{ tab==='catalog' ? 'Discover products, compare merchant prices and create affiliate links.' : tab==='publisher' ? 'Understand click quality and track your publisher earnings.' : tab==='feeds' ? 'Upload and monitor your merchant product feeds.' : tab==='admin' ? 'Monitor platform operations and financial activity across all tenants.' : tab==='architecture' ? 'Découvre les services, l’infrastructure et les scénarios métier.' : 'Manage advertising budgets, campaign lifecycle and CPC performance.' }}</p></div><v-btn v-if="tab!=='catalog' && tab!=='admin' && tab!=='feeds' && tab!=='architecture'" color="primary" :disabled="busy || (tab==='publisher'?!publisherAccess:!merchantAccess)" @click="report(tab==='publisher'?'publisher':'merchant')">Refresh report ↗</v-btn></div>
          <v-alert v-if="error" type="error" variant="tonal" closable class="mb-5" @click:close="error=''">{{ error }}</v-alert>
          <v-alert v-if="success" type="success" variant="tonal" class="mb-5">{{ success }}</v-alert>
          <v-progress-linear v-if="busy" indeterminate color="primary" class="mb-4"/>
          <template v-if="tab==='catalog'">
            <section class="hero"><div><div class="hero-kicker">PRODUCT INTELLIGENCE</div><h2>Find the right offer.<br>Make every click count.</h2><p>Search across merchant catalogs, discover competitive pricing and build tracked links in one workspace.</p><div class="hero-tags"><span>Full-text search</span><span>EAN comparison</span><span>CPC tracking</span></div></div><div class="hero-art" aria-hidden="true"><div class="orbit o1"></div><div class="orbit o2"></div><div class="art-card art-one"><small>PRODUCT DISCOVERY</small><b>Search & compare</b><div class="art-line"></div><div class="art-line short"></div></div><div class="art-card art-two"><span>↗</span><div><small>TRACKING</small><b>Performance</b></div></div></div></section>
            <section class="panel search-panel"><div class="panel-heading"><div><h2>Explore the catalog</h2><p>Search by product title or EAN.</p></div><v-switch v-model="advanced" label="Advanced search" color="primary" hide-details density="compact" /></div>
              <form class="search-grid" @submit.prevent="search()"><v-text-field v-model="query" label="Search products or EAN" placeholder="e.g. smartphone" hide-details clearable/><v-text-field v-model="maxPrice" label="Max price (€)" type="number" min="0" hide-details/><v-btn type="submit" color="primary" size="large" :loading="busy" :disabled="!publisherAccess">Search ↗</v-btn></form>
              <div class="filter-grid"><v-select v-if="merchantFacets.length" v-model="merchantFilter" :items="merchantFacets.map(f=>({title:f.key.slice(0,8)+' · '+f.doc_count+' offers',value:f.key}))" label="Merchant filter" clearable hide-details/><v-text-field v-model="campaignId" label="Campaign UUID for tracking" hide-details/><span class="muted small">Tracking links require an active campaign belonging to the offer's merchant.</span></div>
              <div v-if="!publisherAccess" class="connect-hint">Connect a publisher API key to discover live catalog data. <button @click="credentials=true">Connect now →</button></div>
            </section>
            <div class="section-heading"><div><h2>{{ searched ? 'Search results' : 'Product catalog' }}</h2><p>{{ searched ? offers.length+' offers on this page' : 'Run a search to load live offers' }}</p></div><span class="pill">{{ advanced ? 'Elasticsearch' : 'PostgreSQL' }} · Price ascending</span></div>
            <div v-if="offers.length" class="product-grid"><article v-for="offer in offers" :key="offer.offer_id" class="product-card"><div class="product-visual"><span class="product-code">{{ offer.ean ? 'EAN VERIFIED FORMAT' : 'CATALOG OFFER' }}</span><svg viewBox="0 0 100 80" aria-hidden="true"><path v-if="/phone/i.test(offer.title)" d="M37 5H63Q69 5 69 11V69Q69 75 63 75H37Q31 75 31 69V11Q31 5 37 5Z M43 12H57 M45 67H55"/><path v-else-if="/laptop/i.test(offer.title)" d="M20 13H80V57H20Z M20 57L10 68H90L80 57 M43 62H57"/><path v-else-if="/headphone/i.test(offer.title)" d="M20 46V36A30 30 0 0 1 80 36V46 M20 43H31V67H20Q15 67 15 62V48Q15 43 20 43Z M80 43H69V67H80Q85 67 85 62V48Q85 43 80 43Z"/><path v-else d="M20 25L50 10L80 25V60L50 75L20 60Z M20 25L50 40L80 25 M50 40V75"/></svg><span class="visual-caption">Product illustration</span></div><div class="product-body"><div class="muted small">Merchant · {{ offer.merchant_id.slice(0,8) }}</div><h3>{{ offer.title }}</h3><div class="price">{{ money(offer.price_minor) }}</div><div class="muted small">EAN {{ offer.ean || 'Not provided' }}</div><div class="product-actions"><v-btn variant="outlined" :disabled="!offer.ean || busy" @click="compare(offer)">Compare</v-btn><v-btn color="primary" :disabled="busy || !campaignId" @click="generate(offer)">Create link</v-btn></div><v-btn v-if="links[offer.offer_id]" block variant="tonal" class="mt-3" :href="links[offer.offer_id]" target="_blank" rel="noopener noreferrer">Visit merchant ↗</v-btn></div></article></div>
            <div v-else class="empty-state"><div class="empty-symbol">◈</div><h3>{{ searched ? 'No matching offers' : 'Your next discovery starts here' }}</h3><p>{{ searched ? 'Try another search or remove filters.' : 'Connect your API key and search the live catalog.' }}</p></div>
            <div v-if="searched" class="pagination"><v-btn variant="outlined" :disabled="busy || offset===0" @click="search(Math.max(0,offset-20))">Previous</v-btn><span>Page {{ Math.floor(offset/20)+1 }}</span><v-btn variant="outlined" :disabled="busy || offers.length<20" @click="search(offset+20)">Next</v-btn></div>
          </template>
          <template v-else-if="tab==='architecture'"><ArchitectureExplorer/></template>
          <template v-else-if="tab==='feeds'"><FeedStudio :api-key="merchantKey" :enabled="merchantAccess"/></template>
          <template v-else-if="tab==='admin' && adminAccess">
            <section class="hero"><div><div class="hero-kicker">PLATFORM OPERATIONS</div><h2>Control center.<br>Complete visibility.</h2><p>Monitor synthetic affiliate activity, financial settlement and operational queues across tenants.</p><div class="hero-tags"><span>Restricted access</span><span>Read-only oversight</span><span>Audit trail</span></div></div></section>
            <div class="section-heading"><div><h2>Platform overview</h2><p>All-time totals · live PostgreSQL data</p></div><v-btn color="primary" :disabled="busy" @click="loadAdmin">Refresh dashboard ↗</v-btn></div>
            <div class="metric-grid"><section v-for="m in adminMetrics" :key="m.label" class="panel metric"><div class="metric-icon">▦</div><p>{{ m.label }}</p><strong>{{ m.value ?? '—' }}</strong><small>Platform total</small></section></div>
            <PerformanceAnalytics role="admin" :rows="adminAnalytics?.daily||[]" :fraud="adminAnalytics?.fraud||[]" :campaign-groups="adminAnalytics?.campaigns||[]" :feed-groups="adminAnalytics?.feeds||[]" :loaded="!!adminAnalytics"/>
            <WarehouseAnalytics/>
            <RiskIntelligence/>
            <section class="panel mt-6"><div class="panel-heading"><div><h2>Financial reconciliation</h2><p>Settled synthetic CPC transactions</p></div></div><div class="comparison-kpis"><div v-for="key in ['charge_minor','publisher_minor','platform_minor']" :key="key"><small>{{ key==='charge_minor'?'Merchant spend':key==='publisher_minor'?'Publisher earnings':'Platform gross revenue' }}</small><strong>{{ adminOverview[key]===undefined?'—':money(adminOverview[key]!) }}</strong></div></div></section>
            <section class="panel mt-6"><div class="panel-heading"><div><h2>Processing queues</h2><p>Pending database work, not service health probes</p></div></div><div class="metric-grid"><div v-for="key in ['catalog_pending','tracking_pending','revenue_pending','index_pending']" :key="key" class="metric"><p>{{ key.replace('_',' ') }}</p><strong>{{ adminOverview[key]??'—' }}</strong></div></div></section>
            <section class="panel mt-6"><div class="panel-heading"><div><h2>Operations explorer</h2><p>Up to 100 records per section · read only</p></div></div><div class="status-actions mb-5"><v-btn v-for="section in adminSections" :key="section" :variant="adminSection===section?'flat':'outlined'" :color="adminSection===section?'primary':undefined" :disabled="busy" @click="selectAdmin(section)">{{ section }}</v-btn></div><v-table v-if="adminRows.length"><thead><tr><th v-for="key in adminColumns" :key="key">{{ key.replaceAll('_',' ') }}</th></tr></thead><tbody><tr v-for="(row,i) in adminRows" :key="i"><td v-for="key in adminColumns" :key="key">{{ displayAdmin(key,row[key]) }}</td></tr></tbody></v-table><p v-else class="empty-inline">No records loaded for this section.</p></section>
          </template>
          <template v-else-if="tab==='publisher'">
            <div class="metric-grid"><section v-for="m in metrics" :key="m.label" class="panel metric"><div class="metric-icon">↗</div><p>{{ m.label }}</p><strong>{{ m.value }}</strong><small>Reporting period · UTC</small></section></div>
            <div class="mt-4"><v-chip size="small" :color="publisherLive?'success':undefined">{{publisherLive?'Live via Mercure':'Periodic refresh'}}</v-chip></div>
            <PerformanceAnalytics role="publisher" :rows="publisherReport" :loaded="reportLoaded.publisher"/>
            <ReportDownloads role="publisher" :api-key="publisherKey" :enabled="publisherAccess"/>
            <section class="panel mt-6"><div class="panel-heading"><div><h2>Daily performance</h2><p>Recorded, validated and settled click events.</p></div><span class="pill">Live report</span></div><div v-if="publisherReport.length" class="bar-report"><div v-for="row in publisherReport.slice().reverse()" :key="row.day" class="bar-row"><span>{{ row.day }}</span><div class="bar-track"><div :style="{width: Math.min(100,Number(row.recorded)/Math.max(1,...publisherReport.map(r=>Number(r.recorded)))*100)+'%'}"></div></div><b>{{ row.recorded }}</b></div></div><p v-else class="empty-inline">Connect a publisher key and refresh the report.</p><v-table><thead><tr><th>UTC day</th><th>Recorded</th><th>Validated</th><th>Rejected</th><th>Settled</th><th>Unfunded</th><th>Earnings</th></tr></thead><tbody><tr v-for="row in publisherReport" :key="row.day"><td>{{ row.day }}</td><td>{{ row.recorded }}</td><td>{{ row.validated }}</td><td>{{ row.rejected }}</td><td>{{ row.settled }}</td><td>{{ row.unfunded }}</td><td class="table-money">{{ money(row.amount_minor) }}</td></tr></tbody></v-table></section>
          </template>
          <template v-else>
            <div class="metric-grid merchant-metrics"><section class="panel metric"><p>Advertising spend</p><strong>{{ money(total(merchantReport,'amount_minor')) }}</strong><small>Reported spend</small></section><section class="panel metric"><p>Campaign balance</p><strong>{{ campaign ? money(campaign.balance_minor) : '—' }}</strong><small>Selected campaign</small></section><section class="panel metric"><p>Settled clicks</p><strong>{{ total(merchantReport,'settled') }}</strong><small>Reporting period</small></section></div>
            <div class="mt-4"><v-chip size="small" :color="merchantLive?'success':undefined">{{merchantLive?'Live via Mercure':'Periodic refresh'}}</v-chip></div>
            <PerformanceAnalytics role="merchant" :rows="merchantReport" :campaigns="campaigns" :loaded="reportLoaded.merchant"/>
            <ReportDownloads role="merchant" :api-key="merchantKey" :enabled="merchantAccess"/>
            <WebhookStudio :api-key="merchantKey" :enabled="merchantAccess"/>
            <div class="merchant-grid"><section class="panel"><div class="panel-heading"><div><h2>Campaign management</h2><p>Manage your existing campaign lifecycle.</p></div><v-btn variant="outlined" :disabled="busy || !merchantAccess" @click="listCampaigns">Load list</v-btn></div><v-select v-if="campaigns.length" v-model="campaignId" :items="campaigns" item-title="name" item-value="id" label="Choose campaign"/><v-text-field v-model="campaignId" label="Campaign UUID"/><v-btn color="primary" :disabled="busy || !merchantAccess || !campaignId" @click="loadCampaign">Load campaign</v-btn><div v-if="campaign" class="campaign-summary"><div><h3>{{ campaign.name }}</h3><small>Event version {{ campaign.stream_version }}</small></div><span class="pill">{{ campaign.status }}</span><strong>{{ money(campaign.balance_minor) }}</strong></div><div class="fund-grid mt-5"><v-text-field v-model="deposit" label="Deposit (cents)" type="number" hide-details/><v-btn :disabled="busy || !merchantAccess || !campaignId" @click="fund">Fund budget</v-btn></div><div class="mt-4 status-actions"><v-btn v-for="status in ['active','paused','closed']" :key="status" variant="outlined" :disabled="busy || !merchantAccess || !campaignId" @click="changeStatus(status)">{{ status }}</v-btn></div></section><section class="panel"><div class="panel-heading"><div><h2>New campaign</h2><p>Set your CPC and publisher share.</p></div></div><v-text-field v-model="name" label="Campaign name"/><v-text-field v-model="cpc" label="CPC (cents)" type="number"/><v-text-field v-model="share" label="Publisher share (cents)" type="number"/><v-btn color="primary" block :disabled="busy || !merchantAccess" @click="createCampaign">Create campaign ↗</v-btn></section></div>
            <section class="panel mt-6"><div class="panel-heading"><div><h2>Advertising performance</h2><p>Daily click and spend breakdown.</p></div></div><v-table><thead><tr><th>UTC day</th><th>Recorded</th><th>Rejected</th><th>Settled</th><th>Spend</th></tr></thead><tbody><tr v-for="row in merchantReport" :key="row.day"><td>{{ row.day }}</td><td>{{ row.recorded }}</td><td>{{ row.rejected }}</td><td>{{ row.settled }}</td><td>{{ money(row.amount_minor) }}</td></tr></tbody></v-table><p v-if="!merchantReport.length" class="empty-inline">Refresh the merchant report to see data.</p></section>
          </template>
          <footer>AffiliateFlow <span>·</span> Synthetic affiliate commerce platform <span>·</span> Live API data, no real payments</footer>
        </div>
      </main>
    </div>
    <v-dialog v-model="credentials" max-width="540"><v-card class="dialog-card"><div class="panel-heading"><div><div class="eyebrow">WORKSPACE ACCESS</div><h2>Connect your API</h2><p>Use your local demo credentials.</p></div><v-btn variant="text" @click="credentials=false">Close</v-btn></div><v-text-field v-model="publisherKey" type="password" label="Publisher API key" autocomplete="off"/><v-text-field v-model="merchantKey" type="password" label="Merchant API key" autocomplete="off"/><p class="muted small">Keys stay in page memory. Reloading clears them. No production credentials.</p><v-btn color="primary" block class="mt-5" @click="credentials=false">Done</v-btn></v-card></v-dialog>
    <v-dialog v-model="detailOpen" max-width="900" scrollable><v-card v-if="comparison" class="dialog-card"><div class="panel-heading"><div><div class="eyebrow">PRODUCT COMPARISON</div><h2>{{ comparison.items[0]?.title || comparison.ean }}</h2><p>EAN {{ comparison.ean }} · {{ comparison.merchantCount }} merchants</p></div><v-btn variant="text" @click="detailOpen=false">Close</v-btn></div><v-card-text class="pa-0"><div class="comparison-kpis"><div><small>Lowest offer</small><strong>{{ comparison.minPriceMinor===null?'—':money(comparison.minPriceMinor) }}</strong></div><div><small>Potential savings</small><strong>{{ money(Number(comparison.maxPriceMinor)-Number(comparison.minPriceMinor)) }}</strong></div></div><div v-for="(offer,index) in comparison.items" :key="offer.offer_id" class="comparison-row"><div><strong>{{ offer.merchant_name }}</strong><small>{{ offer.merchant_id.slice(0,8) }}</small></div><span v-if="index===0" class="pill best">Lowest price</span><b>{{ money(offer.price_minor) }}</b><v-btn size="small" :disabled="busy || !campaignId" @click="generate(offer)">Create link</v-btn><v-btn v-if="links[offer.offer_id]" size="small" :href="links[offer.offer_id]" target="_blank" rel="noopener noreferrer">Visit ↗</v-btn></div><h3 class="mt-6 mb-2">Price history</h3><p class="muted small mb-4">Actual catalog snapshots · last 90 days · up to 500 records</p><div v-for="group in historyGroups" :key="group[0]?.offer_id" class="history-group"><strong>{{ group[0]?.merchant_name }} · {{ group[0]?.merchant_id.slice(0,8) }}</strong><div v-for="point in group" :key="point.version" class="history-row"><small>{{ point.observed_at.slice(0,10) }} · v{{ point.version }}</small><div class="bar-track"><div :style="{width:Number(point.price_minor)/historyMax*100+'%'}"></div></div><b>{{ money(point.price_minor) }}</b></div></div><p v-if="!history.length" class="muted">No price snapshots available.</p></v-card-text></v-card></v-dialog>
  </v-app>
</template>
<style src="./assets/workspace.css"></style>
