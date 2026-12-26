function closeNavbarDropdowns(exceptContent) {
  const openedDropdowns = document.querySelectorAll('.navbar-dropdown__content--show')
  openedDropdowns.forEach((dropdown) => {
    if (exceptContent && dropdown === exceptContent) {
      return
    }
    dropdown.classList.remove('navbar-dropdown__content--show')
    const parent = dropdown.closest('.navbar-dropdown')
    const button = parent ? parent.querySelector('.navbar-dropdown__button') : null
    if (button) {
      button.setAttribute('aria-expanded', 'false')
    }
  })
}

window.addEventListener('click', (event) => {

  if (event.target.closest('.navbar-dropdown__search')) {
    // do nothing
    return
  }

  const button = event.target.closest('.navbar-dropdown__button')
  closeNavbarDropdowns()

  if (button) {
    event.preventDefault()
    const dropdown = button.closest('.navbar-dropdown')
    if (!dropdown) {
      return
    }
    const content = dropdown.querySelector('.navbar-dropdown__content')
    if (!content) {
      return
    }
    content.classList.add('navbar-dropdown__content--show')
    button.setAttribute('aria-expanded', 'true')
    const searchInput = content.querySelector('.navbar-dropdown__search')
    if (searchInput) {
      searchInput.focus()
    }
  }

})

window.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') {
    return
  }
  const openedDropdowns = document.querySelectorAll('.navbar-dropdown__content--show')
  openedDropdowns.forEach((dropdown) => {
    const parent = dropdown.closest('.navbar-dropdown')
    dropdown.classList.remove('navbar-dropdown__content--show')
    const button = parent ? parent.querySelector('.navbar-dropdown__button') : null
    if (button) {
      button.setAttribute('aria-expanded', 'false')
      button.focus()
    }
  })
})