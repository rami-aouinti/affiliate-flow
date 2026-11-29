import { randomBytes, createHash } from 'node:crypto'
import type { H3Event } from 'h3'
type Session = { token: string; refresh: string; expires: number; roles: string[]; subject: string; idToken: string }
type Pending = { verifier: string; state: string; expires: number }
const sessions = new Map<string, Session>()
const pending = new Map<string, Pending>()
const random = () => randomBytes(32).toString('base64url')
const cookie = { httpOnly: true, sameSite: 'lax' as const, path: '/' }
function prune() {
  const now = Date.now()
  for (const [id, value] of pending) if (value.expires < now) pending.delete(id)
  for (const [id, value] of sessions) if (value.expires + 1800000 < now) sessions.delete(id)
}
export function config(event: H3Event) { return useRuntimeConfig(event) }
export function requireOrigin(event: H3Event) {
  if (getHeader(event, 'origin') !== config(event).appOrigin) throw createError({statusCode:403,statusMessage:'Invalid origin'})
}
export function beginLogin(event: H3Event) {
  prune()
  if (pending.size >= 1000) throw createError({statusCode:503,statusMessage:'Login capacity reached'})
  const c = config(event), id = random(), verifier = random(), state = random()
  pending.set(id,{verifier,state,expires:Date.now()+300000})
  setCookie(event,'af_login',id,{...cookie,maxAge:300,secure:c.appOrigin.startsWith('https:')})
  const params = new URLSearchParams({client_id:'affiliate-web',response_type:'code',redirect_uri:c.appOrigin+'/api/auth/callback',scope:'openid profile offers:read tracking:write reports:read campaigns:read campaigns:write admin:read',state,code_challenge:createHash('sha256').update(verifier).digest('base64url'),code_challenge_method:'S256'})
  return c.oidcPublic+'/protocol/openid-connect/auth?'+params
}
type Tokens = {access_token:string;refresh_token?:string;expires_in:number;id_token?:string}
async function exchange(event:H3Event, params:Record<string,string>) {
  return await $fetch<Tokens>(config(event).oidcInternal+'/protocol/openid-connect/token',{method:'POST',body:new URLSearchParams({client_id:'affiliate-web',...params}),retry:0,timeout:5000})
}
async function validated(event:H3Event,t:Tokens,old?:Session):Promise<Session> {
  const identity=await $fetch<{subject:string;roles:string[]}>(config(event).backendUrl+'/api/v1/session/me',{headers:{Authorization:'Bearer '+t.access_token},retry:0,timeout:5000})
  if(old && old.subject!==identity.subject) throw createError({statusCode:401,statusMessage:'Identity changed'})
  return {token:t.access_token,refresh:t.refresh_token||old?.refresh||'',expires:Date.now()+t.expires_in*1000,roles:identity.roles,subject:identity.subject,idToken:t.id_token||old?.idToken||''}
}
export async function finishLogin(event:H3Event) {
  const id=getCookie(event,'af_login')||'', entry=pending.get(id), q=getQuery(event), c=config(event)
  pending.delete(id);deleteCookie(event,'af_login',{path:'/'})
  if(!entry||entry.expires<Date.now()||q.state!==entry.state||typeof q.code!=='string') throw createError({statusCode:400,statusMessage:'Invalid login state'})
  prune()
  if(sessions.size>=1000) throw createError({statusCode:503,statusMessage:'Session capacity reached'})
  const session=await validated(event,await exchange(event,{grant_type:'authorization_code',code:q.code,code_verifier:entry.verifier,redirect_uri:c.appOrigin+'/api/auth/callback'}))
  sessions.delete(getCookie(event,'af_session')||'')
  const sid=random();sessions.set(sid,session)
  setCookie(event,'af_session',sid,{...cookie,maxAge:1800,secure:c.appOrigin.startsWith('https:')})
}
const refreshing=new Map<string,Promise<Session|null>>()
export async function currentSession(event:H3Event):Promise<Session|null> {
  const sid=getCookie(event,'af_session')||'', session=sessions.get(sid)
  if(!session)return null
  if(session.expires>Date.now()+15000)return session
  const active=refreshing.get(sid);if(active)return active
  const task=(async()=>{try{
    if(!session.refresh)throw new Error('No refresh token')
    const next=await validated(event,await exchange(event,{grant_type:'refresh_token',refresh_token:session.refresh}),session)
    if(sessions.get(sid)!==session)return null
    sessions.set(sid,next);return next
  }catch{sessions.delete(sid);return null}finally{refreshing.delete(sid)}})()
  refreshing.set(sid,task);return task
}
export function endSession(event:H3Event) {
  const sid=getCookie(event,'af_session')||'', session=sessions.get(sid), c=config(event)
  sessions.delete(sid);deleteCookie(event,'af_session',{path:'/'})
  const params=new URLSearchParams({client_id:'affiliate-web',post_logout_redirect_uri:c.appOrigin+'/'})
  if(session?.idToken)params.set('id_token_hint',session.idToken)
  return c.oidcPublic+'/protocol/openid-connect/logout?'+params
}
