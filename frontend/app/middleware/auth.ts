export default defineNuxtRouteMiddleware(() => {
  const token = useCookie<string | null>('brewcost_token')
  if (!token.value) return navigateTo('/login')
})
