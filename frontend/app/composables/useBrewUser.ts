import type { BrewUser } from '~/composables/useBrewApi'

export function useBrewUser() {
  const user = useState<BrewUser | null>('brew-user', () => null)
  const { request } = useBrewApi()
  const colorMode = useColorMode()

  function setUser(value: BrewUser) {
    user.value = value
    colorMode.preference = value.theme_preference
  }

  async function refresh() {
    setUser(await request<BrewUser>('/user'))
  }

  return { user, setUser, refresh }
}
