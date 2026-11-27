(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    const openButton = document.getElementById('researchOverviewOpen');
    const modal = document.getElementById('researchOverviewModal');
    const form = document.getElementById('researchOverviewForm');
    const closeButton = document.getElementById('researchOverviewClose');
    const cancelButton = document.getElementById('researchOverviewCancel');
    const saveButton = document.getElementById('researchOverviewSave');
    const status = document.getElementById('researchOverviewStatus');
    const fields = {
      research_goal: document.getElementById('researchOverviewGoal'),
      research_background: document.getElementById('researchOverviewBackground'),
      research_content: document.getElementById('researchOverviewContent')
    };
    if (!openButton || !modal || !form || !status) return;

    let previousFocus = null;
    const language = () => window.currentLang === 'en' ? 'en' : 'ja';
    const message = (ja, en) => language() === 'en' ? en : ja;

    function setStatus(text, isError) {
      status.textContent = text || '';
      status.classList.toggle('is-error', !!isError);
    }

    function closeModal() {
      if (saveButton && saveButton.disabled) return;
      modal.hidden = true;
      document.body.classList.remove('research-overview-open');
      openButton.setAttribute('aria-expanded', 'false');
      if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
    }

    async function openModal() {
      previousFocus = document.activeElement;
      modal.hidden = false;
      document.body.classList.add('research-overview-open');
      openButton.setAttribute('aria-expanded', 'true');
      setStatus(message('読み込み中…', 'Loading…'), false);
      closeButton.focus();
      try {
        const response = await fetch('php/get_research_overview.php', { credentials: 'same-origin' });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error || message('研究概要を読み込めませんでした。', 'Could not load the research overview.'));
        Object.keys(fields).forEach((key) => { fields[key].value = result.overview[key] || ''; });
        const updatedAt = result.overview.updated_at;
        setStatus(updatedAt
          ? message('最終更新: ' + updatedAt, 'Last updated: ' + updatedAt)
          : message('まだ研究概要は登録されていません。', 'No research overview has been saved yet.'), false);
      } catch (error) {
        setStatus(error.message || message('研究概要を読み込めませんでした。', 'Could not load the research overview.'), true);
      }
    }

    openButton.addEventListener('click', openModal);
    closeButton.addEventListener('click', closeModal);
    cancelButton.addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
      if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (event) {
      if (!modal.hidden && event.key === 'Escape') closeModal();
    });

    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      setStatus(message('保存しています…', 'Saving…'), false);
      saveButton.disabled = true;
      cancelButton.disabled = true;
      closeButton.disabled = true;
      const payload = {};
      Object.keys(fields).forEach((key) => { payload[key] = fields[key].value; });
      try {
        const response = await fetch('php/save_research_overview.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error || message('研究概要を保存できませんでした。', 'Could not save the research overview.'));
        setStatus(message('保存しました。', 'Saved.'), false);
      } catch (error) {
        setStatus(error.message || message('研究概要を保存できませんでした。', 'Could not save the research overview.'), true);
      } finally {
        saveButton.disabled = false;
        cancelButton.disabled = false;
        closeButton.disabled = false;
      }
    });
  });
})();
