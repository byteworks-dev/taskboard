export function initials(name = '') {
  return name
    .split(' ')
    .filter(Boolean)
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase()
}

// Erwartet ein Datum wie "2026-12-20" oder "2026-12-20T00:00:00.000000Z"
export function formatDue(value) {
  const [, month, day] = value.slice(0, 10).split('-')
  return `${day}.${month}.`
}

export function isOverdue(task) {
  if (!task.due_date || task.status === 'done') return false
  const today = new Date().toLocaleDateString('sv-SE') // YYYY-MM-DD in lokaler Zeit
  return task.due_date.slice(0, 10) < today
}
