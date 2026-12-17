export class ApiError extends Error {
  readonly status: number

  constructor(status: number) {
    super(`API error ${status}`)
    this.status = status
  }
}

export async function api<T>(path: string, init?: { method: string; body?: unknown }): Promise<T> {
  const response = await fetch(`/api${path}`, {
    method: init?.method ?? 'GET',
    headers: {
      Accept: 'application/json',
      ...(init?.body === undefined ? {} : { 'Content-Type': 'application/json' }),
    },
    body: init?.body === undefined ? undefined : JSON.stringify(init.body),
  })

  if (!response.ok) {
    throw new ApiError(response.status)
  }

  return (response.status === 204 ? undefined : await response.json()) as T
}
