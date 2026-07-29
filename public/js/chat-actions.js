window.ChatAction = {
  registry: {},
  register: function (name, handler) {
    this.registry[name] = handler;
  },
  exists: function (name) {
    return !!this.registry[name];
  },
  execute: function (action) {
    var fn = action.payload && action.payload.function_action;
    if (fn && this.registry[fn]) {
      this.registry[fn].run(action);
    }
  },
};

// ── Handler: t_purchase_request ──────────────────────────────────────────────

ChatAction.register('t_purchase_request', {
  loading: false,
  run: function (action) {
    if (this.loading) return;
    var $modal = $('#chat-action-modal-pr');
    if (!$modal.length) {
      console.error('Modal #chat-action-modal-pr not found');
      return;
    }
    if ($modal.hasClass('in')) return;
    this.loading = true;

    var $form = $modal.find('form');
    var self = this;

    $modal.find('#chat-pr-name').text('Memuat...');
    $modal.find('#chat-pr-qty').val('');
    $modal.find('#chat-pr-notes').val('');
    $modal.find('#chat-pr-supplier').empty().append('<option value="">-- Pilih Supplier (Opsional) --</option>');
    $modal.find('#chat-pr-required-date').val('');

    $.get('/portal/chat-actions/t_purchase_request/' + action.id + '/form', function (res) {
      if (!res.success) {
        Swal.fire('Error', res.message || 'Gagal memuat data', 'error');
        return;
      }
      var d = res.data;
      $modal.find('#chat-pr-name').text(d.nama_bahan);
      $modal.find('#chat-pr-qty').val(d.qty_kebutuhan);
      $modal.find('#chat-pr-notes').val(d.note_purchasing);

      var defDate = new Date();
      defDate.setDate(defDate.getDate() + 7);
      $modal.find('#chat-pr-required-date').val(defDate.toISOString().slice(0, 10));

      if (d.suppliers && d.suppliers.length) {
        $.each(d.suppliers, function (i, s) {
          $modal.find('#chat-pr-supplier').append('<option value="' + s.id + '">' + $('<span>').text(s.text).html() + '</option>');
        });
      }
    }).fail(function (xhr) {
      var msg = 'Gagal memuat data form';
      if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
      Swal.fire('Error', msg, 'error');
    }).always(function () {
      self.loading = false;
    });

    $form.data('action-id', action.id);
    $modal.modal('show');
  },
});

$(document).on('click', '#chat-pr-submit', function (e) {
  e.preventDefault();
  var $modal = $('#chat-action-modal-pr');
  var $form = $modal.find('form');
  var $btn = $(this);
  var actionId = $form.data('action-id');

  var qty = $modal.find('#chat-pr-qty').val();
  var supplierId = $modal.find('#chat-pr-supplier').val();
  var requiredDate = $modal.find('#chat-pr-required-date').val();
  var notes = $modal.find('#chat-pr-notes').val();

  if (!qty || parseFloat(qty) <= 0) {
    Swal.fire('Peringatan', 'Qty harus diisi', 'warning');
    return;
  }
  if (!requiredDate) {
    Swal.fire('Peringatan', 'Tanggal dibutuhkan harus diisi', 'warning');
    return;
  }

  $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Memproses...');

  $.ajax({
    url: '/portal/chat-actions/t_purchase_request/' + actionId + '/execute',
    method: 'POST',
    data: {
      _token: $('meta[name="csrf-token"]').attr('content'),
      qty: qty,
      supplier_id: supplierId || '',
      required_date: requiredDate,
      notes: notes,
    },
    success: function (res) {
      $modal.modal('hide');
      $('.btn-chat-action[data-action-id="' + actionId + '"]').each(function () {
        $(this).replaceWith('<span style="font-size:11px;color:#27ae60;"><i class="fa fa-check-circle"></i> Sudah diajukan (PR: ' + (res.pr_number || '') + ')</span>');
      });
      Swal.fire('Berhasil', res.message || 'Purchase Request berhasil diajukan', 'success');
    },
    error: function (xhr) {
      var msg = 'Terjadi kesalahan';
      if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
      Swal.fire('Error', msg, 'error');
    },
    complete: function () {
      $btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Ajukan Pembelian');
    },
  });
});

$(document).on('click', '.btn-chat-action', function () {
  var actionId = $(this).data('action-id');
  ChatAction.execute({ id: actionId, payload: { function_action: 't_purchase_request' } });
});
