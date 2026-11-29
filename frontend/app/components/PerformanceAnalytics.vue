<script setup lang="ts">
import { use } from 'echarts/core'
import { CanvasRenderer } from 'echarts/renderers'
import { BarChart, LineChart, PieChart, HeatmapChart } from 'echarts/charts'
import { GridComponent, TooltipComponent, LegendComponent, VisualMapComponent, DataZoomComponent, AriaComponent } from 'echarts/components'
import VChart from 'vue-echarts'
import type { EChartsOption } from 'echarts'
use([CanvasRenderer,BarChart,LineChart,PieChart,HeatmapChart,GridComponent,TooltipComponent,LegendComponent,VisualMapComponent,DataZoomComponent,AriaComponent])
type Num=number|string
type Daily={day:string;recorded:Num;validated:Num;rejected:Num;settled:Num;unfunded:Num;amount_minor?:Num;charge_minor?:Num;publisher_minor?:Num;platform_minor?:Num}
type Group={status:string;count:Num;balance_minor?:Num}
type Fraud={weekday:Num;hour:Num;assessed:Num;flagged:Num}
type Campaign={id:string;name:string;status:string;balance_minor:Num}
const props=withDefaults(defineProps<{role:'admin'|'merchant'|'publisher';rows:Daily[];fraud?:Fraud[];campaignGroups?:Group[];feedGroups?:Group[];campaigns?:Campaign[];loaded?:boolean}>(),{fraud:()=>[],campaignGroups:()=>[],feedGroups:()=>[],campaigns:()=>[],loaded:false})
const range=ref(30)
const fraudMode=ref<'flagged'|'assessed'>('flagged')
const colors=['#087e70','#6482b4','#e07858','#d7a640','#8b79ba']
const base={color:colors,animationDuration:350,aria:{enabled:true},textStyle:{fontFamily:'inherit',color:'#475569'}} as const
const fmt=(v:number)=>new Intl.NumberFormat('en-IE',{style:'currency',currency:'EUR'}).format(v/100)
const rows=computed(()=>{const end=new Date();end.setUTCHours(0,0,0,0);const from=new Date(end);from.setUTCDate(from.getUTCDate()-range.value+1);const map=new Map(props.rows.map(r=>[r.day.slice(0,10),r]));const result:Daily[]=[];for(let i=0;i<range.value;i++){const day=new Date(from);day.setUTCDate(day.getUTCDate()+i);const key=day.toISOString().slice(0,10);result.push(map.get(key)||{day:key,recorded:0,validated:0,rejected:0,settled:0,unfunded:0,amount_minor:0,charge_minor:0,publisher_minor:0,platform_minor:0})}return result})
const sum=(field:keyof Daily)=>rows.value.reduce((n,r)=>n+Number(r[field]||0),0)
const moneyFields=computed(()=>props.role==='admin'?[{key:'charge_minor' as const,name:'Merchant spend'},{key:'publisher_minor' as const,name:'Publisher earnings'},{key:'platform_minor' as const,name:'Platform gross revenue'}]:[{key:'amount_minor' as const,name:props.role==='publisher'?'Publisher earnings':'Advertising spend'}])
const primary=computed(()=>props.role==='admin'?'platform_minor':'amount_minor')
const metrics=computed(()=>[{label:moneyFields.value.find(f=>f.key===primary.value)?.name||'Amount',value:fmt(sum(primary.value)),icon:'mdi-cash-multiple'},{label:'Recorded clicks',value:sum('recorded'),icon:'mdi-cursor-default-click-outline'},{label:'Settled clicks',value:sum('settled'),icon:'mdi-check-circle-outline'},{label:'Rejected events',value:sum('rejected'),icon:'mdi-shield-alert-outline'}])
const axis=computed(()=>({type:'category' as const,data:rows.value.map(r=>r.day.slice(5,10)),boundaryGap:false}))
const trend=computed<EChartsOption>(()=>({...base,tooltip:{trigger:'axis',valueFormatter:v=>typeof v==='number'?'€'+v.toFixed(2):String(v)},legend:{bottom:0},grid:{left:60,right:20,top:25,bottom:55},xAxis:axis.value,yAxis:{type:'value',axisLabel:{formatter:'€{value}'},splitLine:{lineStyle:{color:'#e9eef2'}}},dataZoom:[{type:'inside'}],series:moneyFields.value.map((f,i)=>({name:f.name,type:'line',smooth:false,symbolSize:5,data:rows.value.map(r=>Number(r[f.key]||0)/100),...(i===0?{areaStyle:{opacity:.12}}:{})}))}))
const traffic=computed<EChartsOption>(()=>({...base,tooltip:{trigger:'axis'},legend:{bottom:0},grid:{left:42,right:15,top:20,bottom:55},xAxis:{...axis.value,boundaryGap:true},yAxis:{type:'value',minInterval:1,splitLine:{lineStyle:{color:'#e9eef2'}}},dataZoom:[{type:'inside'}],series:[{name:'Recorded',type:'bar',data:rows.value.map(r=>Number(r.recorded))},{name:'Settled',type:'bar',data:rows.value.map(r=>Number(r.settled))},{name:'Rejected',type:'bar',data:rows.value.map(r=>Number(r.rejected))}]}))
const groupOption=(groups:Group[]):EChartsOption=>({...base,tooltip:{trigger:'item'},legend:{bottom:0},series:[{type:'pie',radius:['52%','76%'],center:['50%','44%'],label:{show:false},data:groups.map(g=>({name:g.status,value:Number(g.count)}))}]})
const campaignOption=computed(()=>groupOption(props.campaignGroups))
const feedOption=computed(()=>groupOption(props.feedGroups))
const heatmap=computed<EChartsOption>(()=>{const points=new Map(props.fraud.map(r=>[(Number(r.weekday)-1)+':'+Number(r.hour),Number(r[fraudMode.value])]));const values=Array.from({length:168},(_,i)=>[i%24,Math.floor(i/24),points.get(Math.floor(i/24)+':'+i%24)||0]);return {...base,tooltip:{position:'top'},grid:{left:45,right:15,top:15,bottom:75},xAxis:{type:'category',data:Array.from({length:24},(_,i)=>String(i).padStart(2,'0')),splitArea:{show:true}},yAxis:{type:'category',data:['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],splitArea:{show:true}},visualMap:{min:0,max:Math.max(1,...values.map(v=>v[2]||0)),calculable:true,orient:'horizontal',left:'center',bottom:0,inRange:{color:['#f0f7f5','#73c6b6','#087e70','#18364e']}},series:[{name:fraudMode.value==='flagged'?'Score ≥ 60':'Assessments',type:'heatmap',data:values,emphasis:{itemStyle:{shadowBlur:6,shadowColor:'#19364e55'}}}]}})
const balances=computed<EChartsOption>(()=>{const entries=[...props.campaigns].sort((a,b)=>Number(b.balance_minor)-Number(a.balance_minor)).slice(0,10).reverse();return {...base,tooltip:{trigger:'axis',valueFormatter:v=>'€'+Number(v).toFixed(2)},grid:{left:110,right:20,top:15,bottom:30},xAxis:{type:'value',axisLabel:{formatter:'€{value}'}},yAxis:{type:'category',data:entries.map(c=>c.name.slice(0,18))},series:[{name:'Current balance',type:'bar',data:entries.map(c=>Number(c.balance_minor)/100),barMaxWidth:24}]}})
</script>
<template>
  <section class="performance mt-6">
    <div class="performance-head"><div><div class="eyebrow">BUSINESS INTELLIGENCE / {{role.toUpperCase()}}</div><h2>{{role==='admin'?'Platform performance':role==='publisher'?'Revenue intelligence':'Advertising intelligence'}}</h2><p>UTC calendar days · reporting projection · synthetic CPC data</p></div><v-btn-toggle v-model="range" mandatory density="compact" color="primary" variant="outlined"><v-btn :value="7">7D</v-btn><v-btn :value="30">30D</v-btn><v-btn :value="90">90D</v-btn></v-btn-toggle></div>
    <div v-if="!loaded" class="bi-panel empty-inline">Refresh the report to load authorized analytics.</div>
    <template v-else>
      <div class="bi-kpis"><article v-for="k in metrics" :key="k.label" class="bi-panel bi-kpi"><div><span>{{k.label}}</span><v-icon :icon="k.icon" color="primary"/></div><strong>{{k.value}}</strong><small>Last {{range}} UTC days</small></article></div>
      <div class="bi-grid">
        <article class="bi-panel"><h3>Financial trend</h3><p>Daily settled amounts · EUR</p><VChart class="bi-chart" :option="trend" autoresize/></article>
        <article class="bi-panel"><h3>Traffic quality</h3><p>Events by processing day, not click cohorts</p><VChart class="bi-chart" :option="traffic" autoresize/></article>
        <article v-if="role==='admin'" class="bi-panel bi-full"><div class="performance-head"><div><h3>Fraud activity heatmap</h3><p>Last 30 days · UTC weekday / hour · score threshold 60</p></div><v-btn-toggle v-model="fraudMode" mandatory density="compact" variant="outlined" color="primary"><v-btn value="flagged">Flagged</v-btn><v-btn value="assessed">Assessed</v-btn></v-btn-toggle></div><VChart class="bi-chart heat" :option="heatmap" autoresize/></article>
        <article v-if="role==='admin'" class="bi-panel"><h3>Campaign lifecycle</h3><p>All-time current campaign statuses</p><VChart v-if="campaignGroups.length" class="bi-chart" :option="campaignOption" autoresize/><p v-else class="empty-inline">No campaigns</p></article>
        <article v-if="role==='admin'" class="bi-panel"><h3>Feed reliability</h3><p>Job status · last 30 days</p><VChart v-if="feedGroups.length" class="bi-chart" :option="feedOption" autoresize/><p v-else class="empty-inline">No feed jobs</p></article>
        <article v-if="role==='merchant'&&campaigns.length" class="bi-panel bi-full"><h3>Campaign budget allocation</h3><p>Top 10 current balances from loaded campaign list · not a forecast</p><VChart class="bi-chart" :option="balances" autoresize/></article>
      </div>
    </template>
  </section>
</template>
<style scoped>
.performance-head{display:flex;justify-content:space-between;align-items:flex-end;gap:14px;flex-wrap:wrap;margin-bottom:16px}.performance-head h2{font-size:23px;letter-spacing:-.6px}.performance-head p,.bi-panel p{font-size:12px;color:#718096;margin:5px 0}.bi-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.bi-panel{background:white;border:1px solid #e1e7ed;border-radius:12px;padding:18px;min-width:0}.bi-kpi>div{display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#607388;gap:6px}.bi-kpi strong{display:block;font-size:27px;color:#152c40;margin:12px 0 4px;letter-spacing:-.8px}.bi-kpi small{font-size:11px;color:#718096}.bi-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:14px}.bi-full{grid-column:1/-1}.bi-panel h3{font-size:15px;color:#152c40}.bi-chart{height:270px;width:100%}.bi-chart.heat{height:300px}@media(max-width:900px){.bi-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.bi-grid{grid-template-columns:1fr}}@media(max-width:480px){.bi-kpis{grid-template-columns:1fr}}
</style>
