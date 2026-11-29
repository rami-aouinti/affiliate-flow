export default defineEventHandler(async event => {setResponseHeader(event,'Cache-Control','no-store');const s=await currentSession(event);return {authenticated:!!s,roles:s?.roles||[]}})
