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

// ── Auto-link ───────────────────────────────────────────────────────────────

window.linkifyUrls = function (html) {
  return html.replace(/https?:\/\/[^\s<>"']+/g, function (match) {
    var url = match.replace(/[.,;:!?]+$/, '');
    var suffix = match.substring(url.length);
    return '<a href="' + url + '" target="_blank" rel="noopener" class="msg-link">' + url + '</a>' + suffix;
  });
};


window.ChatActionResolve = (function () {
  var MOD = {
    callback: null,

    esc: function (str) {
      if (str === null || str === undefined) return '';
      return $('<span>').text(str).html();
    },

    formatDate: function (d) {
      var pad = function (n) { return (n < 10 ? '0' : '') + n; };
      return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear() +
        ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    },

    label: function (actionRequest) {
      var payload = (actionRequest && actionRequest.payload) || {};
      var at = actionRequest ? (actionRequest.action_type || '') : '';
      var resp = payload.response;
      if (at === 'prototype_rnd_confirmation') {
        if (resp === 'progress') return { label: '⏳ Progress', color: '#f39c12', bg: '#fef9e7' };
        if (resp === 'belum') return { label: '❌ Belum', color: '#e74c3c', bg: '#fdedec' };
        return { label: '✅ Sudah', color: '#27ae60', bg: '#eafaf1' };
      }
      if (at === 'formulation_verification_message') {
        if (resp === 'received') return { label: '✅ Oke, Sudah Saya Konfirmasi', color: '#27ae60', bg: '#eafaf1' };
        return { label: '⏳ Menunggu Konfirmasi', color: '#f39c12', bg: '#fef9e7' };
      }
      if (resp === 'unavailable') return { label: '❌ Tidak Ada', color: '#e74c3c', bg: '#fdedec' };
      if (resp === 'available') return { label: '✅ Ada', color: '#27ae60', bg: '#eafaf1' };
      if (actionRequest && actionRequest.status === 'approved') return { label: '✅ Ada', color: '#27ae60', bg: '#eafaf1' };
      return { label: '❌ Tidak Ada', color: '#e74c3c', bg: '#fdedec' };
    },

    redirectHtml: function (actionRequest) {
      var target = actionRequest && actionRequest.payload && actionRequest.payload.redirect_target;
      if (!target) return '';
      return '<div style="margin-top:4px;"><a href="' + MOD.esc(target) + '" target="_blank" class="btn btn-xs btn-primary" style="font-size:10px;"><i class="fa fa-external-link"></i> Lihat Detail</a></div>';
    },

    openKeterangan: function (actionId, response, actionType, callback) {
      if (typeof actionType === 'function') {
        callback = actionType;
        actionType = null;
      }
      if (typeof callback === 'function') {
        MOD.callback = callback;
      }
      $('#keterangan-action-id').val(actionId);
      $('#keterangan-response').val(response);
      $('#keterangan-action-type').val(actionType || '');
      $('#keterangan-response-label').text(MOD.label({ action_type: actionType, payload: { response: response } }).label);
      $('#keterangan-textarea').val('');
      $('#modal-keterangan-konfirmasi').modal('show');
    },

    // Resolve langsung tanpa modal keterangan (untuk aksi konfirmasi sederhana)
    resolveDirect: function (actionId, actionType, response, callback, $btn) {
      var formUrl = $('#form-keterangan-konfirmasi').data('url');
      var btnHtml = ($btn && $btn.length) ? $btn.html() : '';
      if ($btn && $btn.length) {
        $btn.closest('.msg, .chat-popup').find('.btn-resolve-action, .btn-resolve-popup').prop('disabled', true);
        $btn.html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');
      }
      $.post(formUrl, {
        _token: $('meta[name="csrf-token"]').attr('content'),
        action_id: actionId,
        response: response,
        keterangan: ''
      }).done(function (res) {
        if (typeof callback === 'function') callback(actionId, response, '', res);
      }).fail(function (xhr) {
        var msg = 'Gagal mengirim konfirmasi';
        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
        if (window.Swal) Swal.fire('Info', msg, 'warning'); else alert(msg);
      }).always(function () {
        if ($btn && $btn.length) {
          $btn.prop('disabled', false).html(btnHtml);
        }
      });
    },

    // Block aksi untuk bubble chat popup (global chat)
    popupActionBlockHtml: function (m) {
      if (!m.action_request) return '';
      var ar = m.action_request;
      var notes = (ar.payload && ar.payload.notes) || '';
      var preview = notes.length > 70 ? notes.substring(0, 70) + '...' : notes;
      var actType = ar.action_type || '';
      var rd = MOD.redirectHtml(ar);
      if (ar.status === 'pending' && ar.can_resolve) {
        var btnsHtml = '<div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap;">';
        $.each(ar.buttons, function (j, btn) {
          btnsHtml += '<button class="btn btn-xs btn-' + btn.style + ' btn-resolve-popup" data-action-id="' + ar.id + '" data-action-type="' + MOD.esc(actType) + '" data-response="' + btn.key + '">' + MOD.esc(btn.label) + '</button>';
        });
        btnsHtml += '</div>';
        return '<div style="border-left:3px solid #f39c12;background:#fef9e7;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:10px;color:#333;" data-requester="' + MOD.esc(ar.requester_name || 'User') + '">' +
          '<div style="font-weight:700;color:#e67e22;margin-bottom:2px;">⚡ Aksi dari ' + MOD.esc(ar.requester_name || 'User') + '</div>' +
          '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
          rd + btnsHtml + '</div>';
      }
      if (ar.status === 'pending') {
        return '<div style="border-left:3px solid #f39c12;background:#fef9e7;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:10px;color:#333;" data-requester="' + MOD.esc(ar.requester_name || 'User') + '">' +
          '<div style="font-weight:700;color:#e67e22;margin-bottom:2px;">⚡ Menunggu konfirmasi</div>' +
          '<div style="font-style:italic;opacity:0.7;">' + MOD.esc(preview) + '</div>' +
          rd + '</div>';
      }
      if (ar.status === 'approved') {
        var ketApproved = ar.payload && ar.payload.keterangan;
        var lblApproved = MOD.label(ar);
        return '<div style="border-left:3px solid #27ae60;background:#eafaf1;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:10px;color:#333;">' +
          '<div style="font-weight:700;color:#27ae60;margin-bottom:2px;">' + lblApproved.label + '</div>' +
          '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
          (ketApproved ? '<div style="font-size:9px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + MOD.esc(ketApproved) + '</div>' : '') +
          (ar.resolved_by_name ? '<div style="font-size:9px;color:#666;margin-top:2px;">oleh ' + MOD.esc(ar.resolved_by_name) + '</div>' : '') +
          rd + '</div>';
      }
      if (ar.status === 'rejected') {
        var fnAction = ar.payload && ar.payload.function_action;
        var isPrSubmitted = ar.payload && ar.payload.pr_submitted;
        var ketRejected = ar.payload && ar.payload.keterangan;
        var lblRejected = MOD.label(ar);
        var arBtn = '';
        if (isPrSubmitted) {
          arBtn = '<div style="margin-top:4px;font-size:10px;color:#27ae60;"><i class="fa fa-check-circle"></i> Sudah diajukan</div>';
        } else if (fnAction && window.ChatAction && ChatAction.exists(fnAction)) {
          arBtn = '<div style="margin-top:4px;"><button type="button" class="btn btn-warning btn-xs btn-chat-action" data-action-id="' + ar.id + '" style="font-size:10px;"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian</button></div>';
        }
        return '<div style="border-left:3px solid #e74c3c;background:#fdedec;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:10px;color:#333;">' +
          '<div style="font-weight:700;color:' + lblRejected.color + ';margin-bottom:2px;">' + lblRejected.label + '</div>' +
          '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
          (ketRejected ? '<div style="font-size:9px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + MOD.esc(ketRejected) + '</div>' : '') +
          (ar.resolved_by_name ? '<div style="font-size:9px;color:#666;margin-top:2px;">oleh ' + MOD.esc(ar.resolved_by_name) + '</div>' : '') +
          rd + arBtn + '</div>';
      }
      return '<div style="border-left:3px solid #ccc;background:#f5f5f5;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:10px;color:#333;">' +
        '<div style="font-weight:700;color:#999;margin-bottom:2px;">🚫 Dibatalkan</div>' +
        '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
        rd + '</div>';
    },

    // Block aksi untuk halaman discussion (quote/reply style)
    actionBlockHtml: function (m) {
      if (!m.action_request) return '';
      var ar = m.action_request;
      var notes = (ar.payload && ar.payload.notes) || '';
      var preview = notes.length > 70 ? notes.substring(0, 70) + '...' : notes;
      var actType = ar.action_type || '';
      var rd = MOD.redirectHtml(ar);
      if (ar.status === 'pending') {
        if (ar.can_resolve && ar.buttons && ar.buttons.length) {
          var btnHtml = '';
          $.each(ar.buttons, function (j, b) {
            btnHtml += '<button type="button" class="btn btn-' + b.style + ' btn-xs btn-resolve-action" data-action-id="' + ar.id + '" data-action-type="' + MOD.esc(actType) + '" data-response="' + b.key + '" style="margin:2px;min-width:70px;font-size:12px;">' + MOD.esc(b.label) + '</button>';
          });
          return '<div style="border-left:3px solid #f39c12;background:#fef9e7;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;" data-requester="' + MOD.esc(ar.requester_name || 'User') + '">' +
            '<div style="font-weight:700;color:#e67e22;margin-bottom:2px;">⚡ Aksi dari ' + MOD.esc(ar.requester_name || 'User') + '</div>' +
            '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
            rd +
            '<div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap;">' + btnHtml + '</div>' +
            '</div>';
        }
        return '<div style="border-left:3px solid #f39c12;background:#fef9e7;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;" data-requester="' + MOD.esc(ar.requester_name || 'User') + '">' +
          '<div style="font-weight:700;color:#e67e22;margin-bottom:2px;">⚡ Menunggu konfirmasi</div>' +
          '<div style="font-size:11px;font-style:italic;opacity:0.8;">' + MOD.esc(preview) + '</div>' +
          rd +
          '</div>';
      }
      if (ar.status === 'approved') {
        var ketApproved = ar.payload && ar.payload.keterangan;
        var lblApproved = MOD.label(ar);
        return '<div style="border-left:3px solid #27ae60;background:#eafaf1;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
          '<div style="font-weight:700;color:#27ae60;margin-bottom:2px;">' + lblApproved.label + '</div>' +
          '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
          (ketApproved ? '<div style="font-size:10px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + MOD.esc(ketApproved) + '</div>' : '') +
          (ar.resolved_by_name ? '<div style="font-size:10px;color:#666;margin-top:2px;">oleh ' + MOD.esc(ar.resolved_by_name) + '</div>' : '') +
          rd +
          '</div>';
      }
      if (ar.status === 'rejected') {
        var fnAction = ar.payload && ar.payload.function_action;
        var isPrSubmitted = ar.payload && ar.payload.pr_submitted;
        var ketRejected = ar.payload && ar.payload.keterangan;
        var lblRejected = MOD.label(ar);
        var arBtn = '';
        if (isPrSubmitted) {
          arBtn = '<div style="margin-top:4px;font-size:10px;color:#27ae60;"><i class="fa fa-check-circle"></i> Sudah diajukan (PR: ' + MOD.esc(ar.payload.pr_number || '') + ')</div>';
        } else if (fnAction && window.ChatAction && ChatAction.exists(fnAction)) {
          arBtn = '<div style="margin-top:5px;"><button type="button" class="btn btn-warning btn-xs btn-chat-action" data-action-id="' + ar.id + '"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian</button></div>';
        }
        return '<div style="border-left:3px solid #e74c3c;background:#fdedec;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
          '<div style="font-weight:700;color:' + lblRejected.color + ';margin-bottom:2px;">' + lblRejected.label + '</div>' +
          '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
          (ketRejected ? '<div style="font-size:10px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + MOD.esc(ketRejected) + '</div>' : '') +
          (ar.resolved_by_name ? '<div style="font-size:10px;color:#666;margin-top:2px;">oleh ' + MOD.esc(ar.resolved_by_name) + '</div>' : '') +
          rd +
          arBtn +
          '</div>';
      }
      return '<div style="border-left:3px solid #ccc;background:#f5f5f5;padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
        '<div style="font-weight:700;color:#999;margin-bottom:2px;">🚫 Dibatalkan</div>' +
        '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
        rd +
        '</div>';
    },

    bind: function () {
      // Submit modal keterangan
      $(document).on('submit', '#form-keterangan-konfirmasi', function (e) {
        e.preventDefault();
        var actionId = $('#keterangan-action-id').val();
        var response = $('#keterangan-response').val();
        var keterangan = $('#keterangan-textarea').val().trim();
        var $btn = $('#btn-submit-keterangan');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse"></i> Mengirim...');

        $.post($(this).data('url'), {
          _token: $('meta[name="csrf-token"]').attr('content'),
          action_id: actionId,
          response: response,
          keterangan: keterangan
        }).done(function () {
          $('#modal-keterangan-konfirmasi').modal('hide');
          if (typeof MOD.callback === 'function') {
            var cb = MOD.callback;
            MOD.callback = null;
            cb(actionId, response, keterangan);
          }
        }).fail(function (xhr) {
          var msg = 'Gagal mengirim konfirmasi';
          if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
          if (window.Swal) Swal.fire('Error', msg, 'error'); else alert(msg);
        }).always(function () {
          $btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Kirim Konfirmasi');
        });
      });

      // Resolve dari popup chat
      $(document).on('click', '.btn-resolve-popup', function () {
        var $btn = $(this);
        var actionId = $btn.data('action-id');
        var actionType = $btn.data('action-type');
        var response = $btn.data('response');
        var $actionBlock = $btn.closest('div[style*="border-left"]');
        var preview = $actionBlock.find('div:nth-child(2)').text();
        var convId = $btn.closest('.chat-popup').data('conv');
        var resolverName = $('meta[name="user-name"]').attr('content') || '';

        var afterResolve = function (resActionId, resResponse, keterangan) {
          var lbl = MOD.label({ action_type: actionType, payload: { response: resResponse } });
          var ketHtml = (keterangan && keterangan !== '')
            ? '<div style="font-size:9px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + MOD.esc(keterangan) + '</div>'
            : '';
          $actionBlock.replaceWith('<div style="border-left:3px solid ' + lbl.color + ';background:' + lbl.bg + ';padding:6px 8px;border-radius:4px;margin-top:6px;font-size:10px;">' +
            '<div style="font-weight:700;color:' + lbl.color + ';margin-bottom:2px;">' + lbl.label + '</div>' +
            '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + MOD.esc(preview) + '</div>' +
            '<div style="font-size:9px;color:#666;margin-top:2px;">oleh ' + MOD.esc(resolverName) + '</div>' + ketHtml + '</div>');
          setTimeout(function () {
            $('#chat-bubbles .floating-bubble[data-conv="' + convId + '"]').remove();
            $('.chat-popup[data-conv="' + convId + '"]').remove();
          }, 1500);
        };

        if (actionType === 'formulation_verification_message') {
          MOD.resolveDirect(actionId, actionType, response, afterResolve, $btn);
          return;
        }
        MOD.openKeterangan(actionId, response, actionType, afterResolve);
      });

      // Resolve dari halaman discussion
      $(document).on('click', '.btn-resolve-action', function () {
        var btn = $(this);
        var actionId = btn.data('action-id');
        var actionType = btn.data('action-type');
        var response = btn.data('response');
        var $origMsg = btn.closest('.msg');
        var origMsgId = $origMsg.data('id');
        var $actionBlock = $origMsg.find('.bubble-wrap > div:last-child > div[style*="border-left"]');
        var requesterName = $actionBlock.data('requester') || 'User';
        var resolverName = $('meta[name="user-name"]').attr('content') || '';
        var resolverId = $('meta[name="user-id"]').attr('content') || '';

        var afterResolve = function (resActionId, resResponse, keterangan) {
          btn.closest('.msg').find('.btn-resolve-action').remove();

          var lbl = MOD.label({ action_type: actionType, payload: { response: resResponse } });
          var nowStr = MOD.formatDate(new Date());
          var body = (actionType === 'formulation_verification_message' && resResponse === 'received')
            ? 'Oke, sudah saya konfirmasi.\nDikonfirmasi oleh: ' + resolverName
            : 'Status: ' + lbl.label + '\nDikonfirmasi oleh: ' + resolverName;
          if (keterangan && keterangan !== '') {
            body += '\nKeterangan: ' + keterangan;
          }

          if (typeof window.appendMessage === 'function' && typeof window.scrollToBottom === 'function') {
            var msgObj = {
              id: 'optimistic-' + Date.now(),
              body: body,
              created_at: nowStr,
              is_mine: true,
              sender: { id: resolverId, name: resolverName },
              reply_to: origMsgId ? { id: origMsgId, body: '', sender: requesterName } : null,
              reads: [],
            };
            window.appendMessage(msgObj);
            window.scrollToBottom();
          }

          if ($actionBlock.length) {
            var preview = $actionBlock.find('div:nth-child(2)').text();
            var fnAction = null;
            try {
              var ad = JSON.parse($origMsg.attr('data-action-data') || 'null');
              if (ad && ad.payload) fnAction = ad.payload.function_action;
            } catch (e) {}
            var arBtn = (resResponse === 'unavailable' && fnAction && window.ChatAction && ChatAction.exists(fnAction))
              ? '<div style="margin-top:5px;"><button type="button" class="btn btn-warning btn-xs btn-chat-action" data-action-id="' + resActionId + '"><i class="fa fa-shopping-cart"></i> Ajukan Pembelian</button></div>'
              : '';
            var ketHtml = (keterangan && keterangan !== '')
              ? '<div style="font-size:10px;color:#555;margin-top:2px;white-space:normal;"><b>Keterangan:</b> ' + MOD.esc(keterangan) + '</div>'
              : '';
            var newBlock = '<div style="border-left:3px solid ' + lbl.color + ';background:' + lbl.bg + ';padding:6px 8px;border-radius:4px;margin-top:6px;font-size:11px;">' +
              '<div style="font-weight:700;color:' + lbl.color + ';margin-bottom:2px;">' + lbl.label + '</div>' +
              '<div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + preview + '</div>' +
              '<div style="font-size:10px;color:#666;margin-top:2px;">oleh ' + MOD.esc(resolverName) + '</div>' +
              ketHtml +
              arBtn +
              '</div>';
            $actionBlock.replaceWith(newBlock);
          }
        };

        if (actionType === 'formulation_verification_message') {
          MOD.resolveDirect(actionId, actionType, response, afterResolve, btn);
          return;
        }
        MOD.openKeterangan(actionId, response, actionType, afterResolve);
      });
    },
  };

  MOD.bind();
  return MOD;
})();
