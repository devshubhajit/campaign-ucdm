import $ from 'jquery';
import 'jquery-validation';
import 'jquery-validation/dist/additional-methods';

window.$ = window.jQuery = $;

const FILE_MAX_BYTES = 10 * 1024 * 1024;

$.validator.addMethod(
  'afterOrEqualDate',
  function afterOrEqualDate(value, element, param) {
    if (this.optional(element) || !value) {
      return true;
    }

    const start = $(param).val();
    if (!start) {
      return true;
    }

    return value >= start;
  },
  'End date must be on or after the start date.'
);

$.validator.addMethod(
  'filesize',
  function filesize(value, element, param) {
    if (this.optional(element) || !element.files?.length) {
      return true;
    }

    return element.files[0].size <= param;
  },
  'File must be 10 MB or smaller.'
);

function setFieldInvalid(element, invalid) {
  const $el = $(element);
  $el.toggleClass('is-invalid', invalid);
  $el.attr('aria-invalid', invalid ? 'true' : 'false');

  if (element.type === 'file') {
    $el.closest('.file-upload').toggleClass('is-invalid', invalid);
  }
}

function errorSlot($form, name) {
  return $form.find(`[data-error-for="${name}"]`);
}

function initCampaignFormValidation() {
  const $form = $('[data-campaign-form]');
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
      status: {
        required: true,
      },
      description: {
        maxlength: 5000,
      },
      start_date: {
        dateISO: true,
      },
      end_date: {
        dateISO: true,
        afterOrEqualDate: '[name="start_date"]',
      },
      nearest_location_limit: {
        number: true,
        min: 1,
        max: 20,
      },
      default_message: {
        maxlength: 5000,
      },
      location_file: {
        extension: 'xlsx|xls|csv|txt',
        filesize: FILE_MAX_BYTES,
      },
    },
    messages: {
      name: {
        required: 'Please enter a campaign name.',
        maxlength: 'Name may not be greater than 255 characters.',
      },
      status: {
        required: 'Please select a status.',
      },
      description: {
        maxlength: 'Description is too long.',
      },
      start_date: {
        dateISO: 'Please enter a valid start date.',
      },
      end_date: {
        dateISO: 'Please enter a valid end date.',
        afterOrEqualDate: 'End date must be on or after the start date.',
      },
      nearest_location_limit: {
        number: 'Please enter a valid number.',
        min: 'Nearest location limit must be at least 1.',
        max: 'Nearest location limit may not be greater than 20.',
      },
      default_message: {
        maxlength: 'Default message is too long.',
      },
      location_file: {
        extension: 'Please upload an Excel (.xlsx, .xls) or CSV file.',
        filesize: 'File must be 10 MB or smaller.',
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

      if (element.attr('type') === 'file') {
        error.insertAfter(element.closest('.file-upload'));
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

  $form.find('[name="start_date"]').on('change', () => {
    const $end = $form.find('[name="end_date"]');
    if ($end.val()) {
      $end.valid();
    }
  });

  $form.find('[name="location_file"]').on('change', function onFileChange() {
    $(this).valid();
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

document.addEventListener('DOMContentLoaded', initCampaignFormValidation);
