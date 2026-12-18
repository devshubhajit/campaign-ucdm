import $ from 'jquery';

function errorMessage(xhr) {
  return xhr.responseJSON?.message || 'Unable to update the user status. Please try again.';
}

export function initOfficeLoginStatus() {
  const $buttons = $('[data-user-status-toggle]');
  if (!$buttons.length) return;

  $buttons.on('click', async function () {
    const $button = $(this);
    if ($button.prop('disabled')) return;

    const nextStatus = $button.data('next-status');
    const userName = $button.data('user-name');
    const action = nextStatus === 'active' ? 'enable' : 'disable';
    const confirmed = await window.appAlert.confirm({
      title: `${action === 'enable' ? 'Enable' : 'Disable'} user?`,
      text: `Are you sure you want to mark ${userName} as ${nextStatus}?`,
      confirmText: `Yes, ${action}`,
      danger: action === 'disable',
    });

    if (!confirmed) return;

    $button.prop('disabled', true).attr('aria-busy', 'true');

    $.ajax({
      url: $button.data('url'),
      method: 'PATCH',
      data: { status: nextStatus },
      headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        Accept: 'application/json',
      },
    })
      .done((response) => {
        const status = response.status;
        const followingStatus = status === 'active' ? 'inactive' : 'active';
        const followingAction = followingStatus === 'active' ? 'Enable' : 'Disable';
        const $badge = $(`[data-user-status="${$button.data('user-id')}"]`);

        $badge
          .removeClass('badge-active badge-inactive')
          .addClass(`badge-${status}`)
          .text(response.status_label);

        $button
          .data('next-status', followingStatus)
          .attr('data-next-status', followingStatus)
          .attr('aria-label', `${followingAction} ${userName}`)
          .attr('title', `${followingAction} office login`)
          .toggleClass('btn-icon--success', followingStatus === 'active')
          .toggleClass('btn-icon--warning', followingStatus === 'inactive')
          .find('.sr-only')
          .text(`${followingAction} office login`);

        window.appAlert.success(response.message, 'Status Updated');
      })
      .fail((xhr) => {
        window.appAlert.error(errorMessage(xhr), 'Status Update Failed');
      })
      .always(() => {
        $button.prop('disabled', false).removeAttr('aria-busy');
      });
  });
}
