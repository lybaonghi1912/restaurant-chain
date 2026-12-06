'use strict';

(() => {
  const input = document.querySelector('[data-dish-image-input]');
  const preview = document.querySelector('[data-dish-image-preview]');
  if (!input || !preview) return;

  const notify = message => {
    const text = document.createElement('span');
    text.className = 'preview-error';
    text.textContent = message;
    preview.replaceChildren(text);
  };

  let timer;
  function showPreview() {
    const value = input.value.trim();
    preview.replaceChildren();
    if (value === '') return;
    const local = /^assets\/(?:[A-Za-z0-9_-]+\/)*[A-Za-z0-9][A-Za-z0-9._-]*$/.test(value) &&
      !value.includes('..');
    if (value.length > input.maxLength || /\s/.test(value) ||
      (!local && !/^https?:\/\//i.test(value))) {
      notify('Hãy nhập đường dẫn ảnh http(s) hoặc đường dẫn nội bộ assets/.');
      return;
    }

    const image = document.createElement('img');
    image.alt = 'Xem trước ảnh món ăn';
    image.referrerPolicy = 'no-referrer';
    image.addEventListener('error', () => {
      if (image.parentNode === preview && input.value.trim() === value) {
        notify('Không tải được ảnh từ đường dẫn này.');
      }
    }, { once: true });
    preview.replaceChildren(image);
    image.src = local ? input.dataset.imageBase + value : value;
  }

  input.addEventListener('input', () => {
    preview.replaceChildren();
    clearTimeout(timer);
    timer = setTimeout(showPreview, 300);
  });
  showPreview();
})();
