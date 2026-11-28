/*
 * Bargh Shop unified JavaScript
 * Storefront pages use the legacy app.js.old behavior.
 * Admin dashboard pages use the newer app.js behavior.
 * Keep this file loaded where the two original files were previously loaded.
 */

/* =========================
   STOREFRONT (legacy behavior)
   Runs on public/store pages only.
   ========================= */
{
  if (!document.getElementById('admin-dashboard')) {
// Constants for class names
const ACTIVE_CLASS = 'active';
const DARK_THEME = 'dark';
const LIGHT_THEME = 'light';
const ROTATE_CLASS = 'rotate-90';

// Selectors
const themeToggleButtons = document.querySelectorAll('.toggle-theme');
const searchButton = document.querySelector('.search-btn-open');
const searchModal = document.querySelector('.search-modal');
const openCartButton = document.querySelector('.open-cart');
const cart = document.querySelector('.cart');
const overlay = document.querySelector('.overlay');
const searchOverlay = document.querySelector('.search-overlay');
const closeCartButton = document.querySelector('.close-cart');
const mobileMenu = document.querySelector('.mobile-menu');
const openMenuButton = document.querySelector('.open-menu-mobile');
const closeMenuButton = document.querySelector('.close-menu-mobile');
const openCategory = document.querySelector('.open-category');
const categorySlide = document.querySelector('.category-slide');
const closeCategorySlide = document.querySelector('.close-category-slide');
const citylistMenu = document.querySelector('.citylist-menu');
const citylistOpen = document.querySelector('.citylist-open');
const openCartMobileButton = document.querySelector('.open-mobile-cart');
const mobileCart = document.querySelector('.mobile-cart');
const openMobileSearch = document.querySelector('.open-mobile_search-modal');
const closeMobileSearch = document.querySelector('.close-mobile_search-modal');
const MobileSearch = document.querySelector('.mobile_search-modal');
const navbar = document.querySelector('.bottom-navbar');
let lastScrollTop = 0;


// / Utility Functions
const toggleClass = (element, className, condition) => {
  if (condition) {
    element.classList.add(className);
  } else {
    element.classList.remove(className);
  }
};

// Theme Toggle Function
const toggleTheme = () => {
  const isDarkMode = localStorage.getItem('theme') === DARK_THEME;
  document.documentElement.classList.toggle(DARK_THEME, !isDarkMode);
  localStorage.setItem('theme', isDarkMode ? LIGHT_THEME : DARK_THEME);
};


// Event Listeners for Theme Toggle
// Add click listeners to toggle theme buttons
themeToggleButtons.forEach(button => {
  button.addEventListener('click', toggleTheme);
});

// Event Listener for Search Button
searchButton?.addEventListener('click', () => {
  searchModal.classList.add('active');
  searchButton.classList.add('active');
  searchOverlay.classList.add('active');
});

// Event Listener for Overlay Click 
overlay?.addEventListener('click', () => {
  overlay.classList.remove('active');
  searchModal.classList.remove('active');
  searchButton.classList.remove('active');
  cart.classList.remove('active');
  citylistMenu.classList.remove('active');
  mobileMenu.classList.remove('active')
});

// Event Listener for Search Overlay Click
searchOverlay?.addEventListener('click', () => {
  searchOverlay.classList.remove('active');
  searchModal.classList.remove('active');
  sortModal.classList.remove('active')
  filterModal.classList.remove('active')
});

// Event Listener for Opening Cart
openCartButton?.addEventListener('click', () => {
  cart.classList.add('active');
  overlay.classList.add('active');
});

// Event Listener for Closing Cart
closeCartButton?.addEventListener('click', () => {
  cart.classList.remove('active');
  overlay.classList.remove('active');
});

// Event Listener for City List Menu
citylistOpen?.addEventListener('click', () => {
  citylistMenu.classList.add('active');
  overlay.classList.add('active');
});

openCartMobileButton?.addEventListener('click', () => {
  overlay.classList.add('active')
  mobileCart.classList.add('active')
});

openMenuButton?.addEventListener('click', () => {
  mobileMenu.classList.add('active')
  overlay.classList.add('active')
})
closeMenuButton?.addEventListener('click', () => {
  mobileMenu.classList.remove('active')
  overlay.classList.remove('active')
})


// Custom Input Fields with Increment/Decrement Buttons
document.addEventListener('DOMContentLoaded', () => {
  // Event Listener for Increment Buttons
  document.querySelectorAll('.increment').forEach(button => {
    button.addEventListener('click', event => {
      const input = event.target.closest('button').querySelector('.custom-input');
      const value = parseInt(input.value) || 0;
      if (value < 20) {
        input.value = value + 1;
      }
    });
  });

  // Event Listener for Decrement Buttons
  document.querySelectorAll('.decrement').forEach(button => {
    button.addEventListener('click', event => {
      const input = event.target.closest('button').querySelector('.custom-input');
      const value = parseInt(input.value) || 0;
      if (value > 0) {
        input.value = value - 1;
      }
    });
  });
});


openCategory?.addEventListener('click', () => {
  toggleClass(categorySlide, ACTIVE_CLASS, true);
});

closeCategorySlide?.addEventListener('click', () => {
  toggleClass(categorySlide, ACTIVE_CLASS, false);
});

// Category Details
const initializeCategoryDetails = () => {
  document.querySelectorAll('.open-detail-category').forEach(item => {
    item.addEventListener('click', () => {
      const detailCategory = item.nextElementSibling;
      if (detailCategory) {
        toggleClass(detailCategory, ACTIVE_CLASS, true);
      }
    });
  });

  document.querySelectorAll('.close-detail-category').forEach(closeButton => {
    closeButton.addEventListener('click', () => {
      const detailCategory = closeButton.closest('.detail-category');
      if (detailCategory) {
        toggleClass(detailCategory, ACTIVE_CLASS, false);
      }
    });
  });
};

// Submenu Toggle
const initializeSubmenuToggle = () => {
  document.querySelectorAll('.open-submenu').forEach(item => {
    item.addEventListener('click', function () {
      const submenu = this.nextElementSibling;
      const svg = this.querySelector('svg');
      const isActive = submenu.classList.contains(ACTIVE_CLASS);

      document.querySelectorAll('.menu-category-submenu').forEach(sub => {
        sub.classList.remove(ACTIVE_CLASS);
      });
      document.querySelectorAll('.open-submenu svg').forEach(svgItem => {
        svgItem.classList.add(ROTATE_CLASS);
      });

      if (!isActive) {
        toggleClass(submenu, ACTIVE_CLASS, true);
        toggleClass(svg, ROTATE_CLASS, false);
      }
    });
  });
};


// Initialize Event Listeners
document.addEventListener('DOMContentLoaded', () => {
  initializeCategoryDetails();
  initializeSubmenuToggle();
});

// NAVBAR MOBILE LOGIC
window.addEventListener('scroll', () => {
  let currentScroll = window.pageYOffset || document.documentElement.scrollTop;

  if (currentScroll > lastScrollTop) {
    navbar.classList.add('hidden');
  } else {
    navbar.classList.remove('hidden');
  }

  lastScrollTop = currentScroll <= 0 ? 0 : currentScroll;
});

openMobileSearch?.addEventListener('click', () => {
  MobileSearch.classList.add('active')
})

closeMobileSearch?.addEventListener('click', () => {
  MobileSearch.classList.remove('active')
})

// MEGA-MENU
document.addEventListener("DOMContentLoaded", function () {
  const categoryItems = document.querySelectorAll(".megamenu_category-item");
  const leftMenus = document.querySelectorAll(".megamenu_left-item");

  categoryItems.forEach((item, index) => {
    item.addEventListener("mouseenter", function () {
      document.querySelector(".megamenu_category-item.active")?.classList.remove("active");
      document.querySelector(".megamenu_left-item.active")?.classList.remove("active");
      item.classList.add("active");

      if (leftMenus[index]) {
        leftMenus[index].classList.add("active");
      }
    });
  });
});

// formvalidatiom 
document.addEventListener("DOMContentLoaded", function () {
  const inputField = document.querySelector("input[type='text']");
  const errorMessage = document.querySelector("p.text-error");
  const submitButton = document.querySelector(".submit-btn");

  function validateInput(value) {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const phonePattern = /^09\d{9}$/;

    if (!value) {
      return "این فیلد نمی‌تواند خالی باشد";
    } else if (!emailPattern.test(value) && !phonePattern.test(value)) {
      return "لطفا ایمیل یا شماره موبایل معتبر وارد کنید";
    }
    return "";
  }

  inputField?.addEventListener("input", function () {
    const error = validateInput(inputField.value.trim());

    if (error) {
      errorMessage.textContent = error;
      errorMessage.classList.add("active");
      submitButton.classList.add("submit-btn-invisable");
    } else {
      errorMessage.textContent = "";
      errorMessage.classList.remove("active");
      submitButton.classList.remove("submit-btn-invisable");
    }
  });
});


document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('otp-form')
  if (!form) return

  const inputs = [...form.querySelectorAll('input[type=text]')]
  const submit = form.querySelector('button[type=submit]')

  const handleKeyDown = (e) => {
    if (
      !/^[0-9]{1}$/.test(e.key)
      && e.key !== 'Backspace'
      && e.key !== 'Delete'
      && e.key !== 'Tab'
      && !e.metaKey
    ) {
      e.preventDefault()
    }

    if (e.key === 'Delete' || e.key === 'Backspace') {
      const index = inputs.indexOf(e.target);
      if (index > 0) {
        inputs[index - 1].value = '';
        inputs[index - 1].focus();
      }
    }
  }

  const handleInput = (e) => {
    const { target } = e
    const index = inputs.indexOf(target)
    if (target.value) {
      if (index < inputs.length - 1) {
        inputs[index + 1].focus()
      } else {
        submit.focus()
      }
    }
  }

  const handleFocus = (e) => {
    e.target.select()
  }

  const handlePaste = (e) => {
    e.preventDefault()
    const text = e.clipboardData.getData('text')
    if (!new RegExp(`^[0-9]{${inputs.length}}$`).test(text)) {
      return
    }
    const digits = text.split('')
    inputs.forEach((input, index) => input.value = digits[index])
    submit.focus()
  }

  inputs.forEach((input) => {
    input.addEventListener('input', handleInput)
    input.addEventListener('keydown', handleKeyDown)
    input.addEventListener('focus', handleFocus)
    input.addEventListener('paste', handlePaste)
  })
})


// OTP TIMER
document.addEventListener("DOMContentLoaded", function () {
  const timerElement = document.querySelector('.login-timer');
  const timerTextElement = document.querySelector('.login-timer_text');
  const resendButton = document.querySelector('.resend-code');

  if (timerElement && resendButton && timerTextElement) {
    let time = 180;
    let timerInterval;

    function updateTimer() {
      const minutes = Math.floor(time / 60);
      const seconds = time % 60;

      timerElement.textContent = `${padZero(minutes)}:${padZero(seconds)}`;

      if (time <= 0) {
        clearInterval(timerInterval);
        timerTextElement.classList.add('hidden');
        resendButton.classList.add('active');
        resendButton.removeAttribute('disabled');
        return;
      }

      time--;
    }

    function padZero(num) {
      return num < 10 ? "0" + num : num;
    }

    function startTimer() {
      clearInterval(timerInterval);
      time = 180;
      timerTextElement.classList.remove('hidden');
      timerTextElement.classList.add('flex');
      resendButton.classList.remove('active');
      resendButton.setAttribute('disabled', 'true');
      updateTimer();
      timerInterval = setInterval(updateTimer, 1000);
    }

    startTimer();

    resendButton.addEventListener('click', function () {
      if (resendButton.classList.contains('active')) {
        startTimer();
      }
    });
  }
});

// PASSWORD INPUT 
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-toggle='password']").forEach(function (wrapper) {
    const passwordInput = wrapper.querySelector("input");
    const toggleButton = wrapper.querySelector(".toggle-password");
    const toggleIcon = toggleButton.querySelector("use");

    toggleButton.addEventListener("click", function () {
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        toggleIcon.setAttribute("href", "#eye-slash");
      } else {
        passwordInput.type = "password";
        toggleIcon.setAttribute("href", "#eye");
      }
    });
  });
});
// NEW PASSWORD
document.addEventListener("DOMContentLoaded", function () {
  const passwordInput = document.getElementById("passwordInput");
  const confirmPassword = document.getElementById("confirmPassword");
  const bar1 = document.getElementById("bar1");
  const bar2 = document.getElementById("bar2");
  const bar3 = document.getElementById("bar3");

  const lengthCheck = document.getElementById("lengthCheck");
  const numberCheck = document.getElementById("numberCheck");
  const uppercaseCheck = document.getElementById("uppercaseCheck");

  passwordInput?.addEventListener("input", function () {
    let password = passwordInput.value;
    let isLengthValid = password.length >= 8;
    let hasNumber = /[0-9]/.test(password);
    let hasUppercase = /[A-Z]/.test(password);

    updateRequirement(lengthCheck, isLengthValid);
    updateRequirement(numberCheck, hasNumber);
    updateRequirement(uppercaseCheck, hasUppercase);

    let strength = isLengthValid + hasNumber + hasUppercase;

    resetBars();

    if (strength === 1) {
      bar1.classList.replace("bg-gray-300", "bg-red-500");
    } else if (strength === 2) {
      bar1.classList.replace("bg-gray-300", "bg-amber-400");
      bar2.classList.replace("bg-gray-300", "bg-amber-400");
    } else if (strength === 3) {
      bar1.classList.replace("bg-gray-300", "bg-green-500");
      bar2.classList.replace("bg-gray-300", "bg-green-500");
      bar3.classList.replace("bg-gray-300", "bg-green-500");
    }
  });

  function updateRequirement(element, isValid) {
    element.style.display = isValid ? "none" : "flex";
  }

  function resetBars() {
    [bar1, bar2, bar3].forEach(bar => {
      bar.classList.remove("bg-red-500", "bg-amber-400", "bg-green-500");
      bar.classList.add("bg-gray-300");
    });
  }

  document.querySelectorAll(".toggle-password").forEach(button => {
    button.addEventListener("click", function () {
      const input = this.parentElement.querySelector("input");
      if (input.type === "password") {
        input.type = "text";
      } else {
        input.type = "password";
      }
    });
  });

  confirmPassword?.addEventListener("input", function () {
    if (confirmPassword.value !== passwordInput.value) {
      confirmPassword.setCustomValidity("رمز عبور تطابق ندارد");
    } else {
      confirmPassword.setCustomValidity("");
    }
  });
});




// LODING CODE
const lodingBtn = document.getElementById('loding-btn')
const lodingModal = document.querySelector('.loding-modal')

lodingBtn?.addEventListener('click', () => {
  lodingModal.classList.add('active')
  overlay.classList.add('active')
})

overlay?.addEventListener('click', () => lodingModal.classList.remove('active'))



// accordion
document.addEventListener("DOMContentLoaded", function () {
  const accordions = document.querySelectorAll('.accordion-btn');

  if (accordions.length > 0) { // بررسی وجود آکاردئون در صفحه
    accordions.forEach(btn => {
      btn.addEventListener('click', function () {
        const content = this.nextElementSibling;
        const icon = this.querySelector('.accordion-icon');

        if (content.style.maxHeight) {
          content.style.maxHeight = null;
          icon.classList.remove('rotate-180');
        } else {
          document.querySelectorAll('.accordion-content').forEach(item => {
            item.style.maxHeight = null;
            item.previousElementSibling.querySelector('.accordion-icon').classList.remove('rotate-180');
          });

          content.style.maxHeight = content.scrollHeight + "px";
          icon.classList.add('rotate-180');
        }
      });
    });
  }
});



// toggleAccordion at Shop Page
window.toggleAccordion = function toggleAccordion(index) {
  const content = document.getElementById(`content-${index}`);
  const icon = document.querySelector(`#icon-${index} svg`);

  if (content.style.maxHeight && content.style.maxHeight !== '0px') {
    content.style.maxHeight = '0';
    icon.classList.remove('-rotate-90');
  } else {
    content.style.maxHeight = content.scrollHeight + 'px';
    icon.classList.add('-rotate-90'); 
  }
};


// PRICE RANGE
document.querySelectorAll(".price-slider").forEach((sliderContainer) => {
  const priceElements = sliderContainer.querySelectorAll(".price-input p");
  const rangeInputs = sliderContainer.querySelectorAll(".range-input input");
  const range = sliderContainer.querySelector(".slider-bar .progress");
  let priceGap = 1000;

  function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  }

  rangeInputs.forEach((input) => {
    input.addEventListener("input", (e) => {
      let minVal = parseInt(rangeInputs[0].value) * 10;
      let maxVal = parseInt(rangeInputs[1].value) * 10;

      if (maxVal - minVal < priceGap) {
        if (e.target.classList.contains("min-range")) {
          rangeInputs[0].value = (maxVal - priceGap) / 10;
        } else {
          rangeInputs[1].value = (minVal + priceGap) / 10;
        }
      } else {
        priceElements[0].textContent = formatNumber(minVal);
        priceElements[1].textContent = formatNumber(maxVal);
        range.style.left = (rangeInputs[0].value / rangeInputs[0].max) * 100 + "%";
        range.style.right = 100 - (rangeInputs[1].value / rangeInputs[1].max) * 100 + "%";
      }
    });
  });
});


// SOERT MODALS - SHOP PAGE
const sortModal = document.querySelector('.sort-modal')
const sortModalOpen = document.querySelector('.sort-modal-open')
const sortModalClose = document.querySelector('.sort-modal-close')

sortModalOpen?.addEventListener('click', ()=> {
  searchOverlay.classList.add('active')
  sortModal.classList.add('active')
})

sortModalClose?.addEventListener('click'  , ()=> {
  searchOverlay.classList.remove('active')
  sortModal.classList.remove('active')
})

// FILTER MODALS - SHOP PAGE
const filterModal = document.querySelector('.filter-modal')
const filterModalOpen = document.querySelector('.filter-modal-open')
const filterModalClose = document.querySelector('.filter-modal-close')

filterModalOpen?.addEventListener('click', ()=> {
  searchOverlay.classList.add('active')
  filterModal.classList.add('active')
})

filterModalClose?.addEventListener('click'  , ()=> {
  searchOverlay.classList.remove('active')
  filterModal.classList.remove('active')
})
  }
}

/* =========================
   ADMIN DASHBOARD (new behavior)
   Runs only when #admin-dashboard exists.
   ========================= */
;(function initAdminDashboardModule() {
/*
 * Bargh Shop admin dashboard
 * Framework-free JavaScript. Replace the sample arrays or render functions
 * with PHP/API responses when connecting the frontend to your backend.
 */

'use strict'

const iconPaths = {
  menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
  grid: '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
  bell: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
  sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/>',
  box: '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v9"/>',
  bag: '<path d="M6 8h12l1 13H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
  users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
  file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
  folder: '<path d="M3 6a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
  message: '<path d="M21 15a4 4 0 0 1-4 4H8l-5 3 1.7-5A7 7 0 0 1 3 12V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/>',
  settings: '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 1 1-14 0 7 7 0 0 1 14 0ZM12 2v3M12 19v3M2 12h3M19 12h3"/>',
  chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  image: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
  refresh: '<path d="M20 7h-5V2M4 17h5v5"/><path d="M6.1 8a7 7 0 0 1 11.4-2.7L20 7M4 17l2.5 1.7A7 7 0 0 0 17.9 16"/>',
  logout: '<path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>',
  chevron: '<path d="m9 18 6-6-6-6"/>',
  percent: '<circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/><path d="m19 5-14 14"/>',
}

const stats = [
  {
    title: 'کاربران',
    value: '—',
    key: 'total_users',
    icon: 'users',
    color: '#ff9300',
    theme: 'stat-orange',
    available: true
  },
  {
    title: 'مقالات',
    value: '—',
    key: 'total_articles',
    icon: 'file',
    color: '#8b3dff',
    theme: 'stat-purple',
    available: true
  },
  {
    title: 'کل محصولات',
    value: '—',
    key: 'total_products',
    icon: 'box',
    color: '#10c76f',
    theme: 'stat-green',
    available: true
  },
  {
    title: 'کل سفارش‌ها',
    value: '—',
    key: 'total_orders',
    icon: 'bag',
    color: '#176cff',
    theme: 'stat-blue',
    available: true
  },
]

let orders = []

const products = [
  ['دوربین مداربسته هایک‌ویژن DS-2CD', 'فروش: ۴۲', '۶۳,۰۰۰,۰۰۰ تومان'],
  ['هارد دیسک DVR 16CH', 'فروش: ۳۵', '۴۸,۵۰۰,۰۰۰ تومان'],
  ['سوئیچ شبکه ۲۴ پورت Hikvision', 'فروش: ۲۸', '۳۱,۲۰۰,۰۰۰ تومان'],
  ['دستگاه NVR 8CH', 'فروش: ۲۲', '۲۴,۳۰۰,۰۰۰ تومان'],
  ['دوربین وایرلس شیائومی', 'فروش: ۱۹', '۱۸,۸۰۰,۰۰۰ تومان'],
]

const articles = [
  ['راهنمای انتخاب بهترین دوربین مداربسته', '۱ روز پیش · ۱.۲K بازدید'],
  ['تفاوت DVR و NVR چیست؟', '۲ روز پیش · ۸۹۰ بازدید'],
  ['بهترین برندهای سوئیچ شبکه در ۲۰۲۶', '۳ روز پیش · ۸۹۰ بازدید'],
]

const navItems = [
  ['دسته بندی‌ها', 'folder'], ['برندها', 'settings'], ['سفارش‌ها', 'bag'], ['مشتریان', 'users'],
  ['مقالات', 'file'], ['دیدگاه‌ها', 'message'], ['کدهای تخفیف', 'percent'], ['تنظیمات', 'settings'],
  ['گزارشات', 'chart'], ['فایل‌ها و رسانه', 'image'],
]

function icon(name, className = '') {
  return `<svg class="${className}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${iconPaths[name] || ''}</svg>`
}

function renderIcons(root = document) {
  root.querySelectorAll('[data-icon]').forEach((element) => {
    element.innerHTML = icon(element.dataset.icon)
  })
}

function renderNavigation() {
  const navEl = document.getElementById('main-navigation');
  if (!navEl) return;
  // If navigation is already rendered by PHP on the server, preserve it!
  if (navEl.children.length > 0) return;

  const expandable = ['دسته بندی‌ها', 'برندها', 'سفارش‌ها', 'تنظیمات']
  navEl.innerHTML = `
    <button class="nav-item active" type="button" data-section="dashboard">${icon('grid')}<span>داشبورد</span></button>
    <div class="nav-group">
      <button class="nav-item product-menu-button" type="button">${icon('box')}<span>محصولات</span>${icon('chevron', 'nav-chevron expanded')}</button>
      <div class="sub-nav">
        <a href="products.php">همه محصولات</a><a href="product-create.php">افزودن محصول</a>
        <a href="categories.php">دسته‌بندی‌ها</a><a href="brands.php">برندها</a>
      </div>
    </div>
    ${navItems.map(([label, iconName]) => `
      <button class="nav-item" type="button" data-section="${label}">
        ${icon(iconName)}<span>${label}</span>
        ${label === 'سفارش‌ها' ? '<b class="nav-badge">۱۲</b>' : ''}
        ${expandable.includes(label) ? icon('chevron', 'nav-chevron') : ''}
      </button>`).join('')}
  `
}


async function renderStats() {
  const section = document.getElementById('statistics-section');

  if (!section) return;

  // ابتدا کارت‌ها را با حالت بارگذاری نمایش می‌دهیم
  section.innerHTML = stats.map((stat, index) => `
    <article id="stat-card-${index + 1}" class="stat-card ${stat.theme}">
      <div class="stat-icon" style="color:${stat.color}">
        ${icon(stat.icon)}
      </div>

      <div class="stat-copy">
        <span>${stat.title}</span>
        <strong>...</strong>
        <small>در حال دریافت اطلاعات</small>
      </div>

      <svg class="sparkline" viewBox="0 0 100 54" aria-hidden="true">
        <path d="M2 47 C15 33 22 17 36 21 S54 38 67 28 S82 4 98 18"
          fill="none" stroke="${stat.color}" stroke-width="2.5"/>
      </svg>
    </article>
  `).join('');

  try {
    const response = await fetch('api/dashboard-stats.php');

    if (!response.ok) {
      throw new Error('خطا در دریافت اطلاعات از سرور');
    }

    const result = await response.json();

    if (!result.success) {
      throw new Error(result.message || 'دریافت اطلاعات ناموفق بود');
    }

    const data = result.data;

    section.innerHTML = stats.map((stat, index) => {
      let value = '—';
      let description = 'اتصال در مرحله بعد';

      if (stat.available) {
        value = Number(data[stat.key] || 0)
          .toLocaleString('fa-IR');

        description = 'اطلاعات واقعی دیتابیس';
      }

      return `
        <article id="stat-card-${index + 1}" class="stat-card ${stat.theme}">
          <div class="stat-icon" style="color:${stat.color}">
            ${icon(stat.icon)}
          </div>

          <div class="stat-copy">
            <span>${stat.title}</span>
            <strong>${value}</strong>
            <small>${description}</small>
          </div>

          <svg class="sparkline" viewBox="0 0 100 54" aria-hidden="true">
            <path d="M2 47 C15 33 22 17 36 21 S54 38 67 28 S82 4 98 18 L98 54H2Z"
              fill="${stat.color}" opacity=".12"/>
            <path d="M2 47 C15 33 22 17 36 21 S54 38 67 28 S82 4 98 18"
              fill="none" stroke="${stat.color}" stroke-width="2.5"/>
          </svg>
        </article>
      `;
    }).join('');

    // به‌روزرسانی کارت وضعیت سفارش‌ها بر اساس دیتابیس
    const donutTotal = document.querySelector('.donut-chart strong');
    if (donutTotal && data.total_orders !== undefined) {
      donutTotal.textContent = Number(data.total_orders).toLocaleString('fa-IR');
    }
    const navBadge = document.querySelector('.nav-badge');
    if (navBadge && data.total_orders !== undefined) {
      navBadge.textContent = Number(data.total_orders).toLocaleString('fa-IR');
    }

    const statusUl = document.querySelector('.status-content ul');
    if (statusUl && data.total_orders !== undefined) {
      const tot = Number(data.total_orders) || 0;
      const calcPct = (cnt) => tot > 0 ? Math.round((cnt / tot) * 100) : 0;
      const paid = Number(data.paid_orders || 0);
      const pending = Number(data.pending_orders || 0);
      const cancelled = Number(data.cancelled_orders || 0);
      const processing = Number(data.processing_orders || 0);

      statusUl.innerHTML = `
        <li><i class="green"></i>پرداخت شده <b>${paid.toLocaleString('fa-IR')} (${calcPct(paid)}٪)</b></li>
        <li><i class="orange"></i>در انتظار پرداخت <b>${pending.toLocaleString('fa-IR')} (${calcPct(pending)}٪)</b></li>
        <li><i class="red"></i>لغو شده <b>${cancelled.toLocaleString('fa-IR')} (${calcPct(cancelled)}٪)</b></li>
        <li><i class="blue"></i>در حال پردازش <b>${processing.toLocaleString('fa-IR')} (${calcPct(processing)}٪)</b></li>
      `;
    }

    // به‌روزرسانی سفارش‌های اخیر بر اساس دیتابیس
    if (Array.isArray(data.recent_orders)) {
      const statusMap = {
        pending: { label: 'در انتظار پرداخت', cls: 'pending' },
        processing: { label: 'در حال پردازش', cls: 'processing' },
        shipped: { label: 'ارسال شده', cls: 'processing' },
        delivered: { label: 'تحویل داده شده', cls: 'paid' },
        cancelled: { label: 'لغو شده', cls: 'cancelled' },
        refunded: { label: 'مرجوع شده', cls: 'cancelled' }
      };

      orders = data.recent_orders.map((o) => {
        let statusInfo = statusMap[o.status] || { label: o.status, cls: 'pending' };
        if (o.payment_status === 'paid' && o.status !== 'cancelled') {
          statusInfo = { label: 'پرداخت شده', cls: 'paid' };
        }
        const price = Number(o.payable_amount || 0).toLocaleString('fa-IR') + ' تومان';
        const date = o.created_at ? new Date(o.created_at).toLocaleDateString('fa-IR') : '—';
        return [o.order_number, o.receiver_name, date, price, statusInfo.label, statusInfo.cls];
      });

      renderOrders();
    }

    // به‌روزرسانی محصولات پرفروش و مقالات با داده‌های واقعی دیتابیس
    if (Array.isArray(data.top_products) && data.top_products.length > 0) {
      renderProducts(data.top_products);
    }
    if (Array.isArray(data.latest_articles) && data.latest_articles.length > 0) {
      renderArticles(data.latest_articles);
    }

  } catch (error) {
    console.error('Dashboard Stats Error:', error);

    section.querySelectorAll('.stat-copy strong').forEach(element => {
      element.textContent = 'خطا';
    });

    section.querySelectorAll('.stat-copy small').forEach(element => {
      element.textContent = 'دریافت اطلاعات ناموفق بود';
    });
  }
}


function renderOrders(query = '') {
  const ordersListEl = document.getElementById('orders-list')
  if (!ordersListEl) return

  const normalizedQuery = query.trim().toLowerCase()
  const filtered = orders.filter((order) => order.join(' ').toLowerCase().includes(normalizedQuery))

  if (orders.length === 0) {
    ordersListEl.innerHTML = '<div class="empty-state">هنوز هیچ سفارشی در سیستم ثبت نشده است.</div>'
    return
  }

  ordersListEl.innerHTML = filtered.length
    ? filtered.map((order) => `
      <div class="order-row" data-order-id="${order[0]}">
        ${icon('box', 'order-icon')}<b>${order[0]}</b><strong>${order[1]}</strong>
        <span>${order[2]}</span><em>${order[3]}</em><i class="status ${order[5]}">${order[4]}</i>
      </div>`).join('')
    : '<div class="empty-state">سفارشی با این عبارت پیدا نشد.</div>'
}

function renderArticles(customArticles = null) {
  const listEl = document.getElementById('articles-list')
  if (!listEl) return
  const items = customArticles || articles
  listEl.innerHTML = items.map((article, index) => {
    const title = article.title || article[0]
    const info = article.views !== undefined ? `${Number(article.views).toLocaleString('fa-IR')} بازدید` : article[1]
    return `
      <div class="article-row" onclick="window.location.href='articles.php'" style="cursor: pointer;">
        <div class="article-thumb thumb-${(index % 3) + 1}">${icon(index ? 'box' : 'file')}</div>
        <div style="overflow: hidden;">
          <b style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block;" title="${title}">${title}</b>
          <small style="color: var(--muted);">${info}</small>
        </div>
      </div>`
  }).join('')
}

function renderProducts(customProducts = null) {
  const listEl = document.getElementById('products-list')
  if (!listEl) return
  const items = customProducts || products
  listEl.innerHTML = items.map((product, index) => {
    const title = product.title || product[0]
    const views = product.views !== undefined ? `بازدید: ${Number(product.views).toLocaleString('fa-IR')}` : product[1]
    const price = product.price || product[2]
    const img = product.image ? `../public/${product.image}` : null
    return `
      <div class="product-row" onclick="window.location.href='products.php'" style="cursor: pointer;">
        <span class="rank rank-${index + 1}">${index + 1}</span>
        <div class="product-thumb" style="display:flex;align-items:center;justify-content:center;overflow:hidden;">
          ${img ? `<img src="${img}" style="max-width:100%;max-height:100%;object-fit:contain;" alt="">` : icon(index === 4 ? 'image' : 'box')}
        </div>
        <div style="overflow: hidden; flex: 1;">
          <b style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block;" title="${title}">${title}</b>
          <span style="font-size: 11px; color: var(--muted);">${views} <small style="margin-right:6px; color:#176cff; font-weight:700;">${price}</small></span>
        </div>
      </div>`
  }).join('')
}

let toastTimer
function notify(message) {
  const toast = document.getElementById('dashboard-toast')
  window.clearTimeout(toastTimer)
  toast.textContent = message
  toast.classList.remove('is-hidden')
  toastTimer = window.setTimeout(() => toast.classList.add('is-hidden'), 2200)
}

function closeSidebar() {
  document.getElementById('admin-sidebar').classList.remove('is-open')
  document.getElementById('sidebar-backdrop').classList.add('is-hidden')
  document.body.classList.remove('menu-open')
}

function openSidebar() {
  document.getElementById('admin-sidebar').classList.add('is-open')
  document.getElementById('sidebar-backdrop').classList.remove('is-hidden')
  document.body.classList.add('menu-open')
}

function initializeInteractions() {
  const dashboard = document.getElementById('admin-dashboard')
  const search = document.getElementById('dashboard-search')
  const subNav = document.querySelector('.sub-nav')

  if (search) {
    search.addEventListener('input', (event) => renderOrders(event.target.value))
  }
  const periodFilter = document.getElementById('sales-period-filter')
  if (periodFilter) {
    periodFilter.addEventListener('change', (event) => {
      const sp = document.getElementById('selected-period')
      if (sp) sp.textContent = `(${event.target.value})`
      notify(`نمودار برای ${event.target.value} بروزرسانی شد`)
    })
  }
  const themeToggle = document.getElementById('theme-toggle')
  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const isDark = dashboard.classList.toggle('theme-dark')
      dashboard.classList.toggle('theme-light', !isDark)
      localStorage.setItem('dashboard-theme', isDark ? 'dark' : 'light')
    })
  }
  const notifBtn = document.getElementById('notification-button')
  if (notifBtn) {
    notifBtn.addEventListener('click', () => notify('۳ اعلان جدید دارید'))
  }
  const refreshBtn = document.getElementById('refresh-button')
  if (refreshBtn) {
    refreshBtn.addEventListener('click', () => {
      renderStats()
      notify('اطلاعات داشبورد بروزرسانی شد')
    })
  }
  const logoutBtn = document.getElementById('logout-button')
  if (logoutBtn) {
    logoutBtn.addEventListener('click', () => { window.location.href = 'logout.php'; })
  }
  const mobileMenuBtn = document.getElementById('mobile-menu-button')
  if (mobileMenuBtn) {
    mobileMenuBtn.addEventListener('click', openSidebar)
  }
  const sidebarCloseBtn = document.querySelector('.sidebar-close-button')
  if (sidebarCloseBtn) {
    sidebarCloseBtn.addEventListener('click', closeSidebar)
  }
  const backdrop = document.getElementById('sidebar-backdrop')
  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar)
  }
  const productMenuBtn = document.querySelector('.product-menu-button')
  if (productMenuBtn && subNav) {
    productMenuBtn.addEventListener('click', (e) => {
      e.preventDefault()
      subNav.classList.toggle('is-collapsed')
      const chev = productMenuBtn.querySelector('.nav-chevron')
      if (chev) chev.classList.toggle('expanded')
    })
  }
  document.querySelectorAll('.view-all-button').forEach((button) => {
    button.addEventListener('click', () => { window.location.href = 'orders.php'; })
  })
  document.addEventListener('click', (event) => {
    const row = event.target.closest('.order-row');
    if (row) {
      window.location.href = 'orders.php';
    }
  })
  document.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault()
      search.focus()
    }
    if (event.key === 'Escape') closeSidebar()
  })
}

async function loadComponent(elementId, filePath) {
  const mountPoint = document.getElementById(elementId)
  // In the PHP version, partials are already included on the server.
  if (!mountPoint) {
    return
  }

  const response = await fetch(filePath)
  if (!response.ok) {
    throw new Error(`Could not load ${filePath}`)
  }
  mountPoint.innerHTML = await response.text()
}

async function initializeDashboard() {
  // This module must run only on the admin dashboard page.
  if (!document.getElementById('admin-dashboard')) return

  try {
    await Promise.all([
      loadComponent('sidebar-component', 'components/sidebar.html'),
      loadComponent('header-component', 'components/header.html'),
      loadComponent('footer-component', 'components/footer.html'),
    ])
  } catch (error) {
    console.error(error)
    document.getElementById('dashboard-content').innerHTML =
      '<div class="empty-state">خطا در بارگذاری اجزای صفحه. پروژه را از طریق XAMPP اجرا کنید.</div>'
    return
  }

  renderNavigation()
  renderStats()
  renderOrders()
  renderArticles()
  renderProducts()
  renderIcons()

  if (localStorage.getItem('dashboard-theme') === 'light') {
    document.getElementById('admin-dashboard').className = 'theme-light'
  }
  initializeInteractions()
}

document.addEventListener('DOMContentLoaded', initializeDashboard)

})();
