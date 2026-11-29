export default defineEventHandler(async event => {
  const token = getRouterParam(event, 'token') || ''
  if (getMethod(event) !== 'GET' || !/^[0-9a-f-]{36}\.[0-9a-f]{64}$/.test(token)) throw createError({ statusCode: 404 })
  const response = await fetch(useRuntimeConfig(event).backendUrl + '/r/' + token, { redirect: 'manual', signal: AbortSignal.timeout(10000) })
  setResponseHeader(event, 'Cache-Control', 'no-store')
  setResponseHeader(event, 'Referrer-Policy', 'no-referrer')
  const location = response.headers.get('location')
  if (response.status !== 302 || !location || !location.startsWith('https://')) throw createError({ statusCode: response.status >= 400 && response.status <= 599 ? response.status : 502 })
  const clickId = response.headers.get('x-click-id')
  if (clickId) setResponseHeader(event, 'X-Click-Id', clickId)
  return sendRedirect(event, location, 302)
})
