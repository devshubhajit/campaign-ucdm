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

function clearLocationFormErrors($form) {
  const validator = $form.data('validator');
  if (validator) {
    validator.resetForm();
  }

  $form.find('.is-invalid').removeClass('is-invalid').attr('aria-invalid', 'false');
  $form.find('[data-error-for]').removeClass('field-error--active').empty().hide();
}

export function resetLocationForm($form) {
  if (!$form?.length) {
    return;
  }

  clearLocationFormErrors($form);
  $form[0].reset();
}

export function initLocationFormValidation() {
  const $form = $('[data-location-form]');
  if (!$form.length || !$form.validate) {
    return;
  }

  $form.validate({
    ignore: [],
    focusInvalid: true,
    errorElement: 'span',
    errorClass: 'field-error field-error--active',
    validClass: 'is-valid',
    onkeyup: false,
    onclick: false,
    onfocusout(element) {
      if (element.name === '_token' || element.name === '_method' || element.name === '_location_form') {
        return;
      }
      $(element).valid();
    },
    rules: {
      block: {
        maxlength: 255,
      },
      sl_no: {
        maxlength: 50,
      },
      booth_name: {
        required: true,
        maxlength: 255,
      },
      latitude: {
        required: true,
        number: true,
        range: [-90, 90],
      },
      longitude: {
        required: true,
        number: true,
        range: [-180, 180],
      },
      google_map_link: {
        url: true,
        maxlength: 500,
      },
    },
    messages: {
      block: {
        maxlength: 'Block may not be greater than 255 characters.',
      },
      sl_no: {
        maxlength: 'Sl No. may not be greater than 50 characters.',
      },
      booth_name: {
        required: 'Please enter a booth name.',
        maxlength: 'Booth name may not be greater than 255 characters.',
      },
      latitude: {
        required: 'Please enter a latitude.',
        number: 'Please enter a valid latitude.',
        range: 'Latitude must be between -90 and 90.',
      },
      longitude: {
        required: 'Please enter a longitude.',
        number: 'Please enter a valid longitude.',
        range: 'Longitude must be between -180 and 180.',
      },
      google_map_link: {
        url: 'Please enter a valid URL.',
        maxlength: 'Google Map link may not be greater than 500 characters.',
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

document.addEventListener('DOMContentLoaded', initLocationFormValidation);
