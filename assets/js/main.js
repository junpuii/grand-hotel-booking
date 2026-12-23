// GRAND HOTEL - Progressive Enhancement & Interactive UI Suite
(function () {
  'use strict';

  function parseLocalDate(str) {
    if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
    var parts = str.split('-');
    var y = parseInt(parts[0], 10);
    var m = parseInt(parts[1], 10) - 1;
    var d = parseInt(parts[2], 10);
    var dt = new Date(y, m, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== m || dt.getDate() !== d) return null;
    return dt;
  }

  function formatIsoLocal(d) {
    var y = d.getFullYear();
    var m = String(d.getMonth() + 1).padStart(2, '0');
    var day = String(d.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + day;
  }

  function formatDateVn(d) {
    var day = String(d.getDate()).padStart(2, '0');
    var month = String(d.getMonth() + 1).padStart(2, '0');
    var year = d.getFullYear();
    return day + '/' + month + '/' + year;
  }

  function diffDaysLocal(d1, d2) {
    var utc1 = Date.UTC(d1.getFullYear(), d1.getMonth(), d1.getDate());
    var utc2 = Date.UTC(d2.getFullYear(), d2.getMonth(), d2.getDate());
    return Math.round((utc2 - utc1) / 86400000);
  }

  // Lazy load & hide broken images cleanly
  document.querySelectorAll('img').forEach(function (img) {
    if (!img.getAttribute('loading')) img.setAttribute('loading', 'lazy');
    if (!img.getAttribute('decoding')) img.setAttribute('decoding', 'async');
    img.addEventListener('error', function h() {
      img.removeEventListener('error', h);
      img.style.display = 'none';
    });
  });

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  window.postGrandJSON = function (url, data) {
    var headers = { 'Content-Type': 'application/json' };
    var csrf = getCsrfToken();
    if (csrf) headers['X-CSRF-TOKEN'] = csrf;
    return fetch(url, {
      method: 'POST',
      headers: headers,
      body: JSON.stringify(data)
    }).then(function (r) { return r.json(); });
  };

  // Global Luxury Toast Notification System (XSS-safe textContent)
  window.showGrandToast = function (message, type) {
    var container = document.querySelector('.grand-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'grand-toast-container';
      document.body.appendChild(container);
    }

    var toast = document.createElement('div');
    var toastType = type || 'success';
    toast.className = 'grand-toast toast-' + toastType;
    var svgIcon = toastType === 'success'
      ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>'
      : (toastType === 'error'
        ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f87171" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>'
        : (toastType === 'warning'
          ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fbbf24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m10.29 3.86-8.18 14A2 2 0 0 0 3.84 21h16.32a2 2 0 0 0 1.73-3.14l-8.18-14a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
          : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'));

    var iconSpan = document.createElement('span');
    iconSpan.style.display = 'inline-flex';
    iconSpan.style.alignItems = 'center';
    iconSpan.style.flexShrink = '0';
    iconSpan.innerHTML = svgIcon;

    var msgSpan = document.createElement('span');
    msgSpan.textContent = String(message || '');

    toast.appendChild(iconSpan);
    toast.appendChild(msgSpan);
    container.appendChild(toast);

    setTimeout(function () {
      toast.classList.add('toast-fadeout');
      setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 400);
    }, 3600);
  };

  // Back-to-top button
  (function backToTop() {
    if (document.querySelector('.back-to-top')) return;
    var btn = document.createElement('button');
    btn.className = 'back-to-top';
    btn.setAttribute('aria-label', 'Về đầu trang');
    btn.textContent = '↑';
    btn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
    document.body.appendChild(btn);
    var onScroll = function () { btn.classList.toggle('show', window.scrollY > 600); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  })();

  // Room Detail Gallery thumbnail switcher
  (function gallery() {
    var main = document.querySelector('.gallery-main-img');
    var thumbs = document.querySelectorAll('.gallery-thumb-img');
    if (!main || thumbs.length === 0) return;
    if (thumbs[0]) thumbs[0].classList.add('active');
    thumbs.forEach(function (t) {
      t.style.cursor = 'pointer';
      t.addEventListener('click', function () {
        thumbs.forEach(function (item) { item.classList.remove('active'); });
        t.classList.add('active');
        main.style.opacity = '0.35';
        main.style.transform = 'scale(0.99)';
        setTimeout(function () {
          main.src = t.src.replace('w=300', 'w=1000');
          main.alt = t.alt || main.alt;
          main.style.opacity = '1';
          main.style.transform = 'scale(1)';
        }, 150);
      });
    });
  })();

  // Public UI Animations & Interactive Forms
  (function initPublicAnimations() {
    // A. Sticky Header Blur & Shadow on Scroll
    var header = document.querySelector('.site-header');
    if (header) {
      var handleHeaderScroll = function () {
        if (window.scrollY > 35) {
          header.classList.add('scrolled');
        } else {
          header.classList.remove('scrolled');
        }
      };
      window.addEventListener('scroll', handleHeaderScroll, { passive: true });
      handleHeaderScroll();
    }

    // B. Mobile Drawer & Hamburger Menu Controller
    var mobileMenuBtn = document.getElementById('mobileMenuBtn');
    var mobileDrawer = document.getElementById('mobileDrawer');
    var drawerBackdrop = document.getElementById('drawerBackdrop');
    var drawerCloseBtn = document.getElementById('drawerCloseBtn');
    var drawerAnimTimer = null;

    function openMobileDrawer() {
      if (!mobileDrawer) return;
      clearTimeout(drawerAnimTimer);
      mobileDrawer.classList.add('is-animating');
      void mobileDrawer.offsetWidth;
      mobileDrawer.classList.add('active');
      mobileDrawer.setAttribute('aria-hidden', 'false');
      if (drawerBackdrop) {
        drawerBackdrop.classList.add('active');
        drawerBackdrop.setAttribute('aria-hidden', 'false');
      }
      if (mobileMenuBtn) {
        mobileMenuBtn.classList.add('is-active');
        mobileMenuBtn.setAttribute('aria-expanded', 'true');
      }
      document.body.classList.add('drawer-open');
    }

    function closeMobileDrawer() {
      if (!mobileDrawer) return;
      clearTimeout(drawerAnimTimer);
      mobileDrawer.classList.remove('active');
      mobileDrawer.setAttribute('aria-hidden', 'true');
      if (drawerBackdrop) {
        drawerBackdrop.classList.remove('active');
        drawerBackdrop.setAttribute('aria-hidden', 'true');
      }
      if (mobileMenuBtn) {
        mobileMenuBtn.classList.remove('is-active');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
      }
      document.body.classList.remove('drawer-open');
      drawerAnimTimer = setTimeout(function () {
        if (!mobileDrawer.classList.contains('active')) {
          mobileDrawer.classList.remove('is-animating');
        }
      }, 420);
    }

    if (mobileMenuBtn) {
      mobileMenuBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        if (mobileDrawer && mobileDrawer.classList.contains('active')) {
          closeMobileDrawer();
        } else {
          openMobileDrawer();
        }
      });
    }

    if (drawerCloseBtn) {
      drawerCloseBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        closeMobileDrawer();
      });
    }

    if (drawerBackdrop) {
      drawerBackdrop.addEventListener('click', closeMobileDrawer);
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && mobileDrawer && mobileDrawer.classList.contains('active')) {
        closeMobileDrawer();
      }
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 1080 && mobileDrawer && mobileDrawer.classList.contains('active')) {
        closeMobileDrawer();
      }
    }, { passive: true });

    if (mobileDrawer) {
      mobileDrawer.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMobileDrawer);
      });
    }

    // C. Intersection Observer Scroll Reveal
    var prefersReducedMotion = false;
    try {
      prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (e) {}

    var revealTargets = document.querySelectorAll(
      '.reveal-init, .home-room-card, .room-card, .service-item-card, .amenity-card, .testimonial-card, ' +
      '.hotel-guarantee-item, .home-about-text, .home-about-image, .about-stat-item, .about-feature-item, ' +
      '.about-img-box, .detail-info-block, .detail-gallery, .quick-booking-card, ' +
      '.services-stats-section, .promo-card, .sidebar-voucher-card, .sidebar-hotline-card, .booking-form-card, .booking-summary-card'
    );

    if ('IntersectionObserver' in window && !prefersReducedMotion) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var target = entry.target;
            target.classList.add('revealed');
            observer.unobserve(target);
            setTimeout(function () {
              target.style.transitionDelay = '';
            }, 850);
          }
        });
      }, {
        threshold: 0.05,
        rootMargin: '0px 0px 50px 0px'
      });

      revealTargets.forEach(function (el, idx) {
        el.classList.add('reveal-init');
        el.style.transitionDelay = ((idx % 4) * 0.08) + 's';
        observer.observe(el);
      });
    } else {
      revealTargets.forEach(function (el) { el.classList.add('revealed'); });
    }

    // D. 3D Card Interactive Tilt merged into designbookmark-motion.js (single mousemove listener)

    // E. Static Stats Display (no misleading 0-to-target count-up)

    // F. Voucher Code Copy Button
    document.querySelectorAll('.voucher-copy-btn, .sidebar-voucher-card button').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        if (navigator.clipboard) {
          navigator.clipboard.writeText('GRAND2026').then(function () {
            window.showGrandToast('Đã sao chép mã ưu đãi GRAND2026 (-20%) vào clipboard!', 'success');
          }).catch(function () {
            window.showGrandToast('Mã ưu đãi của bạn: GRAND2026 (-20%)', 'info');
          });
        } else {
          window.showGrandToast('Mã ưu đãi của bạn: GRAND2026 (-20%)', 'info');
        }
      });
    });

    // G. Booking Form Validation, Live Pricing & Coupon Sync
    var bookingForm = document.querySelector('.booking-form-card form');
    if (bookingForm) {
      var inDate = document.getElementById('book-in');
      var outDate = document.getElementById('book-out');
      var adultsSel = document.getElementById('book-adults');
      var childrenSel = document.getElementById('book-children');
      var qtySel = document.getElementById('book-quantity');
      var couponInput = document.getElementById('coupon-code');
      var applyCouponBtn = document.getElementById('apply-coupon-btn');
      var couponFeedback = document.getElementById('coupon-feedback');
      var summaryCard = document.querySelector('.booking-summary-card');

      var formatVnd = function (n) {
        return Math.round(Number(n || 0)).toLocaleString('vi-VN') + 'đ';
      };

      var maxCapacity = parseInt(bookingForm.dataset.maxCapacity || '0', 10) || 0;
      var roomStatus = parseInt(bookingForm.dataset.roomStatus || '1', 10);
      var manualOccupiedToday = bookingForm.dataset.manualOccupiedToday === '1';
      var roomIdInput = bookingForm.querySelector('input[name="room_id"]');
      var submitBtnEl = document.getElementById('booking-submit-btn') || bookingForm.querySelector('button[type="submit"]');
      var capacityWarningEl = document.getElementById('guest-capacity-warning');
      var availBannerEl = document.getElementById('booking-availability-alert');
      var isDateAvailable = (roomStatus !== 0) && !manualOccupiedToday && (submitBtnEl ? !submitBtnEl.disabled : true);
      var isSubmitting = false;
      var submitDisableTimer = null;
      var checkDateAvailability = null;
      var invalidateAvailabilityFetch = null;
      var updateBookingSummary = null;

      var isSelectRestored = function (sel) {
        if (!sel || !sel.options) return false;
        for (var i = 0; i < sel.options.length; i++) {
          if (sel.options[i].selected !== sel.options[i].defaultSelected) return true;
        }
        return false;
      };

      var hasRestoredBookingInputs = function () {
        if (inDate && typeof inDate.defaultValue === 'string' && inDate.value !== inDate.defaultValue) return true;
        if (outDate && typeof outDate.defaultValue === 'string' && outDate.value !== outDate.defaultValue) return true;
        if (couponInput && typeof couponInput.defaultValue === 'string' && couponInput.value !== couponInput.defaultValue) return true;
        if (isSelectRestored(adultsSel) || isSelectRestored(childrenSel)) return true;
        return false;
      };

      var isBackForwardNavigation = function () {
        try {
          if (typeof performance !== 'undefined' && typeof performance.getEntriesByType === 'function') {
            var navEntries = performance.getEntriesByType('navigation');
            if (navEntries && navEntries[0] && navEntries[0].type === 'back_forward') {
              return true;
            }
          }
        } catch (err) {}
        return false;
      };

      var getSubmitButtonLabel = function () {
        if (roomStatus === 0) return 'PHÒNG ĐANG BẢO TRÌ - KHÔNG THỂ ĐẶT';
        if (manualOccupiedToday) return 'PHÒNG ĐANG CÓ KHÁCH - KHÔNG THỂ ĐẶT';
        return isDateAvailable
          ? 'XÁC NHẬN VÀ HOÀN TẤT ĐẶT PHÒNG'
          : 'PHÒNG ĐÃ HẾT QUỸ CHO NGÀY ĐÃ CHỌN';
      };

      var setSubmitButtonLabel = function (label) {
        if (!submitBtnEl) return;
        var lsTxt = submitBtnEl.querySelector('.db-ls-txt');
        if (lsTxt) {
          lsTxt.textContent = label;
        } else {
          submitBtnEl.textContent = label;
        }
      };

      var syncSubmitState = function () {
        if (!submitBtnEl) return;
        var a = adultsSel ? (parseInt(adultsSel.value, 10) || 1) : 1;
        var c = childrenSel ? (parseInt(childrenSel.value, 10) || 0) : 0;
        var qty = qtySel ? Math.max(1, parseInt(qtySel.value, 10) || 1) : 1;
        var totalCap = maxCapacity * qty;
        var overCapacity = (maxCapacity > 0 && (a + c) > totalCap);
        if (capacityWarningEl) {
          if (overCapacity) {
            capacityWarningEl.textContent = 'Tổng số khách (' + (a + c) + ') vượt quá sức chứa tối đa của ' + qty + ' phòng (' + totalCap + ' khách). Vui lòng tăng số lượng phòng hoặc điều chỉnh số khách.';
            capacityWarningEl.style.display = 'block';
          } else {
            capacityWarningEl.style.display = 'none';
          }
        }
        var shouldDisable = (roomStatus === 0) || manualOccupiedToday || !isDateAvailable || overCapacity;
        submitBtnEl.disabled = shouldDisable;
        submitBtnEl.style.opacity = shouldDisable ? '0.55' : '';
        submitBtnEl.style.cursor = shouldDisable ? 'not-allowed' : '';
      };

      bookingForm.addEventListener('invalid', function (e) {
        var target = e.target;
        target.classList.add('field-error-shake', 'field-invalid-highlight');
        setTimeout(function () { target.classList.remove('field-error-shake'); }, 600);
        target.addEventListener('input', function onInp() {
          target.classList.remove('field-invalid-highlight');
          target.removeEventListener('input', onInp);
        });
      }, true);

      bookingForm.addEventListener('submit', function (e) {
        if (isSubmitting) {
          e.preventDefault();
          return;
        }
        if (submitBtnEl && submitBtnEl.disabled) {
          e.preventDefault();
          window.showGrandToast('Phòng hiện không khả dụng hoặc số lượng khách vượt quá sức chứa tối đa.', 'error');
          return;
        }
        if (!bookingForm.checkValidity()) {
          e.preventDefault();
          bookingForm.querySelectorAll(':invalid').forEach(function (inp) {
            inp.classList.add('field-error-shake', 'field-invalid-highlight');
            setTimeout(function () { inp.classList.remove('field-error-shake'); }, 600);
          });
          window.showGrandToast('Vui lòng kiểm tra lại các thông tin bắt buộc!', 'error');
          return;
        }

        if (submitBtnEl) {
          isSubmitting = true;
          submitBtnEl.style.opacity = '0.9';
          if (typeof submitBtnEl._dbLoadingStart === 'function' && submitBtnEl.querySelector('.db-ls-txt')) {
            submitBtnEl._dbLoadingStart();
          } else {
            submitBtnEl.innerHTML = '<span class="spinner-gold"></span> Đang Xác Nhận & Giữ Phòng...';
          }
          submitDisableTimer = setTimeout(function () {
            if (isSubmitting && submitBtnEl) {
              submitBtnEl.disabled = true;
            }
          }, 20);
        }
      });

      var updateGuestsSummary = function () {
        var guestsRow = document.getElementById('summary-guests-row');
        if (guestsRow && adultsSel && childrenSel) {
          var a = parseInt(adultsSel.value, 10) || 1;
          var c = parseInt(childrenSel.value, 10) || 0;
          guestsRow.innerHTML = '<strong>Số lượng khách:</strong> ' + a + ' Người lớn' + (c > 0 ? ' + ' + c + ' Trẻ em' : '');
        }
        syncSubmitState();
      };

      window.addEventListener('pageshow', function (e) {
        var isPersisted = !!(e && e.persisted);
        var hasSpinner = !!(submitBtnEl && submitBtnEl.querySelector('.spinner-gold'));
        var needsButtonReset = isPersisted || isSubmitting || hasSpinner;
        var needsFormResync = !isPersisted && (isBackForwardNavigation() || hasRestoredBookingInputs());

        if (!needsButtonReset && !needsFormResync) {
          return;
        }

        if (needsButtonReset) {
          clearTimeout(submitDisableTimer);
          submitDisableTimer = null;
          isSubmitting = false;
          if (submitBtnEl) {
            if (typeof submitBtnEl._dbLoadingReset === 'function') {
              submitBtnEl._dbLoadingReset();
            }
            setSubmitButtonLabel(getSubmitButtonLabel());
          }
          syncSubmitState();
        }

        if (needsFormResync) {
          updateGuestsSummary();
          if (typeof updateBookingSummary === 'function') {
            updateBookingSummary(false, true);
          }
        } else if (typeof checkDateAvailability === 'function' && inDate && outDate) {
          var pd1 = parseLocalDate(inDate.value);
          var pd2 = parseLocalDate(outDate.value);
          if (pd1 && pd2 && diffDaysLocal(pd1, pd2) > 0) {
            checkDateAvailability(inDate.value, outDate.value);
          } else if (typeof invalidateAvailabilityFetch === 'function') {
            invalidateAvailabilityFetch();
          }
        }
      });

      if (adultsSel) adultsSel.addEventListener('change', updateGuestsSummary);
      if (childrenSel) childrenSel.addEventListener('change', updateGuestsSummary);
      if (qtySel) {
        qtySel.addEventListener('change', function () {
          syncSubmitState();
          if (typeof updateBookingSummary === 'function') {
            updateBookingSummary(false, false);
          }
          if (typeof checkDateAvailability === 'function' && inDate && outDate) {
            var pd1 = parseLocalDate(inDate.value);
            var pd2 = parseLocalDate(outDate.value);
            if (pd1 && pd2 && diffDaysLocal(pd1, pd2) > 0) {
              checkDateAvailability(inDate.value, outDate.value);
            }
          }
        });
      }
      syncSubmitState();

      if (inDate && outDate && summaryCard) {
        var unitPrice = parseFloat(summaryCard.dataset.unitPrice) || 0;
        var bookingAvailFetchSeq = 0;

        invalidateAvailabilityFetch = function () {
          bookingAvailFetchSeq++;
        };

        checkDateAvailability = function (ciStr, coStr) {
          if (roomStatus === 0 || !roomIdInput || !roomIdInput.value) return;
          var seq = ++bookingAvailFetchSeq;
          var url = 'api/rooms.php?room_id=' + encodeURIComponent(roomIdInput.value) +
                    '&checkin=' + encodeURIComponent(ciStr) +
                    '&checkout=' + encodeURIComponent(coStr);
          fetch(url)
            .then(function (r) {
              if (!r || (typeof r.ok === 'boolean' && !r.ok)) {
                throw new Error('Availability request failed');
              }
              return r.json();
            })
            .then(function (res) {
              if (seq !== bookingAvailFetchSeq || !res || !res.success) return;
              var hasAvailCount = res.data && res.data[0] && typeof res.data[0].available_rooms !== 'undefined';
              var availQty = hasAvailCount
                ? Math.max(0, parseInt(res.data[0].available_rooms, 10) || 0)
                : Number(res.count || 0);
              var needQty = qtySel ? Math.max(1, parseInt(qtySel.value, 10) || 1) : 1;
              manualOccupiedToday = false;
              isDateAvailable = Number(res.count || 0) > 0 && availQty >= needQty;
              if (availBannerEl) {
                availBannerEl.style.display = isDateAvailable ? 'none' : 'flex';
              }
              if (submitBtnEl && !isSubmitting) {
                setSubmitButtonLabel(getSubmitButtonLabel());
              }
              if (!isSubmitting) {
                syncSubmitState();
              }
            })
            .catch(function (err) {
              if (seq !== bookingAvailFetchSeq) return;
              if (window.console && console.warn) console.warn('[GrandHotel] Availability check failed:', err);
              if (window.showGrandToast) {
                window.showGrandToast('Không thể kiểm tra tình trạng phòng trống lúc này. Vui lòng thử lại.', 'error');
              }
            });
        };

        updateBookingSummary = function (fromCouponClick, triggerAvailabilityCheck) {
          var d1 = parseLocalDate(inDate.value);
          var d2 = parseLocalDate(outDate.value);
          if (!d1 || !d2) {
            if (triggerAvailabilityCheck) {
              invalidateAvailabilityFetch();
            }
            return;
          }

          var nextMin = new Date(d1.getFullYear(), d1.getMonth(), d1.getDate() + 1);
          outDate.min = formatIsoLocal(nextMin);

          var diff = diffDaysLocal(d1, d2);
          if (diff <= 0) {
            outDate.value = formatIsoLocal(nextMin);
            diff = 1;
            d2 = nextMin;
          }

          var inRow = document.getElementById('summary-checkin-row');
          if (inRow) inRow.innerHTML = '<strong>Ngày nhận:</strong> 14:00 - ' + formatDateVn(d1);

          var outRow = document.getElementById('summary-checkout-row');
          if (outRow) outRow.innerHTML = '<strong>Ngày trả:</strong> 12:00 - ' + formatDateVn(d2);

          var qty = qtySel ? Math.max(1, parseInt(qtySel.value, 10) || 1) : 1;
          var nightsRow = document.getElementById('summary-nights-row');
          if (nightsRow) nightsRow.innerHTML = '<strong>Thời gian lưu trú:</strong> ' + diff + ' đêm (' + qty + ' phòng)';

          var nightsLabel = document.getElementById('calc-nights-label');
          if (nightsLabel) nightsLabel.textContent = diff + ' đêm' + (qty > 1 ? ' x ' + qty + ' phòng' : '');

          var roomSubtotal = Math.round(unitPrice * diff * qty);
          var vat = Math.round(roomSubtotal * 0.08);
          var serviceFee = Math.round(roomSubtotal * 0.05);

          var rawCoupon = couponInput ? couponInput.value.trim().toUpperCase() : '';
          var defaultDiscount = Math.min(150000, roomSubtotal);
          var discount = defaultDiscount;
          var discountLabelText = 'Ưu đãi đặt phòng trực tuyến:';

          if (rawCoupon === 'GRAND2026') {
            var pctDiscount = Math.round(roomSubtotal * 0.20);
            if (pctDiscount >= defaultDiscount) {
              discount = pctDiscount;
              discountLabelText = 'Ưu đãi mã GRAND2026 (-20%):';
              if (couponFeedback) {
                couponFeedback.style.color = '#15803d';
                couponFeedback.textContent = '✓ Đã áp dụng mã GRAND2026 giảm 20% tiền phòng (' + formatVnd(discount) + ').';
              }
              if (fromCouponClick) {
                window.showGrandToast('Áp dụng mã GRAND2026 (-20%) thành công!', 'success');
              }
            } else {
              discount = defaultDiscount;
              discountLabelText = 'Ưu đãi mã GRAND2026 (tối thiểu 150.000đ):';
              if (couponFeedback) {
                couponFeedback.style.color = '#15803d';
                couponFeedback.textContent = '✓ Đã áp dụng mã GRAND2026 với mức giảm tối thiểu (' + formatVnd(discount) + ').';
              }
              if (fromCouponClick) {
                window.showGrandToast('Áp dụng mã GRAND2026 thành công (' + formatVnd(discount) + ')!', 'success');
              }
            }
          } else if (rawCoupon !== '') {
            discount = 0;
            discountLabelText = 'Mã ưu đãi không hợp lệ:';
            if (couponFeedback) {
              couponFeedback.style.color = '#dc2626';
              couponFeedback.textContent = 'Mã "' + rawCoupon + '" không hợp lệ. Mã hiện hành: GRAND2026 (-20%).';
            }
            if (fromCouponClick) {
              window.showGrandToast('Mã ưu đãi không hợp lệ. Vui lòng dùng GRAND2026.', 'error');
            }
          } else if (couponFeedback) {
            couponFeedback.style.color = 'var(--gray-color)';
            couponFeedback.innerHTML = 'Mặc định giảm 150.000đ khi đặt trực tuyến, hoặc nhập mã <strong>GRAND2026</strong> để được giảm 20% tiền phòng.';
          }

          var grandTotal = Math.max(0, roomSubtotal + vat + serviceFee - discount);

          var subtotalEl = document.getElementById('calc-room-subtotal');
          if (subtotalEl) subtotalEl.textContent = formatVnd(roomSubtotal);

          var vatEl = document.getElementById('calc-vat');
          if (vatEl) vatEl.textContent = formatVnd(vat);

          var feeEl = document.getElementById('calc-service-fee');
          if (feeEl) feeEl.textContent = formatVnd(serviceFee);

          var discLabelEl = document.getElementById('calc-discount-label');
          if (discLabelEl) discLabelEl.textContent = discountLabelText;

          var discAmtEl = document.getElementById('calc-discount-amount');
          if (discAmtEl) discAmtEl.textContent = '- ' + formatVnd(discount);

          var totalEl = document.getElementById('calc-grand-total');
          if (totalEl) {
            totalEl.textContent = formatVnd(grandTotal);
            totalEl.style.transition = 'color 0.3s ease';
            totalEl.style.color = 'var(--secondary-color)';
          }

          if (triggerAvailabilityCheck) {
            checkDateAvailability(inDate.value, outDate.value);
          }
        };

        inDate.addEventListener('change', function () { updateBookingSummary(false, true); });
        outDate.addEventListener('change', function () { updateBookingSummary(false, true); });
        if (applyCouponBtn) {
          applyCouponBtn.addEventListener('click', function () { updateBookingSummary(true, false); });
        }
        if (couponInput) {
          couponInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
              e.preventDefault();
              updateBookingSummary(true, false);
            }
          });
        }
      }
    }

    // H. Room Detail Quick Booking Date, Price & Live Availability Sync (Timezone-safe)
    var detailCard = document.querySelector('.quick-booking-card');
    if (detailCard) {
      var dIn = document.getElementById('b-checkin');
      var dOut = document.getElementById('b-checkout');
      var stayLabel = document.getElementById('detail-stay-label');
      var subtotalPrice = document.getElementById('detail-subtotal-price');
      var availRow = document.getElementById('detail-avail-row');
      var availCountEl = document.getElementById('detail-avail-count');
      var availWarnEl = document.getElementById('detail-avail-warning');
      var availRangeEl = document.getElementById('detail-avail-range');
      var dUnitPrice = parseFloat(detailCard.dataset.unitPrice) || 0;
      var dRoomId = detailCard.dataset.roomId || '';
      var dTotalRooms = parseInt(detailCard.dataset.totalRooms || '1', 10) || 1;
      var dRoomStatus = parseInt(detailCard.dataset.roomStatus || '1', 10);

      if (dIn && dOut && dUnitPrice > 0) {
        var availFetchSeq = 0;
        var refreshDetailAvailability = function (ciStr, coStr, d1Obj, d2Obj) {
          if (dRoomStatus === 0 || !dRoomId) return;
          var seq = ++availFetchSeq;
          var url = 'api/rooms.php?room_id=' + encodeURIComponent(dRoomId) +
                    '&checkin=' + encodeURIComponent(ciStr) +
                    '&checkout=' + encodeURIComponent(coStr);
          fetch(url)
            .then(function (r) {
              if (!r || (typeof r.ok === 'boolean' && !r.ok)) {
                throw new Error('Availability request failed');
              }
              return r.json();
            })
            .then(function (res) {
              if (seq !== availFetchSeq || !res || !res.success) return;
              var avail = (res.data && res.data[0] && typeof res.data[0].available_rooms !== 'undefined')
                ? Math.max(0, parseInt(res.data[0].available_rooms, 10) || 0)
                : 0;
              if (availCountEl) {
                availCountEl.textContent = avail + ' / ' + dTotalRooms + ' phòng';
              }
              if (availRow) {
                availRow.style.color = avail > 0 ? 'var(--success-color)' : 'var(--danger-color)';
              }
              if (availRangeEl && d1Obj && d2Obj) {
                availRangeEl.textContent = formatDateVn(d1Obj) + ' – ' + formatDateVn(d2Obj);
              }
              if (availWarnEl) {
                availWarnEl.style.display = avail > 0 ? 'none' : 'flex';
              }
              var detailBookBtn = document.getElementById('detail-book-btn') || detailCard.querySelector('button[type="submit"]');
              if (detailBookBtn) {
                detailBookBtn.disabled = avail <= 0;
                detailBookBtn.style.opacity = avail > 0 ? '' : '0.55';
                detailBookBtn.style.cursor = avail > 0 ? '' : 'not-allowed';
                detailBookBtn.textContent = avail > 0 ? 'Tiến Hành Đặt Phòng Ngay' : 'Đã Hết Phòng Cho Ngày Đã Chọn';
              }
            })
            .catch(function (err) {
              if (seq !== availFetchSeq) return;
              if (window.console && console.warn) console.warn('[GrandHotel] Detail availability check failed:', err);
              if (availCountEl) {
                availCountEl.textContent = 'Không thể kiểm tra';
              }
              if (availRow) {
                availRow.style.color = 'var(--danger-color)';
              }
            });
        };

        var updateDetailCalc = function () {
          var t1 = parseLocalDate(dIn.value);
          var t2 = parseLocalDate(dOut.value);
          if (!t1 || !t2) {
            availFetchSeq++;
            return;
          }
          var nextD = new Date(t1.getFullYear(), t1.getMonth(), t1.getDate() + 1);
          dOut.min = formatIsoLocal(nextD);
          var n = diffDaysLocal(t1, t2);
          if (n <= 0) {
            dOut.value = formatIsoLocal(nextD);
            t2 = nextD;
            n = 1;
          }
          if (stayLabel) stayLabel.textContent = 'Tạm tính (' + n + ' đêm):';
          if (subtotalPrice) {
            subtotalPrice.textContent = Math.round(dUnitPrice * n).toLocaleString('vi-VN') + 'đ';
            subtotalPrice.style.transition = 'color 0.3s ease';
            subtotalPrice.style.color = 'var(--secondary-color)';
            setTimeout(function () { subtotalPrice.style.color = ''; }, 600);
          }
          refreshDetailAvailability(dIn.value, dOut.value, t1, t2);
        };
        dIn.addEventListener('change', updateDetailCalc);
        dOut.addEventListener('change', updateDetailCalc);
      }
    }

    // I. Home Quick Search Date Sync (Timezone-safe)
    var homeIn = document.getElementById('check-in');
    var homeOut = document.getElementById('check-out');
    if (homeIn && homeOut) {
      homeIn.addEventListener('change', function () {
        var d1 = parseLocalDate(homeIn.value);
        var d2 = parseLocalDate(homeOut.value);
        if (d1) {
          var next = new Date(d1.getFullYear(), d1.getMonth(), d1.getDate() + 1);
          homeOut.min = formatIsoLocal(next);
          if (!d2 || diffDaysLocal(d1, d2) <= 0) {
            homeOut.value = formatIsoLocal(next);
          }
        }
      });
    }
  })();
})();
