<script setup lang="ts">
import { storeToRefs } from 'pinia'
import { useFeedStore, type FeedJob as Job } from '../stores/feed'
const props=defineProps<{apiKey:string;enabled:boolean}>()
const store=useFeedStore()
const {jobs}=storeToRefs(store)
const file=ref<File|null>(null)
const picker=ref<HTMLInputElement|null>(null)
const dragging=ref(false)
const busy=ref(false)
const error=ref('')
const notice=ref('')
const selected=ref<Job|null>(null)
const headers=computed(()=>({'X-Api-Key':props.apiKey}))
const queued=computed(()=>jobs.value.filter(j=>j.status==='queued').length)
const accepted=computed(()=>jobs.value.reduce((sum,j)=>sum+Number(j.accepted),0))
const rejected=computed(()=>jobs.value.reduce((sum,j)=>sum+Number(j.rejected),0))
function choose(f:File|undefined){error.value='';notice.value='';if(!f)return;if(f.size>1048576||! /\.(csv|xml|json)$/i.test(f.name)){error.value='Choose a CSV, XML or JSON file up to 1 MiB.';return}file.value=f}
async function refresh(){if(!props.enabled||busy.value)return;await store.refresh(props.apiKey)}
async function upload(){if(!file.value||busy.value||!props.enabled)return;busy.value=true;error.value='';notice.value='';try{await $fetch('/api/backend/feeds',{method:'POST',headers:headers.value,body:{filename:file.value.name,content:await file.value.text()}});file.value=null;notice.value='Feed queued. The background worker will process it.'}catch{error.value='Upload failed. Verify the file and merchant credentials.'}finally{busy.value=false;await refresh()}}
function errors(job:Job){try{return typeof job.errors==='string'?JSON.parse(job.errors):job.errors}catch{return []}}
const live=useLiveUpdates('merchant',()=>props.apiKey,()=>props.enabled,()=>void refresh())
let timer:ReturnType<typeof setInterval>|undefined
onMounted(()=>{void refresh();timer=setInterval(()=>void refresh(),5000)})
onUnmounted(()=>{if(timer)clearInterval(timer);store.reset()})
watch(()=>[props.enabled,props.apiKey],()=>{store.reset();selected.value=null;void refresh()})
</script>
<template>
  <div class="feed-studio">
    <section class="hero"><div><div class="hero-kicker">CATALOG OPERATIONS</div><h2>Bring your catalog<br>to the marketplace.</h2><p>Upload product feeds, monitor import results and keep your offers synchronized.</p><div class="hero-tags"><span>CSV / XML / JSON</span><span>Async processing</span><span>Tenant isolated</span></div></div></section>
    <div class="metric-grid"><section v-for="m in [{label:'Recent imports',value:jobs.length},{label:'Queued jobs',value:queued},{label:'Accepted records',value:accepted},{label:'Rejected records',value:rejected}]" :key="m.label" class="panel metric"><div class="metric-icon">⇧</div><p>{{m.label}}</p><strong>{{m.value}}</strong><small>Latest 100 jobs</small></section></div>
    <v-alert v-if="error||store.error" type="error" variant="tonal" class="mt-4">{{error||store.error}}</v-alert><v-alert v-if="notice" type="success" variant="tonal" class="mt-4">{{notice}}</v-alert>
    <FeedAnalytics :jobs="jobs"/>
    <section class="panel mt-6"><div class="panel-heading"><div><h2>New product feed</h2><p>UTF-8 · 1 MiB maximum · up to 1,000 records</p></div><span class="pill">Secure upload</span></div>
      <div :class="['feed-drop',{dragging}]" @dragover.prevent="dragging=true" @dragleave.prevent="dragging=false" @drop.prevent="dragging=false;choose($event.dataTransfer?.files[0])"><div class="feed-icon">⇧</div><h3>{{file?.name||'Drag & drop your product feed'}}</h3><p>{{file?Math.ceil(file.size/1024)+' KB':'Choose CSV, XML or JSON from your computer'}}</p><input ref="picker" type="file" accept=".csv,.xml,.json" hidden @change="choose(($event.target as HTMLInputElement).files?.[0]);($event.target as HTMLInputElement).value=''"/><v-btn variant="outlined" @click="picker?.click()">Browse files</v-btn></div>
      <div class="feed-actions"><span class="muted small">Imports update offers by merchant and external ID. Existing offers are not deleted.</span><v-btn color="primary" :loading="busy" :disabled="!file||!enabled" @click="upload">Queue import ↗</v-btn></div>
    </section>
    <FeedSources :api-key="apiKey" :enabled="enabled"/>
    <section class="panel mt-6"><div class="panel-heading"><div><h2>Import history</h2><p>{{live?'Live via Mercure · polling fallback':'Polling every 5 seconds'}} · final record counts</p></div><v-btn variant="outlined" @click="refresh">Refresh</v-btn></div>
      <v-table v-if="jobs.length"><thead><tr><th>File</th><th>Status</th><th>Accepted</th><th>Rejected</th><th>Created</th><th>Details</th></tr></thead><tbody><tr v-for="job in jobs" :key="job.id"><td><strong>{{job.filename}}</strong><div class="muted small">{{job.format.toUpperCase()}}</div></td><td><v-chip size="small" :color="job.status==='completed'?'success':job.status==='failed'?'error':job.status==='partial'?'warning':'primary'">{{job.status}}</v-chip></td><td>{{job.accepted}}</td><td>{{job.rejected}}</td><td>{{job.created_at.slice(0,19)}}</td><td><v-btn size="small" variant="text" @click="selected=job">View</v-btn></td></tr></tbody></v-table><p v-else class="empty-inline">No import jobs yet. Upload your first product feed.</p>
    </section>
    <v-dialog :model-value="!!selected" max-width="650" @update:model-value="selected=null"><v-card v-if="selected" class="dialog-card"><div class="panel-heading"><div><h2>{{selected.filename}}</h2><p>Import details · {{selected.status}}</p></div><v-btn variant="text" @click="selected=null">Close</v-btn></div><div class="comparison-kpis"><div><small>Accepted</small><strong>{{selected.accepted}}</strong></div><div><small>Rejected</small><strong>{{selected.rejected}}</strong></div></div><h3>Validation report</h3><p class="muted small mb-3">Up to 100 errors · record numbers, not physical file lines</p><pre class="feed-errors">{{JSON.stringify(errors(selected),null,2)}}</pre></v-card></v-dialog>
  </div>
</template>
<style scoped>
.feed-drop{border:2px dashed #b5cfc9;border-radius:14px;background:#f5fbf9;padding:36px 20px;text-align:center;transition:.2s}.feed-drop.dragging{background:#d9f4e9;border-color:#087e70}.feed-icon{margin:0 auto 15px;background:#d9f4e9;color:#087e70;border-radius:16px;width:58px;height:58px;display:grid;place-items:center;font-size:34px}.feed-drop h3{font-size:19px;color:#18364e}.feed-drop p{color:#718096;font-size:13px;margin:9px 0 20px}.feed-actions{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-top:18px;flex-wrap:wrap}.feed-errors{white-space:pre-wrap;overflow-wrap:anywhere;background:#f4f6fa;padding:14px;border-radius:8px;font-size:12px;max-height:300px;overflow:auto}
</style>
