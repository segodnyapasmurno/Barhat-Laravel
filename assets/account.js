const menu = document.getElementById('menu')
menu.onclick = () => menu.setAttribute('aria-expanded',document.getElementById('links').classList.toggle('open'))

for (const button of document.querySelectorAll('.cancel')) {
  button.onclick = async () => {
    if (!confirm('Отменить бронирование №' + button.dataset.id + '?')) return
    button.disabled = true
    try {
      const response = await fetch('/api/cancel', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ id: Number(button.dataset.id), status: 'Отменена' })
      })
      if (response.status === 401 || response.status === 419) return location.reload()
      if (!response.ok) throw Error('Не удалось отменить бронь. Обновите страницу.')
      location.replace('/account')
    } catch (error) {
      alert(error.message)
      button.disabled = false
    }
  }
}
