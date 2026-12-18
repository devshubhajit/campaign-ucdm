import $ from 'jquery';
import 'jquery-validation';

window.$ = window.jQuery = $;

const OPTION_TYPES = ['select', 'radio', 'checkbox'];

function setFieldInvalid(element, invalid) {
  const $el = $(element);
  $el.toggleClass('is-invalid', invalid);
  $el.attr('aria-invalid', invalid ? 'true' : 'false');
}

function errorSlot($form, name) {
  return $form.find(`[data-error-for="${name}"]`);
}

function clearParameterFormErrors($form) {
  const validator = $form.data('validator');
  if (validator) {
    validator.resetForm();
  }

  $form.find('.is-invalid').removeClass('is-invalid').attr('aria-invalid', 'false');
  $form.find('[data-error-for]').removeClass('field-error--active').empty().hide();
}

export function resetParameterForm($form) {
  if (!$form?.length) {
    return;
  }

  clearParameterFormErrors($form);
  $form[0].reset();

  const $type = $form.find('[data-parameter-field-type]');
  if ($type.length) {
    $type.val('text').trigger('change');
  }

  $form.find('[name="status"]').val('active');
  $form.find('[name="is_required"]').prop('checked', false);
}

function syncOptionsVisibility($form) {
  const type = $form.find('[data-parameter-field-type]').val();
  const $wrap = $form.find('[data-parameter-options-wrap]');
  const needsOptions = OPTION_TYPES.includes(type);
  $wrap.prop('hidden', !needsOptions);

  if (!needsOptions) {
    const $options = $form.find('[name="options_text"]');
    $options.removeClass('is-invalid').attr('aria-invalid', 'false');
    errorSlot($form, 'options_text').removeClass('field-error--active').empty().hide();
  }
}

export function initParameterFormValidation() {
  const $form = $('[data-parameter-form]');
  if (!$form.length || !$form.validate) {
    return;
  }

  $form.validate({
    ignore: ':hidden:not([name="options_text"])',
    focusInvalid: true,
    errorElement: 'span',
    errorClass: 'field-error field-error--active',
    validClass: 'is-valid',
    onkeyup: false,
    onclick: false,
    onfocusout(element) {
      if (['_token', '_method', '_parameter_form'].includes(element.name)) {
        return;
      }
      $(element).valid();
    },
    rules: {
      label: {
        required: true,
        maxlength: 255,
      },
      field_key: {
        maxlength: 100,
        pattern: /^[a-z0-9_]*$/,
      },
      field_type: {
        required: true,
      },
      options_text: {
        required() {
          return OPTION_TYPES.includes($form.find('[name="field_type"]').val());
        },
      },
      placeholder: {
        maxlength: 255,
      },
      help_text: {
        maxlength: 500,
      },
      default_value: {
        maxlength: 255,
      },
      sort_order: {
        digits: true,
        min: 0,
        max: 9999,
      },
      status: {
        required: true,
      },
    },
    messages: {
      label: {
        required: 'Please enter a field label.',
        maxlength: 'Label may not be greater than 255 characters.',
      },
      field_key: {
        pattern: 'Field key may only contain lowercase letters, numbers, and underscores.',
        maxlength: 'Field key may not be greater than 100 characters.',
      },
      field_type: {
        required: 'Please select a field type.',
      },
      options_text: {
        required: 'Please enter at least one option for this field type.',
      },
      sort_order: {
        digits: 'Sort order must be a whole number.',
        min: 'Sort order must be at least 0.',
        max: 'Sort order may not be greater than 9999.',
      },
      status: {
        required: 'Please select a status.',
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

  $form.find('[data-parameter-field-type]').on('change', () => {
    syncOptionsVisibility($form);
    if (OPTION_TYPES.includes($form.find('[name="field_type"]').val())) {
      $form.find('[name="options_text"]').valid();
    }
  });

  syncOptionsVisibility($form);

  $form.find('[data-error-for]').each(function markServerErrors() {
    const $slot = $(this);
    if ($.trim($slot.text()) !== '') {
      $slot.addClass('field-error--active').show();
    } else {
      $slot.hide();
    }
  });
}

document.addEventListener('DOMContentLoaded', initParameterFormValidation);
