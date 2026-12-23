/**
 * GRAND HOTEL - EXECUTIVE HOSPITALITY CONSOLE SCRIPT
 * Uses shared _springEngine (window.GrandSpringEngine) for native refresh-rate motion.
 */
(function () {
  'use strict';

  var SVG_CHECK = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
  var SVG_COPY = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
  var SVG_TRASH = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>';
  var SVG_HOTEL = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16"/><path d="M2 21h20"/><path d="M9 7h1"/><path d="M14 7h1"/><path d="M9 11h1"/><path d="M14 11h1"/><path d="M10 21v-5a2 2 0 0 1 4 0v5"/></svg>';
  var SVG_ALERT = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m10.29 3.86-8.18 14A2 2 0 0 0 3.84 21h16.32a2 2 0 0 0 1.73-3.14l-8.18-14a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';

  document.addEventListener('DOMContentLoaded', function () {
    var eng = window.GrandSpringEngine || null;

    // 1. Sidebar Collapse (Desktop) & Mobile Drawer (<= 1024px)
    var sidebar = document.getElementById('adminSidebar');
    var collapseBtn = document.getElementById('adminSidebarCollapseBtn');
    var mobileMenuBtn = document.getElementById('adminMobileMenuBtn');
    var drawerBackdrop = document.getElementById('adminDrawerBackdrop');

    if (sidebar && collapseBtn) {
      try {
        if (localStorage.getItem('gh_admin_sidebar_collapsed') === '1' && window.innerWidth > 1024) {
          sidebar.classList.add('is-collapsed');
        }
      } catch (e) {}

      collapseBtn.addEventListener('click', function () {
        sidebar.classList.toggle('is-collapsed');
        try {
          localStorage.setItem('gh_admin_sidebar_collapsed', sidebar.classList.contains('is-collapsed') ? '1' : '0');
        } catch (e) {}
      });
    }

    function openDrawer() {
      if (!sidebar) return;
      sidebar.classList.add('is-open');
      if (drawerBackdrop) drawerBackdrop.classList.add('is-open');
      if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
      if (!sidebar) return;
      sidebar.classList.remove('is-open');
      if (drawerBackdrop) drawerBackdrop.classList.remove('is-open');
      if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    if (mobileMenuBtn) {
      mobileMenuBtn.addEventListener('click', function () {
        if (sidebar && sidebar.classList.contains('is-open')) {
          closeDrawer();
        } else {
          openDrawer();
        }
      });
    }
    if (drawerBackdrop) {
      drawerBackdrop.addEventListener('click', closeDrawer);
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) {
        closeDrawer();
      }
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 1024 && sidebar && sidebar.classList.contains('is-open')) {
        closeDrawer();
      }
    }, { passive: true });

    // 2. Sidebar Spring Highlight
    var menuList = document.getElementById('adminMenuList');
    if (menuList && eng) {
      var activeItem = menuList.querySelector('a.active');
      var navLinks = Array.prototype.slice.call(menuList.querySelectorAll('a'));
      if (activeItem && navLinks.length > 0) {
        var pill = document.createElement('span');
        pill.className = 'admin-nav-pill';
        pill.setAttribute('aria-hidden', 'true');
        menuList.prepend(pill);
        menuList.classList.add('has-spring-pill');

        var pillY = eng.S(activeItem.parentElement ? activeItem.parentElement.offsetTop : activeItem.offsetTop, 380, 28);
        var pillH = eng.S(activeItem.offsetHeight, 380, 28);
        var unregNav = null;

        var navComp = {
          frame: function (dt) {
            eng.step(pillY, dt);
            eng.step(pillH, dt);
          },
          render: function () {
            pill.style.opacity = '1';
            pill.style.height = pillH.x.toFixed(1) + 'px';
            pill.style.transform = 'translate3d(0, ' + pillY.x.toFixed(2) + 'px, 0)';
            if (eng.isSettled(pillY, 0.15) && eng.isSettled(pillH, 0.15)) {
              if (unregNav) {
                unregNav();
                unregNav = null;
              }
            }
          }
        };

        function moveNavPill(el, instant) {
          if (!el) return;
          var targetY = el.parentElement.offsetTop;
          var targetH = el.offsetHeight;
          if (instant) {
            pillY.x = pillY.t = targetY;
            pillH.x = pillH.t = targetH;
            pill.style.opacity = '1';
            pill.style.height = targetH + 'px';
            pill.style.transform = 'translate3d(0, ' + targetY + 'px, 0)';
            return;
          }
          pillY.t = targetY;
          pillH.t = targetH;
          if (!unregNav) unregNav = eng.register(navComp);
        }

        requestAnimationFrame(function () { moveNavPill(activeItem, true); });
        navLinks.forEach(function (lnk) {
          lnk.addEventListener('mouseenter', function () { moveNavPill(lnk, false); });
        });
        menuList.addEventListener('mouseleave', function () { moveNavPill(activeItem, false); });
      }
    }

    // 3. Status Badges Live Pulse Dot
    document.querySelectorAll('.badge-room-empty, .badge-checkedin').forEach(function (badge) {
      if (!badge.querySelector('.pulse-indicator')) {
        var dot = document.createElement('span');
        dot.className = 'pulse-indicator';
        badge.prepend(dot);
      }
    });

    // 4. Segmented Control Spring Pill (booking-list.php)
    var segControl = document.getElementById('bookingStatusSeg');
    if (segControl) {
      var segPill = segControl.querySelector('.db-seg-pill');
      var segBtns = Array.prototype.slice.call(segControl.querySelectorAll('.db-seg-btn'));
      var activeSeg = segControl.querySelector('.db-seg-btn.is-active') || segBtns[0];
      var statusSelect = document.getElementById('bookingStatusSelect');
      var filterForm = document.getElementById('bookingFilterForm');

      if (segPill && activeSeg) {
        var sx = eng ? eng.S(activeSeg.offsetLeft, 420, 30) : null;
        var sw = eng ? eng.S(activeSeg.offsetWidth, 420, 30) : null;
        var unregSeg = null;

        var segComp = eng ? {
          frame: function (dt) {
            eng.step(sx, dt);
            eng.step(sw, dt);
          },
          render: function () {
            segPill.style.opacity = '1';
            segPill.style.width = sw.x.toFixed(2) + 'px';
            segPill.style.transform = 'translate3d(' + sx.x.toFixed(2) + 'px, 0, 0)';
            if (eng.isSettled(sx, 0.15) && eng.isSettled(sw, 0.15)) {
              if (unregSeg) {
                unregSeg();
                unregSeg = null;
              }
            }
          }
        } : null;

        function positionSegPill(btn, instant) {
          if (!btn) return;
          if (!eng || instant) {
            segPill.style.opacity = '1';
            segPill.style.width = btn.offsetWidth + 'px';
            segPill.style.transform = 'translate3d(' + btn.offsetLeft + 'px, 0, 0)';
            if (sx && sw) {
              sx.x = sx.t = btn.offsetLeft;
              sw.x = sw.t = btn.offsetWidth;
            }
            return;
          }
          sx.t = btn.offsetLeft;
          sw.t = btn.offsetWidth;
          if (!unregSeg) unregSeg = eng.register(segComp);
        }

        requestAnimationFrame(function () { positionSegPill(activeSeg, true); });
        window.addEventListener('resize', function () {
          var cur = segControl.querySelector('.db-seg-btn.is-active') || segBtns[0];
          positionSegPill(cur, true);
        }, { passive: true });

        segBtns.forEach(function (btn) {
          btn.addEventListener('click', function () {
            segBtns.forEach(function (b) {
              b.classList.remove('is-active');
              b.setAttribute('aria-selected', 'false');
            });
            btn.classList.add('is-active');
            btn.setAttribute('aria-selected', 'true');
            positionSegPill(btn, false);
            var val = btn.getAttribute('data-status-val') || '';
            if (statusSelect && filterForm) {
              statusSelect.value = val;
              setTimeout(function () { filterForm.submit(); }, 180);
            }
          });
        });
      }
    }

    // 5. Copy Button (dashboard.php, booking-list.php)
    function copyTextFallback(text) {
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

    document.querySelectorAll('.db-copy-btn').forEach(function (btn) {
      if (btn.dataset.dbCopyBound) return;
      btn.dataset.dbCopyBound = '1';
      btn.addEventListener('click', function () {
        var code = btn.getAttribute('data-copy') || '';
        if (!code) return;
        var codeEl = btn.querySelector('.db-copy-code');
        var iconEl = btn.querySelector('.db-copy-icon');
        var origText = codeEl ? codeEl.textContent : code;

        function showCopied() {
          btn.classList.add('is-copied');
          if (iconEl) iconEl.innerHTML = SVG_CHECK;
          if (codeEl) codeEl.textContent = 'Copied';
          clearTimeout(btn._copyTimer);
          btn._copyTimer = setTimeout(function () {
            btn.classList.remove('is-copied');
            if (iconEl) iconEl.innerHTML = SVG_COPY;
            if (codeEl) codeEl.textContent = origText;
          }, 1500);
        }

        function showFailed() {
          if (window.DBMotion && typeof window.DBMotion.toast === 'function') {
            window.DBMotion.toast('Không thể sao chép tự động. Vui lòng chọn mã và sao chép thủ công.', 'error');
          }
          if (codeEl) codeEl.textContent = 'Lỗi';
          clearTimeout(btn._copyTimer);
          btn._copyTimer = setTimeout(function () {
            if (codeEl) codeEl.textContent = origText;
          }, 1500);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(code).then(showCopied).catch(function () {
            if (copyTextFallback(code)) showCopied();
            else showFailed();
          });
        } else if (copyTextFallback(code)) {
          showCopied();
        } else {
          showFailed();
        }
      });
    });

    // 6. Hold-to-Delete Button (room-list.php, categories.php, booking-list.php)
    document.querySelectorAll('.db-hold-btn').forEach(function (btn) {
      var holdMs = parseInt(btn.getAttribute('data-hold-ms') || '800', 10);
      var fill = btn.querySelector('.db-hold-fill');
      var label = btn.querySelector('.db-hold-label');
      var origLabel = label ? label.textContent : 'Xóa';
      var rafId = null;
      var startTs = 0;
      var completed = false;
      var submitted = false;

      function resetHold(showHint) {
        if (rafId) {
          cancelAnimationFrame(rafId);
          rafId = null;
        }
        btn.classList.remove('is-holding');
        if (fill) fill.style.transform = 'scaleX(0)';
        if (label) {
          if (showHint && !completed) {
            label.textContent = 'Giữ 0.8s';
            clearTimeout(btn._hintTimer);
            btn._hintTimer = setTimeout(function () {
              label.textContent = origLabel;
            }, 900);
          } else {
            label.textContent = origLabel;
          }
        }
      }

      function tick(now) {
        var elapsed = now - startTs;
        var pct = Math.min(1, elapsed / holdMs);
        if (fill) fill.style.transform = 'scaleX(' + pct.toFixed(3) + ')';
        if (pct >= 1) {
          if (submitted) return;
          completed = true;
          submitted = true;
          rafId = null;
          btn.disabled = true;
          if (label) label.textContent = 'Đang xóa...';
          if (btn.form) btn.form.submit();
          return;
        }
        rafId = requestAnimationFrame(tick);
      }

      btn.addEventListener('click', function (e) {
        if (!completed || submitted) {
          e.preventDefault();
        }
      });

      btn.addEventListener('pointerdown', function (e) {
        if (completed || submitted) return;
        if (e.button !== 0 && e.pointerType === 'mouse') return;
        completed = false;
        startTs = performance.now();
        btn.classList.add('is-holding');
        if (label) label.textContent = 'Đang giữ...';
        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(tick);
      });

      ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (evt) {
        btn.addEventListener(evt, function () {
          if (!completed && rafId) {
            resetHold(true);
          }
        });
      });
    });

    // 7. Quick Search in Room List (room-list.php)
    var roomSearchInput = document.getElementById('roomQuickSearch');
    if (roomSearchInput) {
      var roomRows = Array.prototype.slice.call(document.querySelectorAll('tr[data-room-search]'));
      var roomCountEl = document.getElementById('roomListCount');
      var roomEmptyRow = document.getElementById('roomQuickSearchEmpty');

      function foldVN(str) {
        return String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').trim();
      }

      roomSearchInput.addEventListener('input', function () {
        var q = foldVN(roomSearchInput.value);
        var visible = 0;
        roomRows.forEach(function (tr) {
          var hay = foldVN(tr.getAttribute('data-room-search'));
          var match = !q || hay.indexOf(q) !== -1;
          tr.style.display = match ? '' : 'none';
          if (match) visible++;
        });
        if (roomCountEl) roomCountEl.textContent = String(visible);
        if (roomEmptyRow) roomEmptyRow.style.display = visible === 0 ? '' : 'none';
      });
    }

    // 8. Loading-to-Success buttons are handled cleanly by designbookmark-motion.js

    // 9. Luxury Admin Confirmation Modal System
    function showAdminModal(options) {
      var opts = Object.assign({
        title: 'Xác Nhận Hành Động',
        message: 'Bạn có chắc chắn muốn thực hiện thao tác này?',
        iconType: 'trash',
        confirmText: 'Xác Nhận',
        cancelText: 'Hủy Bỏ',
        confirmBtnClass: 'btn-confirm-delete',
        onConfirm: function () {}
      }, options || {});

      var overlay = document.getElementById('adminModalOverlay');
      if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'adminModalOverlay';
        overlay.className = 'admin-modal-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.innerHTML =
          '<div class="admin-modal-card">' +
            '<div class="admin-modal-icon" id="adminModalIcon"></div>' +
            '<h3 class="admin-modal-title" id="adminModalTitle">Xác Nhận Thao Tác</h3>' +
            '<p class="admin-modal-message" id="adminModalMessage"></p>' +
            '<div class="admin-modal-actions">' +
              '<button type="button" class="btn btn-cancel" id="adminModalCancelBtn">Hủy Bỏ</button>' +
              '<button type="button" class="btn" id="adminModalConfirmBtn">Xác Nhận</button>' +
            '</div>' +
          '</div>';
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function (e) {
          if (e.target === overlay) closeModal();
        });
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape' && overlay.classList.contains('active')) closeModal();
        });
      }

      var iconEl = overlay.querySelector('#adminModalIcon');
      var titleEl = overlay.querySelector('#adminModalTitle');
      var msgEl = overlay.querySelector('#adminModalMessage');
      var confirmBtn = overlay.querySelector('#adminModalConfirmBtn');
      var cancelBtn = overlay.querySelector('#adminModalCancelBtn');

      if (opts.iconType === 'check') {
        iconEl.innerHTML = SVG_CHECK;
        iconEl.classList.add('icon-gold');
      } else if (opts.iconType === 'hotel') {
        iconEl.innerHTML = SVG_HOTEL;
        iconEl.classList.add('icon-gold');
      } else if (opts.iconType === 'alert') {
        iconEl.innerHTML = SVG_ALERT;
        iconEl.classList.remove('icon-gold');
      } else {
        iconEl.innerHTML = SVG_TRASH;
        iconEl.classList.remove('icon-gold');
      }

      titleEl.textContent = opts.title;
      msgEl.textContent = opts.message;
      confirmBtn.className = 'btn ' + opts.confirmBtnClass;
      confirmBtn.textContent = opts.confirmText;
      cancelBtn.textContent = opts.cancelText;

      function closeModal() {
        overlay.classList.remove('active');
        document.body.style.overflow = '';
      }

      cancelBtn.onclick = closeModal;
      confirmBtn.onclick = function () {
        closeModal();
        if (typeof opts.onConfirm === 'function') opts.onConfirm();
      };

      document.body.style.overflow = 'hidden';
      overlay.classList.add('active');
    }

    window.showAdminModal = showAdminModal;

    document.querySelectorAll('a[data-confirm], button[data-confirm]').forEach(function (el) {
      if (el.classList.contains('db-hold-btn')) return;
      el.addEventListener('click', function (e) {
        e.preventDefault();
        var targetUrl = el.getAttribute('href');
        var confirmMsg = el.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
        var lowerMsg = confirmMsg.toLowerCase();
        var isCancel = lowerMsg.includes('hủy đơn') || (el.textContent && el.textContent.trim().toLowerCase() === 'hủy');
        var isApprove = el.classList.contains('btn-approve') || (targetUrl && (targetUrl.includes('confirmed') || targetUrl.includes('approve')));
        var isCheckin = lowerMsg.includes('check-in') || lowerMsg.includes('nhận phòng');
        var isCheckout = el.classList.contains('btn-gold') || (targetUrl && targetUrl.includes('completed')) || lowerMsg.includes('check-out');

        var iconType = 'trash';
        var title = 'Xác Nhận Xóa Dữ Liệu';
        var btnClass = 'btn-confirm-delete';
        var confirmText = 'Xác Nhận';

        if (isApprove) {
          iconType = 'check';
          title = 'Xác Nhận Đơn Đặt Phòng';
          btnClass = 'btn-confirm-gold';
          confirmText = 'Phê Duyệt Đơn';
        } else if (isCheckin) {
          iconType = 'hotel';
          title = 'Xác Nhận Check-in';
          btnClass = 'btn-confirm-gold';
          confirmText = 'Xác Nhận Check-in';
        } else if (isCheckout) {
          iconType = 'hotel';
          title = 'Xác Nhận Check-out';
          btnClass = 'btn-confirm-gold';
          confirmText = 'Hoàn Tất Check-out';
        } else if (isCancel) {
          iconType = 'alert';
          title = 'Xác Nhận Hủy Đơn';
          btnClass = 'btn-confirm-delete';
          confirmText = 'Xác Nhận Hủy';
        }

        showAdminModal({
          title: title,
          message: confirmMsg,
          iconType: iconType,
          confirmText: confirmText,
          confirmBtnClass: btnClass,
          onConfirm: function () {
            if (targetUrl) {
              window.location.href = targetUrl;
            } else if (el.form) {
              if (typeof el._dbLoadingStart === 'function') {
                el._dbLoadingStart();
                setTimeout(function () { el.form.submit(); }, 110);
              } else {
                el.form.submit();
              }
            }
          }
        });
      });
    });

    // 10. KPI Cards Spring Entrance, Pointer Spotlight & Crisp Rolling Count
    var kpiCards = document.querySelectorAll('.kpi-card');
    if (kpiCards.length > 0) {
      var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      kpiCards.forEach(function (card, idx) {
        card.addEventListener('pointermove', function (e) {
          var rect = card.getBoundingClientRect();
          card.style.setProperty('--kx', (e.clientX - rect.left) + 'px');
          card.style.setProperty('--ky', (e.clientY - rect.top) + 'px');
        }, { passive: true });

        if (!reducedMotion) {
          card.classList.add('is-entering');
          setTimeout(function () {
            card.classList.remove('is-entering');
          }, 40 + idx * 65);

          var valEl = card.querySelector('.kpi-value');
          if (valEl) {
            var raw = valEl.textContent.trim();
            var m = raw.match(/^([\d.]+)(.*)$/);
            if (m) {
              var targetNum = parseFloat(m[1]);
              var suffix = m[2];
              var decimals = (m[1].indexOf('.') !== -1) ? m[1].split('.')[1].length : 0;
              if (!isNaN(targetNum) && targetNum > 0) {
                var startT = performance.now();
                var dur = 320;
                (function stepCount(now) {
                  var p = Math.min(1, (now - startT) / dur);
                  var eased = 1 - Math.pow(1 - p, 3);
                  var cur = targetNum * eased;
                  valEl.textContent = (decimals > 0 ? cur.toFixed(decimals) : Math.round(cur)) + suffix;
                  if (p < 1) {
                    requestAnimationFrame(stepCount);
                  } else {
                    valEl.textContent = raw;
                  }
                })(startT);
              }
            }
          }
        }
      });
    }
  });
})();
