// Header Slider
var swiper = new Swiper(".header-slider", {
  speed: 500,
  spaceBetween: 30,
  centeredSlides: true,
  rewind: true,
  lazyPreloadPrevNext: 1,
  autoplay: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? false : {
    delay: 4500,
    pauseOnMouseEnter: true,
    disableOnInteraction: false,
  },
  a11y: {
    prevSlideMessage: "اسلاید قبلی",
    nextSlideMessage: "اسلاید بعدی",
    paginationBulletMessage: "رفتن به اسلاید {{index}}",
  },
  pagination: {
    el: ".swiper-pagination",
    clickable: true,
    renderBullet: (index, className) => `<span class="${className} custom-bullet"></span>`
  },
  navigation: {
    nextEl: ".button-next",
    prevEl: ".button-prev",
  },
  effect: "fade",
});

// Update navigation buttons visibility
function updateNavigation(swiper, nextEl, prevEl) {
  swiper.isBeginning ? prevEl.classList.add("invisable-btn") : prevEl.classList.remove("invisable-btn");
  swiper.isEnd ? nextEl.classList.add("invisable-btn") : nextEl.classList.remove("invisable-btn");
}

// Sliders
document.addEventListener("DOMContentLoaded", () => {
  const categories = document.querySelector(".home-category-slider");
  if (categories) {
    const section = categories.closest("section");
    new Swiper(categories, {
      slidesPerView: 2,
      spaceBetween: 12,
      watchOverflow: true,
      speed: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : 350,
      breakpoints: {
        560: { slidesPerView: 3, spaceBetween: 16 },
        768: { slidesPerView: 4, spaceBetween: 16 },
        1024: { slidesPerView: 6, spaceBetween: 20 },
      },
      navigation: {
        prevEl: section.querySelector(".home-category-prev"),
        nextEl: section.querySelector(".home-category-next"),
      },
      a11y: {
        prevSlideMessage: "دسته‌بندی‌های قبلی",
        nextSlideMessage: "دسته‌بندی‌های بعدی",
        firstSlideMessage: "ابتدای دسته‌بندی‌ها",
        lastSlideMessage: "انتهای دسته‌بندی‌ها",
        slideLabelMessage: "{{index}} از {{slidesLength}}",
      },
    });
  }

  const amazingOffers = document.querySelector(".AmazingSlider");
  if (amazingOffers) {
    new Swiper(amazingOffers, {
      slidesPerView: "auto",
      spaceBetween: 10,
      speed: 500,
      navigation: {
        nextEl: ".AmazingSlider-next-slide",
        prevEl: ".AmazingSlider-prev-slide",
      },
      on: {
        init() { updateNavigation(this, document.querySelector(".AmazingSlider-next-slide"), document.querySelector(".AmazingSlider-prev-slide")); },
        slideChange() { updateNavigation(this, document.querySelector(".AmazingSlider-next-slide"), document.querySelector(".AmazingSlider-prev-slide")); }
      }
    });
  }

  // Best Selling Slider
  var bestSellingSwiper = new Swiper(".BestSelling", {
    slidesPerView: 1,
    spaceBetween: 10,
    breakpoints: {
      370: { slidesPerView: 2 },
      480: { slidesPerView: 2 },
      640: { slidesPerView: 2, spaceBetween: 20 },
      768: { slidesPerView: 3, spaceBetween: 20 },
      1024: { slidesPerView: 3, spaceBetween: 20 },
      1200: { slidesPerView: 4, spaceBetween: 20 },
    },
    speed: 500,
    navigation: {
      nextEl: ".BestSelling-next-slide",
      prevEl: ".BestSelling-prev-slide",
    },
    on: {
      init() { updateNavigation(this, document.querySelector(".BestSelling-next-slide"), document.querySelector(".BestSelling-prev-slide")); },
      slideChange() { updateNavigation(this, document.querySelector(".BestSelling-next-slide"), document.querySelector(".BestSelling-prev-slide")); }
    }
  });

  // Brand Slider
  var BrandSlider = new Swiper(".BrandSlider", {
    slidesPerView: "auto",
    spaceBetween: 30,
    speed: 500,
    navigation: {
      nextEl: ".brand-next-slide",
      prevEl: ".brand-prev-slide",
    },
    on: {
      init() { updateNavigation(this, document.querySelector(".brand-next-slide"), document.querySelector(".brand-prev-slide")); },
      slideChange() { updateNavigation(this, document.querySelector(".brand-next-slide"), document.querySelector(".brand-prev-slide")); }
    }
  });

  // Hottest Products Slider
  var HottestSlider = new Swiper(".HottestSlider", {
    slidesPerView: 1,
    spaceBetween: 10,
    breakpoints: {
      370: { slidesPerView: 2 },
      480: { slidesPerView: 2 },
      640: { slidesPerView: 2, spaceBetween: 20 },
      768: { slidesPerView: 3, spaceBetween: 20 },
      1024: { slidesPerView: 3, spaceBetween: 30 },
      1200: { slidesPerView: 4, spaceBetween: 40 },
    },
    speed: 500,
    navigation: {
      nextEl: ".Hottest-next-slide",
      prevEl: ".Hottest-prev-slide",
    },
    on: {
      init() { updateNavigation(this, document.querySelector(".Hottest-next-slide"), document.querySelector(".Hottest-prev-slide")); },
      slideChange() { updateNavigation(this, document.querySelector(".Hottest-next-slide"), document.querySelector(".Hottest-prev-slide")); }
    }
  });

  const articles = document.querySelector(".articleSlider");
  if (articles) {
    const section = articles.closest("section");
    new Swiper(articles, {
      slidesPerView: 1,
      spaceBetween: 16,
      watchOverflow: true,
      breakpoints: {
        640: { slidesPerView: 2, spaceBetween: 20 },
        1024: { slidesPerView: 3, spaceBetween: 24 },
      },
      speed: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : 400,
      navigation: {
        nextEl: section.querySelector(".articleSlider-next-slide"),
        prevEl: section.querySelector(".articleSlider-prev-slide"),
      },
      a11y: {
        prevSlideMessage: "مقاله‌های قبلی",
        nextSlideMessage: "مقاله‌های بعدی",
        slideLabelMessage: "{{index}} از {{slidesLength}}",
      },
    });
  }

  // Product Details Slider
  var swiper = new Swiper(".ProductDetailsSlider", {
    centeredSlides: true,
    spaceBetween: 20,
    navigation: {
      nextEl: ".button-next-ProductDetailsSlider",
      prevEl: ".button-prev-ProductDetailsSlider",
    },  
    on: {
      init() { updateNavigation(this, document.querySelector(".button-next-ProductDetailsSlider"), document.querySelector(".button-prev-ProductDetailsSlider")); },
      slideChange() { updateNavigation(this, document.querySelector(".button-next-ProductDetailsSlider"), document.querySelector(".button-prev-ProductDetailsSlider")); }
    }
  }); 
  // MobileProductSlider
  var swiper = new Swiper(".MobileProductSlider", {
    centeredSlides: true,
    spaceBetween: 20, 
    pagination: {
      el: ".MobileProductSlider-pagination",
    },
  }); 
});

