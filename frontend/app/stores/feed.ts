import { defineStore } from 'pinia'

export type FeedJob = {id:string;filename:string;format:string;status:string;accepted:number;rejected:number;errors:unknown;created_at:string;finished_at:string|null;source_id?:string|null;object_key?:string|null}
export const useFeedStore = defineStore('feed', () => {
  const jobs = ref<FeedJob[]>([])
  const revision = ref(0)
  const loading = ref(false)
  const error = ref('')
  function reset(){revision.value++;jobs.value=[];loading.value=false;error.value=''}
  async function refresh(apiKey:string){
    if(loading.value)return
    const generation=revision.value
    loading.value=true
    try{
      const data=await $fetch<{items:FeedJob[]}>('/api/backend/feeds',{headers:{'X-Api-Key':apiKey},retry:0,timeout:10000})
      if(generation===revision.value){jobs.value=data.items;error.value=''}
    }catch{if(generation===revision.value)error.value='Unable to refresh import history. Verify merchant access.'}
    finally{if(generation===revision.value)loading.value=false}
  }
  return {jobs,loading,error,refresh,reset}
})
