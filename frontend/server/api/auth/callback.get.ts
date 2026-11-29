export default defineEventHandler(async event => {setResponseHeader(event,'Cache-Control','no-store');await finishLogin(event);return sendRedirect(event,'/')})
