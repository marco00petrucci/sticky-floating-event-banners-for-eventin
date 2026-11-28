jQuery(function ($) {
  "use strict";

  var $raw = $('#sfeb-exclude-urls-raw'),
    $list = $('.sfeb-url-list'),
    $input = $('#sfeb-url-input');

  function renderUrls() {
    var val = $raw.val() || '',
      lines = val.split(/\n/).filter(s => s.trim() !== '');
    $list.empty();
    lines.forEach(function (url, idx) {
      var $item = $('<div class="sfeb-url-item"><span>' + $('<div>').text(url).html() + '</span></div>');
      var $rem = $('<span class="sfeb-url-remove dashicons dashicons-no-alt"></span>');
      $rem.on('click', function () {
        lines.splice(idx, 1);
        $raw.val(lines.join('\n'));
        renderUrls();
        $('.sfeb-btn-primary').prop('disabled', false);
      });
      $item.append($rem);
      $list.append($item);
    });
  }

  if ($raw.length) {
    $('#sfeb-url-add-btn').on('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var u = $input.val().trim();
      if (u) {
        var current = $raw.val();
        $raw.val(current + (current ? '\n' : '') + u);
        $input.val('');
        renderUrls();
        $('.sfeb-btn-primary').prop('disabled', false);
      }
    });
    $input.on('keypress', function (e) {
      if (e.which === 13) {
        e.preventDefault();
        $('#sfeb-url-add-btn').trigger('click');
      }
    });
    renderUrls();
  }

  function sfebCollectSelected(type) {
    var s = [];
    $('[data-sfeb-pills="' + type + '"] input:checked').each(function () {
      s.push($(this).val());
    });
    return s;
  }

  function sfebRefreshExclude() {
    var tags = sfebCollectSelected('tags'),
      categories = sfebCollectSelected('categories'),
      saved = [];
    $('[data-sfeb-pills="exclude-events"] input:checked').each(function () { saved.push($(this).val()); });
    var $box = $('[data-sfeb-pills="exclude-events"]');
    $box.css('opacity', 0.5);
    $.post(sfebAdmin.ajaxUrl, {
      action: 'sfeb_get_exclude_events',
      nonce: sfebAdmin.nonce,
      tags: tags,
      categories: categories,
      saved: saved,
      include_no_tags: $('input[name="sfeb_options[include_no_tags]"]').is(':checked') ? 1 : 0,
      include_no_categories: $('input[name="sfeb_options[include_no_categories]"]').is(':checked') ? 1 : 0
    })
      .done(function (resp) {
        if (resp && resp.success && resp.data && resp.data.html !== undefined) {
          $box.html(resp.data.html);
        }
      }).always(function () {
        $box.css('opacity', 1);
      });
  }

  $(document).on('change', '.sfeb-pills-container .sfeb-pill input[type="checkbox"]', function () {
    $(this).closest('.sfeb-pill').toggleClass('sfeb-pill-active', this.checked);
    if ($(this).closest('[data-sfeb-pills="tags"]').length || $(this).closest('[data-sfeb-pills="categories"]').length || $(this).attr('name').indexOf('include_no') !== -1) {
      sfebRefreshExclude();
    }
  });

  function checkTemplateExclusivity() {
    var totalPages = $('[data-sfeb-pills="template1"] input[type="checkbox"]').length;
    var t1Checked = $('[data-sfeb-pills="template1"] input[type="checkbox"]:checked').length;
    var t2Checked = $('[data-sfeb-pills="template2"] input[type="checkbox"]:checked').length;

    // Handle Template Picker Wrappers
    if (t1Checked === totalPages && totalPages > 0) {
      $('#sfeb-template2-wrap').slideUp();
    } else {
      $('#sfeb-template2-wrap').slideDown();
    }

    if (t2Checked === totalPages && totalPages > 0) {
      $('#sfeb-template1-wrap').slideUp();
    } else {
      $('#sfeb-template1-wrap').slideDown();
    }

    // Handle UI Settings Columns based on Template Assignment
    var $t1Col = $('#sfeb-t1-tweaks');
    var $t2Col = $('#sfeb-t2-tweaks');

    if (t1Checked === 0) {
      $t1Col.find('input, select').prop('disabled', true);
      $t1Col.css('opacity', '0.4');
    } else {
      $t1Col.find('input, select').prop('disabled', false);
      $t1Col.css('opacity', '1');
    }

    if (t2Checked === 0) {
      $t2Col.find('input, select').prop('disabled', true);
      $t2Col.css('opacity', '0.4');
    } else {
      $t2Col.find('input, select').prop('disabled', false);
      $t2Col.css('opacity', '1');
    }
  }

  // Handle both Select All and Deselect All logic elegantly
  $('.sfeb-select-all, .sfeb-deselect-all').on('click', function (e) {
    e.preventDefault();
    e.stopPropagation();

    var isSelectAll = $(this).hasClass('sfeb-select-all');
    var target = $(this).data('target');
    var other = target === 'template1' ? 'template2' : 'template1';

    if (isSelectAll) {
      $('[data-sfeb-pills="' + target + '"] input[type="checkbox"]').prop('checked', true).closest('.sfeb-pill').addClass('sfeb-pill-active');
      $('[data-sfeb-pills="' + other + '"] input[type="checkbox"]').prop('checked', false).closest('.sfeb-pill').removeClass('sfeb-pill-active');
    } else {
      $('[data-sfeb-pills="' + target + '"] input[type="checkbox"]').prop('checked', false).closest('.sfeb-pill').removeClass('sfeb-pill-active');
    }

    checkTemplateExclusivity();
    $('.sfeb-btn-primary').prop('disabled', false);
  });

  $(document).on('change', '.sfeb-pills-container[data-sfeb-pills^="template"] input[type="checkbox"]', function () {
    var target = $(this).closest('.sfeb-pills-container').data('sfeb-pills');
    if (this.checked) {
      var other = target === 'template1' ? 'template2' : 'template1';
      $('[data-sfeb-pills="' + other + '"] input[value="' + this.value + '"]').prop('checked', false).closest('.sfeb-pill').removeClass('sfeb-pill-active');
    }
    checkTemplateExclusivity();
  });

  checkTemplateExclusivity();

  $('input[name="sfeb_options[countdown_mode]"]').on('change', function () {
    if ($(this).val() === 'limit') {
      $('#sfeb_countdown_limit_wrap').slideDown(200);
    } else {
      $('#sfeb_countdown_limit_wrap').slideUp(200);
    }
  });

  $('#sfeb-main-form').on('input change keyup', 'input, select, textarea', function () {
    $('.sfeb-btn-primary').prop('disabled', false);
  });

  if ($('.sfeb-color-picker').length) {
    $('.sfeb-color-picker').wpColorPicker({
      palettes: sfebAdmin.themeColors || true,
      change: function (event, ui) {
        setTimeout(function () {
          $('.sfeb-btn-primary').prop('disabled', false);
        }, 10);
      },
      clear: function () {
        setTimeout(function () {
          $('.sfeb-btn-primary').prop('disabled', false);
        }, 10);
      }
    });
  }

  $('#sfeb_use_gradient').on('change', function () {
    if ($(this).is(':checked')) {
      $('#sfeb_secondary_color_wrap').fadeIn(200);
    } else {
      $('#sfeb_secondary_color_wrap').fadeOut(200);
    }
  });

  function handleInteractivityStates() {
    var freq = $('input[name="sfeb_options[frequency]"]:checked').val();

    var $delayBox = $('input[name="sfeb_options[appear_delay]"]').closest('.sfeb-interactivity-item');
    var $scrollBox = $('input[name="sfeb_options[scroll_trigger]"]').closest('.sfeb-interactivity-item');

    if (freq === 'exit_intent') {
      $delayBox.css('opacity', '0.4').find('input').prop('disabled', true);
      $scrollBox.css('opacity', '0.4').find('input').prop('disabled', true);
    } else {
      $delayBox.css('opacity', '1').find('input').prop('disabled', false);
      $scrollBox.css('opacity', '1').find('input').prop('disabled', false);
    }
  }

  $('input[name="sfeb_options[frequency]"]').on('change', handleInteractivityStates);

  handleInteractivityStates();

  $(document).on('change', '.sfeb-switch input[type="checkbox"]', function () {
    $('.sfeb-btn-primary').prop('disabled', false);
  });

  $('#sfeb-main-form').on('submit', function () {
    $(this).find(':input').prop('disabled', false);
  });
});