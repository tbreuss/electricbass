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

window.addEventListener('click', (event) => {
  const toggle = event.target.closest('.navbar__toggle')
  if (!toggle) {
    return
  }

  const menuId = toggle.getAttribute('aria-controls')
  const menu = menuId ? document.getElementById(menuId) : null
  if (!menu) {
    return
  }

  const isOpen = menu.classList.toggle('navbar__menu--open')
  toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false')
  toggle.setAttribute('aria-label', isOpen ? 'Menü schliessen' : 'Menü öffnen')
})

window.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') {
    return
  }

  const toggle = document.querySelector('.navbar__toggle[aria-expanded="true"]')
  if (!toggle) {
    return
  }

  const menuId = toggle.getAttribute('aria-controls')
  const menu = menuId ? document.getElementById(menuId) : null
  if (!menu || !menu.classList.contains('navbar__menu--open')) {
    return
  }

  menu.classList.remove('navbar__menu--open')
  toggle.setAttribute('aria-expanded', 'false')
  toggle.setAttribute('aria-label', 'Menü öffnen')
  if (event.target instanceof Node && menu.contains(event.target)) {
    toggle.focus()
  }
})