export default defineEventHandler(async event => {
  const path = getRouterParam(event, 'path') || ''
  const method = getMethod(event)
  const uuid = '[0-9a-fA-F-]{36}'
  const allowed = method === 'GET'
    ? /^admin\/(overview|merchants|publishers|campaigns|fraud|finance|catalog|audit)$/.test(path) || /^(feed-sources|feeds|offers|search\/advanced|publishers\/me|reports\/daily|campaigns)$/.test(path) || new RegExp('^campaigns/' + uuid + '$').test(path) || /^products\/[0-9]{13}\/(compare|price-history)$/.test(path)
    : method === 'POST' && (/^(feed-sources|feeds|tracking-links|campaigns)$/.test(path) || new RegExp('^campaigns/' + uuid + '/(deposits|status)
  if (!allowed) throw createError({ statusCode: 404, statusMessage: 'Unsupported endpoint' })
  if (method === 'POST') requireOrigin(event)
  const headers: Record<string, string> = {}
  const session = await currentSession(event)
  if (session) headers.Authorization = 'Bearer ' + session.token
  else headers['X-Api-Key'] = getHeader(event, 'x-api-key') || ''
  const key = getHeader(event, 'idempotency-key')
  if (key) headers['Idempotency-Key'] = key
  setResponseHeader(event, 'Cache-Control', 'no-store')
  try {
    return await $fetch(useRuntimeConfig(event).backendUrl + '/api/v1/' + path, {
      method: method as 'GET' | 'POST', headers, query: getQuery(event),
      body: method === 'POST' ? await readBody(event) : undefined, retry: 0, timeout: 10000
    })
  } catch (error) {
    const e = error as { statusCode?: number, data?: { detail?: string } }
    throw createError({ statusCode: e.statusCode || 502, statusMessage: 'Backend request failed', data: { detail: e.data?.detail || 'Request failed' } })
  }
})
).test(path) || new RegExp('^feed-sources/' + uuid + '/(pause|resume|run)
  if (!allowed) throw createError({ statusCode: 404, statusMessage: 'Unsupported endpoint' })
  if (method === 'POST') requireOrigin(event)
  const headers: Record<string, string> = {}
  const session = await currentSession(event)
  if (session) headers.Authorization = 'Bearer ' + session.token
  else headers['X-Api-Key'] = getHeader(event, 'x-api-key') || ''
  const key = getHeader(event, 'idempotency-key')
  if (key) headers['Idempotency-Key'] = key
  setResponseHeader(event, 'Cache-Control', 'no-store')
  try {
    return await $fetch(useRuntimeConfig(event).backendUrl + '/api/v1/' + path, {
      method: method as 'GET' | 'POST', headers, query: getQuery(event),
      body: method === 'POST' ? await readBody(event) : undefined, retry: 0, timeout: 10000
    })
  } catch (error) {
    const e = error as { statusCode?: number, data?: { detail?: string } }
    throw createError({ statusCode: e.statusCode || 502, statusMessage: 'Backend request failed', data: { detail: e.data?.detail || 'Request failed' } })
  }
})
).test(path))
  if (!allowed) throw createError({ statusCode: 404, statusMessage: 'Unsupported endpoint' })
  if (method === 'POST') requireOrigin(event)
  const headers: Record<string, string> = {}
  const session = await currentSession(event)
  if (session) headers.Authorization = 'Bearer ' + session.token
  else headers['X-Api-Key'] = getHeader(event, 'x-api-key') || ''
  const key = getHeader(event, 'idempotency-key')
  if (key) headers['Idempotency-Key'] = key
  setResponseHeader(event, 'Cache-Control', 'no-store')
  try {
    return await $fetch(useRuntimeConfig(event).backendUrl + '/api/v1/' + path, {
      method: method as 'GET' | 'POST', headers, query: getQuery(event),
      body: method === 'POST' ? await readBody(event) : undefined, retry: 0, timeout: 10000
    })
  } catch (error) {
    const e = error as { statusCode?: number, data?: { detail?: string } }
    throw createError({ statusCode: e.statusCode || 502, statusMessage: 'Backend request failed', data: { detail: e.data?.detail || 'Request failed' } })
  }
})
