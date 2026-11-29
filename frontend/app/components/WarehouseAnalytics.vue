<script setup lang="ts">
import { use } from 'echarts/core'
import { CanvasRenderer } from 'echarts/renderers'
import { BarChart, LineChart } from 'echarts/charts'
import { GridComponent, TooltipComponent, LegendComponent, AriaComponent } from 'echarts/components'
import VChart from 'vue-echarts'
import type { EChartsOption } from 'echarts'
use([CanvasRenderer,BarChart,LineChart,GridComponent,TooltipComponent,LegendComponent,AriaComponent])
type Daily={day:string;events:string|number;settled:string|number;charge_minor:string|number;publisher_minor:string|number;platform_minor:string|number}
type Warehouse={enabled:boolean;items:{event_type:string;total:string|number}[];daily:Daily[]}
const result=ref<Warehouse|null>(null)
const loading=ref(false)
const error=ref('')
async function refresh(){if(loading.value)return;loading.value=true;error.value='';try{result.value=await $fetch<Warehouse>('/api/backend/admin/warehouse')}catch{error.value='Warehouse temporarily unavailable.'}finally{loading.value=false}}
onMounted(()=>void refresh())
const total=computed(()=>result.value?.items.reduce((sum,r)=>sum+Number(r.total),0)||0)
const money=(n:number)=>new Intl.NumberFormat('en-IE',{style:'currency',currency:'EUR'}).format(n/100)
const revenue=computed(()=>money(result.value?.daily.reduce((sum,r)=>sum+Number(r.platform_minor),0)||0))
const types=computed<EChartsOption>(()=>({color:['#087e70'],aria:{enabled:true},tooltip:{trigger:'axis'},grid:{left:145,right:25,top:15,bottom:25},xAxis:{type:'value',minInterval:1},yAxis:{type:'category',data:result.value?.items.map(r=>r.event_type)||[]},series:[{type:'bar',barMaxWidth:24,data:result.value?.items.map(r=>Number(r.total))||[]}]}))
const trend=computed<EChartsOption>(()=>({color:['#087e70','#6482b4','#e07858'],aria:{enabled:true},tooltip:{trigger:'axis'},legend:{bottom:0},grid:{left:55,right:15,top:15,bottom:55},xAxis:{type:'category',data:result.value?.daily.map(r=>r.day)||[]},yAxis:{type:'value',axisLabel:{formatter:'€{value}'}},series:[{name:'Merchant spend',type:'line',data:result.value?.daily.map(r=>Number(r.charge_minor)/100)||[]},{name:'Publisher earnings',type:'line',data:result.value?.daily.map(r=>Number(r.publisher_minor)/100)||[]},{name:'Gross revenue',type:'line',data:result.value?.daily.map(r=>Number(r.platform_minor)/100)||[]}]}))
</script>
<template>
<section class="panel mt-6"><div class="panel-heading"><div><div class="eyebrow">OLAP / CLICKHOUSE</div><h2>Event warehouse intelligence</h2><p>Deduplicated replicated events · eventual consistency · UTC</p></div><v-btn variant="outlined" prepend-icon="mdi-refresh" :loading="loading" @click="refresh">Refresh</v-btn></div>
<v-alert v-if="error" type="warning" variant="tonal">{{error}}</v-alert><p v-else-if="result&&!result.enabled" class="empty-inline">Optional warehouse is disabled.</p>
<template v-else-if="result?.enabled"><div class="comparison-kpis"><div><small>Warehouse events · all time</small><strong>{{total}}</strong></div><div><small>Gross revenue · last 90 days</small><strong>{{revenue}}</strong></div></div><div class="warehouse-grid"><article><h3>Event distribution</h3><VChart class="warehouse-chart" :option="types" autoresize/></article><article><h3>Financial trend</h3><VChart class="warehouse-chart" :option="trend" autoresize/></article></div><p class="muted small">Warehouse amounts reflect replicated events, not the authoritative settlement ledger. Days use outbox creation timestamps.</p></template>
</section>
</template>
<style scoped>
.warehouse-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:20px}.warehouse-grid article{min-width:0;border:1px solid #e1e7ed;border-radius:12px;padding:14px}.warehouse-grid h3{font-size:14px;color:#18364e}.warehouse-chart{height:260px;width:100%}@media(max-width:900px){.warehouse-grid{grid-template-columns:1fr}}
</style>
