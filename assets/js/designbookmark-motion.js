// GRAND HOTEL x DESIGNBOOKMARK MOTION SUITE
// Curated interactive motion primitives inspired by designbookmark.com/motion
(function () {
  'use strict';

  var prefersReducedMotion = false;
  try {
    prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  } catch (e) {}

  var supportsHover = false;
  try {
    supportsHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  } catch (e) {}

  // 1. Luxury Gold Scroll Progress Hairline
  function initScrollProgress() {
    if (prefersReducedMotion) return;
    if (document.querySelector('.db-scroll-progress')) return;

    var bar = document.createElement('div');
    bar.className = 'db-scroll-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    var ticking = false;
    function updateBar() {
      var doc = document.documentElement;
      var scrollTop = window.scrollY || doc.scrollTop || 0;
      var maxScroll = Math.max(1, doc.scrollHeight - window.innerHeight);
      var ratio = Math.min(1, Math.max(0, scrollTop / maxScroll));
      bar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
      ticking = false;
    }

    window.addEventListener('scroll', function () {
      if (!ticking) {
        ticking = true;
        requestAnimationFrame(updateBar);
      }
    }, { passive: true });
    window.addEventListener('resize', updateBar, { passive: true });
    updateBar();
  }

  // 2. Stretchy Spring Nav Indicator (.main-nav ul)
  function initSpringNavIndicator() {
    if (prefersReducedMotion) return;
    var navList = document.querySelector('.main-nav ul');
    if (!navList) return;

    var links = Array.prototype.slice.call(navList.querySelectorAll('a'));
    if (links.length === 0) return;

    navList.classList.add('db-nav-spring');
    var indicator = document.createElement('span');
    indicator.className = 'db-nav-indicator';
    indicator.setAttribute('aria-hidden', 'true');
    navList.appendChild(indicator);

    var activeLink = navList.querySelector('a.active') || null;

    function moveIndicatorTo(el) {
      if (!el) {
        indicator.classList.remove('is-visible');
        return;
      }
      var listRect = navList.getBoundingClientRect();
      var elRect = el.getBoundingClientRect();
      if (elRect.width === 0) return;
      var left = elRect.left - listRect.left;
      indicator.style.width = elRect.width + 'px';
      indicator.style.transform = 'translateX(' + left + 'px)';
      indicator.classList.add('is-visible');
    }

    if (activeLink) {
      requestAnimationFrame(function () {
        moveIndicatorTo(activeLink);
      });
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () {
          moveIndicatorTo(activeLink);
        });
      }
      window.addEventListener('load', function () {
        moveIndicatorTo(activeLink);
      }, { once: true });
    }

    links.forEach(function (link) {
      link.addEventListener('mouseenter', function () {
        moveIndicatorTo(link);
      });
      link.addEventListener('focus', function () {
        moveIndicatorTo(link);
      });
    });

    navList.addEventListener('mouseleave', function () {
      moveIndicatorTo(activeLink);
    });

    window.addEventListener('resize', function () {
      moveIndicatorTo(activeLink);
    }, { passive: true });
  }

  // 3. Ambient Spotlight Cursor Follower + Unified 3D Tilt (.db-spotlight)
  function initSpotlightCards() {
    if (prefersReducedMotion || !supportsHover) return;

    var tiltSelector = '.home-room-card, .room-card, .amenity-card';
    var selectors = [
      '.home-room-card',
      '.room-card',
      '.service-item-card',
      '.amenity-card',
      '.testimonial-card',
      '.booking-summary-card',
      '.booking-form-card',
      '.quick-booking-card',
      '.search-bar-wrapper',
      '.search-booking-panel',
      '.promo-card',
      '.hotel-guarantee-item',
      '.guest-voucher-card',
      '.checkin-guide-card',
      '.contact-card'
    ].join(', ');

    var cards = document.querySelectorAll(selectors);
    cards.forEach(function (card) {
      card.classList.add('db-spotlight');
      var hasTilt = card.matches(tiltSelector);
      var ticking = false;
      var lastX = 0;
      var lastY = 0;

      card.addEventListener('mouseenter', function () {
        card.classList.add('is-spot-active');
      });

      card.addEventListener('mousemove', function (e) {
        lastX = e.clientX;
        lastY = e.clientY;
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(function () {
          var rect = card.getBoundingClientRect();
          if (rect.width > 0 && rect.height > 0) {
            var relX = lastX - rect.left;
            var relY = lastY - rect.top;
            card.style.setProperty('--db-spot-x', relX + 'px');
            card.style.setProperty('--db-spot-y', relY + 'px');
            if (hasTilt) {
              var dx = (relX - rect.width / 2) / (rect.width / 2);
              var dy = (relY - rect.height / 2) / (rect.height / 2);
              var tiltX = (dy * -4).toFixed(2);
              var tiltY = (dx * 4).toFixed(2);
              card.style.transform = 'perspective(900px) rotateX(' + tiltX + 'deg) rotateY(' + tiltY + 'deg) translateY(-4px)';
            }
          }
          ticking = false;
        });
      });

      card.addEventListener('mouseleave', function () {
        card.classList.remove('is-spot-active');
        if (hasTilt) {
          card.style.transform = '';
        }
      });
    });
  }

  // 4. Hero Editorial Entrance & Gentle Scroll Parallax
  function initHeroMotion() {
    var heroContent = document.querySelector('.hero-content');
    if (!heroContent) return;

    heroContent.classList.add('db-hero-ready');
    if (prefersReducedMotion) return;

    var heroSection = document.querySelector('.hero-section');
    if (!heroSection) return;

    var ticking = false;
    function onScroll() {
      var y = window.scrollY || 0;
      if (y > heroSection.offsetHeight + 120) {
        ticking = false;
        return;
      }
      var shift = Math.min(48, y * 0.16);
      var fade = Math.max(0.25, 1 - y / (heroSection.offsetHeight * 0.9));
      heroContent.style.transform = 'translate3d(0, ' + shift.toFixed(1) + 'px, 0)';
      heroContent.style.opacity = fade.toFixed(3);
      ticking = false;
    }

    window.addEventListener('scroll', function () {
      if (!ticking) {
        ticking = true;
        requestAnimationFrame(onScroll);
      }
    }, { passive: true });
  }

  // 5. Live Price Count-Up & Pop Feedback Motion
  function initPricePopObserver() {
    if (prefersReducedMotion || !('MutationObserver' in window)) return;

    function parseVndInt(str) {
      var digits = String(str || '').replace(/[^\d]/g, '');
      return digits ? parseInt(digits, 10) : NaN;
    }

    var priceIds = ['calc-grand-total', 'calc-room-subtotal', 'detail-subtotal-price'];
    priceIds.forEach(function (id) {
      var el = document.getElementById(id);
      if (!el) return;

      var lastVal = parseVndInt(el.textContent);
      var rafId = 0;

      var observer = new MutationObserver(function () {
        var targetText = el.textContent;
        var newVal = parseVndInt(targetText);

        el.classList.remove('db-price-pop');
        void el.offsetWidth;
        el.classList.add('db-price-pop');

        if (isNaN(newVal) || isNaN(lastVal) || newVal === lastVal) {
          if (!isNaN(newVal)) lastVal = newVal;
          return;
        }

        var startVal = lastVal;
        lastVal = newVal;
        if (rafId) cancelAnimationFrame(rafId);

        observer.disconnect();
        var duration = 320;
        var startTime = performance.now();

        function step(now) {
          var progress = Math.min(1, (now - startTime) / duration);
          var ease = 1 - Math.pow(1 - progress, 3);
          if (progress < 1) {
            var cur = Math.round(startVal + (newVal - startVal) * ease);
            el.textContent = cur.toLocaleString('vi-VN') + 'đ';
            rafId = requestAnimationFrame(step);
          } else {
            rafId = 0;
            el.textContent = targetText;
            observer.observe(el, { childList: true, characterData: true, subtree: true });
          }
        }

        rafId = requestAnimationFrame(step);
      });

      observer.observe(el, { childList: true, characterData: true, subtree: true });
    });
  }

  // 6. Live Status Radar Dot on Availability / Confirmation Indicators
  function initRadarStatusDots() {
    if (prefersReducedMotion) return;

    document.querySelectorAll('.badge-success').forEach(function (b) {
      if (b.dataset.dbRadarBound) return;
      var txt = (b.textContent || '').toLowerCase();
      if (txt.indexOf('còn phòng') !== -1 || txt.indexOf('xác nhận') !== -1 || txt.indexOf('sẵn sàng') !== -1) {
        b.classList.add('db-radar-live');
        b.dataset.dbRadarBound = '1';
      }
    });

    document.querySelectorAll('.room-card-badge').forEach(function (b) {
      if (b.dataset.dbRadarBound) return;
      var txt = (b.textContent || '').toLowerCase();
      if (txt.indexOf('đang có khách') === -1 && txt.indexOf('hết') === -1 && txt.indexOf('bảo trì') === -1) {
        var dot = document.createElement('span');
        dot.className = 'db-radar-dot';
        dot.setAttribute('aria-hidden', 'true');
        b.insertBefore(dot, b.firstChild);
        b.dataset.dbRadarBound = '1';
      }
    });
  }

  // 7. Morphing Spring Command Palette Search (Ctrl+K / Header + Mobile Fallback)
  var _springEngine = (function () {
    var comps = [];
    var timers = [];
    var rafId = null;
    var last = 0;

    function readToken(name, fallback) {
      if (typeof window === 'undefined' || !document.documentElement) return fallback || '';
      var val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
      return val || (fallback || '');
    }

    function readSpring(name, fallback) {
      var raw = readToken(name, fallback).split(/\s+/).map(Number);
      if (raw.length >= 2 && !isNaN(raw[0]) && !isNaN(raw[1])) return raw;
      return fallback.split(/\s+/).map(Number);
    }

    function S(x, k, c) {
      k = k !== undefined ? k : 400;
      c = c !== undefined ? c : 30;
      if (prefersReducedMotion) c = 2 * Math.sqrt(k);
      return { x: x, v: 0, t: x, k: k, c: c };
    }

    function step(s, dt) {
      var steps = Math.max(1, Math.min(8, Math.ceil(dt * 240)));
      var h = dt / steps;
      for (var i = 0; i < steps; i++) {
        var a = -s.k * (s.x - s.t) - s.c * s.v;
        s.v += a * h;
        s.x += s.v * h;
      }
    }

    function isSettled(s, eps) {
      eps = eps !== undefined ? eps : 0.02;
      return Math.abs(s.x - s.t) < eps && Math.abs(s.v) < eps;
    }

    function clamp(v, a, b) {
      return Math.max(a, Math.min(b, v));
    }

    function ensureLoop() {
      if (rafId !== null || typeof requestAnimationFrame === 'undefined') return;
      last = performance.now();
      rafId = requestAnimationFrame(loop);
    }

    function register(c) {
      comps.push(c);
      ensureLoop();
      return function unregister() {
        var idx = comps.indexOf(c);
        if (idx > -1) comps.splice(idx, 1);
      };
    }

    function loop(now) {
      var dt = Math.min((now - last) / 1000, 1 / 30);
      last = now;

      for (var i = timers.length - 1; i >= 0; i--) {
        if ((timers[i].t -= dt) <= 0) {
          var item = timers.splice(i, 1)[0];
          item.fn();
        }
      }

      for (var j = 0; j < comps.length; j++) {
        comps[j].frame(dt);
      }
      for (var r = comps.length - 1; r >= 0; r--) {
        if (comps[r]) comps[r].render();
      }

      if (comps.length > 0 || timers.length > 0) {
        rafId = requestAnimationFrame(loop);
      } else {
        rafId = null;
      }
    }

    return {
      S: S,
      step: step,
      isSettled: isSettled,
      clamp: clamp,
      register: register,
      readSpring: readSpring
    };
  })();

  window.GrandSpringEngine = _springEngine;

  function foldVN(str) {
    return String(str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .replace(/[^a-z0-9\s]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function initCommandPalette() {
    var CMD_ICONS = {
      bed: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7v11"/><path d="M21 11v7"/><path d="M3 14h18"/><path d="M7 14v-3a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v3"/><circle cx="6.5" cy="9.5" r="1.5"/></svg>',
      crown: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 17 2-9 5 4 2-6 2 6 5-4 2 9Z"/><path d="M4 20h16"/></svg>',
      sparkle: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.1 5.9L20 11l-5.9 2.1L12 19l-2.1-5.9L4 11l5.9-2.1Z"/></svg>',
      pool: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 15c2.2 1.5 4.4 1.5 6.6 0 2.2-1.5 4.4-1.5 6.8 0 2.2 1.5 4.4 1.5 6.6 0"/><path d="M2 19c2.2 1.5 4.4 1.5 6.6 0 2.2-1.5 4.4-1.5 6.8 0 2.2 1.5 4.4 1.5 6.6 0"/><path d="M8 11V6a2 2 0 0 1 4 0v5"/><path d="M16 11V6a2 2 0 0 1 4 0v5"/></svg>',
      dining: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v7a3 3 0 0 0 6 0V3"/><path d="M6 3v18"/><path d="M18 3v18"/><path d="M18 3c-2.5 2.5-3 6-3 8h3"/></svg>',
      car: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 17h14v-5l-2.2-5A2 2 0 0 0 15 5.8H9a2 2 0 0 0-1.8 1.2L5 12Z"/><circle cx="7.5" cy="17" r="1.5"/><circle cx="16.5" cy="17" r="1.5"/></svg>',
      search: '<svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>',
      phone: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.4 2.1L8.1 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.6 1.9Z"/></svg>',
      hotel: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16"/><path d="M2 21h20"/><path d="M9 7h1"/><path d="M14 7h1"/><path d="M9 11h1"/><path d="M14 11h1"/><path d="M10 21v-5a2 2 0 0 1 4 0v5"/></svg>'
    };

    var DEFAULT_CMDS = [
      { id: 'cmd_all_rooms', icon: 'bed', name: 'Tất Cả Hạng Phòng Nghỉ Dưỡng', meta: 'Phòng', isKbd: true, url: 'rooms.php' },
      { id: 'cmd_president', icon: 'crown', name: 'Suite & Phòng Tổng Thống VIP', meta: 'VIP', isKbd: true, url: 'rooms.php?type=president' },
      { id: 'cmd_spa_pool', icon: 'sparkle', name: 'The Lotus Spa & Hồ Bơi Vô Cực', meta: 'Dịch Vụ', isKbd: true, url: 'services.php' },
      { id: 'cmd_dining_car', icon: 'dining', name: 'Nhà Hàng Imperial & Xe Đưa Đón', meta: 'Tiện Ích', isKbd: true, url: 'services.php' },
      { id: 'cmd_check', icon: 'search', name: 'Tra Cứu Phòng & Đơn Đặt', meta: 'Tra Cứu', isKbd: true, url: 'check-booking.php' },
      { id: 'cmd_contact', icon: 'phone', name: 'Liên Hệ & Đặt Chỗ 24/7', meta: 'Hỗ Trợ', isKbd: true, url: 'contact.php' }
    ];

    var WEB_CATALOG_ITEMS = [
      { id: 'srv_spa', icon: 'sparkle', name: 'The Lotus Spa & Wellness', searchKey: foldVN('spa massage xong hoi tri lieu thu gian wellness lam dep'), meta: 'Dịch Vụ', isKbd: true, url: 'services.php' },
      { id: 'srv_pool', icon: 'pool', name: 'Hồ Bơi Vô Cực Tầng Thượng', searchKey: foldVN('ho boi vo cuc be boi tang thuong swimming pool bar'), meta: 'Dịch Vụ', isKbd: true, url: 'services.php' },
      { id: 'srv_dining', icon: 'dining', name: 'Nhà Hàng Ẩm Thực Imperial', searchKey: foldVN('nha hang am thuc fine dining an sang buffet tiec toi ruou vang'), meta: 'Tiện Ích', isKbd: true, url: 'services.php' },
      { id: 'srv_airport', icon: 'car', name: 'Xe Đưa Đón Sân Bay Cao Cấp', searchKey: foldVN('xe dua don san bay limousine vip thue xe'), meta: 'Tiện Ích', isKbd: true, url: 'services.php' },
      { id: 'cat_all', icon: 'bed', name: 'Tất Cả Hạng Phòng Nghỉ Dưỡng', searchKey: foldVN('tat ca hang phong danh sach phong dat phong nghi duong'), meta: 'Phòng', isKbd: true, url: 'rooms.php' },
      { id: 'cat_std', icon: 'bed', name: 'Phòng Standard Cozy', searchKey: foldVN('phong standard cozy tieu chuan cong tac'), meta: 'Hạng Phòng', isKbd: true, url: 'rooms.php?type=standard' },
      { id: 'cat_dlx', icon: 'bed', name: 'Phòng Deluxe City / Ocean View', searchKey: foldVN('phong deluxe view bien thanh pho ban cong'), meta: 'Hạng Phòng', isKbd: true, url: 'rooms.php?type=deluxe' },
      { id: 'cat_ste', icon: 'crown', name: 'Executive Suite & Lounge', searchKey: foldVN('phong executive suite thuong hang lounge'), meta: 'Thượng Hạng', isKbd: true, url: 'rooms.php?type=suite' },
      { id: 'cat_pre', icon: 'crown', name: 'President Suite Hoàng Gia', searchKey: foldVN('president suite phong tong thong vip hoang gia'), meta: 'VIP', isKbd: true, url: 'rooms.php?type=president' },
      { id: 'pg_check', icon: 'search', name: 'Tra Cứu Phòng & Đơn Đặt Phòng', searchKey: foldVN('tra cuu ma don dat phong kiem tra trang thai booking'), meta: 'Tra Cứu', isKbd: true, url: 'check-booking.php' },
      { id: 'pg_about', icon: 'hotel', name: 'Giới Thiệu Grand Hotel', searchKey: foldVN('gioi thieu lich su kien truc khach san 5 sao'), meta: 'Thông Tin', isKbd: true, url: 'about.php' },
      { id: 'pg_contact', icon: 'phone', name: 'Liên Hệ & Hỗ Trợ 24/7', searchKey: foldVN('lien he hotline 1900 6868 dia chi ban do ho tro'), meta: 'Hỗ Trợ', isKbd: true, url: 'contact.php' }
    ];

    var roomsCache = null;
    var roomsLoading = false;
    var onRoomsReadyCallbacks = [];

    function ensureRoomsLoaded(cb) {
      if (typeof cb === 'function') onRoomsReadyCallbacks.push(cb);
      if (roomsCache !== null) {
        while (onRoomsReadyCallbacks.length) onRoomsReadyCallbacks.shift()();
        return;
      }
      if (roomsLoading) return;
      roomsLoading = true;
      fetch('api/rooms.php')
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.success && Array.isArray(data.data)) {
            roomsCache = data.data.map(function (rm) {
              var priceNum = Number(rm.sale_price || rm.price || 0);
              var typeLabel = (rm.category_name || rm.category_slug || rm.room_type)
                ? String(rm.category_name || rm.category_slug || rm.room_type).toUpperCase()
                : 'PHÒNG';
              return {
                id: 'rm_' + rm.room_id,
                icon: 'bed',
                name: rm.room_name + (rm.room_number ? ' (' + rm.room_number + ')' : ''),
                searchKey: foldVN((rm.room_name || '') + ' ' + typeLabel + ' ' + (rm.category_slug || '') + ' ' + (rm.room_number || '') + ' ' + (rm.short_description || '') + ' ' + (rm.view_direction || '')),
                meta: priceNum > 0 ? (priceNum.toLocaleString('vi-VN') + 'đ/đêm') : typeLabel,
                isKbd: false,
                url: 'room-detail.php?id=' + encodeURIComponent(rm.room_id)
              };
            });
          } else {
            roomsCache = [];
          }
        })
        .catch(function () {
          roomsCache = [];
        })
        .finally(function () {
          roomsLoading = false;
          while (onRoomsReadyCallbacks.length) onRoomsReadyCallbacks.shift()();
        });
    }

    function scoreItem(item, qLower, folded) {
      var nameLower = String(item.name || '').toLowerCase();
      var nameFold = foldVN(item.name || '');
      var exactWords = nameLower.split(/[\s,.\-()/&+]+/);
      var foldWords = nameFold.split(/[\s,.\-()/&+]+/);
      var boost = item.isKbd ? 25 : 0;

      if (exactWords.indexOf(qLower) !== -1) return 120 + boost;
      if (nameLower.indexOf(qLower) === 0) return 110 + boost;
      if (exactWords.some(function (w) { return w && w.indexOf(qLower) === 0; })) return 95 + boost;
      if (nameLower.indexOf(qLower) !== -1) return 85 + boost;
      if (foldWords.indexOf(folded) !== -1) return 60 + boost;
      if (foldWords.some(function (w) { return w && w.indexOf(folded) === 0; })) return 45 + boost;
      if (nameFold.indexOf(folded) !== -1) return 30 + boost;
      if (item.searchKey && item.searchKey.indexOf(folded) !== -1) return 15;
      return 0;
    }

    function computeMatches(queryRaw) {
      var qLower = String(queryRaw || '').toLowerCase().trim();
      var folded = foldVN(queryRaw);
      if (!folded) return DEFAULT_CMDS;

      var pool = WEB_CATALOG_ITEMS.concat(Array.isArray(roomsCache) ? roomsCache : []);
      var scored = [];
      for (var i = 0; i < pool.length; i++) {
        var p = pool[i];
        var s = scoreItem(p, qLower, folded);
        if (s > 0) {
          scored.push({ p: p, score: s, order: i });
        }
      }
      scored.sort(function (a, b) {
        return (b.score - a.score) || (a.order - b.order);
      });
      var matched = scored.slice(0, 5).map(function (item) { return item.p; });

      matched.push({
        id: 'cmd_search_all',
        icon: 'search',
        name: matched.length > 0
          ? ('Tìm tất cả "' + queryRaw.trim() + '" trong Danh Sách Phòng')
          : ('Không thấy khớp — Tìm "' + queryRaw.trim() + '" trong Danh Sách Phòng'),
        meta: 'Enter',
        isKbd: true,
        url: 'rooms.php?keyword=' + encodeURIComponent(queryRaw.trim())
      });
      return matched;
    }

    // --- PART A: Inline Morphing Spring Header Search ---
    var anchor = document.getElementById('navCmdAnchor');
    var pal = document.getElementById('navCmdPal');
    var trig = document.getElementById('navCmdTrig');
    var box = document.getElementById('navCmdBox');
    var form = document.getElementById('navCmdForm');
    var q = document.getElementById('navCmdInput');
    var escBtnInline = document.getElementById('navCmdEsc');
    var res = document.getElementById('navCmdRes');
    var hl = document.getElementById('navCmdHl');

    var toggleInline = null;

    if (anchor && pal && trig && box && q && res && hl && !pal._cmdPaletteInitialized) {
      pal._cmdPaletteInitialized = true;
      var eng = _springEngine;

      var isApple = /Mac|iPhone|iPad|iPod/i.test(navigator.platform || navigator.userAgent || '');
      var shortcutK = isApple ? '⌘K' : 'Ctrl K';
      var kbdEl = document.getElementById('navCmdKbd') || trig.querySelector('kbd');
      if (kbdEl) kbdEl.textContent = shortcutK;
      trig.setAttribute('aria-label', 'Tìm phòng, dịch vụ (' + shortcutK + ')');

      var ROW_H = 36;
      var HEADER_H = 44;
      var RES_PAD = 10;

      var wParams = eng.readSpring('--pal-w', '300 26');
      var hParams = eng.readSpring('--pal-h', '240 24');
      var oParams = eng.readSpring('--pal-o', '300 28');
      var ryParams = eng.readSpring('--pal-row-y', '300 26');
      var roParams = eng.readSpring('--pal-row-o', '300 28');
      var hlParams = eng.readSpring('--pal-hl', '420 30');

      function closedW() {
        return Math.max(165, Math.round(anchor.offsetWidth || 215));
      }

      function openW() {
        return Math.min(390, Math.max(290, window.innerWidth - 32));
      }

      var W = eng.S(closedW(), wParams[0], wParams[1]);
      var H = eng.S(38, hParams[0], hParams[1]);
      var O = eng.S(0, oParams[0], oParams[1]);
      var HY = eng.S(0, hlParams[0], hlParams[1]);

      var rowMap = Object.create(null);
      var activeList = [];
      var open = false;
      var sel = 0;
      var unregister = null;
      var navCluster = document.querySelector('.main-nav');

      function getOrCreateRow(item, initialIdx) {
        var iconSvg = CMD_ICONS[item.icon] || CMD_ICONS.search;
        var existing = rowMap[item.id];
        if (existing) {
          if (existing.iconKey !== item.icon) {
            existing.iconKey = item.icon;
            existing.iconEl.innerHTML = iconSvg;
          }
          if (existing.titleEl.textContent !== item.name) existing.titleEl.textContent = item.name;
          if (existing.metaEl.textContent !== item.meta) existing.metaEl.textContent = item.meta;
          existing.url = item.url;
          return existing;
        }
        var li = document.createElement('li');
        li.setAttribute('role', 'option');
        var iconEl = document.createElement('span');
        iconEl.className = 'nav-cmd-row-icon';
        iconEl.setAttribute('aria-hidden', 'true');
        iconEl.innerHTML = iconSvg;
        var titleEl = document.createElement('span');
        titleEl.className = 'nav-cmd-row-title';
        titleEl.textContent = item.name;
        var metaEl = document.createElement(item.isKbd ? 'kbd' : 'span');
        if (!item.isKbd) {
          metaEl.className = 'nav-cmd-row-meta';
        } else if (item.meta) {
          metaEl.setAttribute('data-badge', item.meta);
        }
        metaEl.textContent = item.meta;
        li.appendChild(iconEl);
        li.appendChild(titleEl);
        li.appendChild(metaEl);
        res.appendChild(li);

        var row = {
          id: item.id,
          iconKey: item.icon,
          iconEl: iconEl,
          li: li,
          titleEl: titleEl,
          metaEl: metaEl,
          url: item.url,
          y: eng.S(initialIdx * ROW_H, ryParams[0], ryParams[1]),
          o: eng.S(0, roParams[0], roParams[1]),
          shown: true
        };

        li.addEventListener('pointerenter', function () {
          var idx = activeList.indexOf(row);
          if (idx >= 0 && idx !== sel) {
            sel = idx;
            mark();
          }
        });
        li.addEventListener('click', function () {
          if (row.url) {
            setOpen(false);
            window.location.href = row.url;
          }
        });

        rowMap[item.id] = row;
        return row;
      }

      function mark() {
        for (var k in rowMap) {
          var r = rowMap[k];
          var isCur = activeList[sel] === r;
          r.li.classList.toggle('cur', isCur);
          r.li.setAttribute('aria-selected', isCur ? 'true' : 'false');
        }
        HY.t = sel * ROW_H;
        wake();
      }

      function layout(instant) {
        var desired = computeMatches(q.value);
        var desiredIds = Object.create(null);
        activeList = [];

        desired.forEach(function (item, idx) {
          desiredIds[item.id] = true;
          var row = getOrCreateRow(item, idx);
          row.shown = true;
          row.y.t = idx * ROW_H;
          row.o.t = 1;
          row.li.style.visibility = 'visible';
          row.li.style.pointerEvents = 'auto';
          if (instant) {
            row.y.x = row.y.t;
            row.o.x = 1;
          }
          activeList.push(row);
        });

        for (var id in rowMap) {
          if (!desiredIds[id]) {
            rowMap[id].shown = false;
            rowMap[id].o.x = 0;
            rowMap[id].o.t = 0;
            rowMap[id].li.style.opacity = '0';
            rowMap[id].li.style.visibility = 'hidden';
            rowMap[id].li.style.pointerEvents = 'none';
          }
        }

        sel = Math.min(sel, Math.max(0, activeList.length - 1));
        var listH = Math.max(1, activeList.length) * ROW_H + RES_PAD;
        res.style.height = listH + 'px';
        if (open) {
          H.t = HEADER_H + listH;
        }
        mark();
      }

      function setOpen(o) {
        if (open === o) return;
        open = o;
        trig.setAttribute('aria-expanded', o ? 'true' : 'false');
        pal.classList.toggle('is-open', o);
        box.classList.toggle('on', o);
        if (navCluster) {
          navCluster.classList.toggle('is-cmd-clearing', o);
        }

        if (o) {
          ensureRoomsLoaded(function () {
            if (open && q.value.trim()) layout(false);
          });
          box.style.width = openW() + 'px';
          W.t = openW();
          layout(false);
          O.t = 1;
          setTimeout(function () {
            if (open) q.focus();
          }, 40);
        } else {
          W.t = closedW();
          H.t = 38;
          O.t = 0;
          q.blur();
        }
        wake();
      }

      function allSettled() {
        if (
          !eng.isSettled(W, 0.25) ||
          !eng.isSettled(H, 0.25) ||
          !eng.isSettled(O, 0.006) ||
          !eng.isSettled(HY, 0.25)
        ) {
          return false;
        }
        for (var id in rowMap) {
          var r = rowMap[id];
          if (!eng.isSettled(r.y, 0.25) || !eng.isSettled(r.o, 0.008)) return false;
        }
        return true;
      }

      var comp = {
        frame: function (dt) {
          eng.step(W, dt);
          eng.step(H, dt);
          eng.step(O, dt);
          eng.step(HY, dt);
          for (var id in rowMap) {
            eng.step(rowMap[id].y, dt);
            eng.step(rowMap[id].o, dt);
          }
        },
        render: function () {
          pal.style.width = W.x.toFixed(2) + 'px';
          pal.style.height = H.x.toFixed(2) + 'px';
          var o = eng.clamp(O.x, 0, 1);
          pal.style.borderRadius = (12 + 4 * o).toFixed(2) + 'px';
          trig.style.opacity = eng.clamp(1 - o * 2.5, 0, 1).toFixed(3);
          trig.style.pointerEvents = open ? 'none' : 'auto';
          box.style.opacity = eng.clamp(o * 2 - 0.6, 0, 1).toFixed(3);

          for (var id in rowMap) {
            var r = rowMap[id];
            var v = eng.clamp(r.o.x, 0, 1);
            r.li.style.opacity = v.toFixed(3);
            r.li.style.transform = 'translateY(' + (r.y.x + (1 - v) * 10).toFixed(2) + 'px) scale(' + (0.96 + 0.04 * v).toFixed(4) + ')';
          }

          hl.style.opacity = (activeList.length > 0 && o > 0.2) ? '1' : '0';
          hl.style.transform = 'translateY(' + HY.x.toFixed(2) + 'px)';

          if (navCluster) {
            var p = eng.clamp(o * 1.35, 0, 1);
            navCluster.style.opacity = (1 - p * 0.65).toFixed(3);
            navCluster.style.transform = 'translate3d(' + (-p * 24).toFixed(2) + 'px, 0, 0) scale(' + (1 - p * 0.03).toFixed(4) + ')';
            navCluster.style.filter = p > 0.04 ? ('blur(' + (p * 2).toFixed(2) + 'px)') : 'none';
          }

          if (allSettled()) {
            for (var cid in rowMap) {
              if (!rowMap[cid].shown && rowMap[cid].o.x < 0.02) {
                rowMap[cid].li.remove();
                delete rowMap[cid];
              }
            }
            if (!open) {
              pal.style.width = '100%';
              pal.style.height = '38px';
              pal.style.borderRadius = '12px';
              if (navCluster) {
                navCluster.style.opacity = '';
                navCluster.style.transform = '';
                navCluster.style.filter = '';
              }
            }
            sleep();
          }
        }
      };

      function wake() {
        if (!unregister) {
          unregister = eng.register(comp);
        }
      }

      function sleep() {
        if (unregister) {
          unregister();
          unregister = null;
        }
      }

      trig.addEventListener('click', function () {
        setOpen(true);
      });

      if (escBtnInline) {
        escBtnInline.addEventListener('click', function () {
          setOpen(false);
        });
      }

      q.addEventListener('input', function () {
        sel = 0;
        layout(false);
      });

      q.addEventListener('keydown', function (e) {
        var n = activeList.length;
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          if (n > 0) {
            sel = (sel + 1) % n;
            mark();
          }
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          if (n > 0) {
            sel = (sel - 1 + n) % n;
            mark();
          }
        } else if (e.key === 'Enter') {
          e.preventDefault();
          if (activeList[sel] && activeList[sel].url) {
            var dest = activeList[sel].url;
            setOpen(false);
            window.location.href = dest;
          } else if (form) {
            form.submit();
          }
        } else if (e.key === 'Escape') {
          e.preventDefault();
          setOpen(false);
        }
      });

      document.addEventListener('pointerdown', function (e) {
        if (open && !anchor.contains(e.target)) {
          setOpen(false);
        }
      });

      window.addEventListener('resize', function () {
        if (!open) {
          W.x = W.t = closedW();
        } else {
          box.style.width = openW() + 'px';
          W.t = openW();
          wake();
        }
      }, { passive: true });

      toggleInline = function () {
        setOpen(!open);
      };

      layout(true);
      W.x = W.t = closedW();
      H.x = H.t = 38;
      O.x = O.t = 0;
      pal.style.width = '100%';
      pal.style.height = '38px';
    }

    // --- PART B: Mobile Drawer Fallback Overlay ---
    var mobileCmdTriggers = document.querySelectorAll('.db-cmd-trigger');
    if (!anchor && mobileCmdTriggers.length === 0) return;

    var overlay = document.createElement('div');
    overlay.className = 'db-cmd-overlay';
    overlay.setAttribute('aria-hidden', 'true');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Tìm kiếm nhanh Grand Hotel');

    var dialog = document.createElement('div');
    dialog.className = 'db-cmd-dialog';

    var inputWrap = document.createElement('div');
    inputWrap.className = 'db-cmd-input-wrap';

    var searchIcon = document.createElement('span');
    searchIcon.className = 'nav-cmd-row-icon';
    searchIcon.innerHTML = CMD_ICONS.search;
    searchIcon.setAttribute('aria-hidden', 'true');

    var input = document.createElement('input');
    input.type = 'text';
    input.className = 'db-cmd-input';
    input.placeholder = 'Tìm nhanh hạng phòng, dịch vụ, tra cứu đơn...';
    input.setAttribute('aria-label', 'Tìm nhanh hạng phòng hoặc trang');

    var escBtn = document.createElement('button');
    escBtn.type = 'button';
    escBtn.className = 'db-cmd-esc';
    escBtn.textContent = 'ESC';

    inputWrap.appendChild(searchIcon);
    inputWrap.appendChild(input);
    inputWrap.appendChild(escBtn);

    var list = document.createElement('div');
    list.className = 'db-cmd-list';

    dialog.appendChild(inputWrap);
    dialog.appendChild(list);
    overlay.appendChild(dialog);
    document.body.appendChild(overlay);

    var filtered = DEFAULT_CMDS.slice();
    var selectedIdx = 0;
    var lastFocused = null;
    var prevBodyOverflow = '';

    function renderList(query) {
      filtered = computeMatches(query);
      selectedIdx = 0;
      while (list.firstChild) {
        list.removeChild(list.firstChild);
      }

      if (filtered.length === 0) {
        var empty = document.createElement('div');
        empty.className = 'db-cmd-empty';
        empty.textContent = 'Không tìm thấy kết quả phù hợp.';
        list.appendChild(empty);
        return;
      }

      filtered.forEach(function (it, idx) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'db-cmd-item' + (idx === selectedIdx ? ' is-selected' : '');

        var left = document.createElement('div');
        left.className = 'db-cmd-item-left';

        var ic = document.createElement('span');
        ic.className = 'nav-cmd-row-icon';
        ic.setAttribute('aria-hidden', 'true');
        ic.innerHTML = CMD_ICONS[it.icon] || CMD_ICONS.search;

        var t = document.createElement('div');
        t.className = 'db-cmd-item-title';
        t.textContent = it.name;

        left.appendChild(ic);
        left.appendChild(t);

        var tag = document.createElement('span');
        tag.className = 'db-cmd-item-tag';
        tag.textContent = it.meta;

        btn.appendChild(left);
        btn.appendChild(tag);

        btn.addEventListener('mouseenter', function () {
          selectedIdx = idx;
          updateSelection();
        });
        btn.addEventListener('click', function () {
          window.location.href = it.url;
        });

        list.appendChild(btn);
      });
    }

    function updateSelection() {
      var rows = list.querySelectorAll('.db-cmd-item');
      rows.forEach(function (r, idx) {
        r.classList.toggle('is-selected', idx === selectedIdx);
      });
      if (rows[selectedIdx]) {
        rows[selectedIdx].scrollIntoView({ block: 'nearest' });
      }
    }

    function openPalette() {
      lastFocused = document.activeElement;
      var drawer = document.getElementById('mobileDrawer');
      var drawerClose = document.getElementById('drawerCloseBtn');
      if (drawer && (drawer.classList.contains('active') || drawer.classList.contains('is-open')) && drawerClose) {
        drawerClose.click();
      }
      prevBodyOverflow = document.body.style.overflow || '';
      document.body.style.overflow = 'hidden';
      ensureRoomsLoaded(function () {
        if (overlay.classList.contains('is-open') && input.value.trim()) {
          renderList(input.value);
        }
      });
      renderList('');
      input.value = '';
      overlay.classList.add('is-open');
      overlay.setAttribute('aria-hidden', 'false');
      setTimeout(function () { input.focus(); }, 30);
    }

    function closePalette() {
      if (!overlay.classList.contains('is-open')) return;
      overlay.classList.remove('is-open');
      overlay.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = prevBodyOverflow;
      if (lastFocused && typeof lastFocused.focus === 'function') {
        lastFocused.focus();
      }
      lastFocused = null;
    }

    document.querySelectorAll('.db-cmd-trigger').forEach(function (trigger) {
      trigger.addEventListener('click', openPalette);
    });

    escBtn.addEventListener('click', closePalette);
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) closePalette();
    });

    input.addEventListener('input', function () {
      renderList(input.value);
    });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (filtered.length > 0) {
          selectedIdx = (selectedIdx + 1) % filtered.length;
          updateSelection();
        }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (filtered.length > 0) {
          selectedIdx = (selectedIdx - 1 + filtered.length) % filtered.length;
          updateSelection();
        }
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (filtered[selectedIdx]) {
          window.location.href = filtered[selectedIdx].url;
        }
      } else if (e.key === 'Escape') {
        e.preventDefault();
        closePalette();
      }
    });

    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (window.innerWidth > 1080 && toggleInline) {
          toggleInline();
        } else if (overlay.classList.contains('is-open')) {
          closePalette();
        } else {
          openPalette();
        }
      } else if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
        closePalette();
      }
    });
  }

  // 8. Blur-Up Image Reveal & Skeleton Shimmer
  function initBlurUpImages() {
    if (prefersReducedMotion) return;

    var imgs = document.querySelectorAll('.home-room-img, .room-card-img, .service-item-img, .gallery-main-img, .about-main-img');
    imgs.forEach(function (img) {
      if (img.complete && img.naturalWidth > 0) return;

      var wrap = img.closest('.home-room-img-wrap, .room-card-img-wrap, .detail-gallery');
      img.classList.add('db-img-loading');
      if (wrap) wrap.classList.add('db-skeleton-wrap');

      var settled = false;
      function settle() {
        if (settled) return;
        settled = true;
        img.classList.remove('db-img-loading');
        img.classList.add('db-img-loaded');
        if (wrap) wrap.classList.remove('db-skeleton-wrap');
      }

      img.addEventListener('load', settle, { once: true });
      img.addEventListener('error', settle, { once: true });
      setTimeout(settle, 15000);
    });
  }

  // 9. Section Title Reveal (always visible immediately, no hidden state)
  function initTitleReveal() {
    var titles = document.querySelectorAll('h2.section-title');
    if (titles.length === 0) return;

    titles.forEach(function (title) {
      title.classList.remove('db-title-reveal');
      title.classList.add('is-revealed');
      title.style.opacity = '1';
      title.style.clipPath = 'none';
    });
  }

  // 10. Booking Success Checkmark & Lightweight Confetti
  function initBookingSuccessCelebration() {
    var badge = document.querySelector('.success-badge-icon');
    if (!badge || badge.dataset.celebrate === 'false') return;

    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'db-success-svg');
    svg.setAttribute('viewBox', '0 0 36 36');
    svg.setAttribute('aria-hidden', 'true');
    var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', 'M8 18.5 L15 25.5 L28 11.5');
    svg.appendChild(path);

    badge.textContent = '';
    badge.appendChild(svg);

    if (prefersReducedMotion) return;

    var colors = ['#c59b27', '#e5be53', '#0b1a2c', '#10b981'];
    var layer = document.createElement('div');
    layer.className = 'db-confetti-layer';
    layer.setAttribute('aria-hidden', 'true');

    for (var i = 0; i < 24; i++) {
      var piece = document.createElement('span');
      piece.className = 'db-confetti-piece';
      var leftPct = 8 + Math.random() * 84;
      var dur = (1.6 + Math.random() * 0.6).toFixed(2) + 's';
      var delay = (Math.random() * 0.35).toFixed(2) + 's';
      var drift = Math.round((Math.random() - 0.5) * 140) + 'px';
      var rot = Math.round(240 + Math.random() * 360) + 'deg';
      piece.style.left = leftPct.toFixed(1) + '%';
      piece.style.backgroundColor = colors[i % colors.length];
      piece.style.setProperty('--db-dur', dur);
      piece.style.setProperty('--db-delay', delay);
      piece.style.setProperty('--db-drift', drift);
      piece.style.setProperty('--db-rot', rot);
      layer.appendChild(piece);
    }

    document.body.appendChild(layer);
    setTimeout(function () {
      if (layer.parentNode) layer.parentNode.removeChild(layer);
    }, 2500);
  }

  // 11. Room Quick View Popup (.room-card, .home-room-card)
  function initRoomQuickView() {
    var cards = document.querySelectorAll('.room-card, .home-room-card');
    if (cards.length === 0) return;

    var AMENITY_LABELS = {
      wifi: 'Wi-Fi Tốc Độ Cao',
      tv: 'Smart TV 4K',
      bathtub: 'Bồn Tắm Riêng',
      balcony: 'Ban Công Riêng',
      breakfast: 'Buffet Sáng',
      minibar: 'Minibar Cao Cấp',
      ac: 'Điều Hòa 2 Chiều',
      lounge: 'Đặc Quyền Lounge',
      ocean: 'View Biển / Thành Phố',
      safe: 'Két Sắt An Toàn'
    };

    // Inject subtle "Xem Nhanh" hover hint pill on card image wrap
    cards.forEach(function (card) {
      var imgWrap = card.querySelector('.room-card-img-wrap, .home-room-img-wrap');
      if (imgWrap && !imgWrap.querySelector('.db-qv-hint')) {
        var hint = document.createElement('span');
        hint.className = 'db-qv-hint';
        hint.setAttribute('aria-hidden', 'true');
        hint.innerHTML =
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>' +
            '<circle cx="12" cy="12" r="3"/>' +
          '</svg>' +
          '<span>Xem nhanh</span>';
        imgWrap.appendChild(hint);
      }
    });

    var overlay = document.createElement('div');
    overlay.className = 'db-qv-overlay';
    overlay.setAttribute('aria-hidden', 'true');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Xem nhanh thông tin phòng');

    overlay.innerHTML =
      '<div class="db-qv-dialog">' +
        '<button type="button" class="db-qv-close" aria-label="Đóng xem nhanh">' +
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>' +
        '</button>' +
        '<div class="db-qv-media">' +
          '<img class="db-qv-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="">' +
          '<span class="db-qv-badge"></span>' +
        '</div>' +
        '<div class="db-qv-content">' +
          '<div class="db-qv-eyebrow">' +
            '<span class="db-qv-avail">Đang kiểm tra phòng trống...</span>' +
          '</div>' +
          '<h3 class="db-qv-title"></h3>' +
          '<div class="db-qv-meta"></div>' +
          '<p class="db-qv-desc"></p>' +
          '<div class="db-qv-amenities"></div>' +
          '<div class="db-qv-dates">' +
            '<div class="db-qv-date-field">' +
              '<label for="dbQvCheckin">Nhận phòng</label>' +
              '<input type="date" id="dbQvCheckin">' +
            '</div>' +
            '<div class="db-qv-date-field">' +
              '<label for="dbQvCheckout">Trả phòng</label>' +
              '<input type="date" id="dbQvCheckout">' +
            '</div>' +
          '</div>' +
          '<div class="db-qv-footer">' +
            '<div class="db-qv-price-row">' +
              '<div>' +
                '<span class="db-qv-price-label">Giá ưu đãi mỗi đêm</span>' +
                '<div class="db-qv-estimate"></div>' +
              '</div>' +
              '<div class="db-qv-price"></div>' +
            '</div>' +
            '<div class="db-qv-actions">' +
              '<a class="btn btn-outline db-qv-detail-btn" href="#">Xem Chi Tiết Đầy Đủ &rarr;</a>' +
              '<a class="btn btn-gold db-qv-book-btn" href="#">Đặt Phòng Ngay</a>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';

    document.body.appendChild(overlay);

    var closeBtn = overlay.querySelector('.db-qv-close');
    var imgEl = overlay.querySelector('.db-qv-img');
    var badgeEl = overlay.querySelector('.db-qv-badge');
    var availEl = overlay.querySelector('.db-qv-avail');
    var titleEl = overlay.querySelector('.db-qv-title');
    var metaEl = overlay.querySelector('.db-qv-meta');
    var descEl = overlay.querySelector('.db-qv-desc');
    var amenitiesEl = overlay.querySelector('.db-qv-amenities');
    var priceEl = overlay.querySelector('.db-qv-price');
    var estimateEl = overlay.querySelector('.db-qv-estimate');
    var checkinInput = overlay.querySelector('#dbQvCheckin');
    var checkoutInput = overlay.querySelector('#dbQvCheckout');
    var detailBtn = overlay.querySelector('.db-qv-detail-btn');
    var bookBtn = overlay.querySelector('.db-qv-book-btn');

    var roomDetailCache = Object.create(null);
    var prevOverflow = '';
    var lastFocus = null;
    var activeReqId = 0;
    var activeRoomPrice = 0;
    var activeRoomId = '';
    var activeDetailBase = '';

    function toIsoDate(d) {
      var yr = d.getFullYear();
      var mo = String(d.getMonth() + 1).padStart(2, '0');
      var dy = String(d.getDate()).padStart(2, '0');
      return yr + '-' + mo + '-' + dy;
    }

    function fetchQuickViewAvailability(roomId, ci, co) {
      if (!roomId) return;
      var cacheKey = roomId + '|' + (ci || '') + '|' + (co || '');
      var reqId = ++activeReqId;
      availEl.classList.remove('is-full');
      availEl.textContent = 'Đang kiểm tra phòng trống...';
      if (roomDetailCache[cacheKey]) {
        applyLiveInfo(roomDetailCache[cacheKey]);
        return;
      }
      var qs = 'room_id=' + encodeURIComponent(roomId);
      if (ci && co && co > ci) {
        qs += '&checkin=' + encodeURIComponent(ci) + '&checkout=' + encodeURIComponent(co);
      }
      fetch('api/rooms.php?' + qs)
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (reqId !== activeReqId) return;
          if (res && res.success && Array.isArray(res.data) && res.data[0]) {
            roomDetailCache[cacheKey] = res.data[0];
            applyLiveInfo(res.data[0]);
          } else if (res && res.success && Array.isArray(res.data) && res.data.length === 0) {
            var emptyData = { available_rooms: 0 };
            if (ci && co && co > ci) {
              roomDetailCache[cacheKey] = emptyData;
            }
            applyLiveInfo(emptyData);
          } else {
            availEl.textContent = 'Không thể kiểm tra';
          }
        })
        .catch(function () {
          if (reqId === activeReqId) availEl.textContent = 'Không thể kiểm tra';
        });
    }

    function syncQuickDates(shouldRefetch) {
      if (!checkinInput || !checkoutInput) return;
      var ci = checkinInput.value;
      var co = checkoutInput.value;
      if (ci && (!co || co <= ci)) {
        var nextD = new Date(ci + 'T00:00:00');
        nextD.setDate(nextD.getDate() + 1);
        co = toIsoDate(nextD);
        checkoutInput.value = co;
      }
      checkoutInput.min = ci || toIsoDate(new Date());

      var nights = 1;
      if (ci && co && co > ci) {
        nights = Math.max(1, Math.round((new Date(co + 'T00:00:00') - new Date(ci + 'T00:00:00')) / 86400000));
      }
      if (estimateEl) {
        if (activeRoomPrice > 0) {
          estimateEl.textContent = nights + ' đêm · Tạm tính ' + (activeRoomPrice * nights).toLocaleString('vi-VN') + 'đ';
        } else {
          estimateEl.textContent = nights + ' đêm lưu trú';
        }
      }

      if (activeRoomId) {
        var bParams = new URLSearchParams();
        bParams.set('room_id', activeRoomId);
        if (ci) bParams.set('checkin', ci);
        if (co) bParams.set('checkout', co);
        bookBtn.setAttribute('href', 'booking.php?' + bParams.toString());
      }
      if (activeDetailBase) {
        try {
          var du = new URL(activeDetailBase, window.location.href);
          if (ci) du.searchParams.set('checkin', ci);
          if (co) du.searchParams.set('checkout', co);
          detailBtn.setAttribute('href', du.pathname + du.search);
        } catch (e) {}
      }
      if (shouldRefetch && overlay.classList.contains('is-open') && activeRoomId) {
        fetchQuickViewAvailability(activeRoomId, ci, co);
      }
    }

    if (checkinInput) checkinInput.addEventListener('change', function () { syncQuickDates(true); });
    if (checkoutInput) checkoutInput.addEventListener('change', function () { syncQuickDates(true); });

    function applyLiveInfo(data) {
      if (!data) return;
      if (typeof data.available_rooms !== 'undefined') {
        var qty = Number(data.available_rooms);
        availEl.classList.toggle('is-full', qty <= 0);
        availEl.textContent = qty > 0 ? ('Còn ' + qty + ' phòng trống') : 'Tạm hết phòng';
        if (bookBtn) {
          bookBtn.setAttribute('aria-disabled', qty <= 0 ? 'true' : 'false');
          bookBtn.style.opacity = qty <= 0 ? '0.55' : '';
          bookBtn.style.pointerEvents = qty <= 0 ? 'none' : '';
          bookBtn.textContent = qty <= 0 ? 'Hết Phòng Ngày Này' : 'Đặt Phòng Ngay';
        }
      }
      if (data.description && (!descEl.textContent || descEl.textContent.indexOf('Không gian nghỉ ngơi') === 0)) {
        descEl.textContent = data.description;
      } else if (data.short_description && !descEl.textContent) {
        descEl.textContent = data.short_description;
      }
      if (amenitiesEl.children.length === 0 && Array.isArray(data.amenity_keys) && data.amenity_keys.length > 0) {
        data.amenity_keys.slice(0, 6).forEach(function (key) {
          var pill = document.createElement('span');
          pill.className = 'db-qv-amenity-pill';
          pill.textContent = AMENITY_LABELS[key] || key;
          amenitiesEl.appendChild(pill);
        });
      }
    }

    function openQuickView(card) {
      lastFocus = document.activeElement;
      var cardImg = card.querySelector('.room-card-img, .home-room-img');
      var cardBadge = card.querySelector('.room-card-badge, .home-room-badge');
      var cardTitle = card.querySelector('.room-card-title, .home-room-title');
      var cardMetaSpans = card.querySelectorAll('.room-card-meta span, .home-room-features span');
      var cardDesc = card.getAttribute('data-desc') || (card.querySelector('.room-card-desc') ? card.querySelector('.room-card-desc').textContent : '');
      var cardPrice = card.querySelector('.room-card-price, .home-room-price');
      var cardLink = card.querySelector('.room-card-footer a, .home-room-footer a');

      var detailHref = card.getAttribute('data-detail-url') || (cardLink ? cardLink.getAttribute('href') : '#');
      var roomId = card.getAttribute('data-id') || '';
      if (!roomId && detailHref) {
        var m = detailHref.match(/[?&]id=(\d+)/);
        if (m) roomId = m[1];
      }

      activeRoomId = roomId;
      activeDetailBase = detailHref;
      activeRoomPrice = Number(card.getAttribute('data-price') || 0);
      if (!activeRoomPrice && cardPrice) {
        activeRoomPrice = Number(cardPrice.textContent.replace(/[^\d]/g, '')) || 0;
      }

      imgEl.src = cardImg ? cardImg.getAttribute('src') : '';
      imgEl.alt = cardTitle ? cardTitle.textContent.trim() : 'Grand Hotel Room';
      badgeEl.textContent = cardBadge ? cardBadge.textContent.trim() : '5-Star Luxury';
      titleEl.textContent = cardTitle ? cardTitle.textContent.trim() : '';

      metaEl.innerHTML = '';
      cardMetaSpans.forEach(function (sp) {
        var txt = sp.textContent.trim();
        if (!txt || txt === '·') return;
        var s = document.createElement('span');
        s.textContent = txt;
        metaEl.appendChild(s);
      });

      descEl.textContent = cardDesc
        ? cardDesc.trim()
        : 'Không gian nghỉ dưỡng chuẩn 5 sao với nội thất tinh tế, ánh sáng tự nhiên và dịch vụ quản gia tận tâm 24/7.';

      amenitiesEl.innerHTML = '';
      var rawAmen = (card.getAttribute('data-amenities') || '').trim();
      if (rawAmen) {
        rawAmen.split(/\s+/).slice(0, 6).forEach(function (key) {
          var pill = document.createElement('span');
          pill.className = 'db-qv-amenity-pill';
          pill.textContent = AMENITY_LABELS[key] || key;
          amenitiesEl.appendChild(pill);
        });
      }

      priceEl.innerHTML = cardPrice ? cardPrice.innerHTML : '';
      detailBtn.setAttribute('href', detailHref);

      // Sync quick date pickers from detailHref or default today -> tomorrow
      var today = new Date();
      var tomorrow = new Date(today);
      tomorrow.setDate(tomorrow.getDate() + 1);
      var initCi = toIsoDate(today);
      var initCo = toIsoDate(tomorrow);
      try {
        var du = new URL(detailHref, window.location.href);
        if (du.searchParams.get('checkin')) initCi = du.searchParams.get('checkin');
        if (du.searchParams.get('checkout')) initCo = du.searchParams.get('checkout');
      } catch (e) {}
      if (checkinInput) {
        checkinInput.min = toIsoDate(today);
        checkinInput.value = initCi;
      }
      if (checkoutInput) {
        checkoutInput.value = initCo;
      }
      syncQuickDates(false);

      if (bookBtn) {
        bookBtn.setAttribute('aria-disabled', 'false');
        bookBtn.style.opacity = '';
        bookBtn.style.pointerEvents = '';
        bookBtn.textContent = 'Đặt Phòng Ngay';
      }

      prevOverflow = document.body.style.overflow || '';
      document.body.style.overflow = 'hidden';
      overlay.classList.add('is-open');
      overlay.setAttribute('aria-hidden', 'false');
      setTimeout(function () { closeBtn.focus(); }, 40);

      if (roomId) {
        fetchQuickViewAvailability(
          roomId,
          checkinInput ? checkinInput.value : initCi,
          checkoutInput ? checkoutInput.value : initCo
        );
      }
    }

    function closeQuickView() {
      if (!overlay.classList.contains('is-open')) return;
      overlay.classList.remove('is-open');
      overlay.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = prevOverflow;
      if (lastFocus && typeof lastFocus.focus === 'function') {
        lastFocus.focus();
      }
      lastFocus = null;
    }

    document.addEventListener('click', function (e) {
      var card = e.target.closest('.room-card, .home-room-card');
      if (!card) return;
      if (e.target.closest('a, button, input, select')) return;
      e.preventDefault();
      openQuickView(card);
    });

    closeBtn.addEventListener('click', closeQuickView);
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) closeQuickView();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
        closeQuickView();
      }
    });
  }

  // 12. Magnetic Hero CTA Buttons (index.php)
  function initMagneticButtons() {
    if (prefersReducedMotion || !supportsHover) return;
    var btns = document.querySelectorAll('.hero-cta-group .btn');
    if (btns.length === 0) return;

    var eng = _springEngine;
    btns.forEach(function (btn) {
      btn.classList.add('db-magnetic-btn');
      var mx = eng.S(0, 320, 22);
      var my = eng.S(0, 320, 22);
      var unreg = null;

      var comp = {
        frame: function (dt) {
          eng.step(mx, dt);
          eng.step(my, dt);
        },
        render: function () {
          btn.style.transform = 'translate3d(' + mx.x.toFixed(2) + 'px, ' + my.x.toFixed(2) + 'px, 0)';
          if (eng.isSettled(mx, 0.08) && eng.isSettled(my, 0.08)) {
            if (mx.t === 0 && my.t === 0) btn.style.transform = '';
            if (unreg) {
              unreg();
              unreg = null;
            }
          }
        }
      };

      function wake() {
        if (!unreg) unreg = eng.register(comp);
      }

      btn.addEventListener('pointermove', function (e) {
        var r = btn.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) return;
        var dx = ((e.clientX - (r.left + r.width / 2)) / (r.width / 2)) * 9;
        var dy = ((e.clientY - (r.top + r.height / 2)) / (r.height / 2)) * 7;
        mx.t = eng.clamp(dx, -10, 10);
        my.t = eng.clamp(dy, -8, 8);
        wake();
      });

      btn.addEventListener('pointerleave', function () {
        mx.t = 0;
        my.t = 0;
        wake();
      });
    });
  }

  // 13. Rooms Quick Tab Pill (rooms.php)
  function initRoomsTabPill() {
    var tabBar = document.getElementById('roomsQuickTabBar');
    if (!tabBar) return;

    var pill = tabBar.querySelector('.db-room-tab-pill');
    var btns = Array.prototype.slice.call(tabBar.querySelectorAll('.db-room-tab-btn'));
    var typeCheckboxes = Array.prototype.slice.call(document.querySelectorAll('input[name="type[]"]'));
    if (!pill || btns.length === 0) return;

    var eng = _springEngine;
    var activeBtn = tabBar.querySelector('.db-room-tab-btn.is-active');
    var tx = eng.S(activeBtn ? activeBtn.offsetLeft : 0, 400, 28);
    var tw = eng.S(activeBtn ? activeBtn.offsetWidth : 0, 400, 28);
    var unreg = null;

    var comp = {
      frame: function (dt) {
        eng.step(tx, dt);
        eng.step(tw, dt);
      },
      render: function () {
        pill.style.opacity = tabBar.querySelector('.db-room-tab-btn.is-active') ? '1' : '0';
        pill.style.width = tw.x.toFixed(2) + 'px';
        pill.style.transform = 'translate3d(' + tx.x.toFixed(2) + 'px, 0, 0)';
        if (eng.isSettled(tx, 0.15) && eng.isSettled(tw, 0.15)) {
          if (unreg) {
            unreg();
            unreg = null;
          }
        }
      }
    };

    function movePill(btn, instant) {
      btns.forEach(function (b) {
        var on = !!btn && b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      if (!btn) {
        pill.style.opacity = '0';
        return;
      }
      if (instant) {
        tx.x = tx.t = btn.offsetLeft;
        tw.x = tw.t = btn.offsetWidth;
        pill.style.opacity = '1';
        pill.style.width = btn.offsetWidth + 'px';
        pill.style.transform = 'translate3d(' + btn.offsetLeft + 'px, 0, 0)';
        return;
      }
      tx.t = btn.offsetLeft;
      tw.t = btn.offsetWidth;
      if (!unreg) unreg = eng.register(comp);
    }

    requestAnimationFrame(function () { movePill(activeBtn, true); });
    window.addEventListener('resize', function () {
      var cur = tabBar.querySelector('.db-room-tab-btn.is-active');
      movePill(cur, true);
    }, { passive: true });

    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var cat = btn.getAttribute('data-room-tab') || 'all';
        movePill(btn, false);
        if (typeCheckboxes.length > 0) {
          typeCheckboxes.forEach(function (cb) {
            cb.checked = (cat === 'all') ? true : (cb.value === cat);
          });
          typeCheckboxes[0].dispatchEvent(new Event('change', { bubbles: true }));
        }
      });
    });

    typeCheckboxes.forEach(function (cb) {
      cb.addEventListener('change', function () {
        var checked = typeCheckboxes.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
        var targetKey = '';
        if (checked.length === typeCheckboxes.length) {
          targetKey = 'all';
        } else if (checked.length === 1) {
          targetKey = checked[0];
        }
        var matchBtn = targetKey ? (btns.find(function (b) { return b.getAttribute('data-room-tab') === targetKey; }) || null) : null;
        movePill(matchBtn, false);
      });
    });
  }

  // 14. Number Stepper for Guest Count (index.php)
  function initGuestStepper() {
    var sel = document.getElementById('guests');
    if (!sel || sel.dataset.dbStepperBound) return;
    var formGroup = sel.closest('.form-group-item');
    if (!formGroup) return;
    sel.dataset.dbStepperBound = '1';

    var options = Array.prototype.slice.call(sel.options);
    if (options.length === 0) return;

    var getLabel = function (val) {
      return (val || '1') + ' Khách';
    };
    var idx = Math.max(0, sel.selectedIndex);

    sel.style.display = 'none';

    var wrap = document.createElement('div');
    wrap.className = 'db-stepper';
    var minusBtn = document.createElement('button');
    minusBtn.type = 'button';
    minusBtn.className = 'db-stepper-btn';
    minusBtn.setAttribute('aria-label', 'Giảm số khách');
    minusBtn.textContent = '−';

    var valEl = document.createElement('span');
    valEl.className = 'db-stepper-val';

    var plusBtn = document.createElement('button');
    plusBtn.type = 'button';
    plusBtn.className = 'db-stepper-btn';
    plusBtn.setAttribute('aria-label', 'Tăng số khách');
    plusBtn.textContent = '+';

    wrap.appendChild(minusBtn);
    wrap.appendChild(valEl);
    wrap.appendChild(plusBtn);
    formGroup.appendChild(wrap);

    var eng = _springEngine;
    var sc = eng.S(1, 460, 22);
    var unreg = null;
    var comp = {
      frame: function (dt) { eng.step(sc, dt); },
      render: function () {
        valEl.style.transform = 'scale(' + sc.x.toFixed(4) + ')';
        if (eng.isSettled(sc, 0.005)) {
          valEl.style.transform = '';
          if (unreg) { unreg(); unreg = null; }
        }
      }
    };

    function sync(animate) {
      sel.selectedIndex = idx;
      var opt = options[idx];
      valEl.textContent = getLabel(opt.value);
      minusBtn.disabled = idx <= 0;
      plusBtn.disabled = idx >= options.length - 1;
      if (animate && !prefersReducedMotion) {
        sc.x = 1.18;
        sc.t = 1;
        if (!unreg) unreg = eng.register(comp);
      }
    }

    minusBtn.addEventListener('click', function () {
      if (idx > 0) { idx--; sync(true); }
    });
    plusBtn.addEventListener('click', function () {
      if (idx < options.length - 1) { idx++; sync(true); }
    });
    sync(false);
  }

  // 15. Glass Lens & Pagination Dots (room-detail.php)
  function initGalleryLensAndDots() {
    var gallery = document.querySelector('.detail-gallery');
    if (!gallery) return;

    var mainWrap = gallery.querySelector('.gallery-main-wrap');
    var mainImg = gallery.querySelector('.gallery-main-img');
    var thumbs = Array.prototype.slice.call(gallery.querySelectorAll('.gallery-thumb-img'));
    var eng = _springEngine;

    // A. Glass Lens
    if (mainWrap && mainImg && supportsHover && !prefersReducedMotion) {
      var lens = document.createElement('div');
      lens.className = 'db-glass-lens';
      lens.setAttribute('aria-hidden', 'true');
      mainWrap.appendChild(lens);

      var lx = eng.S(0, 360, 28);
      var ly = eng.S(0, 360, 28);
      var lo = eng.S(0, 320, 28);
      var ls = eng.S(0.65, 380, 26);
      var unregLens = null;
      var activeRect = null;

      var lensComp = {
        frame: function (dt) {
          eng.step(lx, dt);
          eng.step(ly, dt);
          eng.step(lo, dt);
          eng.step(ls, dt);
        },
        render: function () {
          var op = eng.clamp(lo.x, 0, 1);
          lens.style.opacity = op.toFixed(3);
          lens.style.transform = 'translate3d(' + lx.x.toFixed(2) + 'px, ' + ly.x.toFixed(2) + 'px, 0) scale(' + ls.x.toFixed(3) + ')';
          if (activeRect && activeRect.width > 0 && activeRect.height > 0) {
            var px = (lx.x / activeRect.width) * 100;
            var py = (ly.x / activeRect.height) * 100;
            lens.style.backgroundPosition = px.toFixed(1) + '% ' + py.toFixed(1) + '%';
          }
          if (eng.isSettled(lx, 0.2) && eng.isSettled(ly, 0.2) && eng.isSettled(lo, 0.01) && eng.isSettled(ls, 0.01)) {
            if (unregLens) { unregLens(); unregLens = null; }
          }
        }
      };

      function wakeLens() {
        if (!unregLens) unregLens = eng.register(lensComp);
      }

      mainWrap.addEventListener('pointerenter', function (e) {
        activeRect = mainWrap.getBoundingClientRect();
        var x = e.clientX - activeRect.left;
        var y = e.clientY - activeRect.top;
        lx.x = lx.t = x;
        ly.x = ly.t = y;
        lens.style.backgroundImage = 'url("' + mainImg.src + '")';
        lens.style.backgroundSize = (activeRect.width * 2) + 'px ' + (activeRect.height * 2) + 'px';
        lo.t = 1;
        ls.t = 1;
        wakeLens();
      });

      mainWrap.addEventListener('pointermove', function (e) {
        activeRect = mainWrap.getBoundingClientRect();
        lx.t = eng.clamp(e.clientX - activeRect.left, 0, activeRect.width);
        ly.t = eng.clamp(e.clientY - activeRect.top, 0, activeRect.height);
        wakeLens();
      });

      mainWrap.addEventListener('pointerleave', function () {
        lo.t = 0;
        ls.t = 0.65;
        wakeLens();
      });
    }

    // B. Pagination Dots
    if (mainWrap && thumbs.length > 1) {
      var dotsWrap = document.createElement('div');
      dotsWrap.className = 'db-gallery-dots';
      dotsWrap.setAttribute('aria-label', 'Chọn ảnh phòng');

      var dotPill = document.createElement('span');
      dotPill.className = 'db-gallery-dot-pill';
      dotPill.setAttribute('aria-hidden', 'true');
      dotsWrap.appendChild(dotPill);

      var dots = thumbs.map(function (t, i) {
        var d = document.createElement('button');
        d.type = 'button';
        d.className = 'db-gallery-dot' + (i === 0 ? ' is-active' : '');
        d.setAttribute('aria-label', 'Ảnh ' + (i + 1));
        d.addEventListener('click', function () { t.click(); });
        dotsWrap.appendChild(d);
        return d;
      });

      mainWrap.insertAdjacentElement('afterend', dotsWrap);

      var dx = eng.S(dots[0].offsetLeft - 7, 420, 28);
      var unregDot = null;
      var dotComp = {
        frame: function (dt) { eng.step(dx, dt); },
        render: function () {
          dotPill.style.transform = 'translate3d(' + dx.x.toFixed(2) + 'px, 0, 0)';
          if (eng.isSettled(dx, 0.15)) {
            if (unregDot) { unregDot(); unregDot = null; }
          }
        }
      };

      function syncDots(activeIdx, instant) {
        dots.forEach(function (d, i) { d.classList.toggle('is-active', i === activeIdx); });
        var targetDot = dots[activeIdx] || dots[0];
        var targetX = targetDot.offsetLeft - 7;
        if (instant) {
          dx.x = dx.t = targetX;
          dotPill.style.transform = 'translate3d(' + targetX + 'px, 0, 0)';
          return;
        }
        dx.t = targetX;
        if (!unregDot) unregDot = eng.register(dotComp);
      }

      requestAnimationFrame(function () { syncDots(0, true); });
      thumbs.forEach(function (t, idx) {
        t.addEventListener('click', function () {
          syncDots(idx, false);
        });
      });
    }

    // C. Elastic Touch Swipe & Fullscreen Lightbox (Mobile + Desktop)
    if (mainWrap && mainImg) {
      mainWrap.classList.add('has-lightbox');
      var zoomHint = document.createElement('span');
      zoomHint.className = 'db-gallery-zoom-hint';
      zoomHint.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg><span>Phóng to</span>';
      mainWrap.appendChild(zoomHint);

      var activeIdx = 0;
      function getImgSrcList() {
        if (!thumbs.length) return [{ src: mainImg.src, alt: mainImg.alt }];
        return thumbs.map(function (t) {
          return { src: t.src.replace('w=300', 'w=1000'), alt: t.alt || mainImg.alt };
        });
      }

      thumbs.forEach(function (t, idx) {
        t.addEventListener('click', function () {
          activeIdx = idx;
        });
      });

      var justSwiped = false;
      if (thumbs.length > 1) {
        var swStartX = 0, swStartY = 0, swDx = 0, swTracking = false, swHorizontal = false;
        mainWrap.addEventListener('touchstart', function (e) {
          if (e.touches.length !== 1) return;
          swTracking = true;
          swHorizontal = false;
          swDx = 0;
          swStartX = e.touches[0].clientX;
          swStartY = e.touches[0].clientY;
          mainImg.style.transition = 'none';
        }, { passive: true });

        mainWrap.addEventListener('touchmove', function (e) {
          if (!swTracking || e.touches.length !== 1) return;
          var dx = e.touches[0].clientX - swStartX;
          var dy = e.touches[0].clientY - swStartY;
          if (!swHorizontal) {
            if (Math.abs(dy) > Math.abs(dx) && Math.abs(dy) > 8) {
              swTracking = false;
              mainImg.style.transition = '';
              mainImg.style.transform = '';
              return;
            }
            if (Math.abs(dx) > 10 && Math.abs(dx) > Math.abs(dy) * 1.15) {
              swHorizontal = true;
            }
          }
          if (swHorizontal) {
            if (e.cancelable) e.preventDefault();
            swDx = dx;
            var damp = dx * 0.42;
            mainImg.style.transform = 'translate3d(' + damp.toFixed(1) + 'px, 0, 0)';
          }
        }, { passive: false });

        function endSwipe() {
          if (!swTracking) return;
          swTracking = false;
          mainImg.style.transition = 'transform 0.32s cubic-bezier(0.22, 1.3, 0.36, 1)';
          mainImg.style.transform = '';
          if (swHorizontal && Math.abs(swDx) > 46) {
            justSwiped = true;
            setTimeout(function () { justSwiped = false; }, 160);
            var next = swDx < 0 ? (activeIdx + 1) % thumbs.length : (activeIdx - 1 + thumbs.length) % thumbs.length;
            thumbs[next].click();
          }
        }
        mainWrap.addEventListener('touchend', endSwipe, { passive: true });
        mainWrap.addEventListener('touchcancel', endSwipe, { passive: true });
      }

      var lbOverlay = null, lbImg = null, lbCounter = null, lbThumbsEl = null;
      var lbPrevOverflow = '';

      function ensureLightbox() {
        if (lbOverlay) return;
        lbOverlay = document.createElement('div');
        lbOverlay.className = 'db-lb-overlay';
        lbOverlay.setAttribute('role', 'dialog');
        lbOverlay.setAttribute('aria-modal', 'true');
        lbOverlay.setAttribute('aria-label', 'Xem ảnh phòng toàn màn hình');
        lbOverlay.innerHTML = ''
          + '<div class="db-lb-topbar">'
          +   '<span class="db-lb-counter"></span>'
          +   '<button type="button" class="db-lb-close" aria-label="Đóng ảnh">'
          +     '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>'
          +   '</button>'
          + '</div>'
          + '<div class="db-lb-stage">'
          +   '<button type="button" class="db-lb-nav db-lb-prev" aria-label="Ảnh trước"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg></button>'
          +   '<img class="db-lb-img" src="" alt="">'
          +   '<button type="button" class="db-lb-nav db-lb-next" aria-label="Ảnh sau"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg></button>'
          + '</div>'
          + '<div class="db-lb-thumbs"></div>';
        document.body.appendChild(lbOverlay);

        lbImg = lbOverlay.querySelector('.db-lb-img');
        lbCounter = lbOverlay.querySelector('.db-lb-counter');
        lbThumbsEl = lbOverlay.querySelector('.db-lb-thumbs');
        var prevBtn = lbOverlay.querySelector('.db-lb-prev');
        var nextBtn = lbOverlay.querySelector('.db-lb-next');
        var closeBtn = lbOverlay.querySelector('.db-lb-close');

        function renderLbSlide(idx) {
          var list = getImgSrcList();
          activeIdx = (idx + list.length) % list.length;
          var cur = list[activeIdx];
          lbImg.style.transition = 'none';
          lbImg.style.transform = '';
          lbImg.style.opacity = '1';
          lbImg.src = cur.src;
          lbImg.alt = cur.alt || '';
          lbCounter.textContent = (activeIdx + 1) + ' / ' + list.length;
          prevBtn.style.display = list.length > 1 ? 'grid' : 'none';
          nextBtn.style.display = list.length > 1 ? 'grid' : 'none';
          Array.prototype.forEach.call(lbThumbsEl.children, function (el, i) {
            el.classList.toggle('is-active', i === activeIdx);
          });
          if (thumbs[activeIdx]) thumbs[activeIdx].click();
        }

        lbOverlay._openAt = function (startIdx) {
          var list = getImgSrcList();
          lbThumbsEl.innerHTML = '';
          if (list.length > 1) {
            list.forEach(function (item, i) {
              var th = document.createElement('img');
              th.className = 'db-lb-thumb';
              th.src = item.src;
              th.alt = item.alt || '';
              th.addEventListener('click', function () { renderLbSlide(i); });
              lbThumbsEl.appendChild(th);
            });
          }
          renderLbSlide(startIdx);
          lbPrevOverflow = document.body.style.overflow || '';
          document.body.style.overflow = 'hidden';
          lbOverlay.classList.add('is-open');
        };

        function closeLb() {
          if (!lbOverlay.classList.contains('is-open')) return;
          lbOverlay.classList.remove('is-open');
          document.body.style.overflow = lbPrevOverflow;
        }

        closeBtn.addEventListener('click', closeLb);
        lbOverlay.addEventListener('click', function (e) {
          if (e.target === lbOverlay || e.target.classList.contains('db-lb-stage')) closeLb();
        });
        prevBtn.addEventListener('click', function (e) { e.stopPropagation(); renderLbSlide(activeIdx - 1); });
        nextBtn.addEventListener('click', function (e) { e.stopPropagation(); renderLbSlide(activeIdx + 1); });
        document.addEventListener('keydown', function (e) {
          if (!lbOverlay.classList.contains('is-open')) return;
          if (e.key === 'Escape') closeLb();
          else if (e.key === 'ArrowLeft') renderLbSlide(activeIdx - 1);
          else if (e.key === 'ArrowRight') renderLbSlide(activeIdx + 1);
        });

        var lbTx = 0, lbTy = 0, lbDx = 0, lbDy = 0, lbTouch = false, lbMode = '';
        lbOverlay.addEventListener('touchstart', function (e) {
          if (e.touches.length !== 1) return;
          lbTouch = true;
          lbMode = '';
          lbDx = 0; lbDy = 0;
          lbTx = e.touches[0].clientX;
          lbTy = e.touches[0].clientY;
          lbImg.style.transition = 'none';
        }, { passive: true });
        lbOverlay.addEventListener('touchmove', function (e) {
          if (!lbTouch || e.touches.length !== 1) return;
          lbDx = e.touches[0].clientX - lbTx;
          lbDy = e.touches[0].clientY - lbTy;
          if (!lbMode && (Math.abs(lbDx) > 10 || Math.abs(lbDy) > 10)) {
            lbMode = Math.abs(lbDx) > Math.abs(lbDy) ? 'h' : 'v';
          }
          if (lbMode === 'h') {
            lbImg.style.transform = 'translate3d(' + (lbDx * 0.55).toFixed(1) + 'px, 0, 0)';
          } else if (lbMode === 'v' && lbDy > 0) {
            var sc = Math.max(0.75, 1 - lbDy / 700);
            lbImg.style.transform = 'translate3d(0, ' + lbDy.toFixed(1) + 'px, 0) scale(' + sc.toFixed(3) + ')';
            lbImg.style.opacity = Math.max(0.35, 1 - lbDy / 360).toFixed(3);
          }
        }, { passive: true });
        function endLbTouch() {
          if (!lbTouch) return;
          lbTouch = false;
          lbImg.style.transition = 'transform 0.28s cubic-bezier(0.22, 1.25, 0.36, 1), opacity 0.2s ease';
          if (lbMode === 'v' && lbDy > 80) {
            closeLb();
          } else if (lbMode === 'h' && Math.abs(lbDx) > 48 && getImgSrcList().length > 1) {
            renderLbSlide(lbDx < 0 ? activeIdx + 1 : activeIdx - 1);
          } else {
            lbImg.style.transform = '';
            lbImg.style.opacity = '1';
          }
        }
        lbOverlay.addEventListener('touchend', endLbTouch, { passive: true });
        lbOverlay.addEventListener('touchcancel', endLbTouch, { passive: true });
      }

      mainWrap.addEventListener('click', function () {
        if (justSwiped) return;
        ensureLightbox();
        lbOverlay._openAt(activeIdx);
      });
    }
  }

  // 16. Step Progress (DesignBookmark Motion) — booking.php, booking-success.php, check-booking.php
  function initBookingStepProgress() {
    var eng = _springEngine;

    function mountStepProgress(container, names, initialStep, markAllDone) {
      if (!container || !names || names.length < 2) return null;
      if (container.dataset.dbStepsBound) return null;
      container.dataset.dbStepsBound = '1';

      var N = names.length;
      var track = document.createElement('div');
      track.className = 'db-sp-track';
      var bar = document.createElement('span');
      bar.className = 'db-sp-bar';
      var dotsEl = document.createElement('div');
      dotsEl.className = 'db-sp-dots';
      track.appendChild(bar);
      track.appendChild(dotsEl);

      var namesEl = document.createElement('div');
      namesEl.className = 'db-sp-names';

      var steps = names.map(function (name, i) {
        var pct = (i / (N - 1) * 100) + '%';
        var d = document.createElement('span');
        d.className = 'db-sp-dot';
        d.style.left = pct;
        var num = document.createElement('b');
        num.textContent = String(i + 1);
        d.appendChild(num);
        d.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>');
        var path = d.querySelector('path');
        path.style.strokeDasharray = '22';
        path.style.strokeDashoffset = '22';
        dotsEl.appendChild(d);

        var nm = document.createElement('span');
        nm.textContent = name;
        nm.style.left = pct;
        namesEl.appendChild(nm);

        return {
          d: d,
          num: num,
          path: path,
          nm: nm,
          f: eng.S(0, 260, 24),
          c: eng.S(0, 140, 20),
          p: eng.S(1, 500, 14),
          on: eng.S(0, 300, 26)
        };
      });

      container.appendChild(track);
      container.appendChild(namesEl);

      var L = eng.S(0, 160, 22);
      var cur = -1;
      var unreg = null;
      var timers = [];

      function mixHex(a, b, t) {
        var r = Math.round(a[0] + (b[0] - a[0]) * t);
        var g = Math.round(a[1] + (b[1] - a[1]) * t);
        var bl = Math.round(a[2] + (b[2] - a[2]) * t);
        return 'rgb(' + r + ',' + g + ',' + bl + ')';
      }

      var SURFACE_RGB = [241, 237, 228];
      var GREEN_RGB = [22, 163, 74];
      var ACTIVE_RGB = [13, 21, 32];

      var comp = {
        frame: function (dt) {
          eng.step(L, dt);
          steps.forEach(function (s) {
            eng.step(s.f, dt);
            eng.step(s.c, dt);
            eng.step(s.p, dt);
            eng.step(s.on, dt);
          });
        },
        render: function () {
          bar.style.width = (eng.clamp(L.x, 0, 1) * 100).toFixed(3) + '%';
          var settled = eng.isSettled(L, 0.004);
          steps.forEach(function (s) {
            var f = eng.clamp(s.f.x, 0, 1);
            var o = eng.clamp(s.on.x, 0, 1);
            if (f > 0.01) {
              s.d.style.background = mixHex(SURFACE_RGB, GREEN_RGB, f);
              s.d.style.borderColor = mixHex(SURFACE_RGB, GREEN_RGB, f);
              s.d.style.color = '#ffffff';
            } else if (o > 0.01) {
              s.d.style.background = mixHex(SURFACE_RGB, ACTIVE_RGB, o);
              s.d.style.borderColor = mixHex(SURFACE_RGB, ACTIVE_RGB, o);
              s.d.style.color = o > 0.5 ? '#f7f4ef' : '#64748b';
            } else {
              s.d.style.background = '';
              s.d.style.borderColor = '';
              s.d.style.color = '';
            }
            s.num.style.opacity = (1 - f).toFixed(3);
            s.path.style.strokeDashoffset = (22 * (1 - eng.clamp(s.c.x, 0, 1))).toFixed(2);
            s.d.style.transform = 'scale(' + s.p.x.toFixed(4) + ')';

            if (!eng.isSettled(s.f, 0.01) || !eng.isSettled(s.c, 0.01) || !eng.isSettled(s.p, 0.01) || !eng.isSettled(s.on, 0.01)) {
              settled = false;
            }
          });
          if (settled && unreg) {
            unreg();
            unreg = null;
          }
        }
      };

      function wake() {
        if (!unreg) unreg = eng.register(comp);
      }

      function go(i) {
        i = eng.clamp(i, 0, N - 1);
        if (i === cur) return;
        cur = i;
        timers.forEach(function (id) { clearTimeout(id); });
        timers = [];
        L.t = i / (N - 1);
        steps.forEach(function (s, k) {
          var done = k < i || (markAllDone && i === N - 1 && k === N - 1);
          s.f.t = done ? 1 : 0;
          s.on.t = (k === i && !done) ? 1 : 0;
          s.nm.classList.toggle('on', k <= i);
          if (done) {
            timers.push(setTimeout(function () {
              s.c.t = 1;
              wake();
            }, 120));
          } else {
            s.c.t = 0;
          }
        });
        steps[i].p.x = 0.72;
        steps[i].p.v = 6;
        wake();
      }

      go(initialStep || 0);
      return { go: go };
    }

    // A. booking.php (.booking-steps)
    var stepsEl = document.querySelector('.booking-steps');
    var form = document.getElementById('bookingForm');
    if (stepsEl) {
      stepsEl.classList.add('has-db-steps-ui');
      var wrap = document.createElement('div');
      wrap.className = 'db-steps-widget';
      stepsEl.appendChild(wrap);

      var ctrl = mountStepProgress(wrap, ['Chọn Phòng', 'Thông Tin', 'Thanh Toán', 'Hoàn Tất'], 1, true);
      if (form && ctrl) {
        var reqInputs = Array.prototype.slice.call(form.querySelectorAll('input[required]:not([type="checkbox"])'));
        var agreeChk = form.querySelector('input[type="checkbox"][required]');
        var recalc = function () {
          var allFilled = reqInputs.length > 0 && reqInputs.every(function (inp) { return inp.value.trim() !== ''; });
          if (allFilled && agreeChk && agreeChk.checked) ctrl.go(2);
          else if (allFilled) ctrl.go(2);
          else ctrl.go(1);
        };
        reqInputs.forEach(function (inp) { inp.addEventListener('input', recalc); });
        if (agreeChk) agreeChk.addEventListener('change', recalc);
        form.addEventListener('submit', function (e) {
          if (!e.defaultPrevented && (typeof form.checkValidity !== 'function' || form.checkValidity())) {
            ctrl.go(3);
          }
        });
        recalc();
      }
    }

    // B. booking-success.php & check-booking.php ([data-db-steps])
    var widgets = document.querySelectorAll('.db-steps-widget[data-db-steps]');
    widgets.forEach(function (el) {
      var names = (el.dataset.dbSteps || '').split('|').map(function (s) { return s.trim(); }).filter(Boolean);
      var targetIdx = parseInt(el.dataset.dbStepActive || '0', 10) || 0;
      var ctrl = mountStepProgress(el, names, 0, true);
      if (ctrl && targetIdx > 0) {
        setTimeout(function () {
          ctrl.go(targetIdx);
        }, 120);
      }
    });
  }

  // 17. Check-Booking Segmented Control + Parallax Ticket + Copy Button
  function initCheckBookingAndTicketMotion() {
    var eng = _springEngine;

    // A. Segmented control on check-booking.php
    var seg = document.querySelector('.lookup-type-selector');
    if (seg) {
      var opts = Array.prototype.slice.call(seg.querySelectorAll('.lookup-type-option'));
      if (opts.length > 1) {
        seg.classList.add('has-db-seg');
        var pill = document.createElement('span');
        pill.className = 'db-seg-pill-guest';
        pill.setAttribute('aria-hidden', 'true');
        seg.prepend(pill);

        function getCheckedOpt() {
          return opts.find(function (o) {
            var r = o.querySelector('input[type="radio"]');
            return r && r.checked;
          }) || opts[0];
        }

        var activeOpt = getCheckedOpt();
        var sx = eng.S(activeOpt.offsetLeft, 400, 28);
        var sw = eng.S(activeOpt.offsetWidth, 400, 28);
        var unregSeg = null;
        var segComp = {
          frame: function (dt) { eng.step(sx, dt); eng.step(sw, dt); },
          render: function () {
            pill.style.opacity = '1';
            pill.style.width = sw.x.toFixed(2) + 'px';
            pill.style.transform = 'translate3d(' + sx.x.toFixed(2) + 'px, 0, 0)';
            if (eng.isSettled(sx, 0.15) && eng.isSettled(sw, 0.15)) {
              if (unregSeg) { unregSeg(); unregSeg = null; }
            }
          }
        };

        function moveSeg(opt, instant) {
          if (!opt) return;
          if (instant) {
            sx.x = sx.t = opt.offsetLeft;
            sw.x = sw.t = opt.offsetWidth;
            pill.style.opacity = '1';
            pill.style.width = opt.offsetWidth + 'px';
            pill.style.transform = 'translate3d(' + opt.offsetLeft + 'px, 0, 0)';
            return;
          }
          sx.t = opt.offsetLeft;
          sw.t = opt.offsetWidth;
          if (!unregSeg) unregSeg = eng.register(segComp);
        }

        requestAnimationFrame(function () { moveSeg(activeOpt, true); });
        window.addEventListener('resize', function () { moveSeg(getCheckedOpt(), true); }, { passive: true });
        opts.forEach(function (opt) {
          var rad = opt.querySelector('input[type="radio"]');
          if (rad) {
            rad.addEventListener('change', function () { moveSeg(opt, false); });
          }
        });
      }
    }

    // B. Parallax Ticket (.guest-voucher-card, .success-container-box)
    if (supportsHover && !prefersReducedMotion) {
      document.querySelectorAll('.guest-voucher-card, .success-container-box').forEach(function (rawTicket) {
        var ticket = rawTicket.closest('.db-flip-stage') || rawTicket;
        if (ticket.dataset.dbTiltBound) return;
        ticket.dataset.dbTiltBound = '1';
        ticket.classList.add('db-parallax-ticket');
        var rx = eng.S(0, 260, 24);
        var ry = eng.S(0, 260, 24);
        var unregT = null;
        var tComp = {
          frame: function (dt) { eng.step(rx, dt); eng.step(ry, dt); },
          render: function () {
            ticket.style.transform = 'perspective(1100px) rotateX(' + rx.x.toFixed(2) + 'deg) rotateY(' + ry.x.toFixed(2) + 'deg)';
            if (eng.isSettled(rx, 0.04) && eng.isSettled(ry, 0.04)) {
              if (rx.t === 0 && ry.t === 0) ticket.style.transform = '';
              if (unregT) { unregT(); unregT = null; }
            }
          }
        };
        function wakeT() { if (!unregT) unregT = eng.register(tComp); }

        ticket.addEventListener('pointermove', function (e) {
          var r = ticket.getBoundingClientRect();
          if (r.width === 0 || r.height === 0) return;
          var dx = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
          var dy = (e.clientY - (r.top + r.height / 2)) / (r.height / 2);
          rx.t = eng.clamp(-dy * 2.5, -3, 3);
          ry.t = eng.clamp(dx * 2.5, -3, 3);
          wakeT();
        });
        ticket.addEventListener('pointerleave', function () {
          rx.t = 0;
          ry.t = 0;
          wakeT();
        });
      });
    }

    // C. Copy Button on check-booking.php / booking-success.php
    var SVG_CHECK_SM = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
    var SVG_COPY_SM = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
    function dbCopyFallback(text) {
      try {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        var ok = document.execCommand('copy');
        document.body.removeChild(ta);
        return !!ok;
      } catch (e) {
        return false;
      }
    }

    document.querySelectorAll('.db-copy-btn[data-copy]').forEach(function (btn) {
      if (btn.dataset.dbCopyBound) return;
      btn.dataset.dbCopyBound = '1';
      btn.addEventListener('click', function () {
        var code = btn.getAttribute('data-copy') || '';
        if (!code) return;
        var codeEl = btn.querySelector('.db-copy-code');
        var iconEl = btn.querySelector('.db-copy-icon');
        var origText = codeEl ? codeEl.textContent : code;

        function onCopied() {
          btn.classList.add('is-copied');
          if (iconEl) iconEl.innerHTML = SVG_CHECK_SM;
          if (codeEl) codeEl.textContent = 'Copied';
          if (typeof window.showGrandToast === 'function') {
            window.showGrandToast('Đã sao chép mã đơn ' + origText + ' vào clipboard!', 'success');
          } else if (window.DBMotion && typeof window.DBMotion.toast === 'function') {
            window.DBMotion.toast('Đã sao chép mã đơn ' + origText + ' vào clipboard!', 'success');
          }
          clearTimeout(btn._copyTimer);
          btn._copyTimer = setTimeout(function () {
            btn.classList.remove('is-copied');
            if (iconEl) iconEl.innerHTML = SVG_COPY_SM;
            if (codeEl) codeEl.textContent = origText;
          }, 1600);
        }

        function onCopyFailed() {
          if (typeof window.showGrandToast === 'function') {
            window.showGrandToast('Không thể sao chép mã đơn. Vui lòng chọn và sao chép thủ công.', 'error');
          } else if (window.DBMotion && typeof window.DBMotion.toast === 'function') {
            window.DBMotion.toast('Không thể sao chép mã đơn. Vui lòng chọn và sao chép thủ công.', 'error');
          }
          if (codeEl) codeEl.textContent = 'Lỗi';
          clearTimeout(btn._copyTimer);
          btn._copyTimer = setTimeout(function () {
            if (codeEl) codeEl.textContent = origText;
          }, 1600);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(code).then(onCopied).catch(function () {
            if (dbCopyFallback(code)) onCopied();
            else onCopyFailed();
          });
        } else if (dbCopyFallback(code)) {
          onCopied();
        } else {
          onCopyFailed();
        }
      });
    });
  }

  // 18. Auth Tab Pill & Password Strength (admin/login.php)
  function initAuthMotion() {
    var eng = _springEngine;
    var tabs = document.querySelector('.auth-tabs');
    if (tabs) {
      var btns = Array.prototype.slice.call(tabs.querySelectorAll('.auth-tab-btn'));
      var activeBtn = tabs.querySelector('.auth-tab-btn.active') || btns[0];
      if (activeBtn && btns.length > 1) {
        tabs.classList.add('has-db-pill');
        var pill = document.createElement('span');
        pill.className = 'db-auth-tab-pill';
        pill.setAttribute('aria-hidden', 'true');
        tabs.prepend(pill);

        var ax = eng.S(activeBtn.offsetLeft, 420, 28);
        var aw = eng.S(activeBtn.offsetWidth, 420, 28);
        var unregA = null;
        var aComp = {
          frame: function (dt) { eng.step(ax, dt); eng.step(aw, dt); },
          render: function () {
            pill.style.opacity = '1';
            pill.style.width = aw.x.toFixed(2) + 'px';
            pill.style.transform = 'translate3d(' + ax.x.toFixed(2) + 'px, 0, 0)';
            if (eng.isSettled(ax, 0.15) && eng.isSettled(aw, 0.15)) {
              if (unregA) { unregA(); unregA = null; }
            }
          }
        };

        function moveAuthPill(btn, instant) {
          if (!btn) return;
          if (instant) {
            ax.x = ax.t = btn.offsetLeft;
            aw.x = aw.t = btn.offsetWidth;
            pill.style.opacity = '1';
            pill.style.width = btn.offsetWidth + 'px';
            pill.style.transform = 'translate3d(' + btn.offsetLeft + 'px, 0, 0)';
            return;
          }
          ax.t = btn.offsetLeft;
          aw.t = btn.offsetWidth;
          if (!unregA) unregA = eng.register(aComp);
        }

        requestAnimationFrame(function () { moveAuthPill(activeBtn, true); });
        window.addEventListener('resize', function () {
          var cur = tabs.querySelector('.auth-tab-btn.active') || activeBtn;
          moveAuthPill(cur, true);
        }, { passive: true });
        if ('ResizeObserver' in window) {
          try {
            var roAuth = new ResizeObserver(function () {
              var cur = tabs.querySelector('.auth-tab-btn.active') || activeBtn;
              moveAuthPill(cur, true);
            });
            roAuth.observe(tabs);
          } catch (err) {}
        }
        btns.forEach(function (b) {
          b.addEventListener('click', function () {
            setTimeout(function () { moveAuthPill(b, false); }, 10);
          });
        });
      }
    }

    var pwInput = document.getElementById('reg-pass');
    var pwWrap = document.getElementById('regPwStrength');
    if (pwInput && pwWrap) {
      var eng = _springEngine;
      var barNodes = Array.prototype.slice.call(pwWrap.querySelectorAll('.db-pw-bar'));
      var bars = barNodes.map(function (node) {
        var b = document.createElement('b');
        node.innerHTML = '';
        node.appendChild(b);
        return { b: b, s: eng.S(0, 260, 24) };
      });
      var label = pwWrap.querySelector('.db-pw-label');
      var WD = eng.S(1, 300, 24);
      var COLORS = ['#ef4444', '#f59e0b', '#eab308', '#16a34a'];
      var WORDS = [
        'Quá ngắn (tối thiểu 6 ký tự)',
        'Yếu — Nên dài hơn 8 ký tự',
        'Trung bình — Thêm chữ hoa hoặc số',
        'Khá tốt — Thêm ký tự đặc biệt',
        'Mạnh — Bảo mật tối ưu'
      ];
      var score = -1;
      var unregPw = null;
      var barTimers = [];

      function ratePw(p) {
        if (!p) return -1;
        if (p.length < 6) return 0;
        var s = 1;
        if (p.length >= 8 && /[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
        if (/\d/.test(p)) s++;
        if (/[^A-Za-z0-9]/.test(p) && p.length >= 10) s++;
        return s;
      }

      var pwComp = {
        frame: function (dt) {
          eng.step(WD, dt);
          bars.forEach(function (item) { eng.step(item.s, dt); });
        },
        render: function () {
          var col = score > 0 ? COLORS[eng.clamp(score - 1, 0, 3)] : '#ef4444';
          var allSettled = eng.isSettled(WD, 0.01);
          bars.forEach(function (item) {
            item.b.style.width = (eng.clamp(item.s.x, 0, 1.05) * 100).toFixed(2) + '%';
            item.b.style.background = col;
            if (!eng.isSettled(item.s, 0.01)) allSettled = false;
          });
          if (label) {
            label.style.color = score >= 0 ? col : '#64748b';
            label.style.opacity = eng.clamp(WD.x, 0, 1).toFixed(3);
            label.style.transform = 'translateY(' + ((1 - eng.clamp(WD.x, 0, 1)) * 6).toFixed(2) + 'px)';
          }
          if (allSettled && unregPw) {
            unregPw();
            unregPw = null;
          }
        }
      };

      function wakePw() {
        if (!unregPw) unregPw = eng.register(pwComp);
      }

      function updatePw() {
        var nextScore = ratePw(pwInput.value || '');
        if (nextScore === score) return;
        score = nextScore;
        barTimers.forEach(function (id) { clearTimeout(id); });
        barTimers = [];
        bars.forEach(function (item, i) {
          barTimers.push(setTimeout(function () {
            item.s.t = (score > 0 && i < score) ? 1 : 0;
            wakePw();
          }, i * 55));
        });
        WD.x = 0;
        WD.t = 1;
        if (label) {
          label.textContent = score < 0 ? 'Nhập mật khẩu để kiểm tra độ mạnh' : WORDS[score];
        }
        wakePw();
      }

      pwInput.addEventListener('input', updatePw);
      updatePw();
    }
  }

  // 19. Spring Dropdown (DesignBookmark Motion) — Frontend <select> & Admin Status Pickers
  function initSpringSelects() {
    var selects = document.querySelectorAll('select');
    if (!selects.length) return;

    var ADMIN_STATUS_IDS = { bookingStatusSelect: 1, 'room-status': 1, 'cat-status': 1 };
    var DOT_MAP = {
      '': '#94a3b8',
      'all': '#94a3b8',
      'pending': '#f59e0b',
      'confirmed': '#2563eb',
      'checkedin': '#7c3aed',
      'completed': '#16a34a',
      'cancelled': '#dc2626',
      '1': '#16a34a',
      '2': '#f59e0b',
      '0': '#dc2626',
      'standard': '#0ea5e9',
      'deluxe': '#6366f1',
      'suite': '#b8965a',
      'president': '#eab308',
      'price-asc': '#16a34a',
      'price-desc': '#b8965a'
    };

    var openWraps = [];
    var closeAll = function (exceptWrap) {
      openWraps.forEach(function (w) {
        if (w !== exceptWrap && w._dbClose) w._dbClose();
      });
    };

    document.addEventListener('pointerdown', function (e) {
      openWraps.forEach(function (w) {
        if (!w.contains(e.target) && w._dbClose) w._dbClose();
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAll(null);
    });

    selects.forEach(function (sel) {
      if (sel.id === 'guests' || sel.dataset.dbSelectBound || sel.multiple) return;
      sel.dataset.dbSelectBound = '1';

      var showDot = Boolean(ADMIN_STATUS_IDS[sel.id] || sel.id === 'room-type' || sel.id === 'sort-select');
      var getDotColor = function (val) {
        if (DOT_MAP.hasOwnProperty(val)) return DOT_MAP[val];
        return '#b8965a';
      };

      var wrap = document.createElement('div');
      wrap.className = 'db-select-wrap';
      if (sel.id) wrap.dataset.forSelect = sel.id;

      sel.parentNode.insertBefore(wrap, sel);
      wrap.appendChild(sel);
      sel.classList.add('db-native-select-hidden');

      var trig = document.createElement('button');
      trig.type = 'button';
      trig.className = 'db-select-trig';
      trig.setAttribute('aria-haspopup', 'listbox');
      trig.setAttribute('aria-expanded', 'false');

      var valBox = document.createElement('span');
      valBox.className = 'db-dd-val';
      var slotA = document.createElement('span');
      slotA.className = 'db-dd-slot';
      slotA.innerHTML = (showDot ? '<i class="db-dd-dot"></i>' : '') + '<b></b>';
      var slotB = document.createElement('span');
      slotB.className = 'db-dd-slot';
      slotB.innerHTML = (showDot ? '<i class="db-dd-dot"></i>' : '') + '<b></b>';
      valBox.appendChild(slotA);
      valBox.appendChild(slotB);
      var slots = [slotA, slotB];

      var chev = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      chev.setAttribute('viewBox', '0 0 24 24');
      chev.setAttribute('fill', 'none');
      chev.setAttribute('stroke', 'currentColor');
      chev.setAttribute('stroke-width', '2.2');
      chev.setAttribute('stroke-linecap', 'round');
      chev.setAttribute('stroke-linejoin', 'round');
      chev.setAttribute('aria-hidden', 'true');
      chev.setAttribute('class', 'db-select-chev');
      chev.innerHTML = '<path d="m6 9 6 6 6-6"/>';

      trig.appendChild(valBox);
      trig.appendChild(chev);

      var menu = document.createElement('ul');
      menu.className = 'db-select-menu';
      menu.setAttribute('role', 'listbox');

      var hl = document.createElement('span');
      hl.className = 'db-select-hl';
      hl.setAttribute('aria-hidden', 'true');
      menu.appendChild(hl);

      wrap.appendChild(trig);
      wrap.appendChild(menu);
      openWraps.push(wrap);

      var eng = _springEngine;
      var ROW = 40, PAD = 6;
      var H = eng.S(0, 300, 23);
      var C = eng.S(0, 300, 18);
      var O = eng.S(0, 400, 34);
      var TS = eng.S(1, 500, 18);
      var R = eng.S(1, 340, 26);
      var HT = eng.S(PAD, 620, 36);
      var HB = eng.S(PAD + ROW, 620, 36);
      var HO = eng.S(0, 400, 32);

      var isOpen = false, selIdx = Math.max(0, sel.selectedIndex), hovIdx = -1, front = 0;
      var optItems = [], unregDD = null, closeTimer = null;

      var getMH = function () {
        return Math.min(268, PAD * 2 + ROW * Math.max(1, optItems.length));
      };

      var ddComp = {
        frame: function (dt) {
          [H, C, O, TS, R, HT, HB, HO].forEach(function (s) { eng.step(s, dt); });
          optItems.forEach(function (p) { eng.step(p.s, dt); eng.step(p.k, dt); });
        },
        render: function () {
          var mh = getMH();
          trig.style.transform = 'scale(' + TS.x.toFixed(4) + ')';
          chev.style.transform = 'rotate(' + (180 * C.x).toFixed(2) + 'deg)';
          var h = Math.max(0, H.x), o = eng.clamp(O.x, 0, 1);
          menu.style.height = h.toFixed(2) + 'px';
          menu.style.opacity = o.toFixed(3);
          menu.style.visibility = h < 1 ? 'hidden' : 'visible';
          menu.style.pointerEvents = isOpen ? 'auto' : 'none';
          menu.style.transform = 'scaleX(' + (0.9 + 0.1 * eng.clamp(H.x / Math.max(1, mh), 0, 1.06)).toFixed(4) + ')';

          optItems.forEach(function (p) {
            var sv = eng.clamp(p.s.x, 0, 1);
            p.el.style.opacity = sv.toFixed(3);
            p.el.style.transform = 'translateY(' + ((p.s.x - 1) * 14).toFixed(2) + 'px)';
            p.tick.style.strokeDashoffset = (22 * (1 - eng.clamp(p.k.x, 0, 1))).toFixed(2);
          });

          hl.style.opacity = (eng.clamp(HO.x, 0, 1) * o).toFixed(3);
          var ht = Math.max(PAD, Math.min(HT.x, HB.x - 16));
          var hb = Math.max(ht + 16, HB.x);
          hl.style.height = (hb - ht).toFixed(2) + 'px';
          hl.style.transform = 'translateY(' + ht.toFixed(2) + 'px)';

          var r = R.x, aSlot = slots[front], bSlot = slots[front ^ 1];
          aSlot.style.opacity = eng.clamp(r, 0, 1).toFixed(3);
          aSlot.style.transform = 'translateY(' + ((1 - r) * 20).toFixed(2) + 'px)';
          bSlot.style.opacity = eng.clamp(1 - r, 0, 1).toFixed(3);
          bSlot.style.transform = 'translateY(' + (-r * 20).toFixed(2) + 'px)';

          var settled = eng.isSettled(H, 0.2) && eng.isSettled(C, 0.01) && eng.isSettled(O, 0.01)
            && eng.isSettled(TS, 0.002) && eng.isSettled(R, 0.01) && eng.isSettled(HT, 0.2)
            && eng.isSettled(HB, 0.2) && eng.isSettled(HO, 0.01);
          if (settled && optItems.every(function (p) { return eng.isSettled(p.s, 0.01) && eng.isSettled(p.k, 0.01); })) {
            if (unregDD) { unregDD(); unregDD = null; }
          }
        }
      };

      var wake = function () {
        if (!unregDD) unregDD = eng.register(ddComp);
      };

      var hover = function (i, snap) {
        if (i < 0 || i >= optItems.length || (i === hovIdx && !snap)) return;
        var top = PAD + i * ROW;
        if (snap || hovIdx < 0) {
          HT.x = HT.t = top; HB.x = HB.t = top + ROW; HT.v = HB.v = 0;
        } else {
          var down = i > hovIdx;
          var lead = down ? HB : HT, trail = down ? HT : HB;
          lead.k = 620; lead.c = 36;
          trail.k = 200; trail.c = 20;
          HT.t = top; HB.t = top + ROW;
        }
        hovIdx = i;
        HO.t = 1;
        wake();
      };

      var setOpen = function (o) {
        if (isOpen === o) return;
        clearTimeout(closeTimer);
        isOpen = o;
        if (o) {
          closeAll(wrap);
          var rect = trig.getBoundingClientRect();
          var openUp = (window.innerHeight - rect.bottom) < (getMH() + 20) && rect.top > (getMH() + 20);
          wrap.classList.toggle('is-up', openUp);
        }
        wrap.classList.toggle('is-open', o);
        trig.setAttribute('aria-expanded', o ? 'true' : 'false');
        H.t = o ? getMH() : 0;
        C.t = o ? 1 : 0;
        O.t = o ? 1 : 0;
        var n = optItems.length;
        optItems.forEach(function (p, i) {
          var delay = o ? (50 + i * 45) : ((n - 1 - i) * 20);
          setTimeout(function () { p.s.t = isOpen ? 1 : 0; wake(); }, delay);
        });
        if (o) hover(selIdx, true);
        else { hovIdx = -1; HO.t = 0; }
        wake();
      };

      var applyVisualSelection = function (idx, animateRoll) {
        var opt = optItems[idx];
        if (!opt) return;
        if (animateRoll && idx !== selIdx) {
          front ^= 1;
          var s = slots[front];
          if (showDot) s.style.setProperty('--c', opt.c);
          s.querySelector('b').textContent = opt.name;
          R.x = 0; R.v = 0; R.t = 1;
        } else {
          var s0 = slots[front];
          if (showDot) s0.style.setProperty('--c', opt.c);
          s0.querySelector('b').textContent = opt.name;
          R.x = R.t = 1; R.v = 0;
        }
        selIdx = idx;
        optItems.forEach(function (p) {
          var active = p.i === selIdx;
          p.k.t = active ? 1 : 0;
          if (!animateRoll) p.k.x = p.k.t;
          p.el.classList.toggle('is-selected', active);
          p.el.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        wake();
      };

      var selectOpt = function (idx) {
        var opt = optItems[idx];
        if (!opt) return;
        var changed = (sel.selectedIndex !== idx);
        applyVisualSelection(idx, true);
        TS.x = 0.955; TS.t = 1;
        if (changed) {
          sel.selectedIndex = idx;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
        }
        closeTimer = setTimeout(function () { setOpen(false); }, 210);
      };

      var rebuildOptions = function () {
        optItems.forEach(function (p) { p.el.remove(); });
        optItems = [];
        Array.prototype.slice.call(sel.options).forEach(function (opt, i) {
          var li = document.createElement('li');
          li.className = 'db-select-opt';
          li.setAttribute('role', 'option');
          var color = getDotColor(opt.value);
          if (showDot) li.style.setProperty('--c', color);
          li.innerHTML = (showDot ? '<i class="db-dd-dot"></i>' : '') +
            '<b></b>' +
            '<svg class="db-dd-tick" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
          li.querySelector('b').textContent = opt.textContent;

          var item = {
            el: li,
            i: i,
            name: opt.textContent,
            c: color,
            tick: li.querySelector('.db-dd-tick path'),
            s: eng.S(isOpen ? 1 : 0, 300, 24),
            k: eng.S(0, 260, 26)
          };

          li.addEventListener('pointerenter', function () { if (isOpen) hover(i, false); });
          li.addEventListener('click', function (e) {
            e.stopPropagation();
            if (isOpen) selectOpt(i);
          });

          menu.appendChild(li);
          optItems.push(item);
        });
        applyVisualSelection(Math.max(0, sel.selectedIndex), false);
      };

      wrap._dbClose = function () { setOpen(false); };

      trig.addEventListener('click', function (e) {
        e.stopPropagation();
        TS.x = 0.965; TS.t = 1;
        setOpen(!isOpen);
      });

      trig.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          if (!isOpen) setOpen(true);
          else hover(hovIdx + (e.key === 'ArrowDown' ? 1 : -1), false);
        } else if ((e.key === 'Enter' || e.key === ' ') && isOpen && hovIdx > -1) {
          e.preventDefault();
          selectOpt(hovIdx);
        } else if (e.key === 'Escape' && isOpen) {
          setOpen(false);
        }
      });

      sel.addEventListener('change', function () {
        var idx = Math.max(0, sel.selectedIndex);
        if (idx !== selIdx) applyVisualSelection(idx, true);
      });

      if (typeof MutationObserver !== 'undefined') {
        var mo = new MutationObserver(rebuildOptions);
        mo.observe(sel, { childList: true });
      }
      rebuildOptions();
    });
  }

  // 20. Price Segmented Sliding Pill & Amenity Spring Toggle Chips (rooms.php)
  function initRoomFilterPillsMotion() {
    var priceRadio = document.querySelector('input[name="price"]');
    if (priceRadio) {
      var priceList = priceRadio.closest('.filter-pill-list');
      if (priceList && !priceList.dataset.dbPriceBound) {
        priceList.dataset.dbPriceBound = '1';
        priceList.classList.add('db-price-segmented');

        var pill = document.createElement('span');
        pill.className = 'db-price-pill';
        pill.setAttribute('aria-hidden', 'true');
        priceList.insertBefore(pill, priceList.firstChild);

        var eng = _springEngine;
        var sX = eng.S(0, 400, 28);
        var sY = eng.S(0, 400, 28);
        var sW = eng.S(0, 400, 28);
        var sH = eng.S(0, 400, 28);
        var unreg = null;
        var comp = {
          frame: function (dt) {
            eng.step(sX, dt);
            eng.step(sY, dt);
            eng.step(sW, dt);
            eng.step(sH, dt);
          },
          render: function () {
            pill.style.opacity = '1';
            pill.style.transform = 'translate3d(' + sX.x.toFixed(2) + 'px, ' + sY.x.toFixed(2) + 'px, 0)';
            pill.style.width = Math.max(0, sW.x).toFixed(2) + 'px';
            pill.style.height = Math.max(0, sH.x).toFixed(2) + 'px';
            if (eng.isSettled(sX, 0.15) && eng.isSettled(sY, 0.15) && eng.isSettled(sW, 0.15) && eng.isSettled(sH, 0.15)) {
              if (unreg) { unreg(); unreg = null; }
            }
          }
        };

        var movePricePill = function (immediate) {
          var checked = priceList.querySelector('input[name="price"]:checked');
          var item = checked ? checked.closest('.filter-pill-item') : priceList.querySelector('.filter-pill-item');
          if (!item) return;
          var x = item.offsetLeft;
          var y = item.offsetTop;
          var w = item.offsetWidth;
          var h = item.offsetHeight;
          pill.style.opacity = '1';
          if (immediate) {
            sX.x = sX.t = x; sX.v = 0;
            sY.x = sY.t = y; sY.v = 0;
            sW.x = sW.t = w; sW.v = 0;
            sH.x = sH.t = h; sH.v = 0;
            pill.style.transform = 'translate3d(' + x + 'px, ' + y + 'px, 0)';
            pill.style.width = w + 'px';
            pill.style.height = h + 'px';
          } else {
            sX.t = x;
            sY.t = y;
            sW.t = w;
            sH.t = h;
            if (!unreg) unreg = eng.register(comp);
          }
        };

        priceList.querySelectorAll('input[name="price"]').forEach(function (rb) {
          rb.addEventListener('change', function () { movePricePill(false); });
        });
        window.addEventListener('resize', function () { movePricePill(true); }, { passive: true });
        if (document.fonts && document.fonts.ready) {
          document.fonts.ready.then(function () { movePricePill(true); });
        }
        requestAnimationFrame(function () { movePricePill(true); });

        var resetBtn = document.getElementById('reset-filter-btn');
        if (resetBtn) {
          resetBtn.addEventListener('click', function () {
            setTimeout(function () { movePricePill(false); }, 20);
          });
        }
      }
    }

    var firstAmenity = document.querySelector('input[name="amenity[]"]');
    if (firstAmenity) {
      var amenList = firstAmenity.closest('.filter-pill-list');
      if (amenList && !amenList.dataset.dbAmenBound) {
        amenList.dataset.dbAmenBound = '1';
        amenList.classList.add('db-amenity-chips');
        var eng2 = _springEngine;

        amenList.querySelectorAll('.filter-pill-item').forEach(function (item) {
          var span = item.querySelector('span');
          var cb = item.querySelector('input[name="amenity[]"]');
          if (!span || !cb) return;

          var chk = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
          chk.setAttribute('viewBox', '0 0 24 24');
          chk.setAttribute('fill', 'none');
          chk.setAttribute('stroke', 'currentColor');
          chk.setAttribute('stroke-width', '2.6');
          chk.setAttribute('stroke-linecap', 'round');
          chk.setAttribute('stroke-linejoin', 'round');
          chk.setAttribute('aria-hidden', 'true');
          chk.setAttribute('class', 'db-chip-check');
          var poly = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
          poly.setAttribute('points', '20 6 9 17 4 12');
          chk.appendChild(poly);
          span.insertBefore(chk, span.firstChild);

          var sc = eng2.S(1, 500, 20);
          var unregItem = null;
          var itemComp = {
            frame: function (dt) {
              eng2.step(sc, dt);
            },
            render: function () {
              item.style.transform = 'scale(' + sc.x.toFixed(4) + ')';
              if (eng2.isSettled(sc, 0.002)) {
                if (unregItem) { unregItem(); unregItem = null; }
              }
            }
          };
          cb.addEventListener('change', function () {
            sc.x = 0.93;
            sc.t = 1;
            if (!unregItem) unregItem = eng2.register(itemComp);
          });
        });
      }
    }
  }

  // 21. Payment Method Spring Card (booking.php)
  function initPaymentMethodMotion() {
    var box = document.querySelector('.payment-methods-box');
    if (!box || box.dataset.dbPayBound) return;
    box.dataset.dbPayBound = '1';

    var labels = Array.prototype.slice.call(box.querySelectorAll('.payment-option-label'));
    var eng = _springEngine;

    var syncCards = function (animateTarget) {
      labels.forEach(function (lbl) {
        var r = lbl.querySelector('input[type="radio"]');
        var active = !!(r && r.checked);
        lbl.classList.add('db-pay-animated');
        lbl.classList.toggle('is-selected', active);
        if (animateTarget && lbl === animateTarget && active) {
          var sc = eng.S(0.985, 460, 22);
          sc.t = 1;
          var unregCard = null;
          unregCard = eng.register({
            frame: function (dt) {
              eng.step(sc, dt);
            },
            render: function () {
              lbl.style.transform = 'scale(' + sc.x.toFixed(4) + ')';
              if (eng.isSettled(sc, 0.002)) {
                if (unregCard) { unregCard(); unregCard = null; }
              }
            }
          });
        }
      });
    };

    labels.forEach(function (lbl) {
      var r = lbl.querySelector('input[type="radio"]');
      if (r) {
        r.addEventListener('change', function () { syncCards(lbl); });
      }
    });
    syncCards(null);
  }

  // 22. Stagger Fade on Room Filter & Sort + Stat Count-Up + Service Card Rise
  function initRoomsFilterStagger() {
    var grid = document.querySelector('.rooms-grid');
    if (!grid || prefersReducedMotion) return;

    var timer = null;
    var triggerStagger = function () {
      clearTimeout(timer);
      timer = setTimeout(function () {
        var visibleCards = Array.prototype.slice.call(grid.querySelectorAll('.room-card')).filter(function (c) {
          return c.style.display !== 'none';
        });
        visibleCards.forEach(function (card, idx) {
          card.classList.remove('db-card-stagger');
          void card.offsetWidth;
          card.style.animationDelay = Math.min(idx, 8) * 32 + 'ms';
          card.classList.add('db-card-stagger');
        });
      }, 24);
    };

    document.querySelectorAll('#roomsQuickTabBar .db-room-tab-btn, input[name="price"], input[name="amenity[]"], #sort-select, #reset-filter-btn').forEach(function (el) {
      el.addEventListener(el.tagName === 'BUTTON' ? 'click' : 'change', triggerStagger);
    });
  }

  function initStatCountUpAndRise() {
    if (prefersReducedMotion || typeof IntersectionObserver === 'undefined') return;

    var statEls = document.querySelectorAll('.about-stat-item .stat-num');
    if (statEls.length) {
      var statObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var el = entry.target;
          statObs.unobserve(el);
          if (el.dataset.dbCounted) return;
          var raw = (el.textContent || '').trim();
          if (raw.indexOf('/') !== -1) return;
          var m = raw.match(/^(\d+(?:\.\d+)?)(.*)$/);
          if (!m) return;
          el.dataset.dbCounted = '1';
          var target = parseFloat(m[1]);
          var suffix = m[2] || '';
          var decimals = (m[1].indexOf('.') !== -1) ? m[1].split('.')[1].length : 0;
          var start = performance.now();
          var dur = 900;
          var tick = function (now) {
            var p = Math.min(1, (now - start) / dur);
            var eased = 1 - Math.pow(1 - p, 3);
            var val = (target * eased).toFixed(decimals);
            el.textContent = val + suffix;
            if (p < 1) requestAnimationFrame(tick);
            else el.textContent = raw;
          };
          requestAnimationFrame(tick);
        });
      }, { threshold: 0.35 });
      statEls.forEach(function (el) { statObs.observe(el); });
    }

    var riseEls = document.querySelectorAll('.service-item-card, .about-feature-item');
    if (riseEls.length) {
      var riseObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          riseObs.unobserve(entry.target);
          entry.target.classList.add('db-soft-rise-in');
        });
      }, { threshold: 0.12 });
      riseEls.forEach(function (el) { riseObs.observe(el); });
    }
  }

  // 23. Date Range (Snap + Fade) — DesignBookmark Motion
  function initDateRangePickers() {
    var pairs = [
      ['check-in', 'check-out'],
      ['b-checkin', 'b-checkout'],
      ['book-in', 'book-out']
    ];

    var activePair = null;
    pairs.forEach(function (ids) {
      var ci = document.getElementById(ids[0]);
      var co = document.getElementById(ids[1]);
      if (ci && co && !ci.dataset.dbDrBound) {
        activePair = [ci, co];
      }
    });
    if (!activePair) return;

    var ciInput = activePair[0];
    var coInput = activePair[1];
    ciInput.dataset.dbDrBound = '1';
    coInput.dataset.dbDrBound = '1';

    var parseIso = function (str) {
      if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
      var p = str.split('-');
      return Date.UTC(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
    };

    var fmtTriggerDate = function (str) {
      if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return 'Chọn ngày';
      var p = str.split('-');
      return p[2] + '/' + p[1] + '/' + p[0];
    };

    var makeTrigger = function (input) {
      input.classList.add('db-native-select-hidden');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'db-dr-trigger';
      btn.setAttribute('aria-haspopup', 'dialog');
      btn.setAttribute('aria-expanded', 'false');

      var txt = document.createElement('span');
      txt.className = 'db-dr-trigger-text';
      txt.textContent = fmtTriggerDate(input.value);

      var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('fill', 'none');
      svg.setAttribute('stroke', 'currentColor');
      svg.setAttribute('stroke-width', '2');
      svg.setAttribute('stroke-linecap', 'round');
      svg.setAttribute('stroke-linejoin', 'round');
      svg.setAttribute('aria-hidden', 'true');
      svg.setAttribute('class', 'db-dr-trigger-ico');
      svg.innerHTML = '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>';

      btn.appendChild(txt);
      btn.appendChild(svg);
      input.parentNode.insertBefore(btn, input.nextSibling);
      return { btn: btn, txt: txt };
    };

    var ciTrig = makeTrigger(ciInput);
    var coTrig = makeTrigger(coInput);

    var pop = document.createElement('div');
    pop.className = 'db-dr-popover';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-label', 'Chọn ngày nhận phòng và trả phòng');
    pop.innerHTML =
      '<div class="db-dr-head">' +
        '<span class="db-dr-title db-dr-roll"></span>' +
        '<div class="db-dr-nav">' +
          '<button type="button" class="db-dr-arrow" data-dir="-1" aria-label="Tháng trước"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 6l-6 6 6 6"/></svg></button>' +
          '<button type="button" class="db-dr-arrow" data-dir="1" aria-label="Tháng sau"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 6l6 6-6 6"/></svg></button>' +
        '</div>' +
      '</div>' +
      '<div class="db-dr-week"><span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span></div>' +
      '<div class="db-dr-view" role="grid" aria-label="Chọn ngày nhận và trả phòng"></div>' +
      '<div class="db-dr-foot">' +
        '<span class="db-dr-sum db-dr-roll"></span>' +
        '<span class="db-dr-chip"><span class="db-dr-roll"></span></span>' +
      '</div>';
    document.body.appendChild(pop);

    var eng = _springEngine;
    var titleEl = pop.querySelector('.db-dr-title');
    var sumEl = pop.querySelector('.db-dr-sum');
    var chipEl = pop.querySelector('.db-dr-chip');
    var nightsEl = chipEl.querySelector('.db-dr-roll');
    var viewEl = pop.querySelector('.db-dr-view');
    var prevBtn = pop.querySelector('[data-dir="-1"]');
    var nextBtn = pop.querySelector('[data-dir="1"]');

    var T = { fade: [420, 32], soft: [260, 24], push: [420, 41] };
    var mk = function (x, t) { return eng.S(x, t[0], t[1]); };
    var f2 = function (n) { return n.toFixed(2); };
    var FADE = 0.19, PREVIEW = 0.5, CAP = 18, CH = 40, R = 18;
    var clock = 0;

    var easeOut = function (u) { return 1 - Math.pow(1 - u, 3); };
    var easeIn = function (u) { return u * u * u; };
    var F = function (v) { return { from: v || 0, to: v || 0, t0: -1e3 }; };
    var val = function (f) {
      var u = prefersReducedMotion ? 1 : eng.clamp((clock - f.t0) / FADE, 0, 1);
      return f.from + (f.to - f.from) * (f.to >= f.from ? easeOut(u) : easeIn(u));
    };
    var fadeTo = function (f, to) {
      if (f.to === to) return;
      f.from = val(f); f.to = to; f.t0 = clock;
    };
    var snap = function (f, v) { f.from = f.to = v; f.t0 = -1e3; };
    var done = function (f) { return clock - f.t0 >= FADE; };

    function roller(el) {
      var aEl = el.appendChild(document.createElement('span'));
      var bEl = el.appendChild(document.createElement('span'));
      var P = mk(0, T.fade), cur = aEl, old = bEl, dir = 1;
      return {
        set: function (t, d) {
          d = d !== undefined ? d : 1;
          if (cur.textContent === t) return;
          if (P.x > 0.02 && cur.textContent) { cur.textContent = t; return; }
          dir = d; old.textContent = t;
          var tmp = cur; cur = old; old = tmp;
          P.x = 1; P.v = 0; P.t = 0;
        },
        put: function (t) { cur.textContent = t; old.textContent = ''; P.x = P.t = P.v = 0; },
        frame: function (dt) { eng.step(P, dt); },
        render: function () {
          var p = eng.clamp(P.x, 0, 1);
          cur.style.transform = 'translateY(' + f2(p * 100 * dir) + '%)';
          cur.style.opacity = (1 - p).toFixed(3);
          cur.style.filter = 'blur(' + f2(p * 2) + 'px)';
          cur.style.visibility = 'visible';
          old.style.transform = 'translateY(' + f2((p - 1) * 100 * dir) + '%)';
          old.style.opacity = p.toFixed(3);
          old.style.filter = 'blur(' + f2((1 - p) * 2) + 'px)';
          old.style.visibility = p < 0.002 ? 'hidden' : 'visible';
        }
      };
    }

    var titleRoll = roller(titleEl);
    var sumRoll = roller(sumEl);
    var nightsRoll = roller(nightsEl);

    var nowLocal = new Date();
    var baseY = nowLocal.getFullYear();
    var baseM = nowLocal.getMonth();
    var BASE = Date.UTC(baseY, baseM, 1);
    var TODAY_UTC = Date.UTC(baseY, baseM, nowLocal.getDate());
    var TODAY = Math.round((TODAY_UTC - BASE) / 864e5);

    var MONTHS = [];
    for (var mIdx = 0; mIdx < 15; mIdx++) {
      var d0 = new Date(Date.UTC(baseY, baseM + mIdx, 1));
      var y = d0.getUTCFullYear(), m = d0.getUTCMonth();
      var len = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
      MONTHS.push({
        name: 'Tháng ' + (m + 1),
        short: '/' + (m + 1),
        year: y,
        monthNum: m + 1,
        offset: (d0.getUTCDay() + 6) % 7,
        len: len,
        first: Math.round((d0.getTime() - BASE) / 864e5)
      });
    }

    var monthOf = function (d) {
      for (var i = 0; i < MONTHS.length; i++) {
        if (d >= MONTHS[i].first && d < MONTHS[i].first + MONTHS[i].len) return i;
      }
      return 0;
    };
    var labelDay = function (d) {
      var M = MONTHS[monthOf(d)];
      return (d - M.first + 1) + '/' + M.monthNum;
    };
    var toIso = function (d) {
      var dt = new Date(BASE + d * 864e5);
      var yy = dt.getUTCFullYear();
      var mm = String(dt.getUTCMonth() + 1).padStart(2, '0');
      var dd = String(dt.getUTCDate()).padStart(2, '0');
      return yy + '-' + mm + '-' + dd;
    };

    var a = null, b = null, hover = null, mode = 'idle', drag = false, mi = 0, active = null;
    var bands = [], dots = [], live = [];
    var H = mk(5 * CH, T.soft), CHIP = F(0);
    var isOpen = false, closeTimer = null, unregLoop = null, prevClockTime = 0;

    function band() {
      for (var i = 0; i < bands.length; i++) if (bands[i].live) return bands[i];
      return null;
    }
    function killBand() {
      var x = band();
      if (x) { x.live = false; fadeTo(x.f, 0); }
    }
    function setPreview(e) {
      var x = band();
      if (e === null || e <= a) {
        if (x && x.f.to !== 1) { x.live = false; snap(x.f, 0); }
        return;
      }
      if (!x) { x = { a: a, b: e, f: F(0), live: true }; bands.push(x); }
      x.a = a; x.b = e; snap(x.f, PREVIEW);
    }
    function commitBand() {
      var x = band();
      if (!x) { x = { a: a, b: b, f: F(0), live: true }; bands.push(x); }
      x.a = a; x.b = b; fadeTo(x.f, 1);
    }
    function setDot(role, d) {
      var m = null, i;
      for (i = 0; i < dots.length; i++) if (dots[i].role === role) { m = dots[i]; break; }
      if (m && m.d === d) { fadeTo(m.f, 1); return; }
      if (m) { m.role = null; fadeTo(m.f, 0); }
      if (d === null) return;
      var n = null;
      for (i = 0; i < dots.length; i++) if (dots[i].role === null && dots[i].d === d) { n = dots[i]; break; }
      if (!n) { n = { d: d, f: F(0), role: role }; dots.push(n); }
      n.role = role; fadeTo(n.f, 1);
    }

    function paint() {
      var x = band(), on = x && x.f.to === 1;
      live.forEach(function (o) {
        o.cells.forEach(function (c) {
          c.e.classList.toggle('in', !!(on && c.d >= x.a && c.d <= x.b));
        });
      });
    }

    function texts() {
      if (a === null) sumRoll.set('Chọn ngày nhận phòng');
      else if (b === null) sumRoll.set(labelDay(a) + ' · Chọn ngày trả?');
      else sumRoll.set(labelDay(a) + ' – ' + labelDay(b));

      if (b !== null) {
        var n = b - a;
        var t = n + ' đêm';
        if (val(CHIP) < 0.02) nightsRoll.put(t);
        else nightsRoll.set(t);
        fadeTo(CHIP, 1);
      } else {
        fadeTo(CHIP, 0);
      }
      paint();
    }

    function build(i) {
      var M = MONTHS[i];
      var el = viewEl.appendChild(document.createElement('div'));
      el.className = 'db-dr-month';
      var rows = Math.ceil((M.offset + M.len) / 7);
      var bl = el.appendChild(document.createElement('div'));
      bl.className = 'db-dr-layer';
      var cells = [];
      for (var k = 0; k < M.len; k++) {
        var e = el.appendChild(document.createElement('div'));
        e.className = 'db-dr-day';
        e.textContent = String(k + 1);
        var d = M.first + k;
        e.setAttribute('role', 'gridcell');
        e.setAttribute('aria-label', labelDay(d));
        if (d < TODAY) e.classList.add('past');
        if (d === TODAY) e.classList.add('today');
        cells.push({
          e: e, d: d,
          col: (M.offset + k) % 7,
          row: Math.floor((M.offset + k) / 7)
        });
      }
      var dl = el.appendChild(document.createElement('div'));
      dl.className = 'db-dr-layer';
      return { M: M, el: el, rows: rows, bl: bl, dl: dl, bandEls: [], dotEls: [], cells: cells, X: mk(0, T.push), A: mk(1, T.push) };
    }

    var cw = function () { return (viewEl.clientWidth || 304) / 7; };
    var place = function (o) {
      var w = cw();
      o.cells.forEach(function (c) {
        c.e.style.width = f2(w) + 'px';
        c.e.style.transform = 'translate(' + f2(c.col * w) + 'px,' + (c.row * CH) + 'px)';
      });
    };
    var track = function (o, d) { return (o.M.offset + d - o.M.first) * cw() + cw() / 2; };

    function go(i, dir) {
      if (i < 0 || i >= MONTHS.length || i === mi) return;
      var old = active, W = viewEl.clientWidth || 304;
      old.X.t = -dir * W; old.A.t = 0;
      setTimeout(function () {
        if (old.el.parentNode) old.el.remove();
        var idx = live.indexOf(old);
        if (idx > -1) live.splice(idx, 1);
      }, 650);
      mi = i;
      active = build(i);
      live.push(active);
      place(active);
      paint();
      active.X.x = old.X.x + dir * W; active.X.t = 0; active.X.v = old.X.v;
      active.A.x = 0.4; active.A.t = 1; active.A.v = 0;
      H.t = active.rows * CH;
      titleRoll.set(MONTHS[i].name + ' ' + MONTHS[i].year, dir);
      prevBtn.disabled = mi === 0;
      nextBtn.disabled = mi === MONTHS.length - 1;
    }

    prevBtn.addEventListener('click', function (e) { e.stopPropagation(); go(mi - 1, -1); });
    nextBtn.addEventListener('click', function (e) { e.stopPropagation(); go(mi + 1, 1); });

    var dayAt = function (e) {
      var r = viewEl.getBoundingClientRect(), w = cw();
      var col = Math.floor((e.clientX - r.left - active.X.x) / w);
      var row = Math.floor((e.clientY - r.top) / CH);
      for (var i = 0; i < active.cells.length; i++) {
        var c = active.cells[i];
        if (c.col === col && c.row === row) return c.d >= TODAY ? c.d : null;
      }
      return null;
    };

    function clearSel() {
      killBand(); setDot('a', null); setDot('b', null);
      a = b = hover = null; mode = 'idle'; drag = false; texts();
    }

    function commitSel(d) {
      clearTimeout(closeTimer);
      b = d; hover = null; mode = 'done'; drag = false;
      commitBand(); setDot('b', b); texts();
      var ciIso = toIso(a), coIso = toIso(b);
      ciInput.value = ciIso;
      coInput.value = coIso;
      ciTrig.txt.textContent = fmtTriggerDate(ciIso);
      coTrig.txt.textContent = fmtTriggerDate(coIso);
      ciInput.dispatchEvent(new Event('change', { bubbles: true }));
      coInput.dispatchEvent(new Event('change', { bubbles: true }));
      closeTimer = setTimeout(closePopover, 340);
    }

    function down(d) {
      if (d === null) return;
      clearTimeout(closeTimer);
      if (mode !== 'idle' && d === a) { clearSel(); return; }
      if (mode === 'end' && d > a) { commitSel(d); return; }
      killBand(); setDot('b', null);
      a = d; b = null; hover = null; mode = 'end'; drag = true; setDot('a', a); texts();
    }
    function move(d) { if (mode !== 'end' || d === hover) return; hover = d; setPreview(d); }
    function up() { if (!drag) return; drag = false; if (mode === 'end' && hover !== null && hover > a) commitSel(hover); }

    viewEl.addEventListener('pointerdown', function (e) {
      e.stopPropagation();
      try { viewEl.setPointerCapture(e.pointerId); } catch (err) {}
      down(dayAt(e));
    });
    viewEl.addEventListener('pointermove', function (e) {
      if (!drag && !(e.pointerType === 'mouse' && mode === 'end')) return;
      move(dayAt(e));
    });
    viewEl.addEventListener('pointerleave', function (e) {
      if (!drag && e.pointerType === 'mouse' && mode === 'end') move(null);
    });
    viewEl.addEventListener('pointerup', up);
    viewEl.addEventListener('pointercancel', up);

    var calComp = {
      frame: function (dt) {
        clock += dt;
        eng.step(H, dt);
        titleRoll.frame(dt);
        sumRoll.frame(dt);
        nightsRoll.frame(dt);
        live.forEach(function (o) { eng.step(o.X, dt); eng.step(o.A, dt); });
        for (var i = bands.length - 1; i >= 0; i--) {
          if (!bands[i].live && done(bands[i].f) && val(bands[i].f) < 0.001) bands.splice(i, 1);
        }
        for (var j = dots.length - 1; j >= 0; j--) {
          if (dots[j].role === null && done(dots[j].f)) dots.splice(j, 1);
        }
      },
      render: function () {
        viewEl.style.height = f2(H.x) + 'px';
        var cp = val(CHIP);
        chipEl.style.opacity = cp.toFixed(3);
        chipEl.style.transform = 'scale(' + f2(0.9 + 0.1 * cp) + ')';
        titleRoll.render();
        sumRoll.render();
        nightsRoll.render();
        var w = cw(), rowLen = 7 * w;
        live.forEach(function (o) {
          o.el.style.transform = 'translateX(' + f2(o.X.x) + 'px)';
          o.el.style.opacity = eng.clamp(o.A.x, 0, 1).toFixed(3);
          var m0 = o.M.offset * w, m1 = (o.M.offset + o.M.len) * w;
          bands.forEach(function (x, i) {
            var els = o.bandEls[i];
            if (!els) {
              els = o.bandEls[i] = [];
              for (var r = 0; r < o.rows; r++) {
                var e = o.bl.appendChild(document.createElement('span'));
                e.className = 'db-dr-band';
                els.push(e);
              }
            }
            var al = val(x.f), sy = 0.9 + 0.1 * eng.clamp(al / PREVIEW, 0, 1);
            var lo0 = track(o, x.a) - CAP, hi0 = track(o, x.b) + CAP;
            var lo = Math.max(lo0, m0), hi = Math.min(hi0, m1);
            els.forEach(function (e, r) {
              var r0 = r * rowLen, l = Math.max(lo, r0 + 2), rr = Math.min(hi, r0 + rowLen - 2);
              if (al < 0.002 || rr - l < 1) { e.style.opacity = 0; return; }
              e.style.opacity = al.toFixed(3);
              e.style.width = f2(rr - l) + 'px';
              e.style.transform = 'translate(' + f2(l - r0) + 'px,' + (r * CH + 2) + 'px) scaleY(' + sy.toFixed(4) + ')';
              var capL = l === lo0 ? CAP : 8, capR = rr === hi0 ? CAP : 8;
              e.style.borderRadius = capL + 'px ' + capR + 'px ' + capR + 'px ' + capL + 'px';
            });
          });
          for (var i = bands.length; i < o.bandEls.length; i++) {
            o.bandEls[i].forEach(function (e) { e.style.opacity = 0; });
          }
          dots.forEach(function (x, i) {
            var e = o.dotEls[i];
            if (!e) {
              e = o.dotEls[i] = o.dl.appendChild(document.createElement('span'));
            }
            e.className = 'db-dr-dot' + (x.d === TODAY ? ' today' : '');
            var p = val(x.f), k = x.d - o.M.first;
            if (p < 0.002 || k < 0 || k >= o.M.len) { e.style.visibility = 'hidden'; return; }
            var n = String(k + 1);
            if (e.textContent !== n) e.textContent = n;
            var x0 = track(o, x.d), row = Math.floor(x0 / rowLen);
            e.style.visibility = 'visible';
            e.style.transform = 'translate(' + f2(x0 - row * rowLen) + 'px,' + (row * CH + CH / 2) + 'px)';
            e.style.clipPath = 'circle(' + f2(R * p) + 'px at 50% 50%)';
          });
          for (var j = dots.length; j < o.dotEls.length; j++) {
            o.dotEls[j].style.visibility = 'hidden';
          }
        });
      }
    };

    var syncFromInputs = function () {
      ciTrig.txt.textContent = fmtTriggerDate(ciInput.value);
      coTrig.txt.textContent = fmtTriggerDate(coInput.value);
      var t1 = parseIso(ciInput.value);
      var t2 = parseIso(coInput.value);
      if (t1 !== null && t2 !== null && t2 > t1) {
        a = Math.max(TODAY, Math.round((t1 - BASE) / 864e5));
        b = Math.round((t2 - BASE) / 864e5);
        mode = 'done';
        setDot('a', a); setDot('b', b); commitBand(); texts();
      }
    };

    var positionPopover = function (anchorBtn) {
      var rect = anchorBtn.getBoundingClientRect();
      var popW = Math.min(332, window.innerWidth - 24);
      var left = Math.max(12, Math.min(rect.left, window.innerWidth - popW - 12));
      var popH = pop.offsetHeight || 340;
      var top = rect.bottom + 8;
      if (top + popH > window.innerHeight - 12 && rect.top - popH - 8 > 12) {
        top = rect.top - popH - 8;
      }
      pop.style.left = left + 'px';
      pop.style.top = top + 'px';
    };

    var openPopover = function (anchorBtn) {
      clearTimeout(closeTimer);
      isOpen = true;
      ciTrig.btn.classList.toggle('is-active', anchorBtn === ciTrig.btn);
      coTrig.btn.classList.toggle('is-active', anchorBtn === coTrig.btn);
      ciTrig.btn.setAttribute('aria-expanded', anchorBtn === ciTrig.btn ? 'true' : 'false');
      coTrig.btn.setAttribute('aria-expanded', anchorBtn === coTrig.btn ? 'true' : 'false');
      syncFromInputs();
      if (a !== null) {
        var targetMi = monthOf(a);
        if (targetMi !== mi) go(targetMi, targetMi > mi ? 1 : -1);
      }
      pop.classList.add('is-open');
      positionPopover(anchorBtn);
      live.forEach(place);
      if (!unregLoop) unregLoop = eng.register(calComp);
    };

    var closePopover = function () {
      if (!isOpen) return;
      isOpen = false;
      pop.classList.remove('is-open');
      ciTrig.btn.classList.remove('is-active');
      coTrig.btn.classList.remove('is-active');
      ciTrig.btn.setAttribute('aria-expanded', 'false');
      coTrig.btn.setAttribute('aria-expanded', 'false');
    };

    active = build(0);
    live.push(active);
    H.x = H.t = active.rows * CH;
    titleRoll.put(MONTHS[0].name + ' ' + MONTHS[0].year);
    prevBtn.disabled = true;
    nextBtn.disabled = MONTHS.length <= 1;
    syncFromInputs();

    ciTrig.btn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (isOpen && ciTrig.btn.classList.contains('is-active')) closePopover();
      else openPopover(ciTrig.btn);
    });
    coTrig.btn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (isOpen && coTrig.btn.classList.contains('is-active')) closePopover();
      else openPopover(coTrig.btn);
    });
    pop.addEventListener('click', function (e) { e.stopPropagation(); });
    document.addEventListener('click', function (e) {
      if (isOpen && !pop.contains(e.target) && !ciTrig.btn.contains(e.target) && !coTrig.btn.contains(e.target)) {
        closePopover();
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isOpen) closePopover();
    });
    window.addEventListener('resize', function () {
      if (isOpen) {
        var anchor = coTrig.btn.classList.contains('is-active') ? coTrig.btn : ciTrig.btn;
        positionPopover(anchor);
        live.forEach(place);
      }
    }, { passive: true });
    window.addEventListener('scroll', function () {
      if (!isOpen) return;
      var anchor = coTrig.btn.classList.contains('is-active') ? coTrig.btn : ciTrig.btn;
      var rect = anchor.getBoundingClientRect();
      if (rect.bottom < 0 || rect.top > window.innerHeight) {
        closePopover();
      } else {
        positionPopover(anchor);
      }
    }, { passive: true });
    ciInput.addEventListener('change', function () {
      ciTrig.txt.textContent = fmtTriggerDate(ciInput.value);
    });
    coInput.addEventListener('change', function () {
      coTrig.txt.textContent = fmtTriggerDate(coInput.value);
    });
  }

  // 24. Plan Switch (DesignBookmark Motion) — Services & Admin Dashboard
  function initPlanSwitches() {
    var cards = document.querySelectorAll('.db-plan-card[data-plan-config]');
    if (!cards.length) return;

    var eng = _springEngine;
    var T = {
      lead: [620, 36],
      trail: [190, 19],
      pop: [520, 16],
      fade: [420, 32],
      soft: [260, 24]
    };
    var CHECK = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12.5l4 4 8-9"/></svg>';

    cards.forEach(function (card) {
      if (card.dataset.dbPlanBound) return;
      card.dataset.dbPlanBound = '1';

      var cfg;
      try {
        cfg = JSON.parse(card.dataset.planConfig || '{}');
      } catch (e) {
        return;
      }

      var hl = card.querySelector('.db-plan-hl');
      var bA = card.querySelector('[data-plan-opt="a"]');
      var bB = card.querySelector('[data-plan-opt="b"]');
      var saveEl = card.querySelector('.db-plan-save');
      var numEl = card.querySelector('.db-plan-num');
      var perEl = card.querySelector('.db-plan-per');
      var billEl = card.querySelector('.db-plan-bill');
      var extraEl = card.querySelector('.db-plan-feats li.is-extra');
      var extraCk = extraEl ? extraEl.querySelector('.db-plan-ck') : null;
      var cta = card.querySelector('.db-plan-cta');
      var ctaIn = card.querySelector('.db-plan-cta-in');
      if (!hl || !bA || !bB || !numEl || !billEl || !cta || !ctaIn) return;

      var digits = Math.max(2, parseInt(cfg.digits || 4, 10));
      var L = eng.S(0, 400, 30);
      var R = eng.S(0, 400, 30);
      var SV = eng.S(1, T.pop[0], T.pop[1]);
      var EX = eng.S(1, T.soft[0], T.soft[1]);
      var EK = eng.S(1, T.pop[0], T.pop[1]);
      var CW = eng.S(1, T.soft[0], T.soft[1]);
      var CP = eng.S(1, T.pop[0], T.pop[1]);

      function line(el, h) {
        var items = [], cur = null;
        return {
          set: function (w, html) {
            if (w === cur) return;
            items.forEach(function (o) { o.y.t = -h; o.o.t = 0; o.dead = true; });
            var sp = document.createElement('span');
            if (html) sp.innerHTML = html;
            else sp.textContent = w;
            el.appendChild(sp);
            var yS = eng.S(cur === null ? 0 : h, T.fade[0], T.fade[1]);
            var oS = eng.S(cur === null ? 1 : 0, T.fade[0], T.fade[1]);
            yS.t = 0; oS.t = 1;
            items.push({ el: sp, y: yS, o: oS, dead: false });
            cur = w;
          },
          step: function (dt) {
            items.forEach(function (o) { eng.step(o.y, dt); eng.step(o.o, dt); });
            items = items.filter(function (o) {
              if (o.dead && o.o.x < 0.02) { o.el.remove(); return false; }
              return true;
            });
          },
          render: function () {
            items.forEach(function (o) {
              o.el.style.transform = 'translateY(' + o.y.x.toFixed(2) + 'px)';
              o.el.style.opacity = eng.clamp(o.o.x, 0, 1).toFixed(3);
            });
          }
        };
      }

      function roller(el, n, px) {
        var cols = [];
        function addCol() {
          var c = document.createElement('span');
          var s = document.createElement('span');
          c.className = 'db-plan-rc';
          s.className = 'db-plan-rs';
          var html = '';
          for (var d = 0; d < 10; d++) html += '<i>' + d + '</i>';
          s.innerHTML = html;
          c.appendChild(s);
          el.appendChild(c);
          cols.push({ c: c, s: s, y: eng.S(0, 260, 22 + cols.length * 2) });
        }
        for (var i = 0; i < n; i++) {
          addCol();
        }
        var first = true;
        return {
          set: function (v) {
            var rawVal = String(Math.max(0, Math.round(Number(v) || 0)));
            while (cols.length < rawVal.length) {
              var prevLen = cols.length;
              addCol();
              cols[prevLen].y.x = cols[prevLen].y.t = 0;
            }
            var str = rawVal.padStart(cols.length, '0');
            cols.forEach(function (col, idx) {
              var go = function () { col.y.t = parseInt(str[idx], 10) || 0; };
              if (first) { go(); col.y.x = col.y.t; }
              else setTimeout(go, idx * 45);
            });
            first = false;
          },
          step: function (dt) { cols.forEach(function (c) { eng.step(c.y, dt); }); },
          render: function () {
            cols.forEach(function (c) {
              c.s.style.transform = 'translateY(' + (-c.y.x * px).toFixed(2) + 'px)';
            });
          }
        };
      }

      var priceRoll = roller(numEl, digits, 46);
      var billLine = line(billEl, 20);
      var btnLine = line(ctaIn, 46);

      var isB = null, state = 'idle', spin = 0, extraTargetH = 30;
      function measureExtraHeight() {
        if (!extraEl) return 30;
        var prevH = extraEl.style.height;
        var prevPT = extraEl.style.paddingTop;
        var prevPB = extraEl.style.paddingBottom;
        extraEl.style.paddingTop = '4px';
        extraEl.style.paddingBottom = '4px';
        extraEl.style.height = 'auto';
        var h = Math.max(30, extraEl.scrollHeight);
        extraEl.style.paddingTop = prevPT;
        extraEl.style.paddingBottom = prevPB;
        extraEl.style.height = prevH;
        return h;
      }
      function pick(useB) {
        if (useB === isB) return;
        var first = isB === null;
        isB = useB;
        bA.setAttribute('aria-checked', String(!useB));
        bB.setAttribute('aria-checked', String(useB));
        var btnTarget = useB ? bB : bA;
        var l = btnTarget.offsetLeft;
        var r = l + btnTarget.offsetWidth;
        var right = !first && useB;
        var lSp = right ? T.trail : T.lead;
        var rSp = right ? T.lead : T.trail;
        L.k = lSp[0]; L.c = lSp[1];
        R.k = rSp[0]; R.c = rSp[1];
        L.t = l; R.t = r;
        if (first) { L.x = l; R.x = r; }

        var opt = useB ? cfg.b : cfg.a;
        priceRoll.set(opt.value);
        if (perEl && opt.unit !== undefined) perEl.textContent = opt.unit;
        billLine.set(opt.bill);
        if (saveEl) {
          if (opt.badge) saveEl.textContent = opt.badge;
          SV.t = useB ? 1 : 0;
          if (useB) SV.x = Math.min(SV.x, 0.3);
        }
        if (extraEl) {
          extraTargetH = measureExtraHeight();
          EX.t = useB ? 1 : 0;
          if (extraCk && useB) {
            extraCk.style.transform = 'scale(0.3)';
            EK.x = 0.3; EK.t = 0;
            setTimeout(function () { EK.t = 1; }, 160);
          }
        }
        if (first) {
          SV.x = SV.t; EX.x = EX.t; EK.x = EK.t = useB ? 1 : 0;
        }
        if (state === 'idle' && opt.cta) {
          btnLine.set('idle_' + (useB ? 'b' : 'a'), opt.cta);
          cta.setAttribute('aria-label', opt.cta);
        }
      }

      function setBtn(s) {
        state = s;
        var opt = isB ? cfg.b : cfg.a;
        if (s === 'idle') {
          cta.classList.remove('is-done');
          CW.t = 1;
          btnLine.set('idle_' + (isB ? 'b' : 'a'), opt.cta || cfg.ctaIdle || 'Chọn Gói');
        } else if (s === 'busy') {
          CW.t = 0;
          btnLine.set('busy', '<span class="db-plan-spin" aria-hidden="true"></span>');
        } else if (s === 'done') {
          cta.classList.add('is-done');
          CW.t = 1;
          CP.x = 0.92;
          btnLine.set('done', CHECK + (opt.doneText || cfg.ctaDone || 'Hoàn tất'));
        }
      }

      bA.addEventListener('click', function () { pick(false); });
      bB.addEventListener('click', function () { pick(true); });
      card.querySelector('.db-plan-seg').addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        e.preventDefault();
        pick(e.key === 'ArrowRight');
        (isB ? bB : bA).focus();
      });

      cta.addEventListener('click', function () {
        if (state !== 'idle') return;
        CP.x = 0.94;
        setBtn('busy');
        var opt = isB ? cfg.b : cfg.a;
        if (cfg.mode === 'admin_refresh') {
          fetch('../api/admin_stats.php', { headers: { 'Accept': 'application/json' } })
            .then(function (r) {
              if (!r.ok) throw new Error('HTTP ' + r.status);
              return r.json();
            })
            .then(function (data) {
              if (!data || !data.success || !data.stats) {
                throw new Error((data && data.message) ? data.message : 'Dữ liệu thống kê không hợp lệ.');
              }
              var st = data.stats;
              var vacant = Number(st.rooms_empty || 0);
              var total = Number(st.rooms_total || 0);
              var operational = (typeof st.rooms_operational !== 'undefined') ? Number(st.rooms_operational) : total;
              var maintenance = Number(st.rooms_maintenance || 0);
              var occupied = Number(st.rooms_occupied || 0);
              var pending = Number(st.orders_pending || 0);
              var revenue = Number(st.revenue || 0);
              var guests = Number(st.guests || 0);
              var vacantRate = Number(st.vacant_rate || 0);
              var occRate = (typeof st.occupancy_rate !== 'undefined') ? Number(st.occupancy_rate) : Math.max(0, Math.round((100 - vacantRate) * 10) / 10);
              var revMillion = Math.round(revenue / 1000000);
              var formattedVnd = Math.round(revenue).toLocaleString('vi-VN') + 'đ';

              cfg.a.value = pending;
              cfg.b.value = revMillion;
              cfg.b.badge = 'Lấp đầy ' + occRate + '%';

              var activeOpt = isB ? cfg.b : cfg.a;
              priceRoll.set(activeOpt.value);
              if (saveEl && activeOpt.badge) {
                saveEl.textContent = activeOpt.badge;
              }

              var setTxt = function (id, txt) {
                var el = document.getElementById(id);
                if (el) el.textContent = txt;
              };
              setTxt('kpiVacantVal', vacant + ' / ' + total);
              setTxt('kpiVacantSub', 'Tỷ lệ trống ' + vacantRate + '%');
              setTxt('kpiPendingVal', pending + ' Đơn');
              setTxt('kpiGuestsVal', guests + ' Khách');
              setTxt('kpiGuestsSub', occupied + ' phòng đang sử dụng');
              setTxt('kpiRevenueVal', (revenue / 1000000).toFixed(1) + 'M');
              setTxt('kpiRevenueSub', 'Thực thu: ' + formattedVnd);
              setTxt('snapTotalRooms', operational + ' phòng');
              setTxt('snapMaintenanceNote', maintenance > 0 ? ' (' + maintenance + ' bảo trì)' : '');
              setTxt('snapActiveGuests', guests + ' khách');
              setTxt('snapVacantRate', vacantRate + '%');

              var fRooms = document.querySelector('#snapFeatRooms span:last-child');
              if (fRooms) fRooms.textContent = 'Phòng trống: ' + vacant + ' / ' + total + ' phòng';
              var fGuests = document.querySelector('#snapFeatGuests span:last-child');
              if (fGuests) fGuests.textContent = 'Đang lưu trú: ' + guests + ' khách';
              var fRev = document.querySelector('#snapFeatRevenue span:last-child');
              if (fRev) fRev.textContent = 'Doanh thu: ' + formattedVnd;

              setBtn('done');
              if (window.DBMotion && typeof window.DBMotion.toast === 'function') {
                window.DBMotion.toast('Đã cập nhật số liệu trực tiếp từ cơ sở dữ liệu.', 'success');
              }
              setTimeout(function () { setBtn('idle'); }, 1800);
            })
            .catch(function (err) {
              setBtn('idle');
              if (window.DBMotion && typeof window.DBMotion.toast === 'function') {
                window.DBMotion.toast((err && err.message) ? ('Không thể làm mới số liệu: ' + err.message) : 'Không thể làm mới số liệu lúc này.', 'error');
              }
            });
        } else {
          setTimeout(function () {
            setBtn('done');
            setTimeout(function () {
              if (opt.href) window.location.href = opt.href;
              else setBtn('idle');
            }, 650);
          }, 850);
        }
      });

      requestAnimationFrame(function () {
        pick(Boolean(cfg.defaultB));
        setBtn('idle');
      });

      function syncPillToActive(immediate) {
        var btnTarget = isB ? bB : bA;
        if (!btnTarget) return;
        var l = btnTarget.offsetLeft;
        var r = l + btnTarget.offsetWidth;
        L.t = l; R.t = r;
        if (immediate) {
          L.x = l; R.x = r;
          L.v = 0; R.v = 0;
        }
      }

      window.addEventListener('resize', function () {
        syncPillToActive(true);
      }, { passive: true });

      if ('ResizeObserver' in window) {
        try {
          var ro = new ResizeObserver(function () {
            syncPillToActive(true);
          });
          ro.observe(card);
        } catch (err) {}
      }

      eng.register({
        frame: function (dt) {
          spin += dt;
          [L, R, SV, EX, EK, CW, CP].forEach(function (s) { eng.step(s, dt); });
          priceRoll.step(dt);
          billLine.step(dt);
          btnLine.step(dt);
        },
        render: function () {
          hl.style.transform = 'translateX(' + L.x.toFixed(2) + 'px)';
          hl.style.width = Math.max(36, R.x - L.x).toFixed(2) + 'px';

          var cA = bA.offsetLeft + bA.offsetWidth * 0.5;
          var cB = bB.offsetLeft + bB.offsetWidth * 0.5;
          bA.classList.toggle('is-pill-covered', cA >= L.x && cA <= R.x);
          bB.classList.toggle('is-pill-covered', cB >= L.x && cB <= R.x);

          priceRoll.render();
          billLine.render();
          btnLine.render();
          if (saveEl) {
            var sv = Math.max(0, SV.x);
            saveEl.style.transform = 'scale(' + sv.toFixed(4) + ')';
            saveEl.style.opacity = eng.clamp(sv * 1.4, 0, 1).toFixed(3);
          }
          if (extraEl) {
            var ex = eng.clamp(EX.x, 0, 1.08);
            var exPad = Math.min(1, ex) * 4;
            if (EX.t === 1 && EX.x >= 0.995) {
              extraEl.style.paddingTop = '4px';
              extraEl.style.paddingBottom = '4px';
              extraEl.style.height = 'auto';
            } else if (EX.t === 0 && EX.x <= 0.005) {
              extraEl.style.paddingTop = '0px';
              extraEl.style.paddingBottom = '0px';
              extraEl.style.height = '0px';
            } else {
              extraEl.style.paddingTop = exPad.toFixed(2) + 'px';
              extraEl.style.paddingBottom = exPad.toFixed(2) + 'px';
              extraEl.style.height = (extraTargetH * ex).toFixed(2) + 'px';
            }
            extraEl.style.opacity = eng.clamp(EX.x * 1.6 - 0.4, 0, 1).toFixed(3);
            if (extraCk) extraCk.style.transform = 'scale(' + Math.max(0, EK.x).toFixed(4) + ')';
          }
          if (state !== 'busy' && CW.t === 1 && CW.x >= 0.995) {
            cta.style.width = '100%';
          } else {
            var full = Math.max(48, card.clientWidth - 20);
            var w = 46 + (full - 46) * eng.clamp(CW.x, 0, 1);
            cta.style.width = w.toFixed(2) + 'px';
          }
          cta.style.transform = 'scale(' + CP.x.toFixed(4) + ')';
          var sp = ctaIn.querySelector('.db-plan-spin');
          if (sp) sp.style.transform = 'rotate(' + ((spin * 360 * 1.3) % 360).toFixed(1) + 'deg)';
        }
      });
    });
  }

  // 25. Letter Limit (DesignBookmark Motion) — Textareas
  function initLetterLimits() {
    var textareas = document.querySelectorAll('textarea[data-letter-limit]');
    if (!textareas.length) return;

    var eng = _springEngine;
    var pileEl = document.querySelector('.db-ll-pile');
    if (!pileEl) {
      pileEl = document.createElement('div');
      pileEl.className = 'db-ll-pile';
      pileEl.setAttribute('aria-hidden', 'true');
      document.body.appendChild(pileEl);
    }

    textareas.forEach(function (ta) {
      if (ta.dataset.dbLlBound) return;
      ta.dataset.dbLlBound = '1';

      var LIMIT = Math.max(20, parseInt(ta.dataset.letterLimit || '500', 10));
      var NEAR = Math.max(10, Math.round(LIMIT * 0.15));
      var BIN = 10, MAXP = 42;

      var card = document.createElement('div');
      card.className = 'db-ll-card';
      var area = document.createElement('div');
      area.className = 'db-ll-area';

      ta.parentNode.insertBefore(card, ta);
      area.appendChild(ta);

      var mirror = document.createElement('div');
      mirror.className = 'db-ll-mirror';
      mirror.setAttribute('aria-hidden', 'true');
      area.appendChild(mirror);
      card.appendChild(area);

      var foot = document.createElement('div');
      foot.className = 'db-ll-foot';
      foot.innerHTML =
        '<svg class="db-ll-meter" viewBox="0 0 24 24" aria-hidden="true">' +
          '<circle class="db-ll-track" cx="12" cy="12" r="9"/>' +
          '<circle class="db-ll-fill" cx="12" cy="12" r="9" pathLength="1" stroke-dashoffset="1"/>' +
        '</svg>' +
        '<span class="db-ll-count" aria-live="polite">' + LIMIT + '</span>' +
        '<span class="db-ll-hint">Còn lại / tối đa ' + LIMIT + ' ký tự</span>';
      card.appendChild(foot);

      var fill = foot.querySelector('.db-ll-fill');
      var meterSvg = foot.querySelector('.db-ll-meter');
      var countEl = foot.querySelector('.db-ll-count');

      var F = eng.S(0, 280, 22);
      var CP = eng.S(1, 520, 16);
      var SH = eng.S(0, 700, 12);

      var letters = [], bins = {}, len = 0;

      function getFloorY() {
        var r = card.getBoundingClientRect();
        return Math.min(r.bottom + 42, window.innerHeight - 14);
      }

      function endOfText() {
        mirror.textContent = ta.value;
        var m = document.createElement('span');
        m.textContent = '\u200b';
        mirror.appendChild(m);
        var r = m.getBoundingClientRect();
        return [r.left, r.top + 11];
      }

      function leave(l) {
        if (!l || l.out) return;
        l.out = 0.001;
        l.vy = -230;
        l.rest = false;
        if (l.bin != null) bins[l.bin] = Math.max(0, (bins[l.bin] || 0) - 1);
      }

      function drop(chars) {
        if (prefersReducedMotion) return;
        var pos = endOfText();
        var x = pos[0], y = pos[1];
        Array.prototype.slice.call(chars).forEach(function (ch, i) {
          if (!String(ch).trim()) return;
          var el = document.createElement('span');
          el.textContent = ch;
          pileEl.appendChild(el);
          letters.push({
            el: el,
            x: x + 4 + i * 9,
            y: y,
            vx: -40 + Math.random() * 150,
            vy: -150 - Math.random() * 110,
            r: 0,
            vr: (Math.random() - 0.5) * 720,
            rest: false,
            out: 0,
            s: 1,
            bin: null,
            hits: 0
          });
        });
        while (letters.filter(function (l) { return !l.out; }).length > MAXP) {
          var firstLive = null;
          for (var j = 0; j < letters.length; j++) {
            if (!letters[j].out) { firstLive = letters[j]; break; }
          }
          if (!firstLive) break;
          leave(firstLive);
        }
        SH.v += 34;
        CP.x = 1.25;
      }

      function sync() {
        var v = ta.value || '';
        if (v.length > LIMIT) {
          var caret = ta.selectionStart || LIMIT;
          var extra = v.slice(LIMIT);
          v = v.slice(0, LIMIT);
          ta.value = v;
          if (document.activeElement === ta) {
            try { ta.setSelectionRange(Math.min(caret, LIMIT), Math.min(caret, LIMIT)); } catch (err) {}
          }
          drop(extra);
        }
        var was = len;
        len = v.length;
        if (len < was) {
          var live = letters.filter(function (l) { return !l.out; });
          var nDel = Math.min(was - len, live.length);
          for (var i = 0; i < nDel; i++) {
            leave(live[live.length - 1 - i]);
          }
        }
        if (len !== was) CP.x = Math.max(CP.x, 1.12);
        var left = LIMIT - len;
        countEl.textContent = String(left);
        card.classList.toggle('is-near', left <= NEAR && left > 0);
        card.classList.toggle('is-full', left <= 0);
        F.t = len / LIMIT;
      }

      ta.addEventListener('input', sync);

      eng.register({
        frame: function (dt) {
          eng.step(F, dt);
          eng.step(CP, dt);
          eng.step(SH, dt);
          if (!letters.length) return;
          var W = window.innerWidth;
          var floorY = getFloorY();
          letters.forEach(function (l) {
            if (l.out) {
              l.out += dt;
              l.vy += 900 * dt;
              l.y += l.vy * dt;
              l.s = Math.max(0, 1 - l.out / 0.32);
              return;
            }
            if (l.rest) return;
            l.vy += 1900 * dt;
            l.x += l.vx * dt;
            l.y += l.vy * dt;
            l.r += l.vr * dt;
            if (l.x < 14) { l.x = 14; l.vx = Math.abs(l.vx) * 0.5; }
            else if (l.x > W - 14) { l.x = W - 14; l.vx = -Math.abs(l.vx) * 0.5; }
            var b = Math.round(l.x / BIN);
            var ground = floorY - (bins[b] || 0) * 9;
            if (l.y >= ground && l.vy > 0) {
              l.y = ground;
              if (l.hits++ < 1 && l.vy > 260) {
                l.vy *= -0.3;
                l.vx *= 0.6;
                l.vr *= 0.5;
              } else {
                l.rest = true;
                l.bin = b;
                bins[b] = Math.min(3, (bins[b] || 0) + 1);
                l.r = Math.round(l.r / 90) * 90 + (Math.random() - 0.5) * 34;
                l.el.classList.add('is-down');
              }
            }
          });
          letters = letters.filter(function (l) {
            if (l.out > 0.34) { l.el.remove(); return false; }
            return true;
          });
        },
        render: function () {
          fill.style.strokeDashoffset = (1 - eng.clamp(F.x, 0, 1)).toFixed(4);
          var sh = SH.x * 0.5;
          countEl.style.transform = 'translateX(' + sh.toFixed(2) + 'px) scale(' + CP.x.toFixed(4) + ')';
          meterSvg.style.transform = 'translateX(' + sh.toFixed(2) + 'px) rotate(-90deg)';
          letters.forEach(function (l) {
            l.el.style.transform = 'translate(' + l.x.toFixed(1) + 'px,' + l.y.toFixed(1) + 'px) rotate(' + l.r.toFixed(1) + 'deg) scale(' + l.s.toFixed(3) + ')';
          });
        }
      });

      sync();
      F.x = F.t;
    });
  }

  // 26. File Drop (DesignBookmark Motion) — #roomFileDropZone
  function initFileDropZones() {
    var zone = document.getElementById('roomFileDropZone');
    var pick = document.getElementById('room-img');
    if (!zone || !pick || zone.dataset.dbFdBound) return;
    zone.dataset.dbFdBound = '1';

    var oldContent = zone.querySelector('.admin-file-drop-content');
    if (!oldContent) return;

    zone.classList.add('db-fd-zone');
    var stage = document.createElement('div');
    stage.className = 'db-fd-stage';
    var IDLE_T = 'Kéo thả ảnh phòng vào đây hoặc bấm để chọn';
    var IDLE_S = 'Hỗ trợ JPG, PNG, WEBP (tối đa 5MB)';

    stage.innerHTML =
      '<div class="db-fd-core">' +
        '<i class="db-fd-g"></i>' +
        '<svg class="db-fd-ring" viewBox="0 0 72 72" fill="none" stroke-width="3" stroke-linecap="round"><circle class="db-fd-trk" cx="36" cy="36" r="33"/><circle class="db-fd-arc" cx="36" cy="36" r="33"/></svg>' +
        '<span class="db-fd-ic db-fd-up"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/></svg></span>' +
        '<span class="db-fd-ic db-fd-pct">0</span>' +
        '<span class="db-fd-ic db-fd-ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>' +
      '</div>' +
      '<div class="db-fd-line is-t"><span>' + IDLE_T + '</span></div>' +
      '<div class="db-fd-line is-s"><span>' + IDLE_S + '</span></div>';

    oldContent.parentNode.replaceChild(stage, oldContent);

    var eng = _springEngine;
    var core = stage.querySelector('.db-fd-core');
    var g = stage.querySelector('.db-fd-g');
    var ring = stage.querySelector('.db-fd-ring');
    var arc = stage.querySelector('.db-fd-arc');
    var up = stage.querySelector('.db-fd-up');
    var pct = stage.querySelector('.db-fd-pct');
    var ok = stage.querySelector('.db-fd-ok');
    var tick = ok.querySelector('path');
    var CIRC = 2 * Math.PI * 33;
    var DUR = 1.25;
    arc.style.strokeDasharray = CIRC.toFixed(2);

    var mkLine = function (sel) {
      var el = stage.querySelector(sel);
      return { el: el, cur: el.firstElementChild, old: null, o: eng.S(1, 360, 30) };
    };
    var T = mkLine('.db-fd-line.is-t');
    var U = mkLine('.db-fd-line.is-s');

    function say(l, text) {
      if (l.cur.textContent === text) return;
      if (l.old) l.old.remove();
      l.old = l.cur;
      l.cur = document.createElement('span');
      l.cur.textContent = text;
      l.el.appendChild(l.cur);
      l.o.x = 0; l.o.v = 0; l.o.t = 1;
    }

    var ZS = eng.S(1, 380, 16);
    var ZH = eng.S(0, 300, 26);
    var CS = eng.S(1, 420, 14);
    var UP = eng.S(1, 420, 30);
    var PO = eng.S(0, 420, 30);
    var RO = eng.S(0, 300, 30);
    var G = eng.S(0, 260, 21);
    var K = eng.S(0, 200, 26);

    var phase = 'idle', p = 0, tUp = 0, total = 0, name = '', overAt = -9, clock = 0, run = 0, resetTimer = null;
    var fmt = function (b) { return b >= 1e6 ? (b / 1e6).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1e3)) + ' KB'; };
    var shortName = function (n) { return n.length > 24 ? n.slice(0, 12) + '…' + n.slice(-9) : n; };
    var pace = function (x) { return x < 0.35 ? x * 1.4 : x < 0.6 ? 0.49 + (x - 0.35) * 0.4 : 0.59 + (x - 0.6) * 1.025; };

    function reset() {
      phase = 'idle';
      G.t = 0; K.t = 0; UP.t = 1; PO.t = 0; RO.t = 0;
      say(T, IDLE_T);
      say(U, IDLE_S);
    }

    function done() {
      var me = run;
      phase = 'done'; p = 1;
      PO.t = 0; RO.t = 0; G.t = 1; K.t = 1; CS.x = 0.84;
      say(T, 'Đã sẵn sàng lưu ảnh');
      say(U, name + ' · ' + fmt(total));
      clearTimeout(resetTimer);
      resetTimer = setTimeout(function () { if (me === run) reset(); }, 2600);
    }

    function begin(f) {
      if (!f) return;
      clearTimeout(resetTimer);
      run++;
      name = shortName(f.name || 'room.jpg');
      total = Math.max(1024, f.size || 1024);
      phase = 'upload'; p = 0; tUp = 0;
      UP.t = 0; PO.t = 1; RO.t = 1; G.t = 0; K.t = 0;
      CS.x = 1.2; ZS.x = 0.965;
      say(T, 'Đang nạp ' + name);
      say(U, '0 KB / ' + fmt(total));
    }

    zone.addEventListener('dragover', function () { overAt = clock; });
    zone.addEventListener('dragleave', function () { overAt = -9; });
    zone.addEventListener('drop', function (e) {
      overAt = -9;
      var files = e.dataTransfer && e.dataTransfer.files;
      if (files && files[0]) begin(files[0]);
    });
    zone.addEventListener('pointerdown', function () { ZS.x = 0.975; });
    pick.addEventListener('change', function () {
      if (pick.files && pick.files[0]) begin(pick.files[0]);
    });

    eng.register({
      frame: function (dt) {
        clock += dt;
        if (phase === 'upload') {
          tUp += dt;
          p = eng.clamp(pace(tUp / DUR), 0, 1);
          if (tUp >= DUR) done();
        }
        ZH.t = (phase !== 'upload' && phase !== 'done' && (clock - overAt < 0.2)) ? 1 : 0;
        [ZS, ZH, CS, UP, PO, RO, G, K, T.o, U.o].forEach(function (s) { eng.step(s, dt); });
      },
      render: function () {
        var h = eng.clamp(ZH.x, 0, 1);
        zone.style.setProperty('--db-fd-h', h.toFixed(3));
        zone.style.transform = 'scale(' + (ZS.x * (1 + 0.02 * ZH.x)).toFixed(4) + ')';
        core.style.transform = 'translateY(' + (-4 * ZH.x).toFixed(2) + 'px) scale(' + CS.x.toFixed(4) + ')';
        var bob = -3.5 * h * (0.5 + 0.5 * Math.sin(clock * 7));
        up.style.opacity = eng.clamp(UP.x, 0, 1).toFixed(3);
        up.style.transform = 'translateY(' + (bob + (1 - UP.x) * -12).toFixed(2) + 'px) scale(' + (0.6 + 0.4 * UP.x).toFixed(3) + ')';
        pct.style.opacity = eng.clamp(PO.x, 0, 1).toFixed(3);
        pct.style.transform = 'scale(' + (0.7 + 0.3 * PO.x).toFixed(3) + ')';
        ring.style.opacity = eng.clamp(RO.x, 0, 1).toFixed(3);
        arc.style.strokeDashoffset = (CIRC * (1 - p)).toFixed(2);
        g.style.transform = 'scale(' + Math.max(0, G.x).toFixed(4) + ')';
        ok.style.opacity = eng.clamp(K.x * 4, 0, 1).toFixed(3);
        tick.style.strokeDashoffset = (24 * (1 - eng.clamp(K.x, 0, 1))).toFixed(2);
        if (phase === 'upload') {
          var n = String(Math.round(p * 100));
          if (pct.textContent !== n) pct.textContent = n;
          var s = fmt(p * total) + ' / ' + fmt(total);
          if (U.cur.textContent !== s) U.cur.textContent = s;
        }
        [T, U].forEach(function (l) {
          var o = eng.clamp(l.o.x, 0, 1);
          l.cur.style.opacity = eng.clamp((o - 0.35) / 0.65, 0, 1).toFixed(3);
          l.cur.style.transform = 'translateY(' + ((1 - l.o.x) * 14).toFixed(2) + 'px)';
          if (l.old) {
            if (o > 0.985) { l.old.remove(); l.old = null; }
            else {
              l.old.style.opacity = eng.clamp(1 - o * 1.8, 0, 1).toFixed(3);
              l.old.style.transform = 'translateY(' + (-l.o.x * 14).toFixed(2) + 'px)';
            }
          }
        });
      }
    });
  }

  // 27. Pull to Refresh (DesignBookmark Motion) — Mobile & Touch Devices
  function initPullToRefresh() {
    if (prefersReducedMotion) return;
    var isTouchViewport = false;
    try {
      isTouchViewport = (window.matchMedia && window.matchMedia('(hover: none) and (pointer: coarse)').matches) || window.innerWidth <= 991;
    } catch (e) {}
    if (!isTouchViewport || !('ontouchstart' in window)) return;
    if (document.querySelector('.db-ptr-wrap')) return;

    var svgNS = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('width', '0');
    svg.setAttribute('height', '0');
    svg.setAttribute('aria-hidden', 'true');
    svg.style.position = 'absolute';
    svg.innerHTML = '<filter id="db-ptr-goo" x="-50%" y="-50%" width="200%" height="200%">'
      + '<feGaussianBlur in="SourceGraphic" stdDeviation="7" result="b"/>'
      + '<feColorMatrix in="b" mode="matrix" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 22 -10" result="g"/>'
      + '<feComposite in="SourceGraphic" in2="g" operator="atop"/>'
      + '</filter>';
    document.body.appendChild(svg);

    var wrap = document.createElement('div');
    wrap.className = 'db-ptr-wrap';
    wrap.setAttribute('aria-hidden', 'true');
    wrap.innerHTML = ''
      + '<div class="db-ptr-goo"><div class="db-ptr-handle"></div><div class="db-ptr-drop"></div></div>'
      + '<div class="db-ptr-spin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"><path d="M12 4a8 8 0 0 1 8 8"/></svg></div>'
      + '<div class="db-ptr-pill">Kéo để làm mới</div>';
    document.body.appendChild(wrap);

    var drop = wrap.querySelector('.db-ptr-drop');
    var spin = wrap.querySelector('.db-ptr-spin');
    var pill = wrap.querySelector('.db-ptr-pill');

    var eng = _springEngine;
    var TH = 84;
    var HOLD = 68;
    var REST_Y = 5;
    var REST_S = 0.24;

    var P = eng.S(0, 260, 20);
    var D = eng.S(REST_Y, 380, 22);
    var DS = eng.S(REST_S, 420, 20);
    var SP = eng.S(0, 400, 26);

    var mode = 'idle';
    var armed = false;
    var tracking = false;
    var pullingActive = false;
    var startX = 0;
    var startY = 0;
    var unreg = null;

    function rubber(d) {
      d = Math.max(0, d);
      return d <= 180 ? d * 0.55 : 99 + 60 * (1 - 1 / ((d - 180) * 0.55 / 60 + 1));
    }

    function hasScrollableParentAtTop(el) {
      while (el && el !== document.body && el !== document.documentElement) {
        if (el.classList && (el.classList.contains('db-dr-view') || el.classList.contains('db-dr-popover'))) return true;
        var st = window.getComputedStyle(el);
        if ((st.overflowY === 'auto' || st.overflowY === 'scroll') && el.scrollTop > 0) return true;
        el = el.parentElement;
      }
      return false;
    }

    function isOverlayOrInputBlocked(target) {
      if (document.body.style.overflow === 'hidden') return true;
      if (document.querySelector('.db-qv-overlay.is-open, .mobile-drawer.is-open, .db-cmd-modal.is-open')) return true;
      var activeTag = document.activeElement ? document.activeElement.tagName : '';
      if (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return true;
      return hasScrollableParentAtTop(target);
    }

    var ptrComp = {
      frame: function (dt) {
        var p = eng.clamp(P.x / TH, 0, 1);
        if (mode === 'pulling') {
          D.t = Math.max(REST_Y, P.x * 0.52);
          DS.t = REST_S + (1 - REST_S) * p;
          SP.t = 0;
        } else if (mode === 'loading') {
          D.t = HOLD * 0.55;
          DS.t = 1;
          SP.t = 1;
        } else {
          D.t = REST_Y;
          DS.t = REST_S;
          SP.t = 0;
        }
        eng.step(P, dt);
        eng.step(D, dt);
        eng.step(DS, dt);
        eng.step(SP, dt);
      },
      render: function () {
        var st = 1 + eng.clamp(Math.abs(D.v) / 1600, 0, 0.35);
        drop.style.transform = 'translateY(' + (D.x - 17).toFixed(2) + 'px) scale(' + (DS.x / st).toFixed(4) + ',' + (DS.x * st).toFixed(4) + ')';
        spin.style.transform = 'translateY(' + (D.x - 17).toFixed(2) + 'px) scale(' + (0.6 + 0.4 * SP.x).toFixed(4) + ')';
        drop.style.opacity = (1 - eng.clamp(SP.x, 0, 1)).toFixed(3);
        spin.style.opacity = eng.clamp(SP.x, 0, 1).toFixed(3);

        var pillAlpha = mode === 'loading' ? 1 : eng.clamp((P.x - 14) / 36, 0, 1);
        pill.style.opacity = pillAlpha.toFixed(3);
        pill.style.transform = 'translate(-50%, ' + Math.max(12, D.x + 26).toFixed(2) + 'px)';

        if (mode === 'idle' && eng.isSettled(P, 0.3) && eng.isSettled(D, 0.3) && eng.isSettled(SP, 0.01)) {
          wrap.classList.remove('is-active');
          if (unreg) { unreg(); unreg = null; }
        }
      }
    };

    function wake() {
      if (!unreg) unreg = eng.register(ptrComp);
    }

    document.addEventListener('touchstart', function (e) {
      if (mode !== 'idle' || e.touches.length !== 1) return;
      if ((window.scrollY || document.documentElement.scrollTop || 0) > 2) return;
      if (isOverlayOrInputBlocked(e.target)) return;
      tracking = true;
      pullingActive = false;
      armed = false;
      startX = e.touches[0].clientX;
      startY = e.touches[0].clientY;
    }, { passive: true });

    document.addEventListener('touchmove', function (e) {
      if (!tracking || e.touches.length !== 1) return;
      var dx = e.touches[0].clientX - startX;
      var dy = e.touches[0].clientY - startY;

      if (!pullingActive) {
        if (dy < -4 || Math.abs(dx) > Math.abs(dy) * 1.1) {
          tracking = false;
          return;
        }
        if (dy > 8 && (window.scrollY || 0) <= 0) {
          pullingActive = true;
          mode = 'pulling';
          P.k = 900; P.c = 50;
          wrap.classList.add('is-active');
          pill.textContent = 'Kéo để làm mới';
          wake();
        } else {
          return;
        }
      }

      if (pullingActive) {
        if (e.cancelable) e.preventDefault();
        P.t = rubber(dy);
        var over = P.t >= TH;
        if (over && !armed) {
          armed = true;
          DS.v += 4;
          pill.textContent = 'Thả để tải lại';
          if (navigator.vibrate) { try { navigator.vibrate(10); } catch (err) {} }
        } else if (!over && armed) {
          armed = false;
          pill.textContent = 'Kéo để làm mới';
        }
      }
    }, { passive: false });

    function endPull() {
      if (!tracking && !pullingActive) return;
      tracking = false;
      if (!pullingActive) return;
      pullingActive = false;

      if (P.t >= TH) {
        mode = 'loading';
        P.k = 260; P.c = 20;
        P.t = HOLD;
        pill.textContent = 'Đang cập nhật…';
        wake();
        setTimeout(function () {
          window.location.reload();
        }, 620);
      } else {
        mode = 'idle';
        P.k = 260; P.c = 20;
        P.t = 0;
        wake();
      }
    }

    document.addEventListener('touchend', endPull, { passive: true });
    document.addEventListener('touchcancel', endPull, { passive: true });
  }

  // 28. Loading > Success (DesignBookmark Motion) — .db-loading-btn
  function initLoadingSuccessButtons() {
    var btns = document.querySelectorAll('.db-loading-btn');
    if (!btns.length) return;

    var eng = _springEngine;
    var TICK_LEN = 22;

    btns.forEach(function (btn) {
      if (btn.dataset.dbLsBound) return;
      btn.dataset.dbLsBound = '1';

      if (!btn.querySelector('.db-ls-txt')) {
        var txtWrap = document.createElement('span');
        txtWrap.className = 'db-ls-txt';
        while (btn.firstChild) {
          txtWrap.appendChild(btn.firstChild);
        }
        btn.appendChild(txtWrap);
      }

      var spinEl = btn.querySelector('.db-ls-spin');
      if (!spinEl) {
        spinEl = document.createElement('span');
        spinEl.className = 'db-ls-spin';
        spinEl.setAttribute('aria-hidden', 'true');
        btn.appendChild(spinEl);
      }

      var doneEl = btn.querySelector('.db-ls-done');
      if (!doneEl) {
        var doneLabel = btn.dataset.dbDoneText || 'Hoàn Tất';
        doneEl = document.createElement('span');
        doneEl.className = 'db-ls-done';
        doneEl.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
        var doneTextEl = document.createElement('b');
        doneTextEl.textContent = doneLabel;
        doneEl.appendChild(doneTextEl);
        btn.appendChild(doneEl);
      }

      var txtEl = btn.querySelector('.db-ls-txt');
      var tickPath = doneEl.querySelector('path');
      if (tickPath) tickPath.style.strokeDasharray = TICK_LEN;

      var origInlineWidth = btn.style.width || '';
      var origInlineDisplay = btn.style.display || '';
      var state = 'idle';
      var rot = 0;
      var baseW = 0;
      var unreg = null;

      var W = eng.S(0, 300, 22);
      var T = eng.S(1, 400, 30);
      var P = eng.S(0, 300, 28);
      var D = eng.S(0, 220, 20);
      var K = eng.S(0, 120, 20);

      var comp = {
        frame: function (dt) {
          rot += dt * 360 * 1.4;
          [W, T, P, D, K].forEach(function (s) { eng.step(s, dt); });
        },
        render: function () {
          if (state !== 'idle' || !eng.isSettled(W, 0.4)) {
            btn.style.width = Math.max(32, W.x).toFixed(2) + 'px';
          } else {
            btn.style.width = origInlineWidth;
            btn.style.display = origInlineDisplay;
          }
          txtEl.style.opacity = eng.clamp(T.x, 0, 1).toFixed(3);
          txtEl.style.transform = 'translateY(' + ((1 - T.x) * 14).toFixed(2) + 'px)';
          spinEl.style.opacity = eng.clamp(P.x, 0, 1).toFixed(3);
          spinEl.style.transform = 'rotate(' + (rot % 360).toFixed(1) + 'deg) scale(' + (0.6 + 0.4 * eng.clamp(P.x, 0, 1.2)).toFixed(3) + ')';
          doneEl.style.opacity = eng.clamp(D.x, 0, 1).toFixed(3);
          doneEl.style.transform = 'translateY(' + ((1 - D.x) * 12).toFixed(2) + 'px)';
          if (tickPath) {
            tickPath.style.strokeDashoffset = (TICK_LEN * (1 - eng.clamp(K.x, 0, 1))).toFixed(2);
          }

          if (state === 'idle' && eng.isSettled(W, 0.4) && eng.isSettled(T, 0.02) && eng.isSettled(P, 0.02) && eng.isSettled(D, 0.02)) {
            btn.style.width = origInlineWidth;
            btn.style.display = origInlineDisplay;
            if (unreg) { unreg(); unreg = null; }
          }
        }
      };

      function wake() {
        if (!unreg) unreg = eng.register(comp);
      }

      function startLoading() {
        if (state === 'load') return;
        baseW = Math.max(40, btn.offsetWidth);
        var circleW = Math.max(32, Math.min(btn.offsetHeight || 44, baseW));
        state = 'load';
        btn.classList.remove('is-done');
        btn.classList.add('is-loading');

        if (origInlineWidth === '100%') {
          btn.style.display = 'flex';
        }
        W.x = baseW;
        W.v = 0;
        W.t = circleW;
        T.t = 0;
        P.t = 1;
        D.t = 0;
        K.t = 0;
        wake();
      }

      function markDone(doneText) {
        if (doneText) {
          var b = doneEl.querySelector('b');
          if (b) b.textContent = doneText;
        }
        state = 'done';
        btn.classList.remove('is-loading');
        btn.classList.add('is-done');
        var targetW = Math.max(118, Math.min(baseW || 160, 180));
        W.t = targetW;
        P.t = 0;
        D.t = 1;
        K.x = 0;
        setTimeout(function () {
          if (state === 'done') K.t = 1;
        }, 120);
        wake();
      }

      function resetIdle() {
        state = 'idle';
        btn.classList.remove('is-loading', 'is-done');
        W.t = baseW || btn.offsetWidth;
        D.t = 0;
        P.t = 0;
        K.t = 0;
        setTimeout(function () {
          if (state === 'idle') T.t = 1;
        }, 80);
        wake();
      }

      btn._dbLoadingStart = startLoading;
      btn._dbLoadingDone = markDone;
      btn._dbLoadingReset = resetIdle;

      var form = btn.closest('form');
      if (form) {
        form.addEventListener('submit', function (e) {
          if (e.defaultPrevented || btn.disabled || state === 'load') return;
          if (e.submitter && e.submitter !== btn) return;
          if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;
          startLoading();
        });
      }

      window.addEventListener('pageshow', function (ev) {
        if (ev.persisted || state !== 'idle') {
          resetIdle();
        }
      });
    });
  }

  // 29. Dynamic Menu (DesignBookmark Motion) — Mobile Nav, Admin Mobile & Concierge
  function initDynamicMenus() {
    var eng = _springEngine;

    function createDynamicMenu(opts) {
      var anchor = document.createElement('div');
      anchor.className = 'db-dyn-anchor ' + (opts.anchorClass || '');

      var menu = document.createElement('div');
      menu.className = 'db-dyn-menu';

      var head = document.createElement('button');
      head.type = 'button';
      head.className = 'db-dyn-head';
      head.setAttribute('aria-expanded', 'false');
      head.innerHTML = '<span class="db-dyn-brand">' + opts.label + '</span>'
        + '<span class="db-dyn-tog" aria-hidden="true"><i></i><i></i></span>';

      var ul = document.createElement('ul');
      ul.className = 'db-dyn-links';

      var lis = [];
      (opts.items || []).forEach(function (item) {
        var li = document.createElement('li');
        if (item.active) li.className = 'is-active';

        var ctrl = document.createElement(item.onClick ? 'button' : 'a');
        if (item.onClick) {
          ctrl.type = 'button';
          ctrl.addEventListener('click', function () {
            setOpen(false);
            item.onClick();
          });
        } else {
          ctrl.href = item.href || '#';
        }
        var badgeHtml = item.badge ? '<span class="db-dyn-badge">' + item.badge + '</span>' : '';
        ctrl.innerHTML = '<span>' + item.text + '</span>' + badgeHtml;
        li.appendChild(ctrl);
        ul.appendChild(li);
        lis.push({ el: li, s: eng.S(0, 260, 22) });
      });

      menu.appendChild(head);
      menu.appendChild(ul);
      anchor.appendChild(menu);

      var b1 = head.querySelectorAll('.db-dyn-tog i')[0];
      var b2 = head.querySelectorAll('.db-dyn-tog i')[1];
      var BASE_W = 118;
      var BASE_H = 42;
      var ROW_H = 42;
      var W = eng.S(BASE_W, 320, 26);
      var H = eng.S(BASE_H, 240, 22);
      var X = eng.S(0, 380, 24);
      var open = false;
      var unreg = null;
      var timers = [];

      function getOpenW() {
        return Math.min(286, Math.max(220, window.innerWidth - 28));
      }

      var comp = {
        frame: function (dt) {
          [W, H, X].forEach(function (s) { eng.step(s, dt); });
          lis.forEach(function (l) { eng.step(l.s, dt); });
        },
        render: function () {
          menu.style.width = W.x.toFixed(2) + 'px';
          menu.style.height = H.x.toFixed(2) + 'px';
          var x = eng.clamp(X.x, -0.1, 1.1);
          menu.style.borderRadius = (21 - 3 * eng.clamp(x, 0, 1)).toFixed(2) + 'px';
          b1.style.transform = 'translateY(' + (-3.5 * (1 - x)).toFixed(2) + 'px) rotate(' + (45 * x).toFixed(2) + 'deg)';
          b2.style.transform = 'translateY(' + (3.5 * (1 - x)).toFixed(2) + 'px) rotate(' + (-45 * x).toFixed(2) + 'deg)';
          lis.forEach(function (l) {
            l.el.style.opacity = eng.clamp(l.s.x, 0, 1).toFixed(3);
            l.el.style.transform = 'translateY(' + ((1 - l.s.x) * 16).toFixed(2) + 'px)';
          });

          if (!open && eng.isSettled(W, 0.3) && eng.isSettled(H, 0.3) && eng.isSettled(X, 0.01)
            && lis.every(function (l) { return eng.isSettled(l.s, 0.01); })) {
            if (unreg) { unreg(); unreg = null; }
          }
        }
      };

      function wake() {
        if (!unreg) unreg = eng.register(comp);
      }

      function setOpen(o) {
        if (o === open) return;
        open = o;
        timers.forEach(function (id) { clearTimeout(id); });
        timers = [];
        head.setAttribute('aria-expanded', String(o));
        menu.classList.toggle('is-open', o);
        W.t = o ? getOpenW() : BASE_W;
        H.t = o ? (BASE_H + 6 + lis.length * ROW_H + 10) : BASE_H;
        X.t = o ? 1 : 0;
        lis.forEach(function (l, i) {
          var delay = o ? (70 + i * 42) : ((lis.length - 1 - i) * 26);
          timers.push(setTimeout(function () {
            l.s.t = open ? 1 : 0;
            wake();
          }, delay));
        });
        wake();
      }

      head.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(!open);
      });

      document.addEventListener('pointerdown', function (e) {
        if (open && !anchor.contains(e.target)) {
          setOpen(false);
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && open) {
          setOpen(false);
        }
      });

      comp.render();
      return anchor;
    }

    var liveRoomCount = parseInt((document.body && document.body.dataset ? document.body.dataset.roomCount : '') || '0', 10) || 0;

    // 1) Menu Mobile Trang Khách Hàng
    var mobileBtn = document.getElementById('mobileMenuBtn');
    var mainNavLinks = document.querySelectorAll('.main-nav ul li a');
    if (mobileBtn && mainNavLinks.length && !document.querySelector('.db-dyn-anchor--header')) {
      var navItems = [];
      mainNavLinks.forEach(function (a) {
        var text = (a.textContent || '').trim();
        var badge = '';
        if (a.getAttribute('href') === 'rooms.php' && liveRoomCount > 0) badge = liveRoomCount + ' phòng';
        navItems.push({
          text: text,
          href: a.getAttribute('href'),
          active: a.classList.contains('active'),
          badge: badge
        });
      });
      var mobileCmd = document.getElementById('mobileCmdTrigger');
      if (mobileCmd) {
        navItems.push({
          text: 'Tìm Kiếm Nhanh',
          badge: 'Ctrl+K',
          onClick: function () { mobileCmd.click(); }
        });
      }
      var headerMenu = createDynamicMenu({
        anchorClass: 'db-dyn-anchor--header',
        label: 'Menu',
        items: navItems
      });
      mobileBtn.parentNode.insertBefore(headerMenu, mobileBtn);
      document.body.classList.add('db-has-dyn-nav');
    }

    // 2) Menu Mobile Trang Admin
    var adminBtn = document.getElementById('adminMobileMenuBtn');
    var adminNavLinks = document.querySelectorAll('#adminSidebar nav a, #adminSidebar .admin-menu-list a');
    if (adminBtn && adminNavLinks.length && !document.querySelector('.db-dyn-anchor--admin')) {
      var adminItems = [];
      adminNavLinks.forEach(function (a) {
        var spanEl = a.querySelector('.admin-menu-label') || a.querySelector('span:not(.admin-menu-icon)');
        var text = spanEl ? spanEl.textContent.trim() : a.textContent.trim();
        var badgeEl = a.querySelector('.badge, .nav-badge');
        adminItems.push({
          text: text,
          href: a.getAttribute('href'),
          active: a.classList.contains('active'),
          badge: badgeEl ? badgeEl.textContent.trim() : ''
        });
      });
      var adminMenu = createDynamicMenu({
        anchorClass: 'db-dyn-anchor--admin',
        label: 'Quản Trị',
        items: adminItems
      });
      adminBtn.parentNode.insertBefore(adminMenu, adminBtn);
      document.body.classList.add('db-has-dyn-admin');
    }

    // 3) Floating Concierge Pill cho Trang Khách Hàng
    if (document.querySelector('.site-header') && !document.querySelector('.db-dyn-anchor--concierge')) {
      var conciergeItems = [
        { text: 'Chọn Phòng Ngay', href: 'rooms.php', badge: liveRoomCount > 0 ? String(liveRoomCount) : '' },
        { text: 'Tra Cứu Kỳ Nghỉ', href: 'check-booking.php' },
        { text: 'Gửi Yêu Cầu', href: 'contact.php', badge: '24/7' },
        { text: 'Hotline 1900 6868', href: 'tel:19006868' }
      ];
      var conciergeMenu = createDynamicMenu({
        anchorClass: 'db-dyn-anchor--concierge',
        label: 'Hỗ Trợ',
        items: conciergeItems
      });
      document.body.appendChild(conciergeMenu);

      var heroDock = document.querySelector('.hero-search-dock');
      if (heroDock) {
        var syncConciergeVisibility = function () {
          var rect = heroDock.getBoundingClientRect();
          var overlapsHeroDock = rect.bottom > (window.innerHeight - 92) && rect.top < window.innerHeight;
          conciergeMenu.classList.toggle('is-hero-hidden', overlapsHeroDock);
        };
        window.addEventListener('scroll', syncConciergeVisibility, { passive: true });
        window.addEventListener('resize', syncConciergeVisibility, { passive: true });
        syncConciergeVisibility();
      }
    }
  }

  // 30. Springy Input 2-Step Login & Live Duplicate Check (admin/login.php)
  function initAuthSpringLogin() {
    var loginForm = document.getElementById('login-form');
    var field = document.getElementById('dbSiField');
    var input = document.getElementById('auth-identifier');
    var layer = document.getElementById('dbSiLayer');
    var caret = document.getElementById('dbSiCaret');
    var label = document.getElementById('dbSiLabel');
    var nextBtn = document.getElementById('login-next-btn');
    var errEl = document.getElementById('login-step1-err');
    var step1 = document.getElementById('login-step-1');
    var step2 = document.getElementById('login-step-2');
    var idDisplay = document.getElementById('login-id-display');
    var changeBtn = document.getElementById('login-change-id-btn');
    var passInput = document.getElementById('auth-password');

    if (loginForm && field && input && layer && caret && label && nextBtn && step1 && step2) {
      var eng = _springEngine;

      function mountSpringyField(cfg) {
        var fEl = cfg.field;
        var inp = cfg.input;
        var lyr = cfg.layer;
        var car = cfg.caret;
        var lbl = cfg.label;
        var isMask = Boolean(cfg.isPassword);

        var C = eng.S(0, 700, 32);
        var LB = eng.S(inp.value ? 1 : 0, 420, 26);
        var shake = eng.S(0, 700, 10);
        var spans = [];
        var prev = '';
        var scrollX = 0;
        var lastMove = 0;
        var focused = false;

        function glyph(ch) {
          if (isMask && inp.type === 'password') return '•';
          return ch === ' ' ? '\u00A0' : ch;
        }

        function refreshMask() {
          var v = inp.value;
          for (var i = 0; i < spans.length && i < v.length; i++) {
            spans[i].textContent = glyph(v[i]);
          }
        }

        function syncText() {
          var next = inp.value;
          if (next === prev) return;
          var a = 0;
          while (a < prev.length && a < next.length && prev[a] === next[a]) a++;
          var b = 0;
          while (b < prev.length - a && b < next.length - a && prev[prev.length - 1 - b] === next[next.length - 1 - b]) b++;

          var gone = spans.splice(a, prev.length - a - b);
          gone.forEach(function (s) {
            s.style.left = s.offsetLeft + 'px';
            s.classList.remove('in', 'nope');
            s.classList.add('out');
            setTimeout(function () { if (s.parentNode) s.remove(); }, 320);
          });

          var ins = next.slice(a, next.length - b);
          var ref = spans[a] || null;
          var fresh = [];
          for (var i = 0; i < ins.length; i++) {
            var s = document.createElement('span');
            s.className = 'db-si-ch in';
            s.textContent = glyph(ins[i]);
            s.style.setProperty('--d', Math.min(i, 24) * 16 + 'ms');
            lyr.insertBefore(s, ref);
            fresh.push(s);
          }
          Array.prototype.splice.apply(spans, [a, 0].concat(fresh));
          prev = next;
          lastMove = performance.now();
          fEl.classList.remove('is-err');
          if (cfg.onChange) cfg.onChange(next);
        }

        function caretTarget() {
          var i = (inp.selectionEnd !== null && inp.selectionEnd !== undefined) ? inp.selectionEnd : spans.length;
          if (!spans.length) return 0;
          if (i < spans.length) return spans[i].offsetLeft;
          var lastSpan = spans[spans.length - 1];
          return lastSpan.offsetLeft + lastSpan.offsetWidth;
        }

        function triggerError() {
          fEl.classList.add('is-err');
          spans.forEach(function (s, i) {
            s.classList.remove('in', 'nope');
            void s.offsetWidth;
            s.style.setProperty('--d', (i * 14) + 'ms');
            s.classList.add('nope');
          });
          shake.v += 420;
          inp.focus();
        }

        var unreg = null;
        var blinkTimer = null;

        var comp = {
          frame: function (dt) {
            C.t = caretTarget();
            LB.t = (focused || inp.value) ? 1 : 0;
            eng.step(C, dt);
            eng.step(LB, dt);
            eng.step(shake, dt);
          },
          render: function () {
            var boxW = lyr.parentElement.clientWidth || 200;
            var want = Math.max(0, C.t - boxW + 6);
            scrollX += (want - scrollX) * 0.25;
            if (Math.abs(want - scrollX) < 0.3) scrollX = want;
            lyr.style.transform = 'translateX(' + (-scrollX).toFixed(2) + 'px)';
            inp.scrollLeft = scrollX;

            var speed = Math.abs(C.v);
            var stretch = Math.min(speed / 80, 7);
            car.style.width = (2 + stretch).toFixed(2) + 'px';
            car.style.transform = 'translateX(' + (C.x - scrollX - (C.v > 0 ? stretch : 0)).toFixed(2) + 'px)';
            var idle = (performance.now() - lastMove > 550) && speed < 5;
            car.style.opacity = focused ? '1' : '0';
            car.classList.toggle('blink', focused && idle);

            var f = LB.x;
            lbl.style.transform = 'translateY(' + (-12 * f).toFixed(2) + 'px) scale(' + (1 - 0.26 * f).toFixed(4) + ')';
            fEl.style.transform = 'translateX(' + shake.x.toFixed(2) + 'px)';

            var settled = eng.isSettled(C, 0.1) && eng.isSettled(LB, 0.01) && eng.isSettled(shake, 0.1) && Math.abs(want - scrollX) < 0.3;
            if (settled && (!focused || idle)) {
              if (unreg) {
                unreg();
                unreg = null;
              }
            }
          }
        };

        function wake() {
          clearTimeout(blinkTimer);
          if (focused) {
            blinkTimer = setTimeout(function () {
              if (focused && (performance.now() - lastMove > 540)) {
                car.classList.add('blink');
              }
            }, 560);
          }
          if (!unreg) unreg = eng.register(comp);
        }

        function triggerErrorWithWake() {
          triggerError();
          lastMove = performance.now();
          wake();
        }

        syncText();
        comp.render();
        inp.addEventListener('input', function () { syncText(); wake(); });
        inp.addEventListener('focus', function () { focused = true; lastMove = performance.now(); fEl.classList.add('is-focus'); wake(); });
        inp.addEventListener('blur', function () { focused = false; clearTimeout(blinkTimer); car.classList.remove('blink'); fEl.classList.remove('is-focus'); wake(); });
        ['keydown', 'keyup', 'click', 'select'].forEach(function (ev) {
          inp.addEventListener(ev, function () { lastMove = performance.now(); car.classList.remove('blink'); wake(); });
        });

        return { triggerError: triggerErrorWithWake, refreshMask: refreshMask };
      }

      var checking = false;
      var idSpringy = mountSpringyField({
        field: field,
        input: input,
        layer: layer,
        caret: caret,
        label: label,
        onChange: function (next) {
          if (errEl) errEl.textContent = '';
          nextBtn.classList.toggle('is-idle', !next.trim());
        }
      });

      var passField = document.getElementById('dbSiPassField');
      var passLayer = document.getElementById('dbSiPassLayer');
      var passCaret = document.getElementById('dbSiPassCaret');
      var passLabel = document.getElementById('dbSiPassLabel');
      var passEye = document.getElementById('dbSiPassEye');
      var passSpringy = null;
      if (passField && passInput && passLayer && passCaret && passLabel) {
        passSpringy = mountSpringyField({
          field: passField,
          input: passInput,
          layer: passLayer,
          caret: passCaret,
          label: passLabel,
          isPassword: true
        });
        if (passEye) {
          passEye.addEventListener('click', function () {
            setTimeout(function () { passSpringy.refreshMask(); }, 0);
          });
        }
      }

      function triggerError(msg) {
        if (errEl) errEl.textContent = msg;
        idSpringy.triggerError();
      }

      function validateClientIdentifier(val) {
        if (!val) return 'Vui lòng nhập tài khoản, email hoặc số điện thoại!';
        if (val.indexOf('@') !== -1) {
          if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) {
            return 'Địa chỉ email không đúng định dạng!';
          }
        } else if (/^[\d+\s.()-]+$/.test(val)) {
          var norm = val.replace(/[\s.\-()]+/g, '');
          if (norm.indexOf('+84') === 0) {
            norm = '0' + norm.slice(3);
          } else if (norm.indexOf('84') === 0 && norm.length >= 11) {
            norm = '0' + norm.slice(2);
          }
          if (!/^0\d{9,10}$/.test(norm)) {
            return 'Số điện thoại không hợp lệ (10–11 số, đầu 0 hoặc +84)!';
          }
        } else if (!/^[a-zA-Z0-9_.-]{3,50}$/.test(val)) {
          return 'Tên tài khoản phải từ 3 ký tự, không chứa khoảng trắng hay ký tự đặc biệt!';
        }
        return '';
      }

      function goToStep2(displayVal) {
        if (idDisplay) idDisplay.textContent = displayVal;
        step1.style.display = 'none';
        step2.style.display = 'block';
        if (passInput) {
          setTimeout(function () { passInput.focus(); }, 60);
        }
      }

      function goToStep1() {
        step2.style.display = 'none';
        step1.style.display = 'block';
        field.classList.remove('is-err');
        if (errEl) errEl.textContent = '';
        setTimeout(function () { input.focus(); }, 40);
      }

      function handleNext() {
        if (checking) return;
        var val = input.value.trim();
        var clientErr = validateClientIdentifier(val);
        if (clientErr) {
          triggerError(clientErr);
          return;
        }
        checking = true;
        nextBtn.classList.add('is-busy');

        fetch('../api/auth_check.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ mode: 'login_identifier', identifier: val })
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data && data.ok) {
              goToStep2(data.display || val);
            } else {
              triggerError((data && data.message) ? data.message : 'Không tìm thấy tài khoản trong hệ thống!');
            }
          })
          .catch(function () {
            triggerError('Không thể kết nối máy chủ kiểm tra tài khoản. Vui lòng thử lại!');
          })
          .finally(function () {
            checking = false;
            nextBtn.classList.remove('is-busy');
          });
      }

      input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          handleNext();
        }
      });
      nextBtn.addEventListener('click', handleNext);
      if (changeBtn) {
        changeBtn.addEventListener('click', goToStep1);
      }

      loginForm.addEventListener('submit', function (e) {
        if (step1.style.display !== 'none') {
          e.preventDefault();
          handleNext();
        }
      });
    }

    // Live duplicate check on Register tab
    var regPane = document.getElementById('register-pane');
    var regForm = regPane ? regPane.querySelector('form') : null;
    var regPhone = document.getElementById('reg-phone');
    var regEmail = document.getElementById('reg-email');
    var regPhoneErr = document.getElementById('reg-phone-err');
    var regEmailErr = document.getElementById('reg-email-err');

    function bindRegCheck(inp, errBox, fieldName) {
      if (!inp || !errBox) return;
      var lastCheckedVal = '';
      var hasError = false;

      function runCheck(cb) {
        var val = inp.value.trim();
        if (!val) {
          hasError = false;
          errBox.textContent = '';
          if (cb) cb(true);
          return;
        }
        if (val === lastCheckedVal) {
          if (cb) cb(!hasError);
          return;
        }
        lastCheckedVal = val;
        fetch('../api/auth_check.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ mode: 'register_check', field: fieldName, value: val })
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data && data.ok) {
              hasError = false;
              errBox.textContent = '';
              inp.style.borderColor = '';
            } else {
              hasError = true;
              errBox.textContent = (data && data.message) ? data.message : 'Thông tin đã tồn tại hoặc không hợp lệ!';
              inp.style.borderColor = '#dc2626';
            }
            if (cb) cb(!hasError);
          })
          .catch(function () {
            if (cb) cb(true);
          });
      }

      inp.addEventListener('blur', function () { runCheck(); });
      inp.addEventListener('input', function () {
        lastCheckedVal = '';
        hasError = false;
        errBox.textContent = '';
        inp.style.borderColor = '';
      });
      inp._dbCheckDup = function () { return hasError; };
      inp._dbEnsureChecked = function () {
        return new Promise(function (resolve) { runCheck(resolve); });
      };
    }

    bindRegCheck(regPhone, regPhoneErr, 'phone');
    bindRegCheck(regEmail, regEmailErr, 'email');

    if (regForm) {
      var regVerifiedBypass = false;
      var regSubmitBtn = regForm.querySelector('button[type="submit"]');
      regForm.addEventListener('submit', function (e) {
        if (regVerifiedBypass) return;
        if (typeof regForm.checkValidity === 'function' && !regForm.checkValidity()) return;

        if (regPhone && regPhone._dbCheckDup && regPhone._dbCheckDup()) {
          e.preventDefault();
          regPhone.focus();
          return;
        }
        if (regEmail && regEmail._dbCheckDup && regEmail._dbCheckDup()) {
          e.preventDefault();
          regEmail.focus();
          return;
        }

        if ((regPhone && regPhone._dbEnsureChecked) || (regEmail && regEmail._dbEnsureChecked)) {
          e.preventDefault();
          if (regSubmitBtn && typeof regSubmitBtn._dbLoadingStart === 'function') {
            regSubmitBtn._dbLoadingStart();
          }
          Promise.all([
            regPhone && regPhone._dbEnsureChecked ? regPhone._dbEnsureChecked() : Promise.resolve(true),
            regEmail && regEmail._dbEnsureChecked ? regEmail._dbEnsureChecked() : Promise.resolve(true)
          ]).then(function (results) {
            if (!results[0]) {
              if (regSubmitBtn && typeof regSubmitBtn._dbLoadingReset === 'function') regSubmitBtn._dbLoadingReset();
              if (regPhone) regPhone.focus();
              return;
            }
            if (!results[1]) {
              if (regSubmitBtn && typeof regSubmitBtn._dbLoadingReset === 'function') regSubmitBtn._dbLoadingReset();
              if (regEmail) regEmail.focus();
              return;
            }
            regVerifiedBypass = true;
            regForm.submit();
          });
        }
      });
    }
  }

  // 31. Top Navigation Loading Bar (Slow-Network Feedback)
  function initTopNavigationLoader() {
    if (prefersReducedMotion || document.querySelector('.db-top-loader')) return;

    var bar = document.createElement('div');
    bar.className = 'db-top-loader';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    var trickleTimer = null;
    var val = 0;

    function startBar() {
      clearInterval(trickleTimer);
      val = 0.25;
      bar.classList.add('is-active');
      bar.style.transform = 'scaleX(' + val + ')';
      trickleTimer = setInterval(function () {
        if (val < 0.88) {
          val += (0.9 - val) * 0.14;
          bar.style.transform = 'scaleX(' + val.toFixed(3) + ')';
        }
      }, 280);
    }

    function resetBar() {
      clearInterval(trickleTimer);
      bar.classList.remove('is-active');
      val = 0;
      bar.style.transform = 'scaleX(0)';
    }

    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var link = e.target.closest('a[href]');
      if (!link) return;
      var href = (link.getAttribute('href') || '').trim();
      if (!href || href.charAt(0) === '#' || link.target === '_blank' || link.hasAttribute('download')) return;
      if (/^(javascript:|mailto:|tel:)/i.test(href)) return;
      startBar();
    });

    document.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var form = e.target;
      if (form && String(form.method || 'GET').toUpperCase() === 'GET') {
        startBar();
      }
    });

    window.addEventListener('pageshow', resetBar);
  }

  // 32. Dynamic Island Toast (Admin Flash + Global Notifications)
  var _islandToastTimer = null;
  function showDynamicToast(message, type) {
    if (!message) return;
    var host = document.querySelector('.db-island-toast-host');
    if (!host) {
      host = document.createElement('div');
      host.className = 'db-island-toast-host';
      host.setAttribute('aria-live', 'polite');
      document.body.appendChild(host);
    }
    host.innerHTML = '';
    clearTimeout(_islandToastTimer);

    var kind = (type === 'error' || type === 'warning') ? type : 'success';
    var iconSvg = kind === 'error'
      ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
      : (kind === 'warning'
        ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
        : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>');

    var toast = document.createElement('div');
    toast.className = 'db-island-toast is-' + kind;
    toast.innerHTML = '<span class="db-island-ico" aria-hidden="true">' + iconSvg + '</span><span class="db-island-msg"></span>';
    toast.querySelector('.db-island-msg').textContent = String(message);
    host.appendChild(toast);

    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        toast.classList.add('is-open');
      });
    });

    function closeToast() {
      clearTimeout(_islandToastTimer);
      toast.classList.remove('is-open');
      setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 280);
    }

    toast.addEventListener('click', closeToast);
    toast.addEventListener('mouseenter', function () { clearTimeout(_islandToastTimer); });
    toast.addEventListener('mouseleave', function () {
      _islandToastTimer = setTimeout(closeToast, 2600);
    });
    _islandToastTimer = setTimeout(closeToast, 4400);
  }

  function initAdminDynamicIslandToast() {
    var banners = document.querySelectorAll('.admin-flash-banner');
    if (!banners.length) return;
    banners.forEach(function (b, idx) {
      var textEl = b.querySelector('span') || b;
      var msg = (textEl.textContent || '').trim();
      var kind = b.classList.contains('admin-flash-error') ? 'error' : (b.classList.contains('admin-flash-warning') ? 'warning' : 'success');
      if (msg) {
        b.style.display = 'none';
        setTimeout(function () {
          showDynamicToast(msg, kind);
        }, idx * 250);
      }
    });
  }

  window.DBMotion = window.DBMotion || {};
  window.DBMotion.toast = showDynamicToast;

  // 33. Heart Pop Save Room & Dynamic Island Compare Tray (rooms.php, index.php)
  function initRoomFavoritesAndCompare() {
    var cards = document.querySelectorAll('.room-card, .home-room-card');
    if (!cards.length) return;

    var STORAGE_KEY = 'gh_compare_rooms_v1';
    function loadSaved() {
      try {
        var raw = localStorage.getItem(STORAGE_KEY);
        var arr = raw ? JSON.parse(raw) : [];
        return Array.isArray(arr) ? arr.slice(0, 3) : [];
      } catch (e) {
        return [];
      }
    }
    function writeSaved(arr) {
      try { localStorage.setItem(STORAGE_KEY, JSON.stringify(arr.slice(0, 3))); } catch (e) {}
    }

    var saved = loadSaved();

    function extractCardData(card) {
      var id = String(card.getAttribute('data-id') || '').trim();
      var titleEl = card.querySelector('.room-card-title, .home-room-title');
      var imgEl = card.querySelector('.room-card-img, .home-room-img');
      var metaEl = card.querySelector('.room-card-meta, .home-room-features');
      var priceEl = card.querySelector('.room-card-price, .home-room-price');
      var url = card.getAttribute('data-detail-url') || ('room-detail.php?id=' + encodeURIComponent(id));
      return {
        id: id,
        title: titleEl ? titleEl.textContent.trim() : 'Phòng nghỉ',
        img: imgEl ? imgEl.getAttribute('src') : '',
        meta: metaEl ? metaEl.textContent.replace(/\s+/g, ' ').trim() : '',
        priceText: priceEl ? priceEl.textContent.replace(/\s+/g, ' ').trim() : '',
        url: url
      };
    }

    var island = document.createElement('div');
    island.className = 'db-cmp-island';
    island.innerHTML = ''
      + '<div class="db-cmp-avatars"></div>'
      + '<span class="db-cmp-label"></span>'
      + '<button type="button" class="db-cmp-open-btn">So Sánh</button>'
      + '<button type="button" class="db-cmp-clear-btn" aria-label="Xóa danh sách so sánh">&times;</button>';
    document.body.appendChild(island);

    var modalOverlay = document.createElement('div');
    modalOverlay.className = 'db-cmp-modal-overlay';
    modalOverlay.setAttribute('role', 'dialog');
    modalOverlay.setAttribute('aria-modal', 'true');
    modalOverlay.setAttribute('aria-label', 'So sánh phòng nghỉ');
    modalOverlay.innerHTML = ''
      + '<div class="db-cmp-sheet">'
      +   '<div class="db-cmp-sheet-head">'
      +     '<h3>So Sánh Phòng Đã Lưu</h3>'
      +     '<button type="button" class="btn btn-outline db-cmp-close-btn" style="padding: 6px 14px; font-size: 13px;">Đóng</button>'
      +   '</div>'
      +   '<div class="db-cmp-grid"></div>'
      + '</div>';
    document.body.appendChild(modalOverlay);

    var avatarsEl = island.querySelector('.db-cmp-avatars');
    var labelEl = island.querySelector('.db-cmp-label');
    var openBtn = island.querySelector('.db-cmp-open-btn');
    var clearBtn = island.querySelector('.db-cmp-clear-btn');
    var gridEl = modalOverlay.querySelector('.db-cmp-grid');
    var closeModalBtn = modalOverlay.querySelector('.db-cmp-close-btn');

    function syncAllUI() {
      var savedMap = Object.create(null);
      saved.forEach(function (item) { savedMap[item.id] = true; });

      document.querySelectorAll('.db-fav-btn[data-room-id]').forEach(function (btn) {
        var on = !!savedMap[btn.getAttribute('data-room-id')];
        btn.classList.toggle('is-saved', on);
        btn.setAttribute('aria-pressed', String(on));
      });

      if (saved.length > 0) {
        avatarsEl.innerHTML = '';
        saved.forEach(function (item) {
          var im = document.createElement('img');
          im.src = item.img;
          im.alt = item.title;
          avatarsEl.appendChild(im);
        });
        labelEl.textContent = (window.innerWidth <= 640 ? '' : 'Đã lưu ') + saved.length + '/3';
        island.classList.add('is-visible');
      } else {
        island.classList.remove('is-visible');
        modalOverlay.classList.remove('is-open');
      }

      if (modalOverlay.classList.contains('is-open')) {
        renderCompareSheet();
      }
    }

    function renderCompareSheet() {
      gridEl.innerHTML = '';
      saved.forEach(function (item) {
        var col = document.createElement('div');
        col.className = 'db-cmp-col';
        var bookUrl = 'booking.php?room_id=' + encodeURIComponent(item.id);
        col.innerHTML = ''
          + '<img src="" alt="">'
          + '<h4></h4>'
          + '<div class="db-cmp-col-price"></div>'
          + '<div class="db-cmp-col-meta"></div>'
          + '<div class="db-cmp-col-actions">'
          +   '<a class="btn btn-gold" href="' + bookUrl + '">Đặt Ngay</a>'
          +   '<button type="button" class="btn btn-outline db-cmp-remove-one">Bỏ</button>'
          + '</div>';
        col.querySelector('img').src = item.img;
        col.querySelector('img').alt = item.title;
        col.querySelector('h4').textContent = item.title;
        col.querySelector('.db-cmp-col-price').textContent = item.priceText;
        col.querySelector('.db-cmp-col-meta').textContent = item.meta;
        col.querySelector('.db-cmp-remove-one').addEventListener('click', function () {
          saved = saved.filter(function (x) { return x.id !== item.id; });
          writeSaved(saved);
          syncAllUI();
        });
        gridEl.appendChild(col);
      });
    }

    openBtn.addEventListener('click', function () {
      renderCompareSheet();
      modalOverlay.classList.add('is-open');
    });
    closeModalBtn.addEventListener('click', function () {
      modalOverlay.classList.remove('is-open');
    });
    modalOverlay.addEventListener('click', function (e) {
      if (e.target === modalOverlay) modalOverlay.classList.remove('is-open');
    });
    clearBtn.addEventListener('click', function () {
      saved = [];
      writeSaved(saved);
      syncAllUI();
    });

    cards.forEach(function (card) {
      var imgWrap = card.querySelector('.room-card-img-wrap, .home-room-img-wrap');
      var data = extractCardData(card);
      if (!imgWrap || !data.id || imgWrap.querySelector('.db-fav-btn')) return;

      var favBtn = document.createElement('button');
      favBtn.type = 'button';
      favBtn.className = 'db-fav-btn';
      favBtn.setAttribute('data-room-id', data.id);
      favBtn.setAttribute('aria-label', 'Lưu ' + data.title + ' để so sánh');
      favBtn.setAttribute('aria-pressed', 'false');
      favBtn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';

      favBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var curData = extractCardData(card);
        var exists = saved.some(function (x) { return x.id === curData.id; });
        if (exists) {
          saved = saved.filter(function (x) { return x.id !== curData.id; });
        } else {
          if (saved.length >= 3) {
            showDynamicToast('Chỉ lưu so sánh tối đa 3 phòng — hãy bỏ bớt 1 phòng trước.', 'warning');
            return;
          }
          saved.push(curData);
        }
        writeSaved(saved);
        syncAllUI();
      });

      imgWrap.appendChild(favBtn);
    });

    syncAllUI();
    window.addEventListener('resize', syncAllUI, { passive: true });
  }

  // 34. Offline ISO-18004 QR Code SVG Generator & 3D Ticket Flip (booking-success.php, check-booking.php)
  var generateQrSvg = (function () {
    var EXP = new Array(512), LOG = new Array(256);
    for (var i = 0, v = 1; i < 255; i++) {
      EXP[i] = v; EXP[i + 255] = v; LOG[v] = i;
      v = (v << 1) ^ (v & 128 ? 0x11d : 0);
    }
    function gfMul(a, b) {
      return (a === 0 || b === 0) ? 0 : EXP[LOG[a] + LOG[b]];
    }
    function rsPoly(ecLen) {
      var g = [1];
      for (var i = 0; i < ecLen; i++) {
        var next = new Array(g.length + 1).fill(0);
        for (var j = 0; j < g.length; j++) {
          next[j] ^= g[j];
          next[j + 1] ^= gfMul(g[j], EXP[i]);
        }
        g = next;
      }
      return g;
    }
    function rsEncode(data, ecLen) {
      var gen = rsPoly(ecLen);
      var res = data.slice().concat(new Array(ecLen).fill(0));
      for (var i = 0; i < data.length; i++) {
        var factor = res[i];
        if (factor !== 0) {
          for (var j = 0; j < gen.length; j++) res[i + j] ^= gfMul(gen[j], factor);
        }
      }
      return res.slice(data.length);
    }

    // Version 1 (21x21, 19 data, 7 ec) | Version 2 (25x25, 34 data, 10 ec) | Version 3 (29x29, 55 data, 15 ec) — ECC Level L
    var VERSIONS = [
      { v: 1, size: 21, cap: 17, dataCw: 19, ecCw: 7, align: [] },
      { v: 2, size: 25, cap: 32, dataCw: 34, ecCw: 10, align: [18] },
      { v: 3, size: 29, cap: 53, dataCw: 55, ecCw: 15, align: [22] }
    ];

    return function (text) {
      var bytes = [];
      for (var i = 0; i < text.length; i++) {
        var c = text.charCodeAt(i);
        bytes.push(c & 0xff);
      }
      var ver = VERSIONS[2];
      for (var vi = 0; vi < VERSIONS.length; vi++) {
        if (bytes.length <= VERSIONS[vi].cap) { ver = VERSIONS[vi]; break; }
      }
      if (bytes.length > ver.cap) bytes = bytes.slice(0, ver.cap);

      var bits = [];
      function pushBits(val, len) {
        for (var k = len - 1; k >= 0; k--) bits.push((val >> k) & 1);
      }
      pushBits(4, 4); // Byte mode
      pushBits(bytes.length, 8);
      bytes.forEach(function (b) { pushBits(b, 8); });
      var totalBits = ver.dataCw * 8;
      pushBits(0, Math.min(4, totalBits - bits.length));
      while (bits.length % 8 !== 0) bits.push(0);
      var pad = [0xec, 0x11], pi = 0;
      while (bits.length < totalBits) { pushBits(pad[pi++ % 2], 8); }

      var dataCw = [];
      for (var bi = 0; bi < bits.length; bi += 8) {
        var byteVal = 0;
        for (var k = 0; k < 8; k++) byteVal = (byteVal << 1) | bits[bi + k];
        dataCw.push(byteVal);
      }
      var allCw = dataCw.concat(rsEncode(dataCw, ver.ecCw));

      var N = ver.size;
      var mod = new Array(N * N).fill(null);
      var resv = new Array(N * N).fill(false);

      function setMod(r, c, val, isFunc) {
        if (r < 0 || r >= N || c < 0 || c >= N) return;
        mod[r * N + c] = val ? 1 : 0;
        if (isFunc) resv[r * N + c] = true;
      }
      function finder(r0, c0) {
        for (var dr = -1; dr <= 7; dr++) {
          for (var dc = -1; dc <= 7; dc++) {
            var r = r0 + dr, c = c0 + dc;
            if (r < 0 || r >= N || c < 0 || c >= N) continue;
            var inside = (dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6);
            var dark = inside && (dr === 0 || dr === 6 || dc === 0 || dc === 6 || (dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4));
            setMod(r, c, dark, true);
          }
        }
      }
      finder(0, 0);
      finder(0, N - 7);
      finder(N - 7, 0);

      for (var t = 8; t < N - 8; t++) {
        setMod(6, t, t % 2 === 0, true);
        setMod(t, 6, t % 2 === 0, true);
      }
      setMod(N - 8, 8, true, true); // Dark module

      if (ver.align.length) {
        var ac = ver.align[0];
        for (var ar = -2; ar <= 2; ar++) {
          for (var ad = -2; ad <= 2; ad++) {
            var adark = Math.max(Math.abs(ar), Math.abs(ad)) !== 1;
            setMod(ac + ar, ac + ad, adark, true);
          }
        }
      }

      // Reserve format info bits
      for (var fi = 0; fi <= 8; fi++) {
        if (!resv[8 * N + fi]) { setMod(8, fi, false, true); }
        if (!resv[fi * N + 8]) { setMod(fi, 8, false, true); }
      }
      for (var fj = 0; fj < 8; fj++) {
        setMod(8, N - 1 - fj, false, true);
        if (fj < 7) setMod(N - 1 - fj, 8, false, true);
      }

      // Place codewords zig-zag
      var cwBits = [];
      allCw.forEach(function (cw) {
        for (var k = 7; k >= 0; k--) cwBits.push((cw >> k) & 1);
      });
      var bitIdx = 0;
      var dir = -1;
      for (var col = N - 1; col >= 1; col -= 2) {
        if (col === 6) col--;
        for (var rowStep = 0; rowStep < N; rowStep++) {
          var row = dir < 0 ? (N - 1 - rowStep) : rowStep;
          for (var dc = 0; dc < 2; dc++) {
            var cc = col - dc;
            if (!resv[row * N + cc]) {
              var bit = bitIdx < cwBits.length ? cwBits[bitIdx++] : 0;
              // Mask 0: (row + col) % 2 === 0
              mod[row * N + cc] = bit ^ (((row + cc) % 2 === 0) ? 1 : 0);
            }
          }
        }
        dir = -dir;
      }

      // Format info for ECC-L (01) + Mask 0 (000) -> BCH = 111011111000100
      var fmtBits = [1, 1, 1, 0, 1, 1, 1, 1, 1, 0, 0, 0, 1, 0, 0];
      var c1 = [[8,0],[8,1],[8,2],[8,3],[8,4],[8,5],[8,7],[8,8],[7,8],[5,8],[4,8],[3,8],[2,8],[1,8],[0,8]];
      var c2 = [[N-1,8],[N-2,8],[N-3,8],[N-4,8],[N-5,8],[N-6,8],[N-7,8],[8,N-8],[8,N-7],[8,N-6],[8,N-5],[8,N-4],[8,N-3],[8,N-2],[8,N-1]];
      for (var k = 0; k < 15; k++) {
        mod[c1[k][0] * N + c1[k][1]] = fmtBits[k];
        mod[c2[k][0] * N + c2[k][1]] = fmtBits[k];
      }

      var paths = '';
      for (var r = 0; r < N; r++) {
        for (var c = 0; c < N; c++) {
          if (mod[r * N + c]) paths += 'M' + c + ',' + r + 'h1v1h-1z';
        }
      }
      return '<svg viewBox="-2 -2 ' + (N + 4) + ' ' + (N + 4) + '" shape-rendering="crispEdges" aria-label="Mã QR Check-in"><rect x="-2" y="-2" width="' + (N + 4) + '" height="' + (N + 4) + '" fill="#ffffff"/><path d="' + paths + '" fill="#0d1520"/></svg>';
    };
  })();

  function initTicketFlipAndQr() {
    var targets = document.querySelectorAll('[data-qr-code]');
    if (!targets.length) return;

    var eng = _springEngine;
    targets.forEach(function (card) {
      if (card.dataset.dbFlipBound) return;
      card.dataset.dbFlipBound = '1';

      var code = card.getAttribute('data-qr-code') || '';
      if (!code) return;
      var guest = card.getAttribute('data-qr-guest') || 'Quý khách';
      var room = card.getAttribute('data-qr-room') || 'Phòng nghỉ';
      var dates = card.getAttribute('data-qr-dates') || '';
      var nights = card.getAttribute('data-qr-nights') || '';
      var status = card.getAttribute('data-qr-status') || '';

      var cs = window.getComputedStyle(card);
      var stage = document.createElement('div');
      stage.className = 'db-flip-stage';
      stage.style.maxWidth = cs.maxWidth !== 'none' ? cs.maxWidth : '';
      stage.style.marginTop = cs.marginTop;
      stage.style.marginBottom = cs.marginBottom;
      stage.style.marginLeft = 'auto';
      stage.style.marginRight = 'auto';

      var inner = document.createElement('div');
      inner.className = 'db-flip-inner';

      card.parentNode.insertBefore(stage, card);
      stage.appendChild(inner);
      inner.appendChild(card);

      card.classList.add('db-flip-front');
      card.style.margin = '0';
      card.style.maxWidth = 'none';

      var back = document.createElement('div');
      back.className = 'db-flip-back';
      back.style.borderRadius = cs.borderRadius || '16px';
      back.innerHTML = ''
        + '<span class="db-qr-badge">Grand Hotel · E-Pass Check-in</span>'
        + '<div class="db-qr-box">' + generateQrSvg(code) + '</div>'
        + '<div class="db-qr-code-title"></div>'
        + '<div class="db-qr-meta-grid">'
        +   '<div><span>Khách lưu trú</span><strong class="q-guest"></strong></div>'
        +   '<div><span>Hạng phòng</span><strong class="q-room"></strong></div>'
        +   '<div><span>Thời gian nhận / trả</span><strong class="q-dates"></strong></div>'
        +   '<div><span>Trạng thái &amp; Giờ nhận</span><strong class="q-status"></strong></div>'
        + '</div>'
        + '<p style="font-size: 12px; color: #94a3b8; max-width: 340px; margin: 0;">Đưa mã QR này cho lễ tân khi nhận phòng từ 14:00 (Check-out trước 12:00).</p>'
        + '<button type="button" class="db-ticket-flip-btn">&#8617; Lật lại mặt trước phiếu</button>';

      back.querySelector('.db-qr-code-title').textContent = code;
      back.querySelector('.q-guest').textContent = guest;
      back.querySelector('.q-room').textContent = room;
      back.querySelector('.q-dates').textContent = dates + (nights ? ' (' + nights + ')' : '');
      back.querySelector('.q-status').textContent = status + ' · Từ 14:00';
      inner.appendChild(back);

      var frontFlipBtn = document.createElement('button');
      frontFlipBtn.type = 'button';
      frontFlipBtn.className = 'db-ticket-flip-btn';
      frontFlipBtn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v7h-7"/></svg><span>Lật xem QR Check-in</span>';

      var actionBox = card.querySelector('.guest-action-btns') || card.querySelector('.success-code-actions');
      if (actionBox) {
        actionBox.appendChild(frontFlipBtn);
      } else {
        var bottomDiv = card.querySelector('div[style*="justify-content: center"]');
        if (bottomDiv) bottomDiv.appendChild(frontFlipBtn);
        else card.appendChild(frontFlipBtn);
      }

      var rotY = eng.S(0, 170, 15);
      var flipped = false;
      var unregFlip = null;
      var flipComp = {
        frame: function (dt) { eng.step(rotY, dt); },
        render: function () {
          var deg = rotY.x;
          inner.style.transform = 'rotateY(' + deg.toFixed(2) + 'deg)';
          var isBackShown = Math.abs(deg) > 90;
          back.style.pointerEvents = isBackShown ? 'auto' : 'none';
          card.style.pointerEvents = isBackShown ? 'none' : 'auto';
          if (eng.isSettled(rotY, 0.25)) {
            if (!flipped) inner.style.transform = '';
            if (unregFlip) { unregFlip(); unregFlip = null; }
          }
        }
      };

      function toggleFlip() {
        flipped = !flipped;
        rotY.t = flipped ? 180 : 0;
        if (!unregFlip) unregFlip = eng.register(flipComp);
      }

      frontFlipBtn.addEventListener('click', toggleFlip);
      back.querySelector('.db-ticket-flip-btn').addEventListener('click', toggleFlip);
    });
  }

  // Initialize all motion modules safely
  function boot() {
    initScrollProgress();
    initSpringNavIndicator();
    initSpotlightCards();
    initHeroMotion();
    initPricePopObserver();
    initRadarStatusDots();
    initCommandPalette();
    initBlurUpImages();
    initTitleReveal();
    initBookingSuccessCelebration();
    initRoomQuickView();
    initMagneticButtons();
    initRoomsTabPill();
    initGuestStepper();
    initGalleryLensAndDots();
    initBookingStepProgress();
    initTicketFlipAndQr();
    initCheckBookingAndTicketMotion();
    initAuthMotion();
    initSpringSelects();
    initRoomFilterPillsMotion();
    initPaymentMethodMotion();
    initRoomsFilterStagger();
    initStatCountUpAndRise();
    initDateRangePickers();
    initPlanSwitches();
    initLetterLimits();
    initFileDropZones();
    initPullToRefresh();
    initAuthSpringLogin();
    initLoadingSuccessButtons();
    initDynamicMenus();
    initTopNavigationLoader();
    initAdminDynamicIslandToast();
    initRoomFavoritesAndCompare();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
