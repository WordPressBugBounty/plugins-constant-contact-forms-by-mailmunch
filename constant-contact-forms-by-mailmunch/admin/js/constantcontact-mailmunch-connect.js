/**
 * MM-3892: finishes connecting Constant Contact when the sign-in pop-up can't post the token back to this page.
 *
 * Google and Constant Contact's own sign-in pages cut the pop-up's link to this window (window.opener), so the
 * "message" in constantcontact-mailmunch-admin.js never arrives. MailMunch keeps the token for 10 minutes; after
 * Connect is clicked this asks WordPress (which asks MailMunch, server to server) every few seconds until it's saved.
 */
(function ($) {
  'use strict';

  var config = window.constantcontactMailmunchConnect;
  if (!config) return;

  var timer = null;
  var deadline = 0;
  var inFlight = false;

  function stop() {
    if (timer) clearInterval(timer);
    timer = null;
  }

  function showError(reason) {
    stop();
    $('#constantcontact-connect-waiting').hide();
    var box = $('#constantcontact-connect-error');
    box.find('[data-reason]').hide();
    box.find('[data-reason="' + reason + '"]').show();
    box.show();
  }

  function connected() {
    stop();
    $('#constantcontact-connect-waiting, #constantcontact-connect-error').hide();
    $('#connect-constantcontact').hide();
    $('#loader').show();
    window.location.href = config.connectedUrl;
  }

  function tick() {
    if (!timer || inFlight) return;
    if (Date.now() > deadline) {
      showError('timeout');
      return;
    }

    inFlight = true;
    $.ajax({
      url: config.ajaxUrl,
      type: 'POST',
      dataType: 'json',
      timeout: 15000,
      data: { action: config.action, nonce: config.nonce }
    }).done(function (response) {
      if (timer && response && response.success && response.data && response.data.connected) connected();
    }).fail(function (xhr) {
      if (!timer) return;
      if (xhr.status === 401) showError('unauthorized');
      else if (xhr.status === 403) showError('forbidden');
      // Anything else (MailMunch or the network briefly down): try again on the next tick.
    }).always(function () {
      inFlight = false;
    });
  }

  function start() {
    stop();
    deadline = Date.now() + config.timeoutMs;
    $('#constantcontact-connect-error').hide();
    $('#constantcontact-connect-waiting').show();
    timer = setInterval(tick, config.intervalMs);
  }

  $(function () {
    if (!$('#connect-constantcontact').length) return;

    // The pop-up itself is opened by constantcontact-mailmunch-admin.js; this only starts (or restarts) waiting.
    $('#connect-constantcontact').on('click', start);

    window.addEventListener('message', function (event) {
      if (typeof event.origin === 'undefined' || event.origin.indexOf('mailmunch') === -1) return;
      var data = event.data;

      // v3 (MM-3892): the pop-up sends only MailMunch's integration id (not a secret) from the sign-in callback's host,
      // which can differ from app.mailmunch.com, so the origin check is the same as v2's. MailMunch checks that the
      // connection belongs to this site before it lists or saves anything. Saved through the same nonce-checked form.
      if (data && typeof data === 'object' && data.constantcontact === 'connected' && data.integration_id) {
        stop();
        $('#constantcontact-connect-waiting, #constantcontact-connect-error').hide();
        $('#connect-constantcontact').hide();
        $('#loader').show();
        var form = $('#constantcontact-access-token-form');
        form.find('input[name=integration_id]').val(String(parseInt(data.integration_id, 10) || ''));
        form.submit();
        return;
      }

      // v2: constantcontact-mailmunch-admin.js saves the token, so stop asking.
      var token = typeof data === 'string' ? data : (data && data.access_token);
      if (token) {
        stop();
        $('#constantcontact-connect-waiting').hide();
      }
    }, false);
  });
})(jQuery);
