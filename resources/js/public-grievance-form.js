import $ from 'jquery';
import 'jquery-validation';
import 'jquery-validation/dist/additional-methods';

window.$ = window.jQuery = $;

function setFieldInvalid(element, invalid) {
  const $el = $(element);
  $el.toggleClass('is-invalid', invalid);
  $el.attr('aria-invalid', invalid ? 'true' : 'false');
}

function errorSlot($form, name) {
  return $form.find(`[data-error-for="${name}"]`);
}

function setButtonLoading(button, loadingText) {
  if (!button || button.dataset.loadingActive === '1') {
    return;
  }

  button.dataset.loadingActive = '1';
  button.disabled = true;
  button.setAttribute('aria-busy', 'true');
  button.classList.add('is-loading');

  const spinner = button.querySelector('[data-btn-spinner]');
  const label = button.querySelector('[data-btn-label]');

  if (spinner) {
    spinner.hidden = false;
  }

  if (label && loadingText) {
    label.textContent = loadingText;
  }
}

function bindServerErrors($form) {
  $form.find('[data-error-for]').each(function markServerErrors() {
    const $slot = $(this);
    if ($.trim($slot.text()) !== '') {
      $slot.addClass('field-error--active').show();
      const name = $slot.attr('data-error-for');
      if (name) {
        $form.find(`[name="${name}"]`).addClass('is-invalid').attr('aria-invalid', 'true');
      }
    } else {
      $slot.hide();
    }
  });
}

function validationOptions($form, { rules, messages, loadingText }) {
  return {
    ignore: [],
    focusInvalid: true,
    errorElement: 'span',
    errorClass: 'field-error field-error--active',
    validClass: 'is-valid',
    onkeyup: false,
    onclick: false,
    onfocusout(element) {
      if (element.name === '_token' || element.name === '_method') {
        return;
      }
      $(element).valid();
    },
    rules,
    messages,
    errorPlacement(error, element) {
      const name = element.attr('name');
      const $slot = errorSlot($form, name);

      if ($slot.length) {
        $slot
          .attr('id', error.attr('id') || `error-${name}`)
          .addClass('field-error field-error--active')
          .text(error.text())
          .show();
        return;
      }

      error.insertAfter(element);
    },
    highlight(element) {
      setFieldInvalid(element, true);
    },
    unhighlight(element) {
      setFieldInvalid(element, false);
      const name = $(element).attr('name');
      const $slot = errorSlot($form, name);
      if ($slot.length && !$(element).hasClass('is-invalid')) {
        $slot.removeClass('field-error--active').empty().hide();
      }
    },
    success(label, element) {
      const name = $(element).attr('name');
      const $slot = errorSlot($form, name);
      if ($slot.length) {
        $slot.removeClass('field-error--active').empty().hide();
      } else {
        label.remove();
      }
      setFieldInvalid(element, false);
    },
    invalidHandler(event, validator) {
      if (!validator.numberOfInvalids()) {
        return;
      }

      const first = validator.errorList[0]?.element;
      if (!first) {
        return;
      }

      first.focus({ preventScroll: true });
      first.scrollIntoView({ behavior: 'smooth', block: 'center' });
    },
    submitHandler(form) {
      const button = form.querySelector('[data-pg-submit]');
      setButtonLoading(button, loadingText);
      form.submit();
    },
  };
}

function initSupportFormValidation() {
  const $form = $('[data-pg-form]');
  if (!$form.length || !$form.validate) {
    return;
  }

  $form.validate(validationOptions($form, {
    loadingText: 'Submitting…',
    rules: {
      citizen_name: {
        required: true,
        maxlength: 255,
      },
      citizen_email: {
        email: true,
        maxlength: 255,
      },
      citizen_phone: {
        required: true,
        minlength: 8,
        maxlength: 20,
        pattern: /^[0-9+\-\s()]+$/,
      },
      department_id: {
        required: true,
      },
      subject: {
        required: true,
        maxlength: 255,
      },
      description: {
        required: true,
        maxlength: 5000,
      },
    },
    messages: {
      citizen_name: {
        required: 'Please enter your full name.',
        maxlength: 'Name may not be greater than 255 characters.',
      },
      citizen_email: {
        email: 'Please enter a valid email address.',
        maxlength: 'Email may not be greater than 255 characters.',
      },
      citizen_phone: {
        required: 'Please enter your phone or WhatsApp number.',
        minlength: 'Phone number looks too short.',
        maxlength: 'Phone number looks too long.',
        pattern: 'Please enter a valid phone or WhatsApp number.',
      },
      department_id: {
        required: 'Please select a department.',
      },
      subject: {
        required: 'Please enter a subject.',
        maxlength: 'Subject may not be greater than 255 characters.',
      },
      description: {
        required: 'Please describe your complaint.',
        maxlength: 'Details may not be greater than 5000 characters.',
      },
    },
  }));

  bindServerErrors($form);
}

function initTrackFormValidation() {
  const $form = $('[data-pg-track-form]');
  if (!$form.length || !$form.validate) {
    return;
  }

  $form.validate(validationOptions($form, {
    loadingText: 'Tracking…',
    rules: {
      ticket_number: {
        required: true,
        maxlength: 20,
      },
    },
    messages: {
      ticket_number: {
        required: 'Please enter your ticket ID.',
        maxlength: 'Ticket ID looks invalid.',
      },
    },
  }));

  bindServerErrors($form);
}

document.addEventListener('DOMContentLoaded', () => {
  initSupportFormValidation();
  initTrackFormValidation();
});
