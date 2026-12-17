import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test, vi } from 'vitest'
import App from './App'

type Reply = { status: number; body?: unknown }

function renderApp(replies: Record<string, Reply>) {
  const fetchMock = vi.fn(async (url: string, _init?: RequestInit) => {
    const reply = replies[url]
    if (!reply) throw new Error(`Unexpected call to ${url}`)
    return new Response(reply.body === undefined ? null : JSON.stringify(reply.body), { status: reply.status })
  })
  vi.stubGlobal('fetch', fetchMock)
  render(
    <QueryClientProvider client={new QueryClient()}>
      <App />
    </QueryClientProvider>,
  )
  return fetchMock
}

async function submitCredentials() {
  await userEvent.type(await screen.findByLabelText('E-mail'), 'camille@example.test')
  await userEvent.type(screen.getByLabelText('Mot de passe'), 'correct-horse-battery')
  await userEvent.click(screen.getByRole('button', { name: 'Se connecter' }))
}

test('signs the user in', async () => {
  const fetchMock = renderApp({
    '/api/me': { status: 401 },
    '/api/login': { status: 200, body: { email: 'camille@example.test' } },
  })
  await submitCredentials()

  expect(await screen.findByText('camille@example.test')).toBeInTheDocument()
  expect(fetchMock.mock.lastCall?.[1]?.body).toBe(
    JSON.stringify({ email: 'camille@example.test', password: 'correct-horse-battery' }),
  )
})

test('explains a refused login', async () => {
  renderApp({ '/api/me': { status: 401 }, '/api/login': { status: 401 } })
  await submitCredentials()

  expect(await screen.findByRole('alert')).toHaveTextContent('Connexion refusée')
})

test('returns to the login page after logout', async () => {
  renderApp({
    '/api/me': { status: 200, body: { email: 'camille@example.test' } },
    '/api/logout': { status: 204 },
  })
  await userEvent.click(await screen.findByRole('button', { name: 'Se déconnecter' }))

  expect(await screen.findByRole('button', { name: 'Se connecter' })).toBeInTheDocument()
})

test('does not show the login page when the server is down', async () => {
  renderApp({ '/api/me': { status: 500 } })

  expect(await screen.findByRole('alert')).toHaveTextContent('Impossible de joindre le serveur')
})
