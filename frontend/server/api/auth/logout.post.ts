export default defineEventHandler(event => {requireOrigin(event);setResponseHeader(event,'Cache-Control','no-store');return {url:endSession(event)}})
