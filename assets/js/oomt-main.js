(function () {
  'use strict';

  var config = window.OOMTData || {};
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

  function resetToolForm(form) {
    var htmlBox = form.querySelector('.oomt-result-html');

    form.reset();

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
      toggleResultHtml(form, false);
    }

    setMessage(form, '', false);
    refreshPasswordUI(form);
  }

  function estimatePasswordStrength(form) {
    var lengthField = form.querySelector('[name="length"]');
    var length = Number(lengthField ? lengthField.value : 0);
    var selected = 0;
    var badge = form.querySelector('.oomt-password-strength-badge');

    if (!badge || !length) {
      return;
    }

    ['include_uppercase', 'include_lowercase', 'include_numbers', 'include_symbols'].forEach(function (name) {
      var input = form.querySelector('[name="' + name + '"]');
      if (input && input.checked) {
        selected += 1;
      }
    });

    var score = 1;
    var label = config.strengthWeak || 'Weak';
    if (selected === 0 || length < 8) {
      score = 1;
      label = config.strengthWeak || 'Weak';
    } else if (length >= 40 && selected >= 3) {
      score = 4;
      label = config.strengthVeryStrong || 'Very Strong';
    } else if (length >= 24 && selected >= 3) {
      score = 3;
      label = config.strengthStrong || 'Strong';
    } else if (length >= 12 && selected >= 2) {
      score = 2;
      label = config.strengthFair || 'Fair';
    }

    badge.textContent = label;
    badge.setAttribute('data-score', String(score));
  }

  function syncPasswordLength(form) {
    var number = form.querySelector('[data-password-length-number]');

    if (!number) {
      return;
    }

    var parsed = Number(number.value);

    if (Number.isNaN(parsed)) {
      parsed = 16;
    }

    parsed = Math.max(8, Math.min(128, parsed));
    number.value = String(parsed);
    estimatePasswordStrength(form);
  }

  function refreshPasswordUI(form) {
    if (!form || !form.classList.contains('oomt-password-form')) {
      return;
    }

    syncPasswordLength(form);
    estimatePasswordStrength(form);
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
    var focusedTab = document.activeElement && document.activeElement.closest ? document.activeElement.closest('.oomt-tab-btn') : null;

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
      var nextButton = activeButton && !activeButton.hidden ? activeButton : firstVisibleButton;
      var shouldMoveFocus = focusedTab && focusedTab.hidden;
      switchTab(nextButton, shouldMoveFocus);
    } else {
      wrapper.querySelectorAll('.oomt-tab-btn').forEach(function (button) {
        button.classList.remove('is-active');
        button.setAttribute('aria-selected', 'false');
        button.setAttribute('tabindex', '-1');
      });
    }
  }

  async function submitTool(form, silent) {
    var data = new FormData(form);
    var action = form.getAttribute('data-action') || 'oomt_action';
    var requestSequence = (form._oomtRequestSequence || 0) + 1;

    form._oomtRequestSequence = requestSequence;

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

      if (form._oomtRequestSequence !== requestSequence) {
        return;
      }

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
      if (form._oomtRequestSequence !== requestSequence) {
        return;
      }

      if (form.getAttribute('data-tool') === 'subnet' ||
          form.getAttribute('data-action') === 'oomt_subnet_divide') {
        resetSubnetResults(form);
      }

      if (!silent) {
        setMessage(form, error.message || (config.errorText || 'Request failed.'), true);
      }
    } finally {
      if (form._oomtRequestSequence === requestSequence) {
        setLoading(form, false);
      }
    }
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

  function switchTab(button, moveFocus) {
    if (!button || button.hidden || button.disabled || button.getAttribute('aria-disabled') === 'true') {
      return;
    }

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
      item.setAttribute('tabindex', isActive ? '0' : '-1');
    });

    panels.forEach(function (panel) {
      var isActive = panel.getAttribute('data-panel') === target;
      panel.classList.toggle('is-active', isActive);
      panel.hidden = !isActive;
    });

    if (moveFocus) {
      button.focus();
    }
  }

  function availableTabs(wrapper) {
    return Array.prototype.filter.call(wrapper.querySelectorAll('.oomt-tab-btn'), function (button) {
      return !button.hidden && !button.disabled && button.getAttribute('aria-disabled') !== 'true';
    });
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

    document.querySelectorAll('.oomt-password-form').forEach(function (form) {
      refreshPasswordUI(form);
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

    var passwordForm = event.target.closest('.oomt-password-form');
    if (!passwordForm) {
      return;
    }

    if (event.target.matches('[data-password-length-number]')) {
      syncPasswordLength(passwordForm);
      return;
    }

    if (event.target.matches('[name="include_uppercase"], [name="include_lowercase"], [name="include_numbers"], [name="include_symbols"]')) {
      estimatePasswordStrength(passwordForm);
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
      return;
    }

    var resetButton = event.target.closest('[data-oomt-reset]');
    if (resetButton) {
      var form = resetButton.closest('.oomt-form');
      if (form) {
        resetToolForm(form);
      }
    }
  });

  document.addEventListener('keydown', function (event) {
    var tabButton = event.target.closest('.oomt-tab-btn');
    if (!tabButton) {
      return;
    }

    var wrapper = tabButton.closest('.oomt-tabs-wrapper');
    var tabs = wrapper ? availableTabs(wrapper) : [];
    var currentIndex = tabs.indexOf(tabButton);
    var target = null;

    if (currentIndex === -1) {
      return;
    }

    if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
      target = tabs[(currentIndex + 1) % tabs.length];
    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
      target = tabs[(currentIndex - 1 + tabs.length) % tabs.length];
    } else if (event.key === 'Home') {
      target = tabs[0];
    } else if (event.key === 'End') {
      target = tabs[tabs.length - 1];
    } else if (event.key === 'Enter' || event.key === ' ') {
      target = tabButton;
    }

    if (target) {
      event.preventDefault();
      switchTab(target, true);
    }
  });

  initializeWrappers();
})();
