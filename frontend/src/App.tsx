import { LoginPage } from './auth/LoginPage'
import { useLogout, useUser } from './auth/useAuth'

export default function App() {
  const user = useUser()
  const logout = useLogout()

  if (user.isPending) {
    return <p className="p-8">Chargement…</p>
  }

  if (user.isError) {
    return (
      <div role="alert" className="p-8">
        <p>Impossible de joindre le serveur.</p>
        <button type="button" onClick={() => void user.refetch()} className="mt-2 underline">
          Réessayer
        </button>
      </div>
    )
  }

  if (user.data === null) {
    return <LoginPage />
  }

  return (
    <>
      <header className="border-b border-stone-300 dark:border-stone-800">
        <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3">
          <span className="font-semibold">candid-agent</span>
          <div className="flex items-center gap-4 text-sm">
            <span className="text-stone-600 dark:text-stone-400">{user.data.email}</span>
            <button type="button" onClick={() => logout.mutate()} disabled={logout.isPending} className="underline">
              Se déconnecter
            </button>
          </div>
        </div>
      </header>
      <main className="mx-auto max-w-5xl px-4 py-10">
        {logout.isError && <p role="alert">La déconnexion a échoué. Réessayez.</p>}
        <h1 className="text-xl font-semibold">Le socle est en place</h1>
        <p className="mt-2 max-w-prose text-stone-600 dark:text-stone-400">
          La prochaine étape est votre profil : import du CV, puis correction et validation des faits extraits.
        </p>
      </main>
    </>
  )
}
