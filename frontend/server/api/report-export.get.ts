export default defineEventHandler(async event => {
  const q=getQuery(event)
  if((q.role!=='merchant'&&q.role!=='publisher')||(q.format!=='xlsx'&&q.format!=='pdf'))throw createError({statusCode:400,statusMessage:'Invalid report parameters'})
  const session=await currentSession(event)
  const headers:Record<string,string>=session?{Authorization:'Bearer '+session.token}:{'X-Api-Key':getHeader(event,'x-api-key')||''}
  const response=await $fetch.raw<ArrayBuffer>(useRuntimeConfig(event).backendUrl+'/api/v1/reports/export/'+q.format,{headers,query:{role:q.role},responseType:'arrayBuffer',timeout:30000,retry:0})
  setResponseHeader(event,'Content-Type',response.headers.get('content-type')||'application/octet-stream')
  setResponseHeader(event,'Content-Disposition','attachment; filename="affiliateflow-'+q.role+'.'+q.format+'"')
  setResponseHeader(event,'Cache-Control','no-store')
  return Buffer.from(response._data||new ArrayBuffer(0))
})
