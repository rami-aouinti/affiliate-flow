import { fetchEventSource } from '@microsoft/fetch-event-source'

export function useLiveUpdates(role:'merchant'|'publisher',key:()=>string,enabled:()=>boolean,refresh:()=>void){
  const connected=ref(false)
  let controller:AbortController|undefined
  let timer:ReturnType<typeof setTimeout>|undefined
  let generation=0
  function stop(){generation++;controller?.abort();if(timer)clearTimeout(timer);connected.value=false}
  async function connect(){
    stop()
    if(!enabled())return
    const current=generation
    const abort=new AbortController();controller=abort
    try{
      const data=await $fetch<{url:string;topic:string;token:string;expiresIn:number}>('/api/backend/live/subscription',{query:{role},headers:{'X-Api-Key':key()},signal:abort.signal,retry:0})
      if(current!==generation)return
      const url=new URL(data.url);url.searchParams.set('topic',data.topic)
      timer=setTimeout(()=>void connect(),Math.max(10,data.expiresIn-20)*1000)
      await fetchEventSource(url.toString(),{headers:{Authorization:'Bearer '+data.token},signal:abort.signal,openWhenHidden:true,
        async onopen(response){if(!response.ok||!response.headers.get('content-type')?.includes('text/event-stream'))throw new Error('Live connection unavailable');if(current===generation){connected.value=true;refresh()}},
        onmessage(){if(current===generation)refresh()},
        onclose(){throw new Error('Live connection closed')},
        onerror(error){throw error}
      })
    }catch{if(current===generation){connected.value=false;if(timer)clearTimeout(timer);timer=setTimeout(()=>void connect(),15000)}}
  }
  onMounted(()=>void connect())
  watch(()=>[key(),enabled()],()=>void connect())
  onUnmounted(stop)
  return connected
}
