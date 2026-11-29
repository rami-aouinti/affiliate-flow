<script setup lang="ts">
import { use } from 'echarts/core'
import { CanvasRenderer } from 'echarts/renderers'
import { BarChart, LineChart, PieChart } from 'echarts/charts'
import { GridComponent, TooltipComponent, LegendComponent, DatasetComponent, DataZoomComponent, AriaComponent } from 'echarts/components'
import VChart from 'vue-echarts'
import type { EChartsOption } from 'echarts'
import type { FeedJob } from '../stores/feed'
use([CanvasRenderer,BarChart,LineChart,PieChart,GridComponent,TooltipComponent,LegendComponent,DatasetComponent,DataZoomComponent,AriaComponent])
const props=defineProps<{jobs:FeedJob[]}>()
const range=ref(7)
const format=ref('all')
const filterOptions=[{title:'All formats',value:'all'},{title:'CSV',value:'csv'},{title:'XML',value:'xml'},{title:'JSON',value:'json'}]
const rows=computed(()=>props.jobs.filter(j=>new Date(j.created_at).getTime()>=Date.now()-range.value*86400000&&(format.value==='all'||j.format===format.value)))
const accepted=computed(()=>rows.value.reduce((n,j)=>n+Number(j.accepted),0))
const rejected=computed(()=>rows.value.reduce((n,j)=>n+Number(j.rejected),0))
const terminal=computed(()=>rows.value.filter(j=>j.status!=='queued'))
const durations=computed(()=>terminal.value.flatMap(j=>{if(!j.finished_at)return [];const seconds=(Date.parse(j.finished_at)-Date.parse(j.created_at))/1000;return Number.isFinite(seconds)&&seconds>=0?[seconds]:[]}))
const rate=computed(()=>accepted.value+rejected.value?((accepted.value/(accepted.value+rejected.value))*100).toFixed(1)+'%':'—')
const avg=computed(()=>durations.value.length?(durations.value.reduce((a,b)=>a+b,0)/durations.value.length).toFixed(1)+' s':'—')
const kpis=computed(()=>[{label:'Imports in view',value:rows.value.length,icon:'mdi-database-import-outline',sub:'Selected period'},{label:'Record acceptance',value:rate.value,icon:'mdi-check-decagram-outline',sub:'Accepted / evaluated'},{label:'Successful imports',value:terminal.value.filter(j=>j.status==='completed').length,icon:'mdi-check-circle-outline',sub:'Completed jobs'},{label:'Avg. end-to-end time',value:avg.value,icon:'mdi-timer-outline',sub:'Includes queue wait'}])
const colors=['#087e70','#e07858','#647eae','#e5b54e']
const base={color:colors,animationDuration:350,aria:{enabled:true},textStyle:{fontFamily:'inherit',color:'#475569'}} as const
const ordered=computed(()=>[...rows.value].reverse())
const activity=computed<EChartsOption>(()=>({...base,tooltip:{trigger:'axis'},legend:{bottom:0},grid:{left:44,right:20,top:25,bottom:72},xAxis:{type:'category',data:ordered.value.map((_,i)=>String(i+1)),name:'Import #',nameLocation:'middle',nameGap:25},yAxis:{type:'value',minInterval:1,splitLine:{lineStyle:{color:'#e9eef2'}}},dataZoom:[{type:'inside'}],series:[{name:'Accepted',type:'bar',stack:'records',barMaxWidth:34,data:ordered.value.map(j=>Number(j.accepted)),itemStyle:{borderRadius:[3,3,0,0]}},{name:'Rejected',type:'bar',stack:'records',barMaxWidth:34,data:ordered.value.map(j=>Number(j.rejected))}]}))
const distribution=computed<EChartsOption>(()=>({...base,tooltip:{trigger:'item'},legend:{bottom:0},series:[{name:'Status',type:'pie',radius:['52%','76%'],center:['50%','44%'],avoidLabelOverlap:true,label:{show:false},data:[{name:'Completed',value:rows.value.filter(j=>j.status==='completed').length,itemStyle:{color:'#087e70'}},{name:'Partial',value:rows.value.filter(j=>j.status==='partial').length,itemStyle:{color:'#e5b54e'}},{name:'Failed',value:rows.value.filter(j=>j.status==='failed').length,itemStyle:{color:'#e07858'}},{name:'Queued',value:rows.value.filter(j=>j.status==='queued').length,itemStyle:{color:'#647eae'}}].filter(v=>v.value>0)}]}))
const timeline=computed<EChartsOption>(()=>{const buckets=new Map<string,number>();for(const j of ordered.value){const day=new Date(j.created_at).toISOString().slice(0,10);buckets.set(day,(buckets.get(day)||0)+1)}return {...base,tooltip:{trigger:'axis'},grid:{left:44,right:20,top:20,bottom:40},xAxis:{type:'category',data:[...buckets.keys()]},yAxis:{type:'value',minInterval:1,splitLine:{lineStyle:{color:'#e9eef2'}}},series:[{name:'Imports',type:'line',smooth:true,symbolSize:7,data:[...buckets.values()],areaStyle:{color:'rgba(8,126,112,0.12)'}}]}})
const storage=computed(()=>[{name:'S3 storage',value:rows.value.filter(j=>!!j.object_key).length},{name:'Database storage',value:rows.value.filter(j=>!j.object_key).length}])
</script>
<template>
  <section class="intelligence mt-6">
    <div class="analytics-heading"><div><div class="eyebrow">DATA INTELLIGENCE</div><h2>Feed performance</h2><p>Operational insights from your latest 100 imports. Period filters apply to this sample.</p></div><div class="analytics-filters"><v-btn-toggle v-model="range" mandatory density="compact" color="primary" variant="outlined"><v-btn :value="7">7D</v-btn><v-btn :value="30">30D</v-btn><v-btn :value="90">90D</v-btn></v-btn-toggle><v-select v-model="format" :items="filterOptions" hide-details density="compact" label="Format" style="min-width:130px"/></div></div>
    <div class="analytics-kpis"><div v-for="k in kpis" :key="k.label" class="analytics-kpi"><div class="kpi-top"><span>{{k.label}}</span><v-icon :icon="k.icon" size="21"/></div><strong>{{k.value}}</strong><small>{{k.sub}}</small></div></div>
    <div v-if="rows.length" class="analytics-grid">
      <article class="analytics-panel wide"><h3>Import throughput</h3><p>Accepted and rejected records by import, oldest to newest</p><VChart class="chart" :option="activity" autoresize/></article>
      <article class="analytics-panel"><h3>Job status</h3><p>Distribution of import outcomes</p><VChart class="chart" :option="distribution" autoresize/></article>
      <article class="analytics-panel wide"><h3>Daily activity</h3><p>Imports per observed UTC day</p><VChart class="chart short" :option="timeline" autoresize/></article>
      <article class="analytics-panel"><h3>Storage distribution</h3><p>Original file persistence</p><div v-for="s in storage" :key="s.name" class="storage-row"><div><span>{{s.name}}</span><b>{{s.value}}</b></div><v-progress-linear :model-value="s.value/rows.length*100" color="primary" height="8" rounded/></div><div class="quality-note"><v-icon icon="mdi-information-outline" size="18"/> Record acceptance is not a measure of unique products.</div></article>
    </div><div v-else class="analytics-panel empty-inline">No imports in the selected period and format.</div>
  </section>
</template>
<style scoped>
.analytics-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:14px;flex-wrap:wrap;margin-bottom:16px}.analytics-heading h2{font-size:23px;letter-spacing:-.6px}.analytics-heading p,.analytics-panel p{font-size:12px;color:#718096;margin:4px 0}.analytics-filters{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.analytics-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.analytics-kpi,.analytics-panel{border:1px solid #e1e7ed;background:white;border-radius:12px;padding:18px;min-width:0}.kpi-top{display:flex;align-items:center;justify-content:space-between;gap:6px;color:#607388;font-size:12px}.kpi-top .v-icon{color:#087e70}.analytics-kpi strong{display:block;font-size:28px;letter-spacing:-1px;margin:12px 0 5px;color:#152c40}.analytics-kpi small{font-size:11px;color:#718096}.analytics-grid{display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-top:14px}.analytics-panel h3{font-size:15px;color:#152c40}.chart{height:255px;width:100%}.chart.short{height:205px}.storage-row{margin-top:24px}.storage-row>div:first-child{display:flex;justify-content:space-between;font-size:12px;margin-bottom:8px}.quality-note{background:#f1f8f6;padding:12px;border-radius:8px;margin-top:25px;font-size:11px;color:#47675e;display:flex;gap:8px;align-items:center}@media(max-width:900px){.analytics-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.analytics-grid{grid-template-columns:1fr}}@media(max-width:480px){.analytics-kpis{grid-template-columns:1fr}}
</style>
