export function matchesSearch(values, search) {
  const query = String(search ?? '').trim().toLocaleLowerCase();
  return !query || values.some((value) => String(value ?? '').toLocaleLowerCase().includes(query));
}
