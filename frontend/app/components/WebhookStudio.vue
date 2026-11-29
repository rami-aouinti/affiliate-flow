<script setup lang="ts">
type Endpoint={id:string;url:string;enabled:boolean}
type Delivery={id:string;status:string;attempts:number;last_http_status:number|null;last_error:string|null;next_attempt_at:string}
const props=defineProps<{apiKey:string;enabled:boolean}>()
const endpoints=ref<Endpoint[]>([]), deliveries=ref<Delivery[]>([])
const url=ref(''),secret=ref(''),error=ref(''),busy=ref(false)
const headers=computed(()=>({'X-Api-Key':props.apiKey}))
let generation=0
async function refresh(){if(!props.enabled)return;const g=generation;try{const r=await $fetch<{endpoints:Endpoint[];deliveries:Delivery[]}>('/api/backend/webhooks',{headers:headers.value});if(g===generation){endpoints.value=r.endpoints;deliveries.value=r.deliveries}}catch{if(g===generation)error.value='Unable to load webhook activity.'}}
async function create(){if(busy.value||!props.enabled)return;const g=generation;busy.value=true;secret.value='';error.value='';try{const r=await $fetch<{secret:string}>('/api/backend/webhooks',{method:'POST',headers:headers.value,body:{url:url.value}});if(g===generation){secret.value=r.secret;url.value='';await refresh()}}catch{if(g===generation)error.value='Use an operator-approved public HTTPS endpoint.'}finally{busy.value=false}}
async function pause(id:string){try{await $fetch('/api/backend/webhooks/'+id+'/pause',{method:'POST',headers:headers.value,body:{}});await refresh()}catch{error.value='Unable to pause endpoint.'}}
onMounted(()=>void refresh())
watch(()=>[props.apiKey,props.enabled],()=>{generation++;endpoints.value=[];deliveries.value=[];secret.value='';void refresh()})
onUnmounted(()=>{generation++;secret.value=''})
</script>
<template>
<section class="panel mt-6"><div class="panel-heading"><div><div class="eyebrow">DEVELOPER TOOLS / WEBHOOKS</div><h2>Event integrations</h2><p>Receive signed settlement events in your own systems.</p></div><v-btn variant="outlined" @click="refresh">Refresh</v-btn></div>
<div class="comparison-kpis"><div><small>Active endpoints</small><strong>{{endpoints.filter(e=>e.enabled).length}}</strong></div><div><small>Delivered · recent 100</small><strong>{{deliveries.filter(d=>d.status==='delivered').length}}</strong></div><div><small>Dead · recent 100</small><strong>{{deliveries.filter(d=>d.status==='dead').length}}</strong></div></div>
<v-alert v-if="error" type="error" variant="tonal" class="mt-4">{{error}}</v-alert>
<form class="mt-4 d-flex flex-wrap ga-3 align-center" @submit.prevent="create"><v-text-field v-model="url" label="Approved HTTPS endpoint" hide-details required/><v-btn type="submit" color="primary" :disabled="!enabled||!url" :loading="busy">Add endpoint</v-btn></form>
<v-alert v-if="secret" type="warning" variant="tonal" class="mt-4"><strong>Copy this signing secret now. It is shown only once.</strong><p style="overflow-wrap:anywhere;user-select:all">{{secret}}</p><v-btn size="small" variant="text" @click="secret=''">Dismiss</v-btn></v-alert>
<div v-for="e in endpoints" :key="e.id" class="d-flex align-center ga-3 mt-4 flex-wrap"><v-icon icon="mdi-webhook" color="primary"/><span style="overflow-wrap:anywhere;flex:1">{{e.url}}</span><v-chip size="small" :color="e.enabled?'success':undefined">{{e.enabled?'Active':'Paused'}}</v-chip><v-btn size="small" variant="text" :disabled="!e.enabled" @click="pause(e.id)">Pause</v-btn></div>
<h3 class="mt-6 mb-3">Delivery history</h3><v-table><thead><tr><th>Delivery</th><th>Status</th><th>Attempts</th><th>HTTP</th><th>Last error</th></tr></thead><tbody><tr v-for="d in deliveries" :key="d.id"><td>{{d.id.slice(0,8)}}</td><td><v-chip size="small" :color="d.status==='delivered'?'success':d.status==='dead'?'error':'warning'">{{d.status}}</v-chip></td><td>{{d.attempts}}</td><td>{{d.last_http_status??'—'}}</td><td>{{d.last_error??'—'}}</td></tr></tbody></v-table><p v-if="!deliveries.length" class="empty-inline">No settlement deliveries yet.</p></section>
</template>
