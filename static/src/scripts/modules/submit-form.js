const SubmitForm = {
  init(element = document) {
    this.initEmbedCards(element);

    const forms = Array.from(element.querySelectorAll('[data-submit-form]'));
    forms.forEach((form) => {
      this.initCharCounters(form);
      this.initRichEditor(form);
      this.initCategoryPicker(form);
      this.initMediaPicker(form);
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
        wordHint.textContent = words > 0 ? `${words} ${words === 1 ? 'word' : 'words'}` : hint;
        wordHint.classList.remove('is-complete');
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

  initMediaPicker(form) {
    const root = form.querySelector('[data-media-picker]');
    if (!root) return;

    const tabs = Array.from(root.querySelectorAll('[data-media-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-media-panel]'));
    const ogBtn = root.querySelector('[data-og-fetch]');
    const ogStatus = root.querySelector('[data-og-status]');
    const ogPreview = root.querySelector('[data-og-preview]');
    const ogImg = root.querySelector('[data-og-img]');
    const fileInput = root.querySelector('[data-file-input]');
    const filePreview = root.querySelector('[data-file-preview]');
    const fileImg = root.querySelector('[data-file-img]');
    const fileClear = root.querySelector('[data-file-clear]');
    const websiteInput = form.querySelector('input[name="website"]');
    const nonceInput = form.querySelector('input[name="nonce"]');

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const target = tab.dataset.mediaTab;
        tabs.forEach((t) => t.classList.toggle('is-active', t === tab));
        panels.forEach((p) => {
          p.hidden = p.dataset.mediaPanel !== target;
        });

        // Clear uploaded file if switching back to auto-fetch OG mode
        if (target === 'og' && fileInput && fileInput.value) {
          fileInput.value = '';
          if (filePreview) filePreview.hidden = true;
          if (fileImg) fileImg.src = '';
        }
      });
    });

    if (ogBtn) {
      ogBtn.addEventListener('click', async () => {
        const url = websiteInput ? websiteInput.value.trim() : '';
        if (!url) {
          if (ogStatus) {
            ogStatus.textContent = 'Enter your Website URL above first.';
            ogStatus.hidden = false;
            ogStatus.dataset.state = 'error';
          }
          if (websiteInput) websiteInput.focus();
          return;
        }

        const origLabel = ogBtn.textContent;
        ogBtn.disabled = true;
        ogBtn.textContent = 'Fetching…';
        if (ogStatus) ogStatus.hidden = true;
        if (ogPreview) ogPreview.hidden = true;

        try {
          const body = new FormData();
          body.append('action', 'curato_fetch_og_preview');
          body.append('url', url);
          if (nonceInput) body.append('nonce', nonceInput.value);

          const res = await fetch(document.body.dataset.ajaxSource, {
            method: 'POST',
            body,
            credentials: 'same-origin',
          });
          const json = await res.json();

          if (json && json.success && json.data && json.data.image_url) {
            if (ogImg) ogImg.src = json.data.image_url;
            if (ogPreview) ogPreview.hidden = false;
            if (ogStatus) {
              ogStatus.textContent = 'Preview image found! It will be attached automatically when you submit.';
              ogStatus.dataset.state = 'success';
              ogStatus.hidden = false;
            }
          } else {
            const msg = (json && json.data) || 'No OG image found. Try uploading an image instead.';
            if (ogStatus) {
              ogStatus.textContent = msg;
              ogStatus.dataset.state = 'error';
              ogStatus.hidden = false;
            }
          }
        } catch (_err) {
          if (ogStatus) {
            ogStatus.textContent = 'Could not fetch preview right now. It will still be checked on submit.';
            ogStatus.dataset.state = 'error';
            ogStatus.hidden = false;
          }
        } finally {
          ogBtn.disabled = false;
          ogBtn.textContent = origLabel;
        }
      });
    }

    if (fileInput) {
      fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) {
          if (filePreview) filePreview.hidden = true;
          return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
          if (fileImg) fileImg.src = ev.target.result;
          if (filePreview) filePreview.hidden = false;
        };
        reader.readAsDataURL(file);
      });
    }

    if (fileClear && fileInput) {
      fileClear.addEventListener('click', () => {
        fileInput.value = '';
        if (filePreview) filePreview.hidden = true;
        if (fileImg) fileImg.src = '';
      });
    }
  },

  initEmbedCards(element = document) {
    const cards = Array.from(element.querySelectorAll('[data-embed-card]'));
    cards.forEach((card) => {
      const copyBtn = card.querySelector('[data-copy-embed]');
      const codeEl = card.querySelector('[data-embed-code]');
      const verifyBtn = card.querySelector('[data-verify-backlink]');
      const urlInput = card.querySelector('[data-verify-url]');
      const statusEl = card.querySelector('[data-verify-status]');
      const postId = card.dataset.postId || '';
      const nonce = card.dataset.nonce || '';
      const ajaxUrl = document.body.dataset.ajaxSource;

      if (copyBtn && codeEl) {
        copyBtn.addEventListener('click', () => {
          const snippet = codeEl.textContent.trim();
          if (!snippet || !navigator.clipboard) return;
          navigator.clipboard.writeText(snippet).then(() => {
            const orig = copyBtn.textContent;
            copyBtn.textContent = 'Copied!';
            setTimeout(() => {
              copyBtn.textContent = orig;
            }, 1800);
          });
        });
      }

      if (verifyBtn && ajaxUrl) {
        verifyBtn.addEventListener('click', async () => {
          const url = urlInput ? urlInput.value.trim() : '';
          const orig = verifyBtn.textContent;
          verifyBtn.disabled = true;
          verifyBtn.textContent = 'Verifying...';
          if (statusEl) statusEl.hidden = true;

          try {
            const body = new URLSearchParams({
              action: 'curato_verify_backlink',
              post_id: postId,
              url,
              nonce,
            });
            const res = await fetch(ajaxUrl, {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
              body: body.toString(),
              credentials: 'same-origin',
            });
            const json = await res.json();

            if (statusEl) {
              statusEl.textContent = (json && json.data && json.data.message)
                ? json.data.message
                : (typeof json.data === 'string' ? json.data : 'Verification complete.');
              statusEl.dataset.state = (json && json.success) ? 'success' : 'error';
              statusEl.hidden = false;
            }
          } catch (_err) {
            if (statusEl) {
              statusEl.textContent = 'Could not verify right now. Please try again.';
              statusEl.dataset.state = 'error';
              statusEl.hidden = false;
            }
          } finally {
            verifyBtn.disabled = false;
            verifyBtn.textContent = orig;
          }
        });
      }
    });
  },
};

export default SubmitForm;
