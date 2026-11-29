export default defineEventHandler(event => {setResponseHeader(event,'Cache-Control','no-store');return sendRedirect(event,beginLogin(event))})
