// ../js/articles.js
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    // Данные, которые PHP положил в window.__ARTICLES_DATA
    const data = window.__ARTICLES_DATA || {};
    const tagNames = Array.isArray(data.tagNames) ? data.tagNames : [];
    const adminTagNames = Array.isArray(data.adminTagNames) ? data.adminTagNames : [];
    const coauthorNames = Array.isArray(data.coauthorNames) ? data.coauthorNames : [];

    let tagifyInstance = null;

    // Открытие модалки по клику на редактируемые ячейки
    document.querySelectorAll('.editable').forEach(function (cell) {
      cell.addEventListener('click', function () {
        const tr = this.closest('tr');
        const articleId = tr.dataset.articleId;
        const field = this.dataset.field;

        let value = '';
        if (field === 'tags' || field === 'coauthors' || field === 'admin_tags') {
          const badges = this.querySelectorAll('.badge');
          const values = Array.from(badges).map(b => b.textContent.trim()).filter(Boolean);
          value = values.join(', ');
        } else {
          value = this.textContent.trim();
        }

        document.getElementById('editArticleId').value = articleId;
        document.getElementById('editField').value = field;

        const labels = { tags: 'Теги', coauthors: 'Соавторы', admin_tags: 'Служебные теги', title: 'Название', motto: 'Девиз' };
        document.getElementById('editLabel').textContent = labels[field] || 'Поле';

        const textarea = document.getElementById('editValue');
        const tagifyInput = document.getElementById('editTagifyInput');

        if (field === 'tags' || field === 'coauthors' || field === 'admin_tags') {
          textarea.style.display = 'none';
          tagifyInput.style.display = 'block';

          if (tagifyInstance) { tagifyInstance.destroy(); tagifyInstance = null; }
          tagifyInput.value = value;

          let whitelist = [];
          let placeholder = '';
          if (field === 'tags') { whitelist = tagNames; placeholder = 'введите теги'; }
          if (field === 'coauthors') { whitelist = coauthorNames; placeholder = 'введите имена соавторов'; }
          if (field === 'admin_tags') { whitelist = adminTagNames; placeholder = 'введите служебные теги'; }

          tagifyInstance = new Tagify(tagifyInput, {
            whitelist: whitelist,
            dropdown: { maxItems: 20, classname: 'tags-look', enabled: 0, closeOnSelect: false },
            enforceWhitelist: false,
            editTags: true,
            duplicates: false,
            delimiters: ",",
            pattern: /^.{1,}$/,
            keepInvalidTags: false,
            trim: true,
            placeholder: placeholder
          });
        } else {
          if (tagifyInstance) { tagifyInstance.destroy(); tagifyInstance = null; }
          tagifyInput.style.display = 'none';
          textarea.style.display = 'block';
          textarea.value = value;
        }

        const modal = new bootstrap.Modal(document.getElementById('editModal'));
        modal.show();
      });
    });

    // Сохранение значений из модалки
    document.getElementById('saveEdit').addEventListener('click', function () {
      const articleId = document.getElementById('editArticleId').value;
      const field = document.getElementById('editField').value;

      let value = '';
      if (field === 'tags' || field === 'coauthors' || field === 'admin_tags') {
        if (tagifyInstance) {
          value = tagifyInstance.value.map(item => (item.value || '').trim()).filter(Boolean).join(', ');
        }
      } else {
        value = document.getElementById('editValue').value;
      }

      const saveButton = this;
      const originalText = saveButton.textContent;
      saveButton.disabled = true;
      saveButton.textContent = 'Сохранение...';

      const formData = new FormData();
      formData.append('article_id', articleId);
      formData.append('field', field);
      formData.append('value', value);

      fetch('../admin/update_article.php?v=' + Date.now(), {
        method: 'POST',
        body: formData
      })
        .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(data => {
          if (!data.success) throw new Error(data.message || 'Ошибка сервера');

          const cell = document.querySelector(`tr[data-article-id="${articleId}"] .editable[data-field="${field}"]`);
          if (cell) {
            if (field === 'tags') {
              const frag = document.createDocumentFragment();
              cell.innerHTML = '';
              const str = (data.tags ?? value ?? '').toString();
              str.split(',').map(s => s.trim()).filter(s => s && s.indexOf('_admin_') !== 0).forEach(function (tag) {
                const b = document.createElement('span');
                b.className = 'badge bg-secondary me-1';
                b.textContent = tag;
                frag.appendChild(b);
              });
              cell.appendChild(frag);
            } else if (field === 'coauthors') {
              const frag = document.createDocumentFragment();
              cell.innerHTML = '';
              value.split(',').map(s => s.trim()).filter(Boolean).forEach(function (name) {
                const b = document.createElement('span');
                b.className = 'badge bg-primary me-1';
                b.textContent = name;
                frag.appendChild(b);
              });
              cell.appendChild(frag);
            } else if (field === 'admin_tags') {
              const frag = document.createDocumentFragment();
              cell.innerHTML = '';
              value.split(',').map(s => s.trim()).filter(Boolean).forEach(function (tag) {
                const b = document.createElement('span');
                b.className = 'badge bg-danger me-1';
                b.textContent = tag;
                frag.appendChild(b);
              });
              cell.appendChild(frag);
            } else {
              cell.textContent = value;
            }
          }

          const modalEl = document.getElementById('editModal');
          const modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) modal.hide();
        })
        .catch(err => { alert('Ошибка при сохранении: ' + err.message); })
        .finally(() => {
          saveButton.disabled = false;
          saveButton.textContent = originalText;
        });
    });

    // Очистка Tagify при закрытии модалки
    document.getElementById('editModal').addEventListener('hidden.bs.modal', function () {
      if (tagifyInstance) { tagifyInstance.destroy(); tagifyInstance = null; }
    });

    // Стабильное сохранение чекбокса hide_from_list
    const pending = new Set();
    document.querySelectorAll('.hide-checkbox').forEach(function (checkbox) {
      checkbox.addEventListener('change', function () {
        const tr = this.closest('tr');
        const articleId = tr.dataset.articleId;
        if (pending.has(articleId)) return;
        pending.add(articleId);

        const prev = !this.checked;
        const fd = new FormData();
        fd.append('article_id', articleId);
        fd.append('field', 'hide_from_list');
        fd.append('value', this.checked ? 1 : 0);

        fetch('../admin/update_article.php?v=' + Date.now(), { method: 'POST', body: fd })
          .then(r => r.json())
          .then(data => {
            if (!data.success) {
              this.checked = prev;
              alert('Ошибка при сохранении: ' + (data.message || ''));
            }
          })
          .catch(() => { this.checked = prev; alert('Ошибка сети при сохранении'); })
          .finally(() => pending.delete(articleId));
      }, { passive: true });
    });

    // Tagify на фильтрах
    const filterTagsInput = document.getElementById('filter_tags');
    const filterCoauthorsInput = document.getElementById('filter_coauthors');

    if (filterTagsInput) {
      new Tagify(filterTagsInput, {
        whitelist: tagNames,
        dropdown: { maxItems: 20, classname: 'tags-look', enabled: 0, closeOnSelect: false },
        enforceWhitelist: false,
        editTags: true,
        duplicates: false,
        delimiters: ",",
        pattern: /^.{1,}$/,
        keepInvalidTags: false,
        trim: true,
        placeholder: 'введите теги'
      });
    }

    if (filterCoauthorsInput) {
      new Tagify(filterCoauthorsInput, {
        whitelist: coauthorNames,
        dropdown: { maxItems: 20, classname: 'tags-look', enabled: 0, closeOnSelect: false },
        enforceWhitelist: false,
        editTags: true,
        duplicates: false,
        delimiters: ",",
        pattern: /^.{1,}$/,
        keepInvalidTags: false,
        trim: true,
        placeholder: 'введите соавторов'
      });
    }
  });
})();
