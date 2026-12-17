import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError } from '../api'

export type User = { email: string }
export type Credentials = { email: string; password: string }

const userKey = ['me']

/** The signed-in user, or null when there is no session. */
export function useUser() {
  return useQuery({
    queryKey: userKey,
    queryFn: async () => {
      try {
        return await api<User>('/me')
      } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
          return null
        }
        throw error
      }
    },
    retry: false,
  })
}

export function useLogin() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (credentials: Credentials) => api<User>('/login', { method: 'POST', body: credentials }),
    onSuccess: (user) => queryClient.setQueryData(userKey, user),
  })
}

export function useLogout() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: () => api<void>('/logout', { method: 'POST' }),
    onSuccess: () => {
      // Keep the observed user query, so that the page updates; drop everything else.
      queryClient.setQueryData(userKey, null)
      queryClient.removeQueries({ predicate: (query) => query.queryKey[0] !== userKey[0] })
    },
  })
}
