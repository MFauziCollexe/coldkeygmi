export function routeMatches(route, url, exact = false) {
  const urlParts = String(url || '').split('?');
  const routeParts = String(route || '').split('?');
  const path = urlParts[0].replace(/\/+$/, '') || '/';
  const target = routeParts[0].replace(/\/+$/, '') || '/';
  const targetQuery = routeParts[1] || '';
  const urlQuery = urlParts[1] || '';
  const pathMatches = exact || targetQuery
    ? path === target
    : path === target || path.startsWith(`${target}/`);

  if (!pathMatches || !targetQuery) {
    return pathMatches;
  }

  const expectedParams = new URLSearchParams(targetQuery);
  const currentParams = new URLSearchParams(urlQuery);
  return Array.from(expectedParams.entries()).every(([key, value]) =>
    currentParams.get(key) === value,
  );
}
