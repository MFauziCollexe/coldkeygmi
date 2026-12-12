export function paginateLocally(items, page, perPage = 10) {
  const total = items.length;
  const last_page = Math.max(1, Math.ceil(total / perPage));
  const current_page = Math.min(Math.max(1, Number(page) || 1), last_page);
  const start = (current_page - 1) * perPage;

  return {
    data: items.slice(start, start + perPage),
    current_page,
    last_page,
    per_page: perPage,
    total,
  };
}
