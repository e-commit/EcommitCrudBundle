/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Fake server for fetch(): records the requests and returns the stubbed responses
// A request without stub never ends
// Same API as jasmine-ajax (used before Vitest)

const stubs = []
const sentRequests = []
let originalFetch = null

export const requests = {
  mostRecent: () => sentRequests.at(-1),
  count: () => sentRequests.length
}

export function install () {
  originalFetch = window.fetch
  window.fetch = fakeFetch
}

export function uninstall () {
  window.fetch = originalFetch
  stubs.length = 0
  sentRequests.length = 0
}

export function stubRequest (urlPattern) {
  const stub = { urlPattern, response: null, error: false }
  stubs.push(stub)

  return {
    andReturn: (response) => { stub.response = response },
    andError: () => { stub.error = true }
  }
}

async function fakeFetch (url, options = {}) {
  const request = new Request(url, options) // Same checks and normalization as fetch()
  sentRequests.push({
    url: request.url,
    method: request.method,
    mode: request.mode,
    requestHeaders: Object.fromEntries(request.headers),
    params: options.body,
    data: () => Array.from(options.body.entries()) // FormData body
  })

  const stub = stubs.findLast((stub) => stub.urlPattern.test(request.url))
  if (!stub) {
    return new Promise(() => {})
  }
  if (stub.error) {
    throw new TypeError('Network request failed')
  }

  const response = new Response(stub.response.responseText, {
    status: stub.response.status,
    statusText: stub.response.statusText
  })
  if (stub.response.redirectedTo) {
    // Response after a redirect followed by fetch() ("url" and "redirected" are read-only properties of Response)
    Object.defineProperty(response, 'url', { value: stub.response.redirectedTo })
    Object.defineProperty(response, 'redirected', { value: true })
  }

  return response
}
