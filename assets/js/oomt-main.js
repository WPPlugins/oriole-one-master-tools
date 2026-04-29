(function () {
  'use strict';

  var config = window.OOMTData || {};
  var morseMap = {
    A: '.-', B: '-...', C: '-.-.', D: '-..', E: '.', F: '..-.', G: '--.', H: '....',
    I: '..', J: '.---', K: '-.-', L: '.-..', M: '--', N: '-.', O: '---', P: '.--.',
    Q: '--.-', R: '.-.', S: '...', T: '-', U: '..-', V: '...-', W: '.--', X: '-..-',
    Y: '-.--', Z: '--..', 0: '-----', 1: '.----', 2: '..---', 3: '...--', 4: '....-',
    5: '.....', 6: '-....', 7: '--...', 8: '---..', 9: '----.', '.': '.-.-.-', ',': '--..--',
    '?': '..--..', '!': '-.-.--', ':': '---...', ';': '-.-.-.', '-': '-....-', '/': '-..-.',
    '(': '-.--.', ')': '-.--.-', '&': '.-...', '=': '-...-', '+': '.-.-.', '@': '.--.-.'
  };
  var reverseMorseMap = Object.keys(morseMap).reduce(function (acc, key) {
    acc[morseMap[key]] = key;
    return acc;
  }, {});
  var debounceMap = new WeakMap();

  function escapeHtml(value) {
    var div = document.createElement('div');
    div.textContent = value == null ? '' : String(value);
    return div.innerHTML;
  }

  function getFormNonce(form) {
    var nonceField = form ? form.querySelector('[name="oomt_front_nonce"]') : null;
    return nonceField && nonceField.value ? nonceField.value : (config.nonce || '');
  }

  function pulseTargets(form) {
    form.querySelectorAll('.oomt-result-output, .oomt-result-html, [data-output]').forEach(function (node) {
      node.classList.remove('oomt-flash');
      void node.offsetWidth;
      node.classList.add('oomt-flash');
    });
  }

  function setMessage(form, message, isError) {
    if (!form) {
      return;
    }

    var box = form.querySelector('.oomt-message');
    if (!box) {
      return;
    }

    box.textContent = message || '';
    box.classList.toggle('is-error', !!isError);
    box.classList.toggle('is-success', !isError && !!message);
    box.setAttribute('role', isError ? 'alert' : 'status');
    box.setAttribute('aria-live', isError ? 'assertive' : 'polite');
    box.setAttribute('aria-atomic', 'true');
  }

  function setLoading(form, isLoading) {
    var spinner = form.querySelector('.oomt-spinner');
    var button = form.querySelector('.oomt-btn');

    form.classList.toggle('is-loading', !!isLoading);

    if (spinner) {
      spinner.hidden = !isLoading;
    }

    if (button) {
      if (!button.dataset.originalText) {
        button.dataset.originalText = button.textContent;
      }

      button.disabled = !!isLoading;
      button.classList.toggle('is-loading', !!isLoading);
      button.textContent = isLoading ? (config.workingText || 'Working…') : button.dataset.originalText;
    }

    form.setAttribute('aria-busy', isLoading ? 'true' : 'false');
  }

  function updateMappedOutputs(form, data) {
    if (!data || typeof data !== 'object') {
      return;
    }

    Object.keys(data).forEach(function (key) {
      form.querySelectorAll('[data-output="' + key + '"]').forEach(function (node) {
        if ('value' in node) {
          node.value = data[key];
        } else {
          node.textContent = data[key];
        }
      });
    });
  }

  // Dynamic result panels stay hidden until real content is available.
  function toggleResultHtml(form, hasContent) {
    var htmlBox = form.querySelector('.oomt-result-html');

    if (!htmlBox) {
      return;
    }

    htmlBox.hidden = !hasContent;
  }

  function resetSubnetResults(form) {
    var htmlBox = form.querySelector('.oomt-result-html');

    form.querySelectorAll('.oomt-result-output').forEach(function (field) {
      field.value = '';
    });

    form.querySelectorAll('[data-output]').forEach(function (field) {
      if ('value' in field) {
        field.value = '';
      } else {
        field.textContent = '';
      }
    });

    if (htmlBox) {
      htmlBox.innerHTML = '';
    }

    toggleResultHtml(form, false);
    setMessage(form, '', false);
  }

  function hasReadySubnetInput(form) {
    var ipField = form.querySelector('[name="ip"]');
    var cidrField = form.querySelector('[name="cidr"]');
    var ipValue = ipField ? ipField.value.trim() : '';
    var cidrValue = cidrField ? cidrField.value.trim() : '';
    var cidr = Number(cidrValue);

    if (!/^\d{1,3}(?:\.\d{1,3}){3}$/.test(ipValue)) {
      return false;
    }

    return cidrValue !== '' && !Number.isNaN(cidr) && cidr >= 0 && cidr <= 32;
  }

  function applyTheme(wrapper, darkMode) {
    if (!wrapper) {
      return;
    }

    wrapper.classList.toggle('oomt-theme-dark', !!darkMode);

    var toggle = wrapper.querySelector('.oomt-theme-toggle');
    if (toggle) {
      toggle.setAttribute('aria-pressed', darkMode ? 'true' : 'false');
      toggle.textContent = darkMode ? (config.lightModeText || 'Light mode') : (config.darkModeText || 'Dark mode');
    }
  }

  function filterTools(input) {
    var wrapper = input.closest('.oomt-tabs-wrapper');
    if (!wrapper) {
      return;
    }

    var query = (input.value || '').trim().toLowerCase();
    var firstVisibleButton = null;
    var activeButton = wrapper.querySelector('.oomt-tab-btn.is-active');
    var emptyState = wrapper.querySelector('.oomt-tab-empty');

    wrapper.querySelectorAll('.oomt-tab-btn').forEach(function (button) {
      var target = button.getAttribute('data-tab');
      var panel = wrapper.querySelector('.oomt-tab-panel[data-panel="' + target + '"]');
      var panelText = panel ? panel.textContent : '';
      var searchText = ((button.getAttribute('data-search') || '') + ' ' + panelText).toLowerCase();
      var isMatch = !query || searchText.indexOf(query) !== -1;

      button.hidden = !isMatch;
      if (isMatch && !firstVisibleButton) {
        firstVisibleButton = button;
      }

      if (panel && !isMatch) {
        panel.hidden = true;
        panel.classList.remove('is-active');
      }
    });

    if (emptyState) {
      emptyState.hidden = !!firstVisibleButton;
    }

    if (firstVisibleButton) {
      switchTab(activeButton && !activeButton.hidden ? activeButton : firstVisibleButton);
    }
  }

  async function submitTool(form, silent) {
    var data = new FormData(form);
    var action = form.getAttribute('data-action') || 'oomt_action';

    data.append('action', action);
    if (action === 'oomt_action') {
      data.append('tool', form.getAttribute('data-tool') || '');
    }
    data.append('nonce', getFormNonce(form));

    setLoading(form, true);
    if (!silent) {
      setMessage(form, '', false);
    }

    try {
      var response = await fetch(config.ajaxUrl || config.ajax_url || '', {
        method: 'POST',
        body: data,
        credentials: 'same-origin'
      });

      var json = await response.json();

      if (!response.ok || !json.success) {
        throw new Error(json && json.data && json.data.message ? json.data.message : (config.errorText || 'Request failed.'));
      }

      var output = form.querySelector('.oomt-result-output');
      var htmlBox = form.querySelector('.oomt-result-html');

      if (output && typeof json.data.result !== 'undefined') {
        output.value = json.data.result;
      }

      updateMappedOutputs(form, json.data.data || null);

      if (htmlBox) {
        var html = json.data.html || '';
        if (json.data.explanation) {
          html = '<div class="oomt-explanation"><p>' + escapeHtml(json.data.explanation) + '</p></div>' + html;
        }
        htmlBox.innerHTML = html;
        toggleResultHtml(form, !!html.trim());

        if (action === 'oomt_subnet_divide' && html.trim() && typeof htmlBox.scrollIntoView === 'function') {
          htmlBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      }

      pulseTargets(form);
      setMessage(form, silent ? '' : (config.resultsUpdated || 'Results updated.'), false);
    } catch (error) {
      if (form.getAttribute('data-tool') === 'subnet' ||
          form.getAttribute('data-action') === 'oomt_subnet_divide') {
        resetSubnetResults(form);
      }

      if (!silent) {
        setMessage(form, error.message || (config.errorText || 'Request failed.'), true);
      }
    } finally {
      setLoading(form, false);
    }
  }

  function normalizeMorsePreviewInput(value) {
    return String(value || '')
      .replace(/\|/g, ' / ')
      .replace(/\r?\n+/g, ' / ')
      .replace(/\s{2,}/g, ' ')
      .trim();
  }

  function decodeMorsePreview(value) {
    var normalized = normalizeMorsePreviewInput(value);

    if (!normalized) {
      return {
        text: config.previewIdle || 'Preview updates as you type.',
        isError: false
      };
    }

    if (/[^.\-\/\s]/.test(normalized)) {
      return {
        text: config.previewInvalid || 'Invalid Morse input. Use only dots, dashes, spaces, and / between words.',
        isError: true
      };
    }

    var hasUnknownToken = false;
    var decoded = normalized.split(/\s*\/\s*/).map(function (word) {
      return word.trim().split(/\s+/).map(function (token) {
        if (!token) {
          return '';
        }

        if (reverseMorseMap[token]) {
          return reverseMorseMap[token];
        }

        hasUnknownToken = true;
        return '?';
      }).join('');
    }).join(' ');

    if (hasUnknownToken) {
      return {
        text: (decoded || '?') + ' — ' + (config.previewPartial || 'Some symbols could not be decoded.'),
        isError: true
      };
    }

    return {
      text: decoded || (config.previewIdle || 'Preview updates as you type.'),
      isError: false
    };
  }

  function previewMorse(form) {
    var source = form.querySelector('.oomt-morse-source');
    var preview = form.querySelector('.oomt-live-preview');
    var direction = form.querySelector('[name="direction"]');

    if (!source || !preview || !direction) {
      return;
    }

    var value = source.value || '';
    preview.classList.remove('is-error');

    if (!value.trim()) {
      preview.textContent = config.previewIdle || 'Preview updates as you type.';
      return;
    }

    if (direction.value === 'morse_to_text') {
      var decoded = decodeMorsePreview(value);
      preview.textContent = decoded.text;
      preview.classList.toggle('is-error', !!decoded.isError);
      return;
    }

    var hasUnknownCharacter = false;
    var converted = value.toUpperCase().split('').map(function (char) {
      if (/\s/.test(char)) {
        return '/';
      }

      if (morseMap[char]) {
        return morseMap[char];
      }

      hasUnknownCharacter = true;
      return '?';
    }).join(' ').replace(/(?:\s*\/\s*){2,}/g, ' / ');

    preview.textContent = converted || (config.previewIdle || 'Preview updates as you type.');
    preview.classList.toggle('is-error', hasUnknownCharacter);
  }

  function scheduleSubnetCalculation(form) {
    var existingTimer = debounceMap.get(form);
    if (existingTimer) {
      window.clearTimeout(existingTimer);
    }

    if (!hasReadySubnetInput(form)) {
      resetSubnetResults(form);
      return;
    }

    var timer = window.setTimeout(function () {
      if (!hasReadySubnetInput(form)) {
        resetSubnetResults(form);
        return;
      }

      submitTool(form, true);
    }, 350);

    debounceMap.set(form, timer);
  }

  async function copyResult(button) {
    var card = button.closest('.oomt-tool-card, .oomt-tabs-wrapper') || document;
    var targetSelector = button.getAttribute('data-target');
    var target = card.querySelector(targetSelector);

    if (!target) {
      return;
    }

    var text = 'value' in target ? target.value : target.textContent;

    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text || '');
      } else if ('select' in target) {
        target.select();
        document.execCommand('copy');
      }

      if (!button.dataset.originalText) {
        button.dataset.originalText = button.textContent;
      }

      button.classList.add('is-success');
      button.textContent = config.copyLabel || 'Copied!';
      setMessage(button.closest('.oomt-form'), config.copiedMessage || 'Copied to clipboard.', false);
      window.setTimeout(function () {
        button.classList.remove('is-success');
        button.textContent = button.dataset.originalText || (config.copyText || 'Copy');
      }, 1200);
    } catch (error) {
      button.textContent = config.copyFailedText || 'Copy failed.';
    }
  }

  function switchTab(button) {
    var wrapper = button.closest('.oomt-tabs-wrapper');
    if (!wrapper) {
      return;
    }

    var target = button.getAttribute('data-tab');
    var buttons = wrapper.querySelectorAll('.oomt-tab-btn');
    var panels = wrapper.querySelectorAll('.oomt-tab-panel');

    buttons.forEach(function (item) {
      var isActive = item === button;
      item.classList.toggle('is-active', isActive);
      item.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    panels.forEach(function (panel) {
      var isActive = panel.getAttribute('data-panel') === target;
      panel.classList.toggle('is-active', isActive);
      panel.hidden = !isActive;
    });

    // Refresh Morse live preview when its panel becomes visible.
    var activePanel = wrapper.querySelector('.oomt-tab-panel[data-panel="' + target + '"]');
    if (activePanel) {
      var morseForm = activePanel.querySelector('.oomt-form[data-tool="morse"]');
      if (morseForm) { previewMorse(morseForm); }
    }
  }

  function initializeWrappers() {
    document.querySelectorAll('.oomt-tabs-wrapper').forEach(function (wrapper, index) {
      var toggle = wrapper.querySelector('.oomt-theme-toggle');
      var search = wrapper.querySelector('.oomt-tool-search');
      var storedTheme = window.localStorage ? window.localStorage.getItem('oomt-theme') : '';
      var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
      var shouldUseDark = storedTheme ? storedTheme === 'dark' : wrapper.classList.contains('oomt-theme-dark') || prefersDark;

      wrapper.setAttribute('data-oomt-wrapper', String(index + 1));
      applyTheme(wrapper, shouldUseDark);

      if (toggle) {
        toggle.addEventListener('click', function () {
          var darkMode = !wrapper.classList.contains('oomt-theme-dark');
          applyTheme(wrapper, darkMode);
          if (window.localStorage) {
            window.localStorage.setItem('oomt-theme', darkMode ? 'dark' : 'light');
          }
        });
      }

      if (search && search.value) {
        filterTools(search);
      }
    });

    document.querySelectorAll('.oomt-copy-btn').forEach(function (button) {
      if (!button.hasAttribute('data-tooltip')) {
        button.setAttribute('data-tooltip', 'Copy result');
      }
    });
  }

  document.addEventListener('submit', function (event) {
    var form = event.target.closest('.oomt-form');
    if (!form) {
      return;
    }

    event.preventDefault();
    submitTool(form, false);
  });

  document.addEventListener('input', function (event) {
    if (event.target.classList.contains('oomt-tool-search')) {
      filterTools(event.target);
      return;
    }

    var form = event.target.closest('.oomt-form');
    if (!form) {
      return;
    }

    if (form.getAttribute('data-tool') === 'morse') {
      previewMorse(form);
    }

    if (form.getAttribute('data-tool') === 'subnet' && (event.target.name === 'ip' || event.target.name === 'cidr')) {
      scheduleSubnetCalculation(form);
    }
  });

  document.addEventListener('change', function (event) {
    var form = event.target.closest('.oomt-form');
    if (!form) {
      return;
    }

    if (form.getAttribute('data-tool') === 'morse') {
      previewMorse(form);
    }

    if (form.getAttribute('data-tool') === 'subnet' && (event.target.name === 'explain' || event.target.name === 'cidr')) {
      scheduleSubnetCalculation(form);
    }
  });

  document.addEventListener('paste', function (event) {
    var form = event.target.closest('.oomt-form');
    if (!form || form.getAttribute('data-tool') !== 'morse') {
      return;
    }

    window.setTimeout(function () {
      previewMorse(form);
    }, 0);
  });

  document.addEventListener('keyup', function (event) {
    var form = event.target.closest('.oomt-form');
    if (!form) {
      return;
    }

    if (form.getAttribute('data-tool') === 'morse' && event.target.classList.contains('oomt-morse-source')) {
      previewMorse(form);
    }
  });

  document.addEventListener('click', function (event) {
    var tabButton = event.target.closest('.oomt-tab-btn');
    if (tabButton) {
      switchTab(tabButton);
      return;
    }

    var copyButton = event.target.closest('.oomt-copy-btn');
    if (copyButton) {
      copyResult(copyButton);
    }
  });

  initializeWrappers();

  document.querySelectorAll('.oomt-form[data-tool="morse"]').forEach(function (form) {
    previewMorse(form);
  });
})();
