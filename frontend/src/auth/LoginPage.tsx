import type { FormEvent } from 'react'
import { ApiError } from '../api'
import { useLogin } from './useAuth'

const inputClass =
  'mt-1 w-full rounded-md border border-stone-400 bg-white px-3 py-2 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-700 dark:border-stone-600 dark:bg-stone-900'

export function LoginPage() {
  const login = useLogin()

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    login.mutate({ email: String(data.get('email')), password: String(data.get('password')) })
  }

  return (
    <main className="mx-auto flex min-h-dvh max-w-sm flex-col justify-center px-4">
      <h1 className="text-2xl font-semibold">candid-agent</h1>
      <p className="mt-1 text-stone-600 dark:text-stone-400">L’IA prépare, vous décidez.</p>

      <form onSubmit={submit} className="mt-8 space-y-4">
        <label className="block text-sm font-medium">
          E-mail
          <input name="email" type="email" autoComplete="username" required className={inputClass} />
        </label>
        <label className="block text-sm font-medium">
          Mot de passe
          <input name="password" type="password" autoComplete="current-password" required className={inputClass} />
        </label>

        {login.isError && (
          <p role="alert" className="text-sm text-red-700 dark:text-red-400">
            {login.error instanceof ApiError && login.error.status === 401
              ? 'Connexion refusée. Vérifiez vos identifiants ; après 5 échecs, patientez 15 minutes.'
              : 'Le serveur ne répond pas correctement. Réessayez dans un instant.'}
          </p>
        )}

        <button
          type="submit"
          disabled={login.isPending}
          className="w-full rounded-md bg-teal-700 px-3 py-2 font-medium text-white hover:bg-teal-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:opacity-60"
        >
          {login.isPending ? 'Connexion…' : 'Se connecter'}
        </button>
      </form>
    </main>
  )
}
