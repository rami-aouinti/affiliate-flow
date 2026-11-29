<script setup lang="ts">
type Offer = { offer_id: string; merchant_id: string; title: string; ean: string | null; price_minor: number; currency: string }
type Campaign = { id: string; name: string; status: string; balance_minor: number | string; cpc_minor: number; publisher_minor: number; stream_version: number }
type Daily = { day: string; recorded: string; validated: string; rejected: string; settled: string; unfunded: string; amount_minor: string }
const tab = ref('catalog')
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
  const result = await api<{ items: Offer[] }>('offers', publisherKey.value, { query: filters })
  offers.value = result.items; offset.value = start; links.value = {}
}) }
function generate(offer: Offer) { return run(async () => {
  const result = await api<{ path: string }>('tracking-links', publisherKey.value, { method: 'POST', body: { offerId: offer.offer_id, campaignId: campaignId.value } })
  links.value[offer.offer_id] = result.path
}) }
function report(role: 'publisher' | 'merchant') { return run(async () => {
  const result = await api<{ items: Daily[] }>('reports/daily', role === 'publisher' ? publisherKey.value : merchantKey.value, { query: { role } })
  if (role === 'publisher') publisherReport.value = result.items
  else merchantReport.value = result.items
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
watch(publisherKey, () => { offers.value = []; publisherReport.value = []; links.value = {} })
watch(merchantKey, () => { campaigns.value = []; campaign.value = null; merchantReport.value = []; depositKey.value = '' })
watch(campaignId, () => { links.value = {}; campaign.value = null; depositKey.value = '' })
</script>
<template>
  <v-app>
    <v-app-bar color="primary" flat><v-app-bar-title>AffiliateFlow <small class="ml-3 font-weight-light">Local demo</small></v-app-bar-title></v-app-bar>
    <v-main>
      <v-container class="py-8" style="max-width: 1160px">
        <h1 class="text-h4 font-weight-bold mb-2">Affiliate workspace</h1>
        <p class="text-medium-emphasis mb-6">Catalog, campaigns and performance — live Symfony API data.</p>
        <v-card class="mb-5" variant="outlined">
          <v-card-text>
            <v-row><v-col cols="12" md="6"><v-text-field v-model="publisherKey" type="password" label="Publisher API key" autocomplete="off" hide-details /></v-col><v-col cols="12" md="6"><v-text-field v-model="merchantKey" type="password" label="Merchant API key" autocomplete="off" hide-details /></v-col></v-row>
            <p class="text-caption mt-3">Keys remain in page memory for this local demo. Refreshing clears them. No production credentials.</p>
          </v-card-text>
        </v-card>
        <v-tabs v-model="tab" color="primary" class="mb-5"><v-tab value="catalog">Product catalog</v-tab><v-tab value="publisher">Publisher</v-tab><v-tab value="merchant">Merchant</v-tab></v-tabs>
        <v-alert v-if="error" type="error" class="mb-4">{{ error }}</v-alert>
        <v-alert v-if="success" type="success" class="mb-4">{{ success }}</v-alert>
        <v-progress-linear v-if="busy" indeterminate color="primary" class="mb-4" />
        <v-window v-model="tab">
          <v-window-item value="catalog">
            <v-card class="mb-4"><v-card-text><v-row align="center"><v-col cols="12" md="5"><v-text-field v-model="query" label="Title or EAN" hide-details /></v-col><v-col cols="12" md="3"><v-text-field v-model="maxPrice" type="number" label="Maximum price (€)" hide-details /></v-col><v-col><v-btn color="primary" :disabled="busy || !publisherKey" @click="search()">Search</v-btn></v-col></v-row><v-text-field v-model="campaignId" label="Active campaign UUID for tracking" class="mt-4" hide-details /></v-card-text></v-card>
            <v-row><v-col v-for="offer in offers" :key="offer.offer_id" cols="12" sm="6" md="4"><v-card height="100%"><v-card-text><div class="text-overline">Catalog offer</div><h2 class="text-h6">{{ offer.title }}</h2><p class="text-caption">{{ offer.ean || 'No EAN' }}</p><div class="text-h4 font-weight-bold mt-4">{{ money(offer.price_minor) }}</div><p class="text-caption mt-2">Merchant: {{ offer.merchant_id }}</p></v-card-text><v-card-actions><v-btn :disabled="busy || !campaignId" color="primary" @click="generate(offer)">Create link</v-btn><v-btn v-if="links[offer.offer_id]" :href="links[offer.offer_id]" target="_blank" rel="noopener noreferrer">Visit merchant</v-btn></v-card-actions></v-card></v-col></v-row>
            <p v-if="!offers.length" class="pa-6 text-medium-emphasis">Enter a publisher key and search to load offers.</p>
            <v-btn :disabled="busy || offset === 0" @click="search(Math.max(0, offset - 20))">Previous</v-btn> <v-btn :disabled="busy || offers.length < 20" @click="search(offset + 20)">Next</v-btn>
          </v-window-item>
          <v-window-item value="publisher">
            <v-btn color="primary" :disabled="busy || !publisherKey" @click="report('publisher')">Load publisher report</v-btn>
            <v-row class="my-4"><v-col cols="6" md="3" v-for="field in ['recorded','validated','settled'] as const" :key="field"><v-card class="pa-4"><div class="text-caption">{{ field }}</div><div class="text-h4">{{ total(publisherReport, field) }}</div></v-card></v-col><v-col cols="6" md="3"><v-card class="pa-4"><div class="text-caption">Earnings</div><div class="text-h4">{{ money(total(publisherReport, 'amount_minor')) }}</div></v-card></v-col></v-row>
            <v-table><thead><tr><th>UTC day</th><th>Recorded</th><th>Validated</th><th>Rejected</th><th>Settled</th><th>Unfunded</th><th>Earnings</th></tr></thead><tbody><tr v-for="row in publisherReport" :key="row.day"><td>{{ row.day }}</td><td>{{ row.recorded }}</td><td>{{ row.validated }}</td><td>{{ row.rejected }}</td><td>{{ row.settled }}</td><td>{{ row.unfunded }}</td><td>{{ money(row.amount_minor) }}</td></tr></tbody></v-table>
          </v-window-item>
          <v-window-item value="merchant">
            <v-card class="pa-4 mb-4"><h2 class="text-h6 mb-3">Campaign management</h2><v-btn :disabled="busy || !merchantKey" @click="listCampaigns">List campaigns</v-btn><v-select v-if="campaigns.length" v-model="campaignId" :items="campaigns" item-title="name" item-value="id" label="Choose campaign" class="mt-3" /><v-text-field v-model="campaignId" label="Campaign UUID" class="mt-3"/><v-btn color="primary" :disabled="busy || !merchantKey || !campaignId" @click="loadCampaign">Load campaign</v-btn><div v-if="campaign" class="my-4"><h3>{{ campaign.name }}</h3><div class="text-h4">{{ money(campaign.balance_minor) }}</div><p>{{ campaign.status }} · Event version {{ campaign.stream_version }}</p></div><v-row class="mt-3"><v-col><v-text-field v-model="deposit" label="Deposit (cents)" type="number"/></v-col><v-col><v-btn :disabled="busy || !merchantKey || !campaignId" @click="fund">Fund demo budget</v-btn></v-col></v-row><v-btn v-for="status in ['active','paused','closed']" :key="status" class="mr-2" :disabled="busy || !merchantKey || !campaignId" @click="changeStatus(status)">{{ status }}</v-btn></v-card>
            <v-card class="pa-4 mb-4"><h2 class="text-h6 mb-3">New campaign</h2><v-text-field v-model="name" label="Campaign name"/><v-row><v-col><v-text-field v-model="cpc" label="CPC (cents)" type="number"/></v-col><v-col><v-text-field v-model="share" label="Publisher share (cents)" type="number"/></v-col></v-row><v-btn color="primary" :disabled="busy || !merchantKey" @click="createCampaign">Create campaign</v-btn></v-card>
            <v-btn :disabled="busy || !merchantKey" color="primary" @click="report('merchant')">Load merchant report</v-btn><v-card class="pa-4 my-4"><div class="text-caption">Advertising spend</div><div class="text-h4">{{ money(total(merchantReport, 'amount_minor')) }}</div></v-card><v-table><thead><tr><th>UTC day</th><th>Recorded</th><th>Settled</th><th>Spend</th></tr></thead><tbody><tr v-for="row in merchantReport" :key="row.day"><td>{{ row.day }}</td><td>{{ row.recorded }}</td><td>{{ row.settled }}</td><td>{{ money(row.amount_minor) }}</td></tr></tbody></v-table>
          </v-window-item>
        </v-window>
      </v-container>
    </v-main>
  </v-app>
</template>
