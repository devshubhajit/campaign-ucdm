import './bootstrap';
import './campaign-form';
import './office-login-form';
import './public-grievance-form';
import { resetLocationForm } from './location-form';
import { initOfficeLoginStatus } from './office-login-status';
import { resetParameterForm } from './parameter-form';
import Swal from 'sweetalert2';
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

const PRIMARY = '#0f766e';
const DANGER = '#dc2626';

const baseOptions = {
  confirmButtonColor: PRIMARY,
  cancelButtonColor: '#64748b',
  buttonsStyling: true,
  customClass: {
    popup: 'app-swal-popup',
    title: 'app-swal-title',
    htmlContainer: 'app-swal-text',
    confirmButton: 'app-swal-confirm',
    cancelButton: 'app-swal-cancel',
  },
};

const SuccessToast = Swal.mixin({
  toast: true,
  position: 'top-end',
  icon: 'success',
  showConfirmButton: false,
  timer: 2600,
  timerProgressBar: true,
  width: '22rem',
  padding: '0.7rem 0.85rem',
  customClass: {
    popup: 'app-swal-toast',
    title: 'app-swal-toast__title',
    htmlContainer: 'app-swal-toast__text',
    icon: 'app-swal-toast__icon',
    timerProgressBar: 'app-swal-toast__progress',
  },
});

window.appAlert = {
  success(message, title = 'Success') {
    return SuccessToast.fire({
      title,
      text: message,
    });
  },
  error(message, title = 'Error') {
    return Swal.fire({
      ...baseOptions,
      icon: 'error',
      title,
      text: message,
      confirmButtonText: 'OK',
    });
  },
  warning(message, title = 'Warning') {
    return Swal.fire({
      ...baseOptions,
      icon: 'warning',
      title,
      text: message,
      confirmButtonText: 'OK',
    });
  },
  confirm({
    title = 'Are you sure?',
    text = 'This action cannot be undone.',
    confirmText = 'Yes, proceed',
    cancelText = 'Cancel',
    icon = 'warning',
    danger = false,
  } = {}) {
    return Swal.fire({
      ...baseOptions,
      icon,
      title,
      text,
      showCancelButton: true,
      confirmButtonText: confirmText,
      cancelButtonText: cancelText,
      confirmButtonColor: danger ? DANGER : PRIMARY,
      reverseButtons: true,
    }).then((result) => result.isConfirmed);
  },
  confirmDelete(text = 'This action cannot be undone.', title = 'Delete?') {
    return this.confirm({
      title,
      text,
      confirmText: 'Yes, delete',
      danger: true,
    });
  },
};

function initFlashMessages() {
  const flash = document.getElementById('app-flash');
  if (!flash) return;

  const success = flash.dataset.success;
  const successTitle = flash.dataset.successTitle || 'Success';
  const error = flash.dataset.error;
  const warning = flash.dataset.warning;
  const warningTitle = flash.dataset.warningTitle || 'Warning';

  if (success) window.appAlert.success(success, successTitle);
  if (error) window.appAlert.error(error);
  if (warning) window.appAlert.warning(warning, warningTitle);
}

function initSidebar() {
  const shell = document.querySelector('.app-shell');
  if (!shell) return;

  const menuBtn = shell.querySelector('.mobile-topbar__menu');
  const overlay = shell.querySelector('.sidebar-overlay');
  const sidebar = shell.querySelector('#app-sidebar');

  const setOpen = (open) => {
    sidebar?.classList.toggle('sidebar--open', open);
    overlay?.classList.toggle('sidebar-overlay--visible', open);
    document.body.classList.toggle('sidebar-open', open);
    if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  menuBtn?.addEventListener('click', () => {
    setOpen(!sidebar?.classList.contains('sidebar--open'));
  });

  overlay?.addEventListener('click', () => setOpen(false));

  window.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setOpen(false);
  });

  initSidebarGroups(sidebar);
}

function initSidebarGroups(sidebar) {
  if (!sidebar) return;

  sidebar.querySelectorAll('[data-sidebar-group]').forEach((group) => {
    const toggle = group.querySelector('[data-sidebar-group-toggle]');
    const submenu = group.querySelector('[data-sidebar-submenu]');
    if (!toggle || !submenu) return;

    toggle.addEventListener('click', () => {
      const isOpen = group.classList.toggle('sidebar__group--open');
      submenu.hidden = !isOpen;
      toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  });
}

function prepareSubmitControl(control) {
  if (!(control instanceof HTMLElement) || control.dataset.loaderReady === '1') {
    return control;
  }

  const spinner = document.createElement('span');
  spinner.className = 'btn-loader-spinner';
  spinner.setAttribute('aria-hidden', 'true');

  const label = document.createElement('span');
  label.className = 'btn-loader-label';

  while (control.firstChild) {
    label.appendChild(control.firstChild);
  }

  control.appendChild(spinner);
  control.appendChild(label);
  control.dataset.loaderReady = '1';

  return control;
}

function resolveSubmitControl(form, submitter = null) {
  if (submitter instanceof HTMLElement && form.contains(submitter)) {
    return prepareSubmitControl(submitter);
  }

  const explicit = form.querySelector(
    'button[type="submit"]:not([form]), input[type="submit"]:not([form]), [data-import-trigger]'
  );
  if (explicit) return prepareSubmitControl(explicit);

  return null;
}

function setSubmitLoading(control, loadingText = null) {
  if (!control) return;

  prepareSubmitControl(control);

  if (control.dataset.loadingActive === '1') return;
  control.dataset.loadingActive = '1';
  control.classList.add('is-loading');
  control.setAttribute('aria-busy', 'true');

  if ('disabled' in control) {
    control.disabled = true;
  }

  const label = control.querySelector('.btn-loader-label');
  if (
    loadingText
    && label
    && !control.classList.contains('btn-icon')
    && !label.querySelector('input, select, textarea, button')
  ) {
    label.textContent = loadingText;
  }

  const form = control.closest('form');
  if (!form) return;

  form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
    if (btn !== control) btn.disabled = true;
  });
}

function initFormSubmitLoaders() {
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (event.defaultPrevented) return;
    if (form.matches('.login-form, [data-filter-form], [data-confirm], [data-confirm-logout], [data-pg-form], [data-pg-track-form]')) {
      return;
    }

    const control = resolveSubmitControl(form, event.submitter);
    setSubmitLoading(control);
  });
}

function initLogoutConfirm() {
  document.querySelectorAll('[data-confirm-logout]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const confirmed = await window.appAlert.confirm({
        title: 'Logout?',
        text: 'Are you sure you want to sign out of the admin portal?',
        confirmText: 'Yes, logout',
        cancelText: 'Stay signed in',
        icon: 'question',
      });
      if (confirmed) {
        setSubmitLoading(resolveSubmitControl(form, event.submitter));
        form.submit();
      }
    });
  });
}

function initConfirmForms() {
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const title = form.dataset.confirmTitle || 'Are you sure?';
      const text = form.dataset.confirm || 'This action cannot be undone.';
      const confirmText = form.dataset.confirmText || 'Yes, proceed';
      const danger = form.dataset.confirmDanger === 'true';

      const confirmed = danger
        ? await window.appAlert.confirmDelete(text, title)
        : await window.appAlert.confirm({ title, text, confirmText, danger });

      if (confirmed) {
        setSubmitLoading(resolveSubmitControl(form, event.submitter));
        form.submit();
      }
    });
  });
}

function initPasswordToggle() {
  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.passwordToggle);
      if (!input) return;

      const willShow = input.type === 'password';
      input.type = willShow ? 'text' : 'password';
      button.setAttribute('aria-label', willShow ? 'Hide password' : 'Show password');

      button.querySelectorAll('[data-eye]').forEach((el) => {
        const isShowIcon = el.dataset.eye === 'show';
        el.classList.toggle('is-hidden', willShow ? isShowIcon : !isShowIcon);
      });
    });
  });
}

function initLoginSubmitLoader() {
  const form = document.querySelector('.login-form');
  const button = document.querySelector('[data-login-submit]');
  if (!form || !button) return;

  const spinner = button.querySelector('.login-submit__spinner');
  const label = button.querySelector('.login-submit__label');

  form.addEventListener('submit', () => {
    if (button.disabled) return;

    button.disabled = true;
    button.classList.add('login-submit--loading');
    if (spinner) spinner.hidden = false;
    if (label) label.textContent = 'Signing in...';
  });
}

function initFileUpload() {
  document.querySelectorAll('[data-file-upload]').forEach((wrap) => {
    const input = wrap.querySelector('input[type="file"]');
    const nameEl = wrap.querySelector('[data-file-name]');
    const metaEl = wrap.querySelector('[data-file-meta]');
    const clearBtn = wrap.querySelector('[data-file-clear]');
    const emptyName = nameEl?.dataset.emptyName || 'Choose .xlsx or .csv file';
    const emptyMeta = metaEl?.dataset.emptyMeta || '';

    const render = () => {
      const file = input?.files?.[0];
      wrap.classList.toggle('file-upload--selected', Boolean(file));
      if (!nameEl || !metaEl) return;
      if (file) {
        nameEl.textContent = file.name;
        metaEl.textContent = `${(file.size / 1024).toFixed(1)} KB — click to replace`;
        if (clearBtn) clearBtn.hidden = false;
      } else {
        nameEl.textContent = emptyName;
        metaEl.textContent = emptyMeta;
        if (clearBtn) clearBtn.hidden = true;
      }
    };

    input?.addEventListener('change', render);
    clearBtn?.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      if (input) input.value = '';
      render();
    });
    render();
  });
}

function initLocationModal() {
  const overlay = document.querySelector('[data-location-modal]');
  if (!overlay) return;

  const openButtons = document.querySelectorAll('[data-open-location-modal]');
  const closeButtons = overlay.querySelectorAll('[data-close-location-modal]');
  const $form = window.jQuery ? window.jQuery(overlay.querySelector('[data-location-form]')) : null;

  const open = ({ reset = false } = {}) => {
    if (reset && $form?.length && overlay.dataset.editing !== '1') {
      resetLocationForm($form);
      const title = overlay.querySelector('.modal__header h3');
      if (title) title.textContent = 'Add Location';
    }
    overlay.hidden = false;
  };

  const close = () => {
    const editUrl = overlay.dataset.closeUrl;
    if (overlay.dataset.editing === '1' && editUrl) {
      window.location.href = editUrl;
      return;
    }
    if ($form?.length && overlay.dataset.forceOpen !== '1') {
      resetLocationForm($form);
    }
    overlay.hidden = true;
  };

  openButtons.forEach((btn) => btn.addEventListener('click', () => open({ reset: true })));
  closeButtons.forEach((btn) => btn.addEventListener('click', close));
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay) close();
  });

  if (overlay.dataset.editing === '1' || overlay.dataset.forceOpen === '1') {
    open();
  }

  overlay.querySelectorAll('input[name="latitude"], input[name="longitude"]').forEach((input) => {
    input.addEventListener('input', () => {
      input.value = String(input.value).replace(/,/g, '.').replace(/[^\d.-]/g, '');
    });
  });
}

function initParameterModal() {
  const overlay = document.querySelector('[data-parameter-modal]');
  if (!overlay) return;

  const openButtons = document.querySelectorAll('[data-open-parameter-modal]');
  const closeButtons = overlay.querySelectorAll('[data-close-parameter-modal]');
  const $form = window.jQuery ? window.jQuery(overlay.querySelector('[data-parameter-form]')) : null;

  const open = ({ reset = false } = {}) => {
    if (reset && $form?.length && overlay.dataset.editing !== '1') {
      resetParameterForm($form);
      const title = overlay.querySelector('.modal__header h3');
      if (title) title.textContent = 'Add Parameter';
    }
    overlay.hidden = false;
  };

  const close = () => {
    const editUrl = overlay.dataset.closeUrl;
    if (overlay.dataset.editing === '1' && editUrl) {
      window.location.href = editUrl;
      return;
    }
    if ($form?.length && overlay.dataset.forceOpen !== '1') {
      resetParameterForm($form);
    }
    overlay.hidden = true;
  };

  openButtons.forEach((btn) => btn.addEventListener('click', () => open({ reset: true })));
  closeButtons.forEach((btn) => btn.addEventListener('click', close));
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay) close();
  });

  if (overlay.dataset.editing === '1' || overlay.dataset.forceOpen === '1') {
    open();
  }
}

function initCaaTableScroll() {
  document.querySelectorAll('[data-caa-scroll]').forEach((wrap) => {
    const pane = wrap.querySelector('[data-caa-scroll-pane]');
    if (!pane) return;

    const sync = () => {
      const canScroll = pane.scrollWidth > pane.clientWidth + 4;
      const atEnd = pane.scrollLeft + pane.clientWidth >= pane.scrollWidth - 4;
      wrap.classList.toggle('caa-scroll--overflow', canScroll);
      wrap.classList.toggle('caa-scroll--at-end', atEnd);
    };

    pane.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', sync);
    sync();
  });
}

function initCaaRowSelection() {
  const table = document.querySelector('[data-caa-select-table]');
  if (!table) return;

  const selectAll = table.querySelector('[data-caa-select-all]');
  const rowChecks = () => Array.from(table.querySelectorAll('[data-caa-row-check]'));
  const bulkBar = document.querySelector('[data-caa-bulk-bar]');
  const countEl = document.querySelector('[data-caa-selected-count]');
  const destroyBtn = document.querySelector('[data-caa-bulk-destroy-btn]');
  const statusBtn = document.querySelector('[data-caa-bulk-status-btn]');
  const statusForm = document.querySelector('[data-caa-bulk-status-form]');
  const statusSelect = document.querySelector('[data-caa-bulk-status-select]');
  const destroyForm = document.querySelector('[data-caa-bulk-destroy-form]');
  const idHosts = document.querySelectorAll('[data-caa-bulk-ids]');
  const selectAllInputs = document.querySelectorAll('[data-caa-select-all-input]');
  const promptEl = document.querySelector('[data-caa-select-prompt]');
  const pageMsg = document.querySelector('[data-caa-select-page-msg]');
  const allMsg = document.querySelector('[data-caa-select-all-msg]');
  const selectAllMatchingBtn = document.querySelector('[data-caa-select-all-matching]');
  const selectAllMatchingLine = selectAllMatchingBtn?.closest('.caa-bulk-bar__line');
  const clearSelectionBtn = document.querySelector('[data-caa-clear-selection]');

  const pageCount = Number(bulkBar?.dataset.pageCount || 0);
  const filteredTotal = Number(bulkBar?.dataset.filteredTotal || 0);
  let selectionMode = 'page';

  const selectedIds = () => rowChecks().filter((input) => input.checked).map((input) => input.value);

  const syncBulkForms = (ids) => {
    const selectAllValue = selectionMode === 'all' ? '1' : '0';
    selectAllInputs.forEach((input) => {
      input.value = selectAllValue;
    });

    idHosts.forEach((host) => {
      host.innerHTML =
        selectionMode === 'all'
          ? ''
          : ids.map((id) => `<input type="hidden" name="ids[]" value="${id}">`).join('');
    });
  };

  const setMode = (mode) => {
    selectionMode = mode;
  };

  const clearSelection = () => {
    setMode('page');
    rowChecks().forEach((input) => {
      input.checked = false;
    });
    if (selectAll) {
      selectAll.checked = false;
      selectAll.indeterminate = false;
    }
    sync();
  };

  const sync = () => {
    const checks = rowChecks();
    const ids = selectedIds();
    const total = checks.length;
    const pageSelected = ids.length;
    const allPageSelected = total > 0 && pageSelected === total;

    if (selectionMode === 'all' && !allPageSelected) {
      setMode('page');
    }

    const hasSelection = selectionMode === 'all' || pageSelected > 0;
    const displayCount = selectionMode === 'all' ? filteredTotal : pageSelected;

    if (selectAll) {
      if (selectionMode === 'all') {
        selectAll.checked = true;
        selectAll.indeterminate = false;
      } else {
        selectAll.checked = allPageSelected;
        selectAll.indeterminate = pageSelected > 0 && pageSelected < total;
      }
    }

    checks.forEach((input) => {
      input.closest('tr')?.classList.toggle('is-selected', input.checked || selectionMode === 'all');
    });

    if (bulkBar) bulkBar.hidden = !hasSelection;
    if (countEl) countEl.textContent = String(displayCount);

    if (promptEl) {
      const showPrompt = allPageSelected && filteredTotal > pageCount;
      promptEl.hidden = !showPrompt;
      if (pageMsg) pageMsg.hidden = selectionMode === 'all';
      if (allMsg) allMsg.hidden = selectionMode !== 'all';
      if (selectAllMatchingLine) {
        selectAllMatchingLine.hidden = selectionMode === 'all';
      } else if (selectAllMatchingBtn) {
        selectAllMatchingBtn.hidden = selectionMode === 'all';
      }
    }

    if (destroyBtn) destroyBtn.disabled = !hasSelection;
    if (statusBtn) statusBtn.disabled = !hasSelection || !statusSelect?.value;

    if (destroyForm) {
      const label = selectionMode === 'all' ? filteredTotal : pageSelected;
      destroyForm.dataset.confirm = `Delete ${label} selected CAA record${label === 1 ? '' : 's'}?`;
    }

    syncBulkForms(ids);
  };

  selectAll?.addEventListener('change', () => {
    setMode('page');
    rowChecks().forEach((input) => {
      input.checked = Boolean(selectAll.checked);
    });
    sync();
  });

  table.addEventListener('change', (event) => {
    if (event.target?.matches?.('[data-caa-row-check]')) {
      if (selectionMode === 'all' && !event.target.checked) {
        setMode('page');
      }
      sync();
    }
  });

  selectAllMatchingBtn?.addEventListener('click', () => {
    setMode('all');
    rowChecks().forEach((input) => {
      input.checked = true;
    });
    if (selectAll) {
      selectAll.checked = true;
      selectAll.indeterminate = false;
    }
    sync();
  });

  clearSelectionBtn?.addEventListener('click', () => {
    clearSelection();
  });

  statusSelect?.addEventListener('change', () => {
    if (statusBtn) {
      const hasSelection =
        selectionMode === 'all' || rowChecks().some((input) => input.checked);
      statusBtn.disabled = !hasSelection || !statusSelect.value;
    }
  });

  statusForm?.addEventListener('submit', (event) => {
    if (!statusSelect?.value) {
      event.preventDefault();
    }
  });

  sync();
}

function normalizeCaaOcrText(rawText) {
  // Handwritten OCR often inserts spaces / junk inside a File No.
  // Keep digits + N, rebuild per line, then emit comma-separated values.
  const cleaned = String(rawText || '')
    .replace(/\r/g, '')
    .replace(/[Nn]/g, 'N')
    .replace(/[^0-9N\n|,;\s]/g, ' ');

  const values = [];

  cleaned.split(/[\n|,;]+/).forEach((line) => {
    const compact = String(line || '').replace(/\s+/g, '');
    if (!compact) return;

    const matches = compact.match(/\d{5,9}N\d{2,6}/g);
    if (matches?.length) {
      values.push(...matches);
      return;
    }

    if (/^\d{6,}$/.test(compact) || /^\d{4,}N\d*$/.test(compact)) {
      values.push(compact);
    }
  });

  // Fallback: scan whole text if line splits failed
  if (values.length === 0) {
    const all = cleaned.replace(/\s+/g, '').match(/\d{5,9}N\d{2,6}/g);
    if (all?.length) values.push(...all);
  }

  const unique = [];
  const seen = new Set();

  values.forEach((value) => {
    const key = value.toUpperCase();
    if (seen.has(key)) return;
    seen.add(key);
    unique.push(key);
  });

  // Repair truncated leading digit when most File Nos share a 7-digit prefix (e.g. 2026008).
  const prefixes = unique
    .map((value) => (value.match(/^(\d{7})N/) || [])[1])
    .filter(Boolean);
  let majorityPrefix = null;
  if (prefixes.length) {
    const counts = {};
    prefixes.forEach((prefix) => {
      counts[prefix] = (counts[prefix] || 0) + 1;
    });
    majorityPrefix = Object.entries(counts).sort((a, b) => b[1] - a[1])[0][0];
  }

  const repaired = unique.map((value) => {
    if (!majorityPrefix) return value;
    const match = value.match(/^(\d+)N(\d+)$/);
    if (!match) return value;
    const digits = match[1];
    if (digits.length === 6 && majorityPrefix.endsWith(digits)) {
      return `${majorityPrefix[0]}${value}`;
    }
    return value;
  });

  return repaired.join(', ');
}

async function prepareCaaOcrImage(file) {
  const objectUrl = URL.createObjectURL(file);

  try {
    const image = await new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => resolve(img);
      img.onerror = () => reject(new Error('Could not load image for OCR.'));
      img.src = objectUrl;
    });

    const source = document.createElement('canvas');
    source.width = image.naturalWidth || image.width;
    source.height = image.naturalHeight || image.height;
    const sctx = source.getContext('2d', { willReadFrequently: true });
    if (!sctx) return file;
    sctx.drawImage(image, 0, 0);

    const { data, width, height } = sctx.getImageData(0, 0, source.width, source.height);

    let minX = width;
    let minY = height;
    let maxX = 0;
    let maxY = 0;

    for (let y = 0; y < height; y += 1) {
      for (let x = 0; x < width; x += 1) {
        const i = (y * width + x) * 4;
        const r = data[i];
        const g = data[i + 1];
        const b = data[i + 2];
        // Blue/black ink is darker than the paper background.
        const luminance = 0.299 * r + 0.587 * g + 0.114 * b;
        if (luminance < 175) {
          if (x < minX) minX = x;
          if (y < minY) minY = y;
          if (x > maxX) maxX = x;
          if (y > maxY) maxY = y;
        }
      }
    }

    if (maxX <= minX || maxY <= minY) {
      return file;
    }

    const pad = 24;
    const cropX = Math.max(0, minX - pad);
    const cropY = Math.max(0, minY - pad);
    const cropW = Math.min(width - cropX, maxX - minX + pad * 2);
    const cropH = Math.min(height - cropY, maxY - minY + pad * 2);

    // Upscale cropped handwriting so thin pen strokes are easier for Tesseract.
    const scale = Math.min(4, Math.max(2.5, 1400 / Math.max(cropW, cropH)));
    const out = document.createElement('canvas');
    out.width = Math.round(cropW * scale);
    out.height = Math.round(cropH * scale);
    const octx = out.getContext('2d', { willReadFrequently: true });
    if (!octx) return file;

    octx.fillStyle = '#ffffff';
    octx.fillRect(0, 0, out.width, out.height);
    octx.imageSmoothingEnabled = true;
    octx.imageSmoothingQuality = 'high';
    octx.drawImage(source, cropX, cropY, cropW, cropH, 0, 0, out.width, out.height);

    const imageData = octx.getImageData(0, 0, out.width, out.height);
    const px = imageData.data;
    for (let i = 0; i < px.length; i += 4) {
      const gray = 0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2];
      // Soft contrast only — hard thresholding breaks thin handwritten strokes.
      const v = Math.max(0, Math.min(255, Math.round((gray - 110) * 1.35 + 128)));
      px[i] = v;
      px[i + 1] = v;
      px[i + 2] = v;
    }
    octx.putImageData(imageData, 0, 0);

    const blob = await new Promise((resolve) => out.toBlob(resolve, 'image/png'));
    return blob || file;
  } finally {
    URL.revokeObjectURL(objectUrl);
  }
}

function scoreCaaOcrText(rawText) {
  const normalized = normalizeCaaOcrText(rawText);
  if (!normalized) return { score: 0, normalized, rawText };

  const parts = normalized.split(',').map((part) => part.trim()).filter(Boolean);
  let score = parts.length * 10;

  parts.forEach((part) => {
    if (/^\d{7}N\d{4}$/.test(part)) score += 8;
    else if (/^\d{6,8}N\d{3,5}$/.test(part)) score += 4;
    if (part.startsWith('20')) score += 2;
  });

  return { score, normalized, rawText };
}

async function recognizeCaaFileNos(imageSources, onProgress) {
  const sources = Array.isArray(imageSources) ? imageSources.filter(Boolean) : [imageSources];
  const { createWorker } = await import('tesseract.js');
  const worker = await createWorker('eng', 1, {
    logger: (message) => {
      if (!onProgress) return;
      if (message.status === 'recognizing text') {
        onProgress(0.25 + (message.progress || 0) * 0.7, 'Reading File No. text…');
      } else if (message.status) {
        onProgress(Math.min(0.25, (message.progress || 0) * 0.25), 'Preparing OCR…');
      }
    },
  });

  try {
    let best = { score: -1, normalized: '', rawText: '' };

    for (const source of sources) {
      for (const psm of ['6', '4']) {
        await worker.setParameters({
          tessedit_char_whitelist: '0123456789Nn',
          tessedit_pageseg_mode: psm,
          user_defined_dpi: '300',
        });

        const result = await worker.recognize(source);
        const ranked = scoreCaaOcrText(result?.data?.text || '');
        if (ranked.score > best.score) {
          best = ranked;
        }
      }
    }

    return best.rawText;
  } finally {
    await worker.terminate();
  }
}

function initCaaOcrModal() {
  const overlay = document.querySelector('[data-caa-ocr-modal]');
  if (!overlay) return;

  const openButtons = document.querySelectorAll('[data-open-caa-ocr-modal]');
  const closeButtons = overlay.querySelectorAll('[data-close-caa-ocr-modal]');
  const upload = overlay.querySelector('[data-caa-ocr-upload]');
  const fileInput = overlay.querySelector('[data-caa-ocr-input]');
  const nameEl = overlay.querySelector('[data-caa-ocr-file-name]');
  const metaEl = overlay.querySelector('[data-caa-ocr-file-meta]');
  const clearBtn = overlay.querySelector('[data-caa-ocr-clear]');
  const preview = overlay.querySelector('[data-caa-ocr-preview]');
  const previewImg = overlay.querySelector('[data-caa-ocr-preview-img]');
  const progress = overlay.querySelector('[data-caa-ocr-progress]');
  const progressBar = overlay.querySelector('[data-caa-ocr-progress-bar]');
  const progressText = overlay.querySelector('[data-caa-ocr-progress-text]');
  const resultWrap = overlay.querySelector('[data-caa-ocr-result]');
  const resultText = overlay.querySelector('[data-caa-ocr-text]');
  const submitBtn = overlay.querySelector('[data-caa-ocr-submit]');
  const applyBtn = overlay.querySelector('[data-caa-ocr-apply]');
  const copyBtn = overlay.querySelector('[data-caa-ocr-copy]');
  const fileNosField = document.querySelector('[data-caa-file-nos]');

  let objectUrl = null;
  let scanning = false;

  const setProgress = (ratio, label) => {
    if (progressBar) progressBar.style.width = `${Math.max(0, Math.min(100, Math.round(ratio * 100)))}%`;
    if (progressText) progressText.textContent = label || 'Scanning image…';
  };

  const reset = () => {
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }
    if (fileInput) fileInput.value = '';
    upload?.classList.remove('file-upload--selected');
    if (nameEl) nameEl.textContent = nameEl.dataset.emptyName || 'Choose an image to scan';
    if (metaEl) metaEl.textContent = metaEl.dataset.emptyMeta || '';
    if (clearBtn) clearBtn.hidden = true;
    if (preview) preview.hidden = true;
    if (previewImg) previewImg.removeAttribute('src');
    if (progress) progress.hidden = true;
    setProgress(0, 'Scanning image…');
    if (resultWrap) resultWrap.hidden = true;
    if (resultText) resultText.value = '';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.hidden = false;
    }
    if (applyBtn) applyBtn.hidden = true;
    scanning = false;
  };

  const open = () => {
    reset();
    overlay.hidden = false;
    document.body.classList.add('modal-open');
  };

  const close = () => {
    if (scanning) return;
    reset();
    overlay.hidden = true;
    document.body.classList.remove('modal-open');
  };

  const syncSelectedFile = () => {
    const file = fileInput?.files?.[0];
    if (!file) {
      reset();
      return;
    }

    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = URL.createObjectURL(file);

    upload?.classList.add('file-upload--selected');
    if (nameEl) nameEl.textContent = file.name;
    if (metaEl) {
      metaEl.textContent = `${(file.size / 1024).toFixed(1)} KB · Ready to scan`;
    }
    if (clearBtn) clearBtn.hidden = false;
    if (preview) preview.hidden = false;
    if (previewImg) previewImg.src = objectUrl;
    if (resultWrap) resultWrap.hidden = true;
    if (resultText) resultText.value = '';
    if (applyBtn) applyBtn.hidden = true;
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.hidden = false;
    }
  };

  const normalizeFileNosField = () => {
    if (!fileNosField) return;
    const normalized = normalizeCaaOcrText(fileNosField.value);
    if (normalized !== fileNosField.value.trim()) {
      fileNosField.value = normalized;
    }
  };

  fileNosField?.addEventListener('paste', () => {
    window.setTimeout(normalizeFileNosField, 0);
  });
  fileNosField?.addEventListener('blur', normalizeFileNosField);

  openButtons.forEach((btn) => btn.addEventListener('click', open));
  closeButtons.forEach((btn) => btn.addEventListener('click', close));
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay) close();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !overlay.hidden) close();
  });

  fileInput?.addEventListener('change', syncSelectedFile);
  clearBtn?.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();
    reset();
  });

  submitBtn?.addEventListener('click', async () => {
    const file = fileInput?.files?.[0];
    if (!file || scanning) return;

    scanning = true;
    submitBtn.disabled = true;
    if (progress) progress.hidden = false;
    if (resultWrap) resultWrap.hidden = true;
    if (applyBtn) applyBtn.hidden = true;
    setProgress(0.05, 'Preparing handwriting image…');

    try {
      const prepared = await prepareCaaOcrImage(file);
      setProgress(0.18, 'Loading OCR engine…');
      // Try both original and preprocessed images; keep the stronger File No. parse.
      const rawText = await recognizeCaaFileNos([file, prepared], setProgress);
      const text = normalizeCaaOcrText(rawText);
      setProgress(1, 'Scan complete');

      if (!text) {
        window.appAlert?.warning?.(
          'No readable File No. was found. Try a clearer, closer photo of the handwritten numbers.',
          'OCR Empty'
        );
        scanning = false;
        submitBtn.disabled = false;
        return;
      }

      if (resultText) resultText.value = text;
      if (resultWrap) resultWrap.hidden = false;
      if (applyBtn) applyBtn.hidden = false;
      if (progress) progress.hidden = true;
      window.appAlert?.success?.(
        'File No. values extracted. Review digits once before applying — handwriting OCR can misread similar numbers.',
        'Scan Complete'
      );
    } catch (error) {
      console.error(error);
      window.appAlert?.error?.('Could not scan this image. Please try another file.', 'OCR Failed');
      if (progress) progress.hidden = true;
    } finally {
      scanning = false;
      submitBtn.disabled = !fileInput?.files?.[0];
    }
  });

  copyBtn?.addEventListener('click', async () => {
    const value = resultText?.value?.trim() || '';
    if (!value) {
      window.appAlert?.error?.('Extracted text is empty.');
      return;
    }
    try {
      await navigator.clipboard.writeText(value);
      window.appAlert?.success?.('Extracted text copied to clipboard.', 'Copied');
    } catch {
      window.appAlert?.error?.('Failed to copy to clipboard.');
    }
  });

  applyBtn?.addEventListener('click', () => {
    const value = normalizeCaaOcrText(resultText?.value || '');
    if (!value) {
      window.appAlert?.error?.('Extracted text is empty.');
      return;
    }
    if (resultText) resultText.value = value;
    if (fileNosField) {
      fileNosField.value = value;
      fileNosField.focus();
    }
    close();
    window.appAlert?.success?.('File No. filled with comma-separated scanned values.', 'Applied');
  });
}

function initOfficeLoginModal() {
  const overlay = document.querySelector('[data-office-login-modal]');
  if (!overlay) return;

  const form = overlay.querySelector('[data-office-login-form]');
  const openButtons = document.querySelectorAll('[data-open-office-login-modal]');
  const editButtons = document.querySelectorAll('[data-edit-office-login]');
  const closeButtons = overlay.querySelectorAll('[data-close-office-login-modal]');
  const titleEl = overlay.querySelector('[data-office-login-title]');
  const submitBtn = overlay.querySelector('[data-office-login-submit]');
  const methodInput = overlay.querySelector('[data-office-login-method]');
  const modeInput = overlay.querySelector('[data-office-login-mode]');
  const idInput = overlay.querySelector('[data-office-login-id]');
  const nameInput = overlay.querySelector('[data-office-login-name]');
  const useridInput = overlay.querySelector('[data-office-login-userid]');
  const emailInput = overlay.querySelector('[data-office-login-email]');
  const departmentInput = overlay.querySelector('[data-office-login-department]');
  const roleInput = overlay.querySelector('[data-office-login-role]');
  const statusInput = overlay.querySelector('[data-office-login-status]');
  const passwordInput = overlay.querySelector('[data-office-login-password]');
  const passwordConfirmInput = overlay.querySelector('[data-office-login-password-confirmation]');
  const passwordRequiredMarks = overlay.querySelectorAll('[data-office-login-password-required]');
  const departmentRequiredMark = overlay.querySelector('[data-department-required-mark]');
  const storeUrl = overlay.dataset.storeUrl || '';

  const clearFieldErrors = () => {
    form?.querySelectorAll('.field-error').forEach((el) => {
      el.textContent = '';
      el.classList.remove('field-error--active');
    });
    form?.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
  };

  const syncDepartmentRequired = () => {
    const isAdditional = String(roleInput?.value || '') === 'additional_account';
    if (departmentRequiredMark) {
      departmentRequiredMark.hidden = !isAdditional;
    }
  };

  const setPasswordRequired = (required) => {
    passwordRequiredMarks.forEach((mark) => {
      mark.hidden = !required;
    });
    if (passwordInput) passwordInput.required = required;
    if (passwordConfirmInput) passwordConfirmInput.required = required;
    if (passwordInput && !required) {
      passwordInput.placeholder = 'Leave blank to keep current password';
    } else if (passwordInput) {
      passwordInput.placeholder = '';
    }
  };

  const setEditMode = (isEdit) => {
    if (form) form.setAttribute('data-is-edit', isEdit ? '1' : '0');
  };

  const fillCreate = () => {
    if (!form) return;
    form.action = storeUrl;
    if (methodInput) methodInput.value = 'POST';
    if (modeInput) modeInput.value = 'create';
    if (idInput) idInput.value = '';
    if (titleEl) titleEl.textContent = 'New Office Login';
    if (submitBtn) submitBtn.textContent = 'Create Office Login';
    if (nameInput) nameInput.value = '';
    if (useridInput) useridInput.value = '';
    if (emailInput) emailInput.value = '';
    if (departmentInput) departmentInput.value = '';
    if (roleInput) roleInput.value = 'adm';
    if (statusInput) statusInput.value = 'active';
    if (passwordInput) passwordInput.value = '';
    if (passwordConfirmInput) passwordConfirmInput.value = '';
    setEditMode(false);
    setPasswordRequired(true);
    syncDepartmentRequired();
    clearFieldErrors();
  };

  const fillEdit = (data) => {
    if (!form) return;
    form.action = data.updateUrl || storeUrl;
    if (methodInput) methodInput.value = 'PUT';
    if (modeInput) modeInput.value = 'edit';
    if (idInput) idInput.value = data.id || '';
    if (titleEl) titleEl.textContent = 'Edit Office Login';
    if (submitBtn) submitBtn.textContent = 'Update Office Login';
    if (nameInput) nameInput.value = data.name || '';
    if (useridInput) useridInput.value = data.allottedUserid || '';
    if (emailInput) emailInput.value = data.email || '';
    if (departmentInput) departmentInput.value = data.departmentId || '';
    if (roleInput) roleInput.value = data.role || 'adm';
    if (statusInput) statusInput.value = data.status || 'active';
    if (passwordInput) passwordInput.value = '';
    if (passwordConfirmInput) passwordConfirmInput.value = '';
    setEditMode(true);
    setPasswordRequired(false);
    syncDepartmentRequired();
    clearFieldErrors();
  };

  const open = () => {
    overlay.hidden = false;
    document.body.classList.add('modal-open');
    window.setTimeout(() => nameInput?.focus(), 30);
  };

  const close = () => {
    overlay.hidden = true;
    document.body.classList.remove('modal-open');
    if (overlay.dataset.forceOpen !== '1') {
      fillCreate();
    }
  };

  openButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      fillCreate();
      open();
    });
  });

  editButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      fillEdit({
        id: btn.dataset.id,
        name: btn.dataset.name,
        allottedUserid: btn.dataset.allottedUserid || '',
        email: btn.dataset.email,
        departmentId: btn.dataset.departmentId || '',
        role: btn.dataset.role,
        status: btn.dataset.status,
        updateUrl: btn.dataset.updateUrl,
      });
      open();
    });
  });

  roleInput?.addEventListener('change', syncDepartmentRequired);

  closeButtons.forEach((btn) => btn.addEventListener('click', close));
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay) close();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !overlay.hidden) close();
  });

  if (overlay.dataset.forceOpen === '1') {
    const mode = overlay.dataset.forceMode || 'create';
    setEditMode(mode === 'edit');
    setPasswordRequired(mode !== 'edit');
    syncDepartmentRequired();
    if (titleEl) {
      titleEl.textContent = mode === 'edit' ? 'Edit Office Login' : 'New Office Login';
    }
    if (submitBtn) {
      submitBtn.textContent = mode === 'edit' ? 'Update Office Login' : 'Create Office Login';
    }
    open();
  }
}

function initWhatsappBroadcastPicker() {
  const picker = document.querySelector('[data-broadcast-picker]');
  if (!picker) return;

  const tabs = picker.querySelectorAll('[data-broadcast-section-tab]');
  const panels = picker.querySelectorAll('[data-broadcast-section-panel]');
  const countEl = picker.querySelector('[data-broadcast-selected-count]');
  let contactInputs = [];
  let contactsByPhone = new Map();
  let contactsBySection = new Map();

  const rebuildContactIndex = () => {
    contactInputs = Array.from(picker.querySelectorAll('[data-broadcast-contact]'));
    contactsByPhone = new Map();
    contactsBySection = new Map();
    contactInputs.forEach((input) => {
      input._contactItem = input.closest('[data-broadcast-contact-item]');
      input._contactItem?.classList.toggle('is-selected', input.checked);
      const phone = input.value;
      if (!contactsByPhone.has(phone)) contactsByPhone.set(phone, []);
      contactsByPhone.get(phone).push(input);
      const section = input.dataset.section || '';
      if (!contactsBySection.has(section)) contactsBySection.set(section, []);
      contactsBySection.get(section).push(input);
    });
  };

  const contacts = () => contactInputs;

  const setContactChecked = (input, checked) => {
    input.checked = checked;
    input._contactItem?.classList.toggle('is-selected', checked);
  };

  rebuildContactIndex();
  const pickerToggle = picker.querySelector('[data-broadcast-picker-toggle]');
  const pickerBody = picker.querySelector('[data-broadcast-picker-body]');
  const pickerHead = picker.querySelector('[data-broadcast-picker-head]');

  const setPickerExpanded = (expanded) => {
    picker.classList.toggle('is-expanded', expanded);
    if (pickerBody) pickerBody.hidden = !expanded;
    if (pickerToggle) {
      pickerToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      pickerToggle.setAttribute('aria-label', expanded ? 'Collapse select contacts' : 'Expand select contacts');
    }
  };

  pickerHead?.addEventListener('click', () => {
    setPickerExpanded(!picker.classList.contains('is-expanded'));
  });

  setPickerExpanded(true);

  const selectedCount = () => contacts().filter((input) => input.checked).length;

  const syncSectionToggle = (section) => {
    const toggle = picker.querySelector(`[data-broadcast-select-section="${section}"]`);
    if (!toggle) return;
    const items = contactsBySection.get(section) || [];
    let visibleCount = 0;
    let checkedVisible = 0;
    items.forEach((input) => {
      if (input._contactItem?.hidden) return;
      visibleCount += 1;
      if (input.checked) checkedVisible += 1;
    });
    toggle.checked = visibleCount > 0 && checkedVisible === visibleCount;
    toggle.indeterminate = checkedVisible > 0 && checkedVisible < visibleCount;
  };

  const sync = () => {
    if (countEl) countEl.textContent = String(selectedCount());

    picker.querySelectorAll('[data-broadcast-select-section]').forEach((toggle) => {
      syncSectionToggle(toggle.dataset.broadcastSelectSection);
    });
  };

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const section = tab.dataset.broadcastSectionTab;
      tabs.forEach((btn) => {
        const active = btn === tab;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      panels.forEach((panel) => {
        const active = panel.dataset.broadcastSectionPanel === section;
        panel.classList.toggle('is-active', active);
        panel.hidden = !active;
      });
    });
  });

  const applySectionFilters = (section) => {
    const search = picker.querySelector(`[data-broadcast-section-search="${section}"]`);
    const query = (search?.value || '').trim().toLowerCase();
    const status = picker.querySelector('[data-broadcast-caa-status]')?.value || '';
    const officer = picker.querySelector('[data-broadcast-caa-officer]')?.value || '';
    const items = Array.from(picker.querySelectorAll(`[data-broadcast-section-list="${section}"] [data-broadcast-contact-item]`));
    let visibleCount = 0;

    items.forEach((item) => {
      const matchesSearch = query === '' || (item.dataset.search || '').includes(query);
      let matchesStatus = true;
      let matchesOfficer = true;

      if (section === 'caa') {
        matchesStatus = status === '' || (item.dataset.status || '') === status;
        if (officer === '__unallocated__') {
          matchesOfficer = !(item.dataset.officer || '');
        } else if (officer !== '') {
          matchesOfficer = (item.dataset.officer || '') === officer;
        }
      }

      const visible = matchesSearch && matchesStatus && matchesOfficer;
      item.hidden = !visible;
      if (visible) visibleCount += 1;
    });

    const empty = picker.querySelector(`[data-broadcast-section-panel="${section}"] [data-broadcast-filter-empty]`);
    if (empty) empty.hidden = items.length === 0 || visibleCount > 0;

    if (section === 'caa') {
      const countLabel = picker.querySelector('[data-broadcast-caa-visible-count]');
      if (countLabel) {
        countLabel.textContent = `Showing ${visibleCount} of ${items.length} applications`;
      }
      const tabCount = picker.querySelector('[data-broadcast-section-tab="caa"] span');
      if (tabCount) {
        tabCount.textContent = visibleCount === items.length ? String(items.length) : `${visibleCount}/${items.length}`;
      }
    }

    syncSectionToggle(section);
  };

  picker.querySelectorAll('[data-broadcast-section-search]').forEach((input) => {
    input.addEventListener('input', () => {
      applySectionFilters(input.dataset.broadcastSectionSearch);
    });
  });

  picker.querySelectorAll('[data-broadcast-caa-status], [data-broadcast-caa-officer]').forEach((select) => {
    select.addEventListener('change', () => {
      applySectionFilters('caa');
    });
  });

  picker.querySelectorAll('[data-broadcast-select-section]').forEach((toggle) => {
    toggle.addEventListener('change', () => {
      const section = toggle.dataset.broadcastSelectSection;
      const checked = toggle.checked;
      const phones = new Set();
      (contactsBySection.get(section) || []).forEach((input) => {
        if (input._contactItem?.hidden) return;
        setContactChecked(input, checked);
        phones.add(input.value);
      });
      phones.forEach((phone) => {
        (contactsByPhone.get(phone) || []).forEach((other) => {
          setContactChecked(other, checked);
        });
      });
      sync();
    });
  });

  picker.addEventListener('change', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.matches('[data-broadcast-contact]')) return;
    setContactChecked(input, input.checked);
    (contactsByPhone.get(input.value) || []).forEach((other) => {
      if (other !== input) setContactChecked(other, input.checked);
    });
    sync();
  });

  sync();
}

function initCaaOfficerModal() {
  const overlay = document.querySelector('[data-caa-officer-modal]');
  if (!overlay) return;

  const form = overlay.querySelector('[data-caa-officer-form]');
  const openButtons = document.querySelectorAll('[data-open-caa-officer-modal]');
  const editButtons = document.querySelectorAll('[data-edit-caa-officer]');
  const closeButtons = overlay.querySelectorAll('[data-close-caa-officer-modal]');
  const titleEl = overlay.querySelector('[data-caa-officer-title]');
  const submitBtn = overlay.querySelector('[data-caa-officer-submit]');
  const methodInput = overlay.querySelector('[data-caa-officer-method]');
  const modeInput = overlay.querySelector('[data-caa-officer-mode]');
  const idInput = overlay.querySelector('[data-caa-officer-id]');
  const nameInput = overlay.querySelector('[data-caa-officer-name]');
  const useridInput = overlay.querySelector('[data-caa-officer-userid]');
  const emailInput = overlay.querySelector('[data-caa-officer-email]');
  const departmentInput = overlay.querySelector('[data-caa-officer-department]');
  const statusInput = overlay.querySelector('[data-caa-officer-status]');
  const passwordInput = overlay.querySelector('[data-caa-officer-password]');
  const passwordConfirmInput = overlay.querySelector('[data-caa-officer-password-confirmation]');
  const passwordRequiredMarks = overlay.querySelectorAll('[data-caa-officer-password-required]');
  const storeUrl = overlay.dataset.storeUrl || '';

  const clearFieldErrors = () => {
    form?.querySelectorAll('.field-error').forEach((el) => {
      el.textContent = '';
      el.classList.remove('field-error--active');
    });
    form?.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
  };

  const setPasswordRequired = (required) => {
    passwordRequiredMarks.forEach((mark) => {
      mark.hidden = !required;
    });
    if (passwordInput) passwordInput.required = required;
    if (passwordConfirmInput) passwordConfirmInput.required = required;
    if (passwordInput && !required) {
      passwordInput.placeholder = 'Leave blank to keep current password';
    } else if (passwordInput) {
      passwordInput.placeholder = '';
    }
  };

  const fillCreate = () => {
    if (!form) return;
    form.action = storeUrl;
    if (methodInput) methodInput.value = 'POST';
    if (modeInput) modeInput.value = 'create';
    if (idInput) idInput.value = '';
    if (titleEl) titleEl.textContent = 'Add CAA Officer';
    if (submitBtn) submitBtn.textContent = 'Create Officer';
    if (nameInput) nameInput.value = '';
    if (useridInput) useridInput.value = '';
    if (emailInput) emailInput.value = '';
    if (departmentInput) departmentInput.value = '';
    if (statusInput) statusInput.value = 'active';
    if (passwordInput) passwordInput.value = '';
    if (passwordConfirmInput) passwordConfirmInput.value = '';
    setPasswordRequired(true);
    clearFieldErrors();
  };

  const fillEdit = (data) => {
    if (!form) return;
    form.action = data.updateUrl || storeUrl;
    if (methodInput) methodInput.value = 'PUT';
    if (modeInput) modeInput.value = 'edit';
    if (idInput) idInput.value = data.id || '';
    if (titleEl) titleEl.textContent = 'Edit CAA Officer';
    if (submitBtn) submitBtn.textContent = 'Update Officer';
    if (nameInput) nameInput.value = data.name || '';
    if (useridInput) useridInput.value = data.allottedUserid || '';
    if (emailInput) emailInput.value = data.email || '';
    if (departmentInput) departmentInput.value = data.departmentId || '';
    if (statusInput) statusInput.value = data.status || 'active';
    if (passwordInput) passwordInput.value = '';
    if (passwordConfirmInput) passwordConfirmInput.value = '';
    setPasswordRequired(false);
    clearFieldErrors();
  };

  const open = () => {
    overlay.hidden = false;
    document.body.classList.add('modal-open');
    window.setTimeout(() => nameInput?.focus(), 30);
  };

  const close = () => {
    overlay.hidden = true;
    document.body.classList.remove('modal-open');
    if (overlay.dataset.forceOpen !== '1') {
      fillCreate();
    }
  };

  openButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      fillCreate();
      open();
    });
  });

  editButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      fillEdit({
        id: btn.dataset.id,
        name: btn.dataset.name,
        allottedUserid: btn.dataset.allottedUserid,
        email: btn.dataset.email,
        departmentId: btn.dataset.departmentId || '',
        status: btn.dataset.status,
        updateUrl: btn.dataset.updateUrl,
      });
      open();
    });
  });

  closeButtons.forEach((btn) => btn.addEventListener('click', close));
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay) close();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !overlay.hidden) close();
  });

  if (overlay.dataset.forceOpen === '1') {
    const mode = overlay.dataset.forceMode || 'create';
    setPasswordRequired(mode !== 'edit');
    if (titleEl) {
      titleEl.textContent = mode === 'edit' ? 'Edit CAA Officer' : 'Add CAA Officer';
    }
    if (submitBtn) {
      submitBtn.textContent = mode === 'edit' ? 'Update Officer' : 'Create Officer';
    }
    open();
  }
}

function initCaaImportModal() {
  const overlay = document.querySelector('[data-caa-import-modal]');
  if (!overlay) return;

  const form = overlay.querySelector('[data-caa-import-form]');
  const openButtons = document.querySelectorAll('[data-open-caa-import-modal]');
  const closeButtons = overlay.querySelectorAll('[data-close-caa-import-modal]');
  const fileInput = form?.querySelector('input[type="file"]');
  const fileUpload = form?.querySelector('[data-file-upload]');
  const nameEl = form?.querySelector('[data-file-name]');
  const metaEl = form?.querySelector('[data-file-meta]');
  const clearBtn = form?.querySelector('[data-file-clear]');

  const resetForm = () => {
    if (!form) return;
    form.reset();
    if (fileInput) fileInput.value = '';
    fileUpload?.classList.remove('file-upload--selected', 'is-invalid');
    if (nameEl) nameEl.textContent = nameEl.dataset.emptyName || 'Choose .csv or .xlsx file';
    if (metaEl) metaEl.textContent = metaEl.dataset.emptyMeta || '';
    if (clearBtn) clearBtn.hidden = true;
    form.querySelectorAll('.field-error').forEach((el) => {
      el.textContent = '';
      el.classList.remove('field-error--active');
    });
  };

  const open = ({ reset = false } = {}) => {
    if (reset && overlay.dataset.forceOpen !== '1') {
      resetForm();
    }
    overlay.hidden = false;
    document.body.classList.add('modal-open');
  };

  const close = () => {
    if (overlay.dataset.forceOpen !== '1') {
      resetForm();
    }
    overlay.hidden = true;
    document.body.classList.remove('modal-open');
  };

  openButtons.forEach((btn) => btn.addEventListener('click', () => open({ reset: true })));
  closeButtons.forEach((btn) => btn.addEventListener('click', close));
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay) close();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !overlay.hidden) close();
  });

  if (overlay.dataset.forceOpen === '1') {
    open();
  }
}

function initCopyButtons() {
  document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      const targetId = button.dataset.copy;
      const label = button.dataset.copyLabel || 'Value';
      const input = document.getElementById(targetId);
      const value = input?.value || '';
      if (!value) {
        window.appAlert.error(`${label} is empty.`);
        return;
      }
      try {
        await navigator.clipboard.writeText(value);
        await window.appAlert.success(`${label} copied to clipboard.`);
      } catch {
        window.appAlert.error('Failed to copy to clipboard.');
      }
    });
  });
}

function initAutoSubmitFilters() {
  document.querySelectorAll('form[data-filter-form]').forEach((form) => {
    form.querySelectorAll('select').forEach((select) => {
      select.addEventListener('change', () => form.submit());
    });
  });
}

function initImportFileTrigger() {
  document.querySelectorAll('[data-import-trigger]').forEach((label) => {
    const input = label.querySelector('input[type="file"]');
    input?.addEventListener('change', () => {
      if (input.files?.length) {
        const form = label.closest('form');
        setSubmitLoading(prepareSubmitControl(label), 'Uploading...');
        form?.submit();
      }
    });
  });
}

function initProfileMenu() {
  const wrap = document.querySelector('[data-profile-menu]');
  if (!wrap) return;

  const toggle = wrap.querySelector('[data-profile-toggle]');
  const menu = wrap.querySelector('.topbar-profile__menu');
  if (!toggle || !menu) return;

  const setOpen = (open) => {
    wrap.classList.toggle('is-open', open);
    menu.hidden = !open;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  toggle.addEventListener('click', (event) => {
    event.stopPropagation();
    setOpen(menu.hidden);
  });

  document.addEventListener('click', (event) => {
    if (!wrap.contains(event.target)) {
      setOpen(false);
    }
  });

  window.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setOpen(false);
  });
}

function getTimeGreeting() {
  const hour = new Date().getHours();
  if (hour < 12) {
    return { text: 'Good Morning', period: 'morning' };
  }
  if (hour < 17) {
    return { text: 'Good Afternoon', period: 'afternoon' };
  }
  return { text: 'Good Evening', period: 'evening' };
}

const TIME_GREETING_ICONS = {
  morning: `
    <circle cx="12" cy="12" r="4" />
    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
  `,
  afternoon: `
    <circle cx="12" cy="12" r="4" />
    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
  `,
  evening: `
    <path d="M21 14.5A8.5 8.5 0 0 1 9.5 3 7 7 0 1 0 21 14.5z" />
  `,
};

function initTimeGreeting() {
  const root = document.querySelector('[data-time-greeting]');
  if (!root) return;

  const textEl = root.querySelector('[data-time-greeting-text]');
  const iconEl = root.querySelector('.topbar__time-greeting-icon');
  if (!textEl) return;

  const applyGreeting = () => {
    const greeting = getTimeGreeting();
    root.setAttribute('aria-label', greeting.text);
    if (iconEl) {
      iconEl.innerHTML = TIME_GREETING_ICONS[greeting.period] || TIME_GREETING_ICONS.morning;
      iconEl.classList.toggle('is-evening', greeting.period === 'evening');
    }
    return greeting.text;
  };

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduceMotion) {
    textEl.textContent = applyGreeting();
    textEl.classList.add('is-complete');
    return;
  }

  const TYPE_SPEED = 60;
  const ERASE_SPEED = 32;
  const HOLD_AFTER_TYPE = 2400;
  const HOLD_AFTER_ERASE = 550;

  let text = '';
  let count = 0;

  // Re-reads the clock on every cycle so the greeting stays correct across noon/evening.
  const startCycle = () => {
    text = applyGreeting();
    count = 0;
    textEl.textContent = '';
    textEl.classList.remove('is-paused');
    window.setTimeout(type, TYPE_SPEED);
  };

  const type = () => {
    if (count >= text.length) {
      textEl.classList.add('is-paused');
      window.setTimeout(erase, HOLD_AFTER_TYPE);
      return;
    }
    count += 1;
    textEl.textContent = text.slice(0, count);
    window.setTimeout(type, TYPE_SPEED);
  };

  const erase = () => {
    textEl.classList.remove('is-paused');
    if (count <= 0) {
      textEl.classList.add('is-paused');
      window.setTimeout(startCycle, HOLD_AFTER_ERASE);
      return;
    }
    count -= 1;
    textEl.textContent = text.slice(0, count);
    window.setTimeout(erase, ERASE_SPEED);
  };

  window.setTimeout(startCycle, 280);
}

function initGlobalDatePickers() {
  document.querySelectorAll('input[type="date"]').forEach((input) => {
    if (input.dataset.datePickerReady === '1') return;
    input.dataset.datePickerReady = '1';

    const currentValue = input.value || '';
    input.type = 'text';
    input.setAttribute('placeholder', 'dd-mm-yyyy');
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('inputmode', 'numeric');

    flatpickr(input, {
      dateFormat: 'Y-m-d',
      altInput: true,
      altFormat: 'd-m-Y',
      allowInput: true,
      disableMobile: true,
      defaultDate: currentValue || null,
      onReady: (_selectedDates, _dateStr, instance) => {
        if (instance.altInput) {
          instance.altInput.className = input.className;
          instance.altInput.placeholder = 'dd-mm-yyyy';
          if (input.id) {
            instance.altInput.id = `${input.id}_display`;
          }
          if (input.getAttribute('aria-invalid')) {
            instance.altInput.setAttribute(
              'aria-invalid',
              input.getAttribute('aria-invalid')
            );
          }
          if (input.getAttribute('aria-describedby')) {
            instance.altInput.setAttribute(
              'aria-describedby',
              input.getAttribute('aria-describedby')
            );
          }
        }
      },
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initFlashMessages();
  initSidebar();
  initLogoutConfirm();
  initConfirmForms();
  initPasswordToggle();
  initLoginSubmitLoader();
  initFormSubmitLoaders();
  initFileUpload();
  initLocationModal();
  initParameterModal();
  initCaaImportModal();
  initCaaOfficerModal();
  initOfficeLoginModal();
  initCaaOcrModal();
  initCaaTableScroll();
  initCaaRowSelection();
  initCopyButtons();
  initAutoSubmitFilters();
  initImportFileTrigger();
  initProfileMenu();
  initTimeGreeting();
  initOfficeLoginStatus();
  initWhatsappBroadcastPicker();
  initGlobalDatePickers();
});
