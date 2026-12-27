const SubmitForm = {
  init(element = document) {
    const forms = Array.from(element.querySelectorAll('[data-submit-form]'));
    forms.forEach((form) => {
      this.initCharCounters(form);
      this.initRichEditor(form);
      this.initCategoryPicker(form);
      this.initPlanPicker(form);
    });
  },

  initCharCounters(form) {
    const counters = Array.from(form.querySelectorAll('[data-char-count]'));
    counters.forEach((counter) => {
      const target = form.querySelector(`#${counter.dataset.charCount}`);
      if (!target) return;

      const update = () => {
        const len = target.value.trim().length;
        const hint = counter.dataset.hint || '';
        counter.textContent = len > 0 ? `${len} chars · ${hint}` : hint;
      };

      target.addEventListener('input', update);
      update();
    });
  },

  initRichEditor(form) {
    const wrapper = form.querySelector('[data-rte]');
    if (!wrapper) return;

    const editor = wrapper.querySelector('[data-rte-editor]');
    const input = wrapper.querySelector('[data-rte-input]');
    const wordHint = form.querySelector(`[data-word-count="${editor ? editor.id : ''}"]`);
    if (!editor || !input) return;

    const sync = () => {
      const html = editor.innerHTML.trim();
      const plain = (editor.innerText || editor.textContent || '').trim();
      input.value = plain.length ? html : '';

      if (wordHint) {
        const words = plain ? plain.split(/\s+/).filter(Boolean).length : 0;
        const hint = wordHint.dataset.hint || '';
        wordHint.textContent = words > 0 ? `${words} words · ${hint}` : hint;
        wordHint.classList.toggle('is-complete', words >= 200);
      }
    };

    wrapper.querySelectorAll('.c-rte__btn').forEach((btn) => {
      btn.addEventListener('mousedown', (ev) => ev.preventDefault());
      btn.addEventListener('click', () => {
        editor.focus();
        const cmd = btn.dataset.cmd;
        const block = btn.dataset.block;

        if (block) {
          document.execCommand('formatBlock', false, block);
        } else if (cmd === 'createLink') {
          const url = window.prompt('Enter URL (https://...)');
          if (url && /^https?:\/\//i.test(url)) {
            document.execCommand('createLink', false, url);
          }
        } else if (cmd) {
          document.execCommand(cmd, false, null);
        }
        sync();
      });
    });

    editor.addEventListener('input', sync);
    editor.addEventListener('blur', sync);
    form.addEventListener('submit', sync, true);
    sync();
  },

  initCategoryPicker(form) {
    const picker = form.querySelector('[data-cat-picker]');
    if (!picker) return;

    const max = parseInt(picker.dataset.max || '3', 10);
    const toggle = picker.querySelector('[data-cat-toggle]');
    const dropdown = picker.querySelector('[data-cat-dropdown]');
    const chipsWrap = picker.querySelector('[data-cat-chips]');
    const placeholder = picker.querySelector('[data-cat-placeholder]');
    const countEl = picker.querySelector('[data-cat-count]');
    const checkboxes = Array.from(picker.querySelectorAll('input[type="checkbox"]'));
    const errorEl = form.querySelector('[data-validate-message="collection"]');

    const setOpen = (open) => {
      dropdown.hidden = !open;
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      picker.classList.toggle('is-open', open);
    };

    const renderChips = () => {
      const selected = checkboxes.filter((cb) => cb.checked);
      countEl.textContent = String(selected.length);

      // Disable unchecked options once max is reached
      checkboxes.forEach((cb) => {
        if (!cb.checked) {
          cb.disabled = selected.length >= max;
          cb.closest('.c-cat-picker__option').classList.toggle('is-disabled', cb.disabled);
        } else {
          cb.disabled = false;
          cb.closest('.c-cat-picker__option').classList.remove('is-disabled');
        }
      });

      // Clear existing chips while keeping placeholder reference
      chipsWrap.querySelectorAll('.c-cat-picker__chip').forEach((chip) => chip.remove());

      if (selected.length === 0) {
        placeholder.hidden = false;
      } else {
        placeholder.hidden = true;
        selected.forEach((cb) => {
          const chip = document.createElement('span');
          chip.className = 'c-cat-picker__chip';
          chip.textContent = cb.dataset.catLabel || '';

          const removeBtn = document.createElement('button');
          removeBtn.type = 'button';
          removeBtn.className = 'c-cat-picker__remove';
          removeBtn.setAttribute('aria-label', `Remove ${cb.dataset.catLabel || 'category'}`);
          removeBtn.textContent = '×';
          removeBtn.addEventListener('click', (ev) => {
            ev.stopPropagation();
            cb.checked = false;
            renderChips();
          });

          chip.appendChild(removeBtn);
          chipsWrap.appendChild(chip);
        });
      }

      if (errorEl && selected.length > 0) {
        errorEl.textContent = '';
      }
    };

    toggle.addEventListener('click', () => setOpen(dropdown.hidden));
    toggle.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter' || ev.key === ' ') {
        ev.preventDefault();
        setOpen(dropdown.hidden);
      } else if (ev.key === 'Escape') {
        setOpen(false);
      }
    });

    checkboxes.forEach((cb) => cb.addEventListener('change', renderChips));

    document.addEventListener('click', (ev) => {
      if (!picker.contains(ev.target)) {
        setOpen(false);
      }
    });

    // Require at least 1 category on submit
    form.addEventListener(
      'submit',
      (ev) => {
        const selected = checkboxes.filter((cb) => cb.checked);
        if (selected.length === 0) {
          ev.preventDefault();
          ev.stopImmediatePropagation();
          if (errorEl) {
            errorEl.textContent = 'Please select at least one category.';
          }
          toggle.focus();
        }
      },
      true,
    );

    renderChips();
  },

  initPlanPicker(form) {
    const grid = form.querySelector('[data-plan-grid]');
    const submitBtn = form.querySelector('[data-submit-btn]');
    if (!grid || !submitBtn) return;

    const cards = Array.from(grid.querySelectorAll('[data-plan-card]'));
    const radios = Array.from(grid.querySelectorAll('input[name="plan"]'));

    const sync = () => {
      const active = radios.find((r) => r.checked);

      cards.forEach((card) => {
        const input = card.querySelector('input[type="radio"]');
        card.classList.toggle('is-selected', Boolean(input && input.checked));
      });

      if (!active) {
        submitBtn.disabled = true;
        submitBtn.classList.add('is-awaiting-plan');
        submitBtn.classList.remove('c-button--primary');
        submitBtn.textContent = submitBtn.dataset.labelSelect || 'Select a plan';
      } else if (active.value === 'premium') {
        submitBtn.disabled = false;
        submitBtn.classList.remove('is-awaiting-plan');
        submitBtn.classList.add('c-button--primary');
        submitBtn.textContent = submitBtn.dataset.labelPremium || 'Submit & Continue';
      } else {
        submitBtn.disabled = false;
        submitBtn.classList.remove('is-awaiting-plan');
        submitBtn.classList.add('c-button--primary');
        submitBtn.textContent = submitBtn.dataset.labelFree || 'Submit Free Listing';
      }
    };

    radios.forEach((radio) => radio.addEventListener('change', sync));
    sync();
  },
};

export default SubmitForm;
