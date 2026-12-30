/**
 * QFSBLOCKLEDGER – main.js
 * Dark Quantum Fintech Theme – Full Production Build
 */

(function ($) {
  "use strict";

  /* ================================================================
     CONSTANTS & SHARED STATE
  ================================================================ */
  var TICKER_SYMBOLS = [
    { symbol: "BTC",  price: 67420.00, decimals: 2 },
    { symbol: "ETH",  price: 3512.45,  decimals: 2 },
    { symbol: "BNB",  price: 605.30,   decimals: 2 },
    { symbol: "XRP",  price: 0.5843,   decimals: 4 },
    { symbol: "SOL",  price: 178.92,   decimals: 2 },
    { symbol: "USDT", price: 1.0001,   decimals: 4 },
    { symbol: "QFS",  price: 4.2750,   decimals: 4 },
    { symbol: "ADA",  price: 0.4512,   decimals: 4 },
    { symbol: "AVAX", price: 38.74,    decimals: 2 },
    { symbol: "DOT",  price: 7.65,     decimals: 3 },
  ];

  var PRELOADER_MESSAGES = [
    "INITIALIZING QUANTUM CORE...",
    "LOADING LEDGER MATRIX...",
    "ENCRYPTING CHANNELS...",
    "SYNCING BLOCKCHAIN...",
    "VERIFYING NODE CONNECTIONS...",
    "SYSTEM READY"
  ];

  /* ================================================================
     UTILITIES
  ================================================================ */
  function randomBetween(min, max) {
    return Math.random() * (max - min) + min;
  }

  function formatNumber(num, decimals) {
    return num.toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  }

  function clamp(value, min, max) {
    return Math.min(Math.max(value, min), max);
  }

  /* ================================================================
     PRELOADER
  ================================================================ */
  var PreloaderModule = (function () {
    var msgIndex    = 0;
    var progress    = 0;
    var raf         = null;
    var msgInterval = null;

    function setStatus(msg) {
      var $status = $(".preloader__status");
      if ($status.length) {
        $status.fadeOut(150, function () {
          $(this).text(msg).fadeIn(150);
        });
      }
    }

    function setProgress(val) {
      val = clamp(val, 0, 100);
      // Support both naming conventions
      $(".preloader__bar-fill, .preloader__bar-inner").css("width", val + "%");
    }

    function animateProgress() {
      // Fast segments — complete in ~800ms
      var segments = [
        { limit: 30,  inc: [2.5, 5.0] },
        { limit: 60,  inc: [3.0, 6.0] },
        { limit: 85,  inc: [2.0, 4.0] },
        { limit: 95,  inc: [1.0, 2.5] },
        { limit: 100, inc: [0.5, 1.5] }
      ];

      var segIdx = 0;

      function step() {
        var seg = segments[segIdx] || segments[segments.length - 1];

        if (progress < seg.limit) {
          progress += randomBetween(seg.inc[0], seg.inc[1]);
          if (progress > seg.limit) progress = seg.limit;
          setProgress(progress);
        } else {
          segIdx++;
          if (segIdx >= segments.length) {
            setProgress(100);
            return;
          }
        }
        raf = requestAnimationFrame(step);
      }

      raf = requestAnimationFrame(step);
    }

    function rotateMessages() {
      setStatus(PRELOADER_MESSAGES[msgIndex]);
      msgInterval = setInterval(function () {
        msgIndex++;
        if (msgIndex >= PRELOADER_MESSAGES.length) {
          clearInterval(msgInterval);
          setStatus(PRELOADER_MESSAGES[PRELOADER_MESSAGES.length - 1]);
          return;
        }
        setStatus(PRELOADER_MESSAGES[msgIndex]);
      }, 220);
    }

    function hide() {
      if (raf) cancelAnimationFrame(raf);
      clearInterval(msgInterval);
      setProgress(100);
      setStatus("SYSTEM READY");

      setTimeout(function () {
        $(".preloader").addClass("loaded");
        setTimeout(function () {
          $(".preloader").remove();
          $("body").addClass("page-loaded");
        }, 500);
      }, 200);
    }

    function init() {
      if (!$(".preloader").length) return;
      animateProgress();
      rotateMessages();

      // Hide as soon as window loads
      $(window).on("load.preloader", function () {
        $(window).off("load.preloader");
        hide();
      });

      // Failsafe: max 1.5s regardless
      setTimeout(function () {
        if ($(".preloader").length && !$(".preloader").hasClass("loaded")) {
          hide();
        }
      }, 1500);
    }

    return { init: init };
  })();

  /* ================================================================
     STICKY HEADER
  ================================================================ */
  var HeaderModule = (function () {
    var $header = null;
    var lastScroll = 0;

    function onScroll() {
      var scrollTop = $(window).scrollTop();

      if (scrollTop >= 80) {
        $header.addClass("fixed-header scrolled");
      } else {
        $header.removeClass("fixed-header scrolled");
      }

      // Optional: hide on scroll down, show on scroll up (uncomment if desired)
      // if (scrollTop > lastScroll && scrollTop > 200) {
      //   $header.addClass("header--hidden");
      // } else {
      //   $header.removeClass("header--hidden");
      // }

      lastScroll = scrollTop;
    }

    function init() {
      $header = $(".header");
      if (!$header.length) return;
      $(window).on("scroll.header", onScroll);
    }

    return { init: init };
  })();

  /* ================================================================
     SCROLL-TO-TOP BUTTON
  ================================================================ */
  var ScrollTopModule = (function () {
    function init() {
      var $btn = $(".scroll-top");
      if (!$btn.length) return;

      $(window).on("scroll.scrolltop", function () {
        if ($(this).scrollTop() > 300) {
          $btn.addClass("show");
        } else {
          $btn.removeClass("show");
        }
      });

      $btn.on("click.scrolltop", function (e) {
        e.preventDefault();
        $("html, body").animate({ scrollTop: 0 }, 350);
      });
    }

    return { init: init };
  })();

  /* ================================================================
     FAQ ACCORDION
  ================================================================ */
  var FaqModule = (function () {
    function init() {
      $(document).on("click.faq", ".faq-item__question", function () {
        var $item   = $(this).closest(".faq-item");
        var $answer = $item.find(".faq-item__answer");
        var isOpen  = $item.hasClass("active");

        // Close all
        $(".faq-item.active").each(function () {
          $(this).removeClass("active");
          $(this).find(".faq-item__answer").css("max-height", "0");
        });

        // Open clicked (if it wasn't open)
        if (!isOpen) {
          $item.addClass("active");
          // Set exact scroll height for smooth animation
          var scrollHeight = $answer[0] ? $answer[0].scrollHeight : 400;
          $answer.css("max-height", scrollHeight + "px");
        }
      });
    }

    return { init: init };
  })();

  /* ================================================================
     ANIMATED NUMBER COUNTERS
  ================================================================ */
  var CounterModule = (function () {
    var observed = [];

    function animateCounter($el) {
      if ($el.data("counted")) return;
      $el.data("counted", true);

      var target   = parseFloat($el.data("odometer-final") || $el.text() || 0);
      var decimals = ($el.data("decimals") !== undefined) ? parseInt($el.data("decimals")) : 0;
      var duration = parseInt($el.data("duration") || 2000);
      var start    = 0;
      var startTime = null;

      function easeOutQuart(t) {
        return 1 - Math.pow(1 - t, 4);
      }

      function step(timestamp) {
        if (!startTime) startTime = timestamp;
        var elapsed  = timestamp - startTime;
        var progress = clamp(elapsed / duration, 0, 1);
        var current  = easeOutQuart(progress) * target;

        $el.text(formatNumber(current, decimals));

        if (progress < 1) {
          requestAnimationFrame(step);
        } else {
          $el.text(formatNumber(target, decimals));
        }
      }

      requestAnimationFrame(step);
    }

    function checkViewport() {
      $(".odometer, .counterup-number").each(function () {
        var $el = $(this);
        if ($el.data("counted")) return;

        var rect = this.getBoundingClientRect();
        var inView = rect.top < window.innerHeight - 80 && rect.bottom > 0;

        if (inView) {
          animateCounter($el);
        }
      });
    }

    function init() {
      if (!$(".odometer, .counterup-number").length) return;
      $(window).on("scroll.counter", checkViewport);
      checkViewport(); // Check on init
    }

    return { init: init };
  })();

  /* ================================================================
     LIVE TICKER
  ================================================================ */
  var TickerModule = (function () {
    var prices   = {};
    var interval = null;

    function initPrices() {
      TICKER_SYMBOLS.forEach(function (item) {
        prices[item.symbol] = {
          price:    item.price,
          prev:     item.price,
          decimals: item.decimals
        };
      });
    }

    function fluctuate() {
      TICKER_SYMBOLS.forEach(function (item) {
        var data    = prices[item.symbol];
        data.prev   = data.price;
        var change  = data.price * randomBetween(-0.003, 0.003);
        data.price  = Math.max(0.0001, data.price + change);
      });
      updateDOM();
    }

    function updateDOM() {
      TICKER_SYMBOLS.forEach(function (item) {
        var data    = prices[item.symbol];
        var isUp    = data.price >= data.prev;
        var changePct = ((data.price - data.prev) / data.prev) * 100;
        var prefix    = isUp ? "+" : "";

        $(".ticker-item--" + item.symbol.toLowerCase()).each(function () {
          $(this).find(".ticker-bar__price").text("$" + formatNumber(data.price, data.decimals));
          $(this).find(".ticker-bar__change")
            .text(prefix + changePct.toFixed(2) + "%")
            .removeClass("up down")
            .addClass(isUp ? "up" : "down");
        });
      });
    }

    function buildTicker() {
      var $track = $(".ticker-bar__track");
      if (!$track.length) return;

      // Build items twice for seamless loop
      var html = "";
      for (var pass = 0; pass < 2; pass++) {
        TICKER_SYMBOLS.forEach(function (item) {
          var data = prices[item.symbol];
          html += '<span class="ticker-bar__item ticker-item--' + item.symbol.toLowerCase() + '">' +
                    '<span class="ticker-bar__symbol">' + item.symbol + '</span>' +
                    '<span class="ticker-bar__price">$' + formatNumber(data.price, data.decimals) + '</span>' +
                    '<span class="ticker-bar__change up">+0.00%</span>' +
                  '</span>';
        });
      }

      $track.html(html);
    }

    function init() {
      if (!$(".ticker-bar").length) return;
      initPrices();
      buildTicker();

      // Update every 3s
      interval = setInterval(fluctuate, 3000);

      // Pause animation on hover
      $(".ticker-bar__track").on("mouseenter", function () {
        $(this).css("animation-play-state", "paused");
      }).on("mouseleave", function () {
        $(this).css("animation-play-state", "running");
      });
    }

    function destroy() {
      if (interval) clearInterval(interval);
    }

    return { init: init, destroy: destroy };
  })();

  /* ================================================================
     NOTIFICATION DRAWER
  ================================================================ */
  var NotifyModule = (function () {
    var $drawer   = null;
    var $backdrop = null;
    var isOpen    = false;

    function open() {
      if (isOpen) return;
      isOpen = true;
      $drawer.addClass("open");
      $backdrop.addClass("show");
      $("body").addClass("notify-open");
    }

    function close() {
      if (!isOpen) return;
      isOpen = false;
      $drawer.removeClass("open");
      $backdrop.removeClass("show");
      $("body").removeClass("notify-open");
    }

    function toggle() {
      isOpen ? close() : open();
    }

    function init() {
      $drawer   = $(".notify-drawer");
      $backdrop = $(".notify-backdrop");

      if (!$drawer.length) {
        // Create drawer if it doesn't exist yet
        $("body").append('<div class="notify-backdrop"></div>');
        $backdrop = $(".notify-backdrop");
      }

      // Toggle triggers
      $(document).on("click.notify", ".notify-toggle, [data-notify-toggle]", function (e) {
        e.stopPropagation();
        toggle();
      });

      // Close button
      $(document).on("click.notify", ".notify-drawer__close", close);

      // Backdrop click
      $(document).on("click.notify", ".notify-backdrop", close);

      // ESC key
      $(document).on("keydown.notify", function (e) {
        if (e.key === "Escape" && isOpen) close();
      });
    }

    return { init: init, open: open, close: close };
  })();

  /* ================================================================
     MOBILE SIDEBAR
  ================================================================ */
  var SidebarModule = (function () {
    function init() {
      // Open sidebar
      $(document).on("click.sidebar", ".dashboard-body__bar-icon", function () {
        $(".sidebar-menu").addClass("show-sidebar");
        $(".sidebar-overlay").addClass("show");
        $("body").addClass("sidebar-open");
      });

      // Close sidebar
      $(document).on("click.sidebar", ".sidebar-menu__close, .sidebar-overlay", function () {
        $(".sidebar-menu").removeClass("show-sidebar");
        $(".sidebar-overlay").removeClass("show");
        $("body").removeClass("sidebar-open");
      });

      // ESC key
      $(document).on("keydown.sidebar", function (e) {
        if (e.key === "Escape" && $(".sidebar-menu").hasClass("show-sidebar")) {
          $(".sidebar-menu").removeClass("show-sidebar");
          $(".sidebar-overlay").removeClass("show");
          $("body").removeClass("sidebar-open");
        }
      });

      // Sidebar submenu dropdown
      $(document).on("click.sidebar", ".has-dropdown > a", function (e) {
        e.preventDefault();
        var $parent = $(this).parent();
        var $sub    = $(this).next(".sidebar-submenu");

        if ($parent.hasClass("active")) {
          $parent.removeClass("active");
          $sub.slideUp(220);
        } else {
          $(".has-dropdown.active").removeClass("active")
            .children(".sidebar-submenu").slideUp(220);
          $parent.addClass("active");
          $sub.slideDown(220);
        }
      });

      // Active link detection — supports both naming conventions
      (function markActive() {
        var path = window.location.href;
        $(".sidebar-menu__item > a, .sidebar-menu-list__item > .sidebar-menu-list__link").each(function () {
          var href = $(this).attr("href");
          if (href && href !== "#" && path.indexOf(href) !== -1) {
            $(this)
              .addClass("active")
              .closest(".sidebar-menu__item, .sidebar-menu-list__item")
              .addClass("active");
          }
        });
      })();
    }

    return { init: init };
  })();

  /* ================================================================
     USER PROFILE DROPDOWN
  ================================================================ */
  var UserDropdownModule = (function () {
    function init() {
      $(document).on("click.userdropdown", ".user-info__button", function (e) {
        e.stopPropagation();
        $(".user-info-dropdown").toggleClass("show");
      });

      $(document).on("click.userdropdown", function (e) {
        if (!$(e.target).closest(".user-info__button, .user-info-dropdown").length) {
          $(".user-info-dropdown").removeClass("show");
        }
      });

      $(document).on("keydown.userdropdown", function (e) {
        if (e.key === "Escape") {
          $(".user-info-dropdown").removeClass("show");
        }
      });
    }

    return { init: init };
  })();

  /* ================================================================
     PAGE TRANSITION
  ================================================================ */
  var PageTransitionModule = (function () {
    function init() {
      // Ensure body is visible immediately (no blank frame before CSS loads)
      document.body.style.opacity = "1";

      // Fade in on page load
      $("body").addClass("page-fade-in");

      // Restore visibility on bfcache restore (browser back/forward)
      window.addEventListener("pageshow", function (e) {
        if (e.persisted) {
          document.body.classList.remove("page-fade-out");
          document.body.classList.add("page-fade-in");
          document.body.style.opacity = "1";
        }
      });

      // Fade out on navigation
      $(document).on("click.pagetransition", "a[href]", function (e) {
        var href = $(this).attr("href");

        // Skip: blank links, anchors, external links, javascript:, data:
        if (!href ||
            href === "#" ||
            href.indexOf("#") === 0 ||
            href.indexOf("javascript:") === 0 ||
            href.indexOf("data:") === 0 ||
            $(this).attr("target") === "_blank" ||
            $(this).hasClass("no-transition") ||
            e.ctrlKey || e.metaKey || e.shiftKey) {
          return;
        }

        e.preventDefault();
        $("body").addClass("page-fade-out");

        setTimeout(function () {
          window.location.href = href;
        }, 280);
      });
    }

    return { init: init };
  })();

  /* ================================================================
     CANVAS LINE CHART (Dashboard Preview)
  ================================================================ */
  var ChartModule = (function () {

    function generateSparkData(points, min, max) {
      var data = [];
      var current = (min + max) / 2;
      for (var i = 0; i < points; i++) {
        current += randomBetween(-(max - min) * 0.12, (max - min) * 0.12);
        current = clamp(current, min, max);
        data.push(current);
      }
      return data;
    }

    function drawLineChart(canvas, data, options) {
      if (!canvas || !canvas.getContext) return;
      var ctx    = canvas.getContext("2d");
      var width  = canvas.offsetWidth  || canvas.width;
      var height = canvas.offsetHeight || canvas.height;

      // Retina
      var dpr = window.devicePixelRatio || 1;
      canvas.width  = width  * dpr;
      canvas.height = height * dpr;
      ctx.scale(dpr, dpr);

      var opts = Object.assign({
        lineColor:  "#0066FF",
        fillColor:  "rgba(0,102,255,0.12)",
        lineWidth:  2,
        dotRadius:  3,
        padding:    10
      }, options || {});

      var min  = Math.min.apply(null, data);
      var max  = Math.max.apply(null, data);
      var range = max - min || 1;
      var pad  = opts.padding;
      var w    = width  - pad * 2;
      var h    = height - pad * 2;
      var step = w / (data.length - 1);

      ctx.clearRect(0, 0, width, height);

      // Build path
      ctx.beginPath();
      data.forEach(function (val, i) {
        var x = pad + i * step;
        var y = pad + h - ((val - min) / range) * h;
        if (i === 0) ctx.moveTo(x, y);
        else         ctx.lineTo(x, y);
      });

      // Stroke
      ctx.strokeStyle = opts.lineColor;
      ctx.lineWidth   = opts.lineWidth;
      ctx.lineJoin    = "round";
      ctx.lineCap     = "round";
      ctx.stroke();

      // Fill area
      var lastX = pad + (data.length - 1) * step;
      var lastY = pad + h - ((data[data.length - 1] - min) / range) * h;
      var firstY = pad + h;

      ctx.lineTo(lastX, firstY);
      ctx.lineTo(pad, firstY);
      ctx.closePath();

      var gradient = ctx.createLinearGradient(0, 0, 0, height);
      gradient.addColorStop(0, opts.fillColor);
      gradient.addColorStop(1, "rgba(0,102,255,0)");
      ctx.fillStyle = gradient;
      ctx.fill();

      // Draw dots at each point
      ctx.fillStyle = opts.lineColor;
      data.forEach(function (val, i) {
        var x = pad + i * step;
        var y = pad + h - ((val - min) / range) * h;
        ctx.beginPath();
        ctx.arc(x, y, opts.dotRadius, 0, Math.PI * 2);
        ctx.fill();
      });

      // Highlight last dot
      var lx = pad + (data.length - 1) * step;
      var ly = pad + h - ((data[data.length - 1] - min) / range) * h;
      ctx.beginPath();
      ctx.arc(lx, ly, opts.dotRadius + 2, 0, Math.PI * 2);
      ctx.strokeStyle = opts.lineColor;
      ctx.lineWidth   = 2;
      ctx.stroke();
    }

    function initPreviewCharts() {
      $(".dashboard-preview__chart canvas, .spark-chart").each(function () {
        var el      = this;
        var points  = parseInt($(el).data("points") || 16);
        var min     = parseFloat($(el).data("min") || 100);
        var max     = parseFloat($(el).data("max") || 1000);
        var color   = $(el).data("color") || "#0066FF";
        var fill    = $(el).data("fill")  || "rgba(0,102,255,0.12)";
        var data    = generateSparkData(points, min, max);

        drawLineChart(el, data, {
          lineColor: color,
          fillColor: fill
        });

        // Redraw on resize
        $(window).on("resize.chart", function () {
          drawLineChart(el, data, {
            lineColor: color,
            fillColor: fill
          });
        });
      });
    }

    return {
      init:             initPreviewCharts,
      drawLineChart:    drawLineChart,
      generateSparkData: generateSparkData
    };
  })();

  /* ================================================================
     SMOOTH SCROLL (anchor links)
  ================================================================ */
  var SmoothScrollModule = (function () {
    function init() {
      $(document).on("click.smoothscroll", 'a[href^="#"]', function (e) {
        var target = $(this).attr("href");
        if (target === "#") return;

        var $target = $(target);
        if (!$target.length) return;

        e.preventDefault();

        var offset = parseInt($(".header").outerHeight() || 70) + 16;
        var scrollTo = $target.offset().top - offset;

        $("html, body").animate({ scrollTop: scrollTo }, 500, "swing");
      });
    }

    return { init: init };
  })();

  /* ================================================================
     FORM VALIDATION HELPERS
  ================================================================ */
  var FormModule = (function () {
    var rules = {
      required: function (val) {
        return val.trim().length > 0;
      },
      email: function (val) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
      },
      minLength: function (val, len) {
        return val.length >= parseInt(len);
      },
      maxLength: function (val, len) {
        return val.length <= parseInt(len);
      },
      numeric: function (val) {
        return /^\d+(\.\d+)?$/.test(val);
      },
      positiveNumber: function (val) {
        return parseFloat(val) > 0;
      },
      confirmed: function (val, $form, fieldName) {
        return val === $form.find('[name="' + fieldName + '"]').val();
      }
    };

    function validateField($field) {
      var value = $field.val();
      var isValid = true;
      var message = "";

      if ($field.attr("required") && !rules.required(value)) {
        isValid = false;
        message = "This field is required.";
      } else if ($field.attr("type") === "email" && value && !rules.email(value)) {
        isValid = false;
        message = "Please enter a valid email address.";
      } else if ($field.data("min-length") && !rules.minLength(value, $field.data("min-length"))) {
        isValid = false;
        message = "Minimum " + $field.data("min-length") + " characters required.";
      } else if ($field.data("max-length") && !rules.maxLength(value, $field.data("max-length"))) {
        isValid = false;
        message = "Maximum " + $field.data("max-length") + " characters allowed.";
      } else if ($field.data("numeric") && value && !rules.numeric(value)) {
        isValid = false;
        message = "Please enter a valid number.";
      }

      if (isValid) {
        $field.removeClass("is-invalid").addClass("is-valid");
        $field.siblings(".invalid-feedback").remove();
      } else {
        $field.removeClass("is-valid").addClass("is-invalid");
        $field.siblings(".invalid-feedback").remove();
        $field.after('<div class="invalid-feedback">' + message + "</div>");
      }

      return isValid;
    }

    function validateForm($form) {
      var valid = true;
      $form.find("[required], [data-validate]").each(function () {
        if (!validateField($(this))) {
          valid = false;
        }
      });
      return valid;
    }

    function initLiveValidation() {
      $(document).on("blur.form", ".form-control[required], .form-control[data-validate]", function () {
        validateField($(this));
      });

      $(document).on("input.form", ".form-control.is-invalid", function () {
        validateField($(this));
      });
    }

    function initPasswordToggle() {
      $(document).on("click.form", ".password-toggle", function () {
        var $input = $(this).closest(".input-icon-wrap, .position-relative").find("input");
        var type   = $input.attr("type") === "password" ? "text" : "password";
        $input.attr("type", type);
        $(this).find("i")
          .toggleClass("fa-eye", type === "password")
          .toggleClass("fa-eye-slash", type === "text");
      });
    }

    function initCopyInputs() {
      $(document).on("click.form", ".copyInput", function () {
        var $btn    = $(this);
        var $wrap   = $btn.closest(".position-relative, .input-group");
        var $input  = $wrap.find("input, .copy-target");
        var textToCopy = $input.val() || $input.text();

        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(textToCopy).then(function () {
            showCopyFeedback($btn);
          });
        } else {
          // Fallback
          var $temp = $("<textarea>").val(textToCopy).appendTo("body");
          $temp[0].select();
          document.execCommand("copy");
          $temp.remove();
          showCopyFeedback($btn);
        }
      });
    }

    function showCopyFeedback($btn) {
      var $wrap = $btn.closest(".position-relative, .input-group");
      $wrap.addClass("copied");
      setTimeout(function () {
        $wrap.removeClass("copied");
      }, 1600);
    }

    function initQuickAmountBtns() {
      $(document).on("click.form", ".quick-amount-btn", function () {
        var amount = $(this).data("amount");
        var $input = $(this).closest(".quick-amount-section, .form-group").find(".amount-input");
        if ($input.length) {
          $input.val(amount).trigger("input");
        }
        $(".quick-amount-btn").removeClass("active");
        $(this).addClass("active");
      });
    }

    function init() {
      initLiveValidation();
      initPasswordToggle();
      initCopyInputs();
      initQuickAmountBtns();
    }

    return { init: init, validateForm: validateForm, validateField: validateField };
  })();

  /* ================================================================
     COOKIE CONSENT
  ================================================================ */
  var CookieModule = (function () {
    var COOKIE_KEY = "qfs_cookie_consent";

    function setCookie(name, value, days) {
      var expires = "";
      if (days) {
        var d = new Date();
        d.setTime(d.getTime() + days * 24 * 60 * 60 * 1000);
        expires = "; expires=" + d.toUTCString();
      }
      document.cookie = name + "=" + value + expires + "; path=/; SameSite=Lax";
    }

    function getCookie(name) {
      var nameEQ = name + "=";
      var ca     = document.cookie.split(";");
      for (var i = 0; i < ca.length; i++) {
        var c = ca[i].trim();
        if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length);
      }
      return null;
    }

    function show() {
      var $consent = $(".cookie-consent");
      if (!$consent.length) return;
      setTimeout(function () {
        $consent.addClass("visible");
      }, 1500);
    }

    function accept() {
      setCookie(COOKIE_KEY, "accepted", 365);
      $(".cookie-consent").removeClass("visible");
      setTimeout(function () {
        $(".cookie-consent").remove();
      }, 600);
    }

    function decline() {
      setCookie(COOKIE_KEY, "declined", 30);
      $(".cookie-consent").removeClass("visible");
      setTimeout(function () {
        $(".cookie-consent").remove();
      }, 600);
    }

    function init() {
      if (!$(".cookie-consent").length) return;
      if (!getCookie(COOKIE_KEY)) {
        show();
      } else {
        $(".cookie-consent").remove();
      }

      $(document).on("click.cookie", ".cookie-accept", accept);
      $(document).on("click.cookie", ".cookie-decline", decline);
    }

    return { init: init, accept: accept, decline: decline };
  })();

  /* ================================================================
     COUNTER-VAL (data-target based counters used in sections/banner)
  ================================================================ */
  function initCounterVal() {
    function runCounter($el) {
      if ($el.data("counted")) return;
      $el.data("counted", true);
      var target   = parseFloat($el.data("target") || 0);
      var duration = 1800;
      var start    = performance.now();

      function easeOut(t) { return 1 - Math.pow(1 - t, 3); }

      function step(now) {
        var elapsed  = now - start;
        var progress = clamp(elapsed / duration, 0, 1);
        var current  = easeOut(progress) * target;
        $el.text(target % 1 === 0 ? Math.floor(current) : current.toFixed(1));
        if (progress < 1) requestAnimationFrame(step);
        else $el.text(target % 1 === 0 ? Math.floor(target) : target);
      }
      requestAnimationFrame(step);
    }

    function checkVisible() {
      $(".counter-val[data-target]").each(function () {
        var $el = $(this);
        if ($el.data("counted")) return;
        var rect = this.getBoundingClientRect();
        if (rect.top < window.innerHeight - 60 && rect.bottom > 0) {
          runCounter($el);
        }
      });
    }

    $(window).on("scroll.counterval", checkVisible);
    checkVisible();
  }

  /* ================================================================
     AUTO DATA-LABEL FOR RESPONSIVE TABLES
     Reads <thead><th> text and sets data-label on each <td>
  ================================================================ */
  function initDataLabels() {
    $("table.table--responsive--md").each(function () {
      var headers = [];
      $(this).find("thead th").each(function () {
        headers.push($(this).text().trim());
      });
      if (!headers.length) return;
      $(this).find("tbody tr").each(function () {
        $(this).find("td").each(function (i) {
          if (headers[i] && !$(this).attr("data-label")) {
            $(this).attr("data-label", headers[i]);
          }
        });
      });
    });
  }

  /* ================================================================
     BACKGROUND IMAGE SETTER
  ================================================================ */
  function initBgImages() {
    $(".bg-img").css("background", function () {
      var imgSrc = $(this).data("background-image");
      if (!imgSrc) return "";
      return "url(" + imgSrc + ") no-repeat center center / cover";
    });
  }

  /* ================================================================
     ACTIVE MENU CLASS (by current URL)
  ================================================================ */
  function initActiveMenu() {
    var path = window.location.href;

    // Navbar
    $(".navbar-nav .nav-item a").each(function () {
      var href = $(this).attr("href");
      if (href && href !== "#" && path.indexOf(href) !== -1) {
        $(this).closest(".nav-item").addClass("active");
      }
    });

    // Footer menu
    $(".footer-menu a").each(function () {
      var href = $(this).attr("href");
      if (href && href !== "#" && path === href) {
        $(this).addClass("active");
      }
    });
  }

  /* ================================================================
     DROPDOWN MENU (mobile – prevent collapse on item click)
  ================================================================ */
  function initDropdownFix() {
    $(".dropdown-item").on("click", function () {
      $(this).closest(".dropdown-menu").addClass("d-block");
    });
  }

  /* ================================================================
     HEADER MOBILE TOGGLE
  ================================================================ */
  function initMobileNav() {
    $(".navbar-toggler.header-button").on("click", function () {
      $("body").toggleClass("scroll-hide-sm");
    });

    $(".body-overlay").on("click", function () {
      $("body").removeClass("scroll-hide-sm");
      $(".header-button").trigger("click");
      $(this).removeClass("show");
    });

    $(".header-button").on("click", function () {
      $(".body-overlay").toggleClass("show");
    });
  }

  /* ================================================================
     ODOMETER COMPAT (for isInViewport plugin)
  ================================================================ */
  function initOdometerViewport() {
    if (typeof $.fn.isInViewport === "undefined") return;

    $(".counterup-item").each(function () {
      $(this).isInViewport(function (status) {
        if (status === "entered") {
          $(".odometer").each(function () {
            var final = $(this).attr("data-odometer-final");
            if (final) $(this).html(final);
          });
        }
      });
    });
  }

  /* ================================================================
     ROTATION TEXT ANIMATION
  ================================================================ */
  function initRotationText() {
    var $text = $(".rotation-animation-content__text p");
    if (!$text.length) return;

    $text.html(
      $text.text()
        .split("")
        .map(function (char, i) {
          return '<span style="transform:rotate(' + (i * 10.2) + 'deg)">' + char + " </span>";
        })
        .join("")
    );
  }

  /* ================================================================
     ANIMATED SECTION ENTRANCE (IntersectionObserver)
  ================================================================ */
  var AnimateModule = (function () {
    function init() {
      if (!("IntersectionObserver" in window)) {
        // Fallback: show everything
        $(".animate-on-scroll").addClass("animated");
        return;
      }

      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var $el = $(entry.target);
            $el.addClass("animated");
            observer.unobserve(entry.target);
          }
        });
      }, {
        threshold: 0.12,
        rootMargin: "0px 0px -40px 0px"
      });

      $(".animate-on-scroll").each(function () {
        observer.observe(this);
      });
    }

    return { init: init };
  })();

  /* ================================================================
     TOAST NOTIFICATION HELPER
  ================================================================ */
  window.QFSToast = (function () {
    var container = null;

    function getContainer() {
      if (!container) {
        container = $('<div class="qfs-toast-container"></div>').appendTo("body")[0];
        $('<style>' +
          '.qfs-toast-container{position:fixed;top:20px;right:20px;z-index:99998;display:flex;flex-direction:column;gap:10px;max-width:360px;}' +
          '.qfs-toast{background:rgba(7,27,52,0.97);border:1px solid var(--color-border);border-radius:var(--radius-md);padding:14px 18px;display:flex;align-items:flex-start;gap:12px;box-shadow:var(--shadow-lg);animation:fadeInUp 0.3s ease both;font-size:0.88rem;color:var(--color-muted);}' +
          '.qfs-toast.removing{animation:fadeOut 0.3s ease both;}' +
          '.qfs-toast__icon{font-size:1.1rem;flex-shrink:0;margin-top:1px;}' +
          '.qfs-toast__title{font-weight:700;color:var(--color-white);margin-bottom:2px;font-size:0.9rem;}' +
          '.qfs-toast.success{border-color:rgba(0,214,143,0.3);}' +
          '.qfs-toast.success .qfs-toast__icon{color:var(--color-success);}' +
          '.qfs-toast.error{border-color:rgba(255,75,106,0.3);}' +
          '.qfs-toast.error .qfs-toast__icon{color:var(--color-danger);}' +
          '.qfs-toast.info{border-color:rgba(0,229,255,0.3);}' +
          '.qfs-toast.info .qfs-toast__icon{color:var(--color-accent);}' +
          '.qfs-toast.warning{border-color:rgba(255,176,32,0.3);}' +
          '.qfs-toast.warning .qfs-toast__icon{color:var(--color-warning);}' +
          '</style>').appendTo("head");
      }
      return container;
    }

    var icons = {
      success: "fa-solid fa-circle-check",
      error:   "fa-solid fa-circle-xmark",
      info:    "fa-solid fa-circle-info",
      warning: "fa-solid fa-triangle-exclamation"
    };

    function show(type, title, message, duration) {
      duration = duration || 4000;
      var icon = icons[type] || icons.info;
      var $toast = $('<div class="qfs-toast ' + type + '">' +
                       '<i class="qfs-toast__icon ' + icon + '"></i>' +
                       '<div>' +
                         '<div class="qfs-toast__title">' + title + '</div>' +
                         (message ? '<div>' + message + '</div>' : '') +
                       '</div>' +
                     '</div>');

      $(getContainer()).append($toast);

      setTimeout(function () {
        $toast.addClass("removing");
        setTimeout(function () { $toast.remove(); }, 350);
      }, duration);

      $toast.on("click", function () {
        $toast.addClass("removing");
        setTimeout(function () { $toast.remove(); }, 350);
      });
    }

    return {
      success: function (title, msg, d) { show("success", title, msg, d); },
      error:   function (title, msg, d) { show("error",   title, msg, d); },
      info:    function (title, msg, d) { show("info",    title, msg, d); },
      warning: function (title, msg, d) { show("warning", title, msg, d); }
    };
  })();

  /* ================================================================
     DOCUMENT READY
  ================================================================ */
  $(document).ready(function () {
    // Start preloader immediately on DOM ready
    PreloaderModule.init();
    PageTransitionModule.init();

    // Core
    initMobileNav();
    initBgImages();
    initActiveMenu();
    initDropdownFix();
    initRotationText();
    initOdometerViewport();
    initCounterVal();
    initDataLabels();

    // Modules
    FaqModule.init();
    CounterModule.init();
    SidebarModule.init();
    UserDropdownModule.init();
    NotifyModule.init();
    SmoothScrollModule.init();
    FormModule.init();
    CookieModule.init();
    AnimateModule.init();

    // Charts (deferred to allow layout to settle)
    setTimeout(function () {
      ChartModule.init();
    }, 100);

    // Ticker
    TickerModule.init();

    // Bootstrap tooltip init (if available)
    if (typeof bootstrap !== "undefined" && bootstrap.Tooltip) {
      var tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
      tooltipEls.forEach(function (el) {
        new bootstrap.Tooltip(el, {
          trigger: "hover focus"
        });
      });
    }

    // Bootstrap popover init (if available)
    if (typeof bootstrap !== "undefined" && bootstrap.Popover) {
      var popoverEls = document.querySelectorAll('[data-bs-toggle="popover"]');
      popoverEls.forEach(function (el) {
        new bootstrap.Popover(el);
      });
    }

    // Auto-dismiss alerts
    $(".alert[data-auto-dismiss]").each(function () {
      var $alert = $(this);
      var delay  = parseInt($alert.data("auto-dismiss") || 5000);
      setTimeout(function () {
        $alert.fadeOut(400, function () { $(this).remove(); });
      }, delay);
    });

    // Add glow animation to elements that need it
    $("[data-glow='true']").addClass("animated-border");
  });

  /* ================================================================
     WINDOW LOAD
  ================================================================ */
  $(window).on("load", function () {
    HeaderModule.init();
    ScrollTopModule.init();
  });

  /* ================================================================
     SCROLL EVENTS
  ================================================================ */
  $(window).on("scroll", function () {
    // Sticky header is handled by HeaderModule
    // Counter visibility handled by CounterModule
  });

  /* ================================================================
     EXPOSE GLOBALS (for inline scripts / Blade templates)
  ================================================================ */
  window.QFS = {
    Ticker:     TickerModule,
    Chart:      ChartModule,
    Notify:     NotifyModule,
    Form:       FormModule,
    Toast:      window.QFSToast,

    /** Convenience: re-init charts after dynamic content load */
    reinitCharts: function () {
      ChartModule.init();
    },

    /** Convenience: refresh ticker display */
    refreshTicker: function () {
      TickerModule.init();
    }
  };

})(jQuery);

/* Site-wide support entry point for standalone Digital Assets pages. */
(function () {
  if (document.querySelector('.qft-whatsapp-chat')) return;
  var link = document.createElement('a');
  link.className = 'qft-whatsapp-chat';
  link.href = 'https://wa.me/17169749661?text=Hello%2C%20I%20need%20support%20with%20QFS%20Blockledger.';
  link.target = '_blank';
  link.rel = 'noopener noreferrer';
  link.setAttribute('aria-label', 'Chat with support on WhatsApp');
  link.style.cssText = 'position:fixed!important;z-index:2147483000!important;right:20px!important;bottom:20px!important;display:flex!important;align-items:center!important;gap:10px!important;padding:10px 16px!important;border:1px solid #20c875!important;border-radius:999px!important;background:#123524!important;color:#fff!important;box-shadow:0 8px 28px #0009!important;text-decoration:none!important;visibility:visible!important;opacity:1!important;font-family:Arial,sans-serif';
  link.innerHTML = '<span aria-hidden="true" style="display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:#20c875;color:#052416;font:bold 16px Arial,sans-serif">WA</span><span style="display:grid;gap:2px"><strong style="font-size:14px">Chat with us</strong><small style="font-size:11px;color:#b8d8c6">WhatsApp · +1 (716) 974-9661</small></span>';
  var style = document.createElement('style');
  style.textContent = '@media(max-width:520px){.qft-whatsapp-chat{right:12px!important;bottom:12px!important;padding:8px 11px!important}.qft-whatsapp-chat>span:first-child{width:36px!important;height:36px!important}.qft-whatsapp-chat small{font-size:10px!important}}';
  document.head.appendChild(style);
  document.body.appendChild(link);
})();
