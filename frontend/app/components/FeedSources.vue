<script setup lang="ts">
type Source={id:string;name:string;url:string;format:string;interval_minutes:number;enabled:boolean;next_run_at:string;last_run_at:string|null;last_job_id:string|null;last_error:string|null}
const props=defineProps<{apiKey:string;enabled:boolean}>()
const sources=ref<Source[]>([])
const name=ref('')
const url=ref('')
const format=ref('csv')
const interval=ref(60)
const busy=ref(false)
const error=ref('')
const notice=ref('')
const expanded=ref(false)
const headers=computed(()=>({'X-Api-Key':props.apiKey}))
const intervals=[{title:'Every 15 minutes',value:15},{title:'Every hour',value:60},{title:'Every 6 hours',value:360},{title:'Daily',value:1440}]
function date(value:string|null){return value?new Date(value).toLocaleString():'—'}
function detail(e:unknown){const x=e as {data?:{data?:{detail?:string};detail?:string}};return x.data?.data?.detail||x.data?.detail||'Request failed. Verify merchant access.'}
async function refresh(){if(!props.enabled||busy.value)return;try{sources.value=(await $fetch<{items:Source[]}>('/api/backend/feed-sources',{headers:headers.value})).items}catch(e){error.value=detail(e)}}
async function save(){busy.value=true;error.value='';notice.value='';try{await $fetch('/api/backend/feed-sources',{method:'POST',headers:headers.value,body:{name:name.value,url:url.value,format:format.value,intervalMinutes:interval.value}});name.value='';url.value='';expanded.value=false;notice.value='Source created. First run is due now.'}catch(e){error.value=detail(e)}finally{busy.value=false;await refresh()}}
async function action(source:Source,op:string){busy.value=true;error.value='';notice.value='';try{await $fetch('/api/backend/feed-sources/'+source.id+'/'+op,{method:'POST',headers:headers.value,body:{}});notice.value=op==='run'?'Import scheduled for the next worker cycle.':'Source updated.'}catch(e){error.value=detail(e)}finally{busy.value=false;await refresh()}}
let timer:ReturnType<typeof setInterval>|undefined
onMounted(()=>{void refresh();timer=setInterval(()=>void refresh(),10000)})
onUnmounted(()=>{if(timer)clearInterval(timer)})
watch(()=>[props.enabled,props.apiKey],()=>{sources.value=[];void refresh()})
</script>
<template>
  <section class="panel mt-6">
    <div class="panel-heading"><div><div class="eyebrow">AUTOMATION / SOURCES</div><h2>Scheduled integrations</h2><p>Connect approved HTTPS catalogs and automate recurring imports.</p></div><v-btn color="primary" :disabled="!enabled" @click="expanded=!expanded">{{expanded?'Cancel':'+ Add source'}}</v-btn></div>
    <div class="source-summary"><div><small>Connected sources</small><strong>{{sources.length}}</strong></div><div><small>Active schedules</small><strong>{{sources.filter(s=>s.enabled).length}}</strong></div><div><small>Fetch errors</small><strong>{{sources.filter(s=>s.last_error).length}}</strong></div></div>
    <v-alert v-if="error" type="error" variant="tonal" class="mt-4">{{error}}</v-alert><v-alert v-if="notice" type="success" variant="tonal" class="mt-4">{{notice}}</v-alert>
    <form v-if="expanded" class="source-form" @submit.prevent="save"><h3>New integration</h3><p class="muted small mb-4">The host must be approved by a platform operator. No credentials or query parameters in URLs.</p><v-text-field v-model="name" label="Source name" maxlength="120" required/><v-text-field v-model="url" label="HTTPS feed URL" placeholder="https://approved-host.example/catalog.csv" required/><div class="source-fields"><v-select v-model="format" :items="['csv','xml','json']" label="Format"/><v-select v-model="interval" :items="intervals" label="Frequency"/></div><v-btn type="submit" color="primary" :loading="busy" :disabled="!enabled||!name||!url">Create integration</v-btn></form>
    <div v-for="source in sources" :key="source.id" class="source-card"><div class="source-top"><div class="source-icon">↻</div><div class="source-info"><h3>{{source.name}}</h3><p>{{source.url}}</p></div><v-chip size="small" :color="source.enabled?'success':undefined">{{source.enabled?'Active':'Paused'}}</v-chip></div><div class="source-meta"><div><small>Frequency</small><b>{{intervals.find(i=>i.value===Number(source.interval_minutes))?.title}}</b></div><div><small>Last fetch</small><b>{{date(source.last_run_at)}}</b></div><div><small>Next run</small><b>{{source.enabled?date(source.next_run_at):'Paused'}}</b></div></div><p v-if="source.last_error" class="source-error">{{source.last_error}}</p><div class="source-actions"><span class="pill">{{source.format.toUpperCase()}}</span><v-btn size="small" variant="outlined" :disabled="busy||!source.enabled" @click="action(source,'run')">Run now</v-btn><v-btn size="small" variant="text" :disabled="busy" @click="action(source,source.enabled?'pause':'resume')">{{source.enabled?'Pause':'Resume'}}</v-btn></div></div>
    <p v-if="!sources.length" class="empty-inline">No integrations configured. Add a source to start recurring imports.</p>
  </section>
</template>
<style scoped>
.source-summary,.source-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.source-summary>div{padding:16px;background:#eff7f5;border-radius:9px}.source-summary small,.source-meta small{display:block;color:#718096;font-size:11px}.source-summary strong{display:block;font-size:25px;color:#087e70;margin-top:5px}.source-form{margin-top:20px;padding:20px;border:1px solid #dfe9e7;border-radius:12px}.source-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px}.source-card{margin-top:16px;padding:18px;border:1px solid #e1e6ee;border-radius:12px}.source-top{display:flex;align-items:center;gap:12px}.source-icon{background:#e5f5ee;color:#087e70;width:42px;height:42px;border-radius:10px;display:grid;place-items:center;font-size:24px;flex:none}.source-info{flex:1;min-width:0}.source-info h3{font-size:15px}.source-info p{font-size:11px;color:#718096;overflow-wrap:anywhere}.source-meta{margin-top:18px}.source-meta b{font-size:12px}.source-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:15px}.source-actions .pill{margin-right:auto}.source-error{color:#a52b35;font-size:12px;margin-top:10px}@media(max-width:600px){.source-summary,.source-meta,.source-fields{grid-template-columns:1fr}.source-top{flex-wrap:wrap}}
</style>
