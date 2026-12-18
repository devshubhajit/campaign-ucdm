import $ from 'jquery';
import 'jquery-validation';

window.$ = window.jQuery = $;

function setFieldInvalid(element, invalid) {
  const $el = $(element);
  $el.toggleClass('is-invalid', invalid);
  $el.attr('aria-invalid', invalid ? 'true' : 'false');
}

function errorSlot($form, name) {
  return $form.find(`[data-error-for="${name}"]`);
}

function initOfficeLoginFormValidation() {
  const $form = $('[data-office-login-form]');
  if (!$form.length || !$form.validate) {
    return;
  }

  const isEditMode = () => {
    const value = $form.attr('data-is-edit');
    return value === '1' || value === 'true';
  };

  $form.validate({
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
    rules: {
      name: {
        required: true,
        maxlength: 255,
      },
      allotted_userid: {
        required: true,
        maxlength: 120,
      },
      email: {
        email: true,
        maxlength: 255,
      },
      role: {
        required: true,
      },
      status: {
        required: true,
      },
      department_id: {
        required() {
          return String($form.find('[name="role"]').val() || '') === 'additional_account';
        },
      },
      password: {
        required() {
          return !isEditMode();
        },
        minlength: 8,
      },
      password_confirmation: {
        required() {
          return !isEditMode() || String($form.find('[name="password"]').val() || '').length > 0;
        },
        equalTo: '[name="password"]',
      },
    },
    messages: {
      name: {
        required: 'Please enter a name.',
        maxlength: 'Name may not be greater than 255 characters.',
      },
      allotted_userid: {
        required: 'Please enter a username.',
        maxlength: 'Username may not be greater than 120 characters.',
      },
      email: {
        email: 'Please enter a valid email address.',
        maxlength: 'Email may not be greater than 255 characters.',
      },
      role: {
        required: 'Please select a role.',
      },
      status: {
        required: 'Please select a status.',
      },
      department_id: {
        required: 'Please select a department for Additional Account.',
      },
      password: {
        required: 'Please enter a password.',
        minlength: 'Password must be at least 8 characters.',
      },
      password_confirmation: {
        required: 'Please confirm the password.',
        equalTo: 'Password confirmation does not match.',
      },
    },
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
  });

  $form.find('[name="password"]').on('change input', () => {
    const $confirm = $form.find('[name="password_confirmation"]');
    if ($confirm.val() || !isEditMode()) {
      $confirm.valid();
    }
  });

  $form.find('[name="role"]').on('change', () => {
    const isAdditional = String($form.find('[name="role"]').val() || '') === 'additional_account';
    $form.find('[data-department-required-mark]').prop('hidden', !isAdditional);
    $form.find('[name="department_id"]').valid();
  });

  // Keep Laravel-rendered messages visible until the field is corrected.
  $form.find('[data-error-for]').each(function markServerErrors() {
    const $slot = $(this);
    if ($.trim($slot.text()) !== '') {
      $slot.addClass('field-error--active').show();
    } else {
      $slot.hide();
    }
  });
}

document.addEventListener('DOMContentLoaded', initOfficeLoginFormValidation);
