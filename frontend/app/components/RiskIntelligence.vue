<script setup lang="ts">
import {use} from 'echarts/core'
import {CanvasRenderer} from 'echarts/renderers'
import {BarChart} from 'echarts/charts'
import {GridComponent,TooltipComponent,LegendComponent,AriaComponent} from 'echarts/components'
import VChart from 'vue-echarts'
import type {EChartsOption} from 'echarts'
use([CanvasRenderer,BarChart,GridComponent,TooltipComponent,LegendComponent,AriaComponent])
type Risk={policy:Record<string,number|string>;distribution:{bucket:number;total:number;rejected:number}[];daily:{day:string;assessed:number;rejected:number;shadow_flagged:number;shadow_assessed:number}[];rules:{rule:string;total:number}[];recent:{click_id:string;score:number;shadow_score:number|null;status:string;policy_version:number;shadow_rules:unknown;features:unknown}[]}
const data=ref<Risk|null>(null),loading=ref(false),error=ref('')
async function refresh(){if(loading.value)return;loading.value=true;error.value='';try{data.value=await $fetch<Risk>('/api/backend/admin/risk')}catch{error.value='Risk analytics unavailable.'}finally{loading.value=false}}
onMounted(()=>void refresh())
const sum=(key:'assessed'|'rejected'|'shadow_flagged'|'shadow_assessed')=>data.value?.daily.reduce((a,r)=>a+Number(r[key]),0)||0
const chart=computed<EChartsOption>(()=>({color:['#087e70','#d06559','#647eae'],aria:{enabled:true},tooltip:{trigger:'axis'},legend:{bottom:0},grid:{left:45,right:15,top:15,bottom:50},xAxis:{type:'category',data:data.value?.daily.map(r=>r.day)||[]},yAxis:{type:'value',minInterval:1},series:[{name:'Assessed',type:'bar',data:data.value?.daily.map(r=>Number(r.assessed))||[]},{name:'Rejected',type:'bar',data:data.value?.daily.map(r=>Number(r.rejected))||[]},{name:'Shadow flagged',type:'bar',data:data.value?.daily.map(r=>Number(r.shadow_flagged))||[]}]}))
const distribution=computed<EChartsOption>(()=>({color:['#087e70'],aria:{enabled:true},tooltip:{trigger:'axis'},grid:{left:45,right:15,top:15,bottom:35},xAxis:{type:'category',data:Array.from({length:11},(_,i)=>String(i*10))},yAxis:{type:'value',minInterval:1},series:[{type:'bar',data:Array.from({length:11},(_,i)=>Number(data.value?.distribution.find(r=>Number(r.bucket)===i*10)?.total||0))}]}))
</script>
<template>
<section class="panel mt-6"><div class="panel-heading"><div><div class="eyebrow">TRUST & SAFETY / RISK INTELLIGENCE</div><h2>Fraud control center</h2><p>30-day assessment activity · explainable rules · shadow evaluation</p></div><v-btn variant="outlined" :loading="loading" @click="refresh">Refresh</v-btn></div>
<v-alert v-if="error" type="warning" variant="tonal">{{error}}</v-alert>
<template v-if="data"><div class="metric-grid"><section v-for="m in [{label:'Assessed',value:sum('assessed')},{label:'Rejected',value:sum('rejected')},{label:'Shadow flagged',value:sum('shadow_flagged')},{label:'Shadow evaluated',value:sum('shadow_assessed')}]" :key="m.label" class="panel metric"><p>{{m.label}}</p><strong>{{m.value}}</strong><small>Last 30 days</small></section></div>
<v-alert type="info" variant="tonal" class="mt-4">Policy v{{data.policy.version}} · rejection threshold {{data.policy.threshold}} · shadow model is advisory only, never changes settlement.</v-alert>
<div class="risk-grid"><article><h3>Daily decisions</h3><VChart :option="chart" class="risk-chart" autoresize/></article><article><h3>Production score distribution</h3><VChart :option="distribution" class="risk-chart" autoresize/></article></div>
<h3 class="mt-4">Shadow risk signals</h3><div class="d-flex flex-wrap ga-2 mt-2"><v-chip v-for="r in data.rules" :key="r.rule">{{r.rule}} · {{r.total}}</v-chip></div>
<h3 class="mt-5">Recent assessments</h3><v-table><thead><tr><th>Click</th><th>Policy</th><th>Score</th><th>Shadow</th><th>Status</th></tr></thead><tbody><tr v-for="r in data.recent" :key="r.click_id"><td>{{r.click_id.slice(0,8)}}</td><td>v{{r.policy_version}}</td><td>{{r.score}}</td><td>{{r.shadow_score??'—'}}</td><td>{{r.status}}</td></tr></tbody></v-table></template></section>
</template>
<style scoped>.risk-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:18px}.risk-grid article{min-width:0;border:1px solid #e1e7ed;border-radius:12px;padding:14px}.risk-chart{height:250px;width:100%}@media(max-width:900px){.risk-grid{grid-template-columns:1fr}}</style>
