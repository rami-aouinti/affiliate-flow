<script setup lang="ts">
const props=defineProps<{role:'merchant'|'publisher';apiKey:string;enabled:boolean}>()
const busy=ref('')
const error=ref('')
async function download(format:'xlsx'|'pdf'){
  if(busy.value||!props.enabled)return
  busy.value=format;error.value=''
  try{
    const blob=await $fetch<Blob>('/api/report-export',{query:{role:props.role,format},headers:{'X-Api-Key':props.apiKey},responseType:'blob',timeout:35000})
    const url=URL.createObjectURL(blob)
    const link=document.createElement('a');link.href=url;link.download='affiliateflow-'+props.role+'.'+format;link.click()
    setTimeout(()=>URL.revokeObjectURL(url),1000)
  }catch{error.value='Export unavailable. Check your reporting access.'}finally{busy.value=''}
}
</script>
<template>
  <section class="panel mt-6"><div class="panel-heading"><div><div class="eyebrow">REPORTING / EXPORTS</div><h2>Download performance report</h2><p>Up to 90 populated reporting days · authorized workspace only</p></div><div class="d-flex flex-wrap ga-2"><v-btn prepend-icon="mdi-microsoft-excel" color="primary" variant="outlined" :loading="busy==='xlsx'" :disabled="!enabled||!!busy" @click="download('xlsx')">Excel</v-btn><v-btn prepend-icon="mdi-file-pdf-box" color="primary" :loading="busy==='pdf'" :disabled="!enabled||!!busy" @click="download('pdf')">PDF</v-btn></div></div><v-alert v-if="error" type="error" variant="tonal">{{error}}</v-alert></section>
</template>
