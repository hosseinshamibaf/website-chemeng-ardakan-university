(() => {
  'use strict';
  const API = {
    chat: 'api/index.php',
    history: 'api/history.php',
    conversations: 'api/conversations.php'
  };
  const $ = (id) => document.getElementById(id);
  const state = { sessionToken: null, conversationId: null, sending: false, conversations: [] };

  const listEl = $('conversationList');
  const messagesEl = $('messages');
  const welcomeEl = $('welcomePanel');
  const inputEl = $('messageInput');
  const sendBtn = $('sendButton');
  const form = $('chatForm');
  const errorEl = $('errorBanner');

  async function request(url, body) {
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(body)
    });
    let payload;
    try { payload = await response.json(); }
    catch (_) { throw new Error('پاسخ سرور قابل خواندن نیست. وضعیت: ' + response.status); }
    if (!response.ok || payload.success !== true) {
      throw new Error(payload.message || ('خطای سرور: ' + response.status));
    }
    return payload.data;
  }

  function showError(message) {
    errorEl.textContent = message;
    errorEl.hidden = false;
  }
  function clearError() { errorEl.hidden = true; errorEl.textContent = ''; }

  function addMessage(role, content) {
    const row = document.createElement('article');
    row.className = 'message ' + (role === 'user' ? 'user' : 'assistant');
    const avatar = document.createElement('div');
    avatar.className = 'message-avatar';
    avatar.textContent = role === 'user' ? 'ش' : 'K';
    const wrap = document.createElement('div');
    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';
    bubble.textContent = content;
    const meta = document.createElement('div');
    meta.className = 'message-meta';
    meta.textContent = role === 'user' ? 'شما' : 'کیمیا';
    wrap.append(bubble, meta);
    row.append(avatar, wrap);
    messagesEl.appendChild(row);
    return row;
  }

  function scrollBottom() {
    const content = $('chatContent');
    content.scrollTop = content.scrollHeight;
  }

  function showWelcome(show) {
    welcomeEl.hidden = !show;
  }

  function renderConversationList() {
    listEl.replaceChildren();
    if (!state.conversations.length) {
      const empty = document.createElement('div');
      empty.className = 'list-placeholder';
      empty.textContent = 'هنوز گفتگویی ثبت نشده است.';
      listEl.appendChild(empty);
      return;
    }
    state.conversations.forEach((item) => {
      const row = document.createElement('div');
      row.className = 'conversation-item' + (Number(item.id) === state.conversationId ? ' active' : '');
      const open = document.createElement('button');
      open.type = 'button';
      open.className = 'conversation-open';
      const title = document.createElement('span');
      title.textContent = item.title || 'گفتگوی بدون عنوان';
      const date = document.createElement('small');
      date.textContent = item.updated_at ? new Date(item.updated_at.replace(' ', 'T')).toLocaleDateString('fa-IR') : '';
      open.append(title, date);
      open.addEventListener('click', () => loadConversation(item));
      const rename = document.createElement('button');
      rename.type = 'button'; rename.className = 'item-action'; rename.title = 'تغییر نام'; rename.textContent = '✎';
      rename.addEventListener('click', () => renameConversation(item));
      const remove = document.createElement('button');
      remove.type = 'button'; remove.className = 'item-action'; remove.title = 'حذف گفتگو'; remove.textContent = '×';
      remove.addEventListener('click', () => deleteConversation(item));
      row.append(open, rename, remove);
      listEl.appendChild(row);
    });
  }

  async function refreshConversations() {
    const data = await request(API.conversations, { action: 'list' });
    state.conversations = Array.isArray(data) ? data : (data.conversations || []);
    renderConversationList();
  }

  async function loadConversation(item) {
    clearError();
    try {
      // The list endpoint returns the session token only to the owner identified by the HttpOnly guest cookie.
      const token = item.session_token;
      if (!token) throw new Error('شناسه امن گفتگو از سرور دریافت نشد؛ فهرست گفتگوها را تازه‌سازی کن.');
      const data = await request(API.history, { session_token: token, limit: 100 });
      state.sessionToken = token;
      state.conversationId = Number(data.conversation_id);
      messagesEl.replaceChildren();
      showWelcome(false);
      (data.messages || []).forEach((message) => addMessage(message.role, message.content));
      renderConversationList();
      scrollBottom();
      closeSidebar();
    } catch (error) { showError(error.message); }
  }

  async function createConversation() {
    clearError();
    try {
      const data = await request(API.conversations, { action: 'create', title: 'گفتگوی جدید' });
      state.sessionToken = data.session_token;
      state.conversationId = Number(data.conversation_id);
      messagesEl.replaceChildren();
      showWelcome(true);
      await refreshConversations();
      inputEl.focus();
      closeSidebar();
    } catch (error) { showError(error.message); }
  }

  async function renameConversation(item) {
    const title = window.prompt('عنوان جدید گفتگو:', item.title || '');
    if (title === null || !title.trim()) return;
    try {
      await request(API.conversations, { action: 'rename', conversation_id: Number(item.id), title: title.trim() });
      await refreshConversations();
    } catch (error) { showError(error.message); }
  }

  async function deleteConversation(item) {
    if (!window.confirm('این گفتگو و پیام‌های آن حذف شوند؟')) return;
    try {
      await request(API.conversations, { action: 'delete', conversation_id: Number(item.id) });
      if (state.conversationId === Number(item.id)) {
        state.sessionToken = null; state.conversationId = null;
        messagesEl.replaceChildren(); showWelcome(true);
      }
      await refreshConversations();
    } catch (error) { showError(error.message); }
  }

  async function sendMessage(text) {
    if (state.sending || !text.trim()) return;
    clearError();
    state.sending = true;
    sendBtn.disabled = true;
    inputEl.disabled = true;
    showWelcome(false);
    addMessage('user', text.trim());
    const waiting = document.createElement('div');
    waiting.className = 'typing-indicator';
    waiting.textContent = 'کیمیا در حال نوشتن پاسخ است…';
    messagesEl.appendChild(waiting);
    scrollBottom();
    try {
      const data = await request(API.chat, { message: text.trim(), session_token: state.sessionToken });
      waiting.remove();
      state.sessionToken = data.session_token;
      state.conversationId = Number(data.conversation_id);
      addMessage('assistant', data.assistant_message.content);
      try {
        await refreshConversations();
      } catch (refreshError) {
        console.error('Conversation list refresh failed:', refreshError);
      }
    } catch (error) {
      waiting.remove();
      try {
        await refreshConversations();
      } catch (refreshError) {
        console.error('Conversation recovery refresh failed:', refreshError);
      }
      showError(error.message + ' پیام شما ممکن است ذخیره شده باشد؛ قبل از ارسال دوباره، وضعیت گفتگو را بررسی کن.');
    } finally {
      state.sending = false;
      sendBtn.disabled = false;
      inputEl.disabled = false;
      inputEl.focus();
      scrollBottom();
    }
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const text = inputEl.value;
    if (!text.trim()) return;
    inputEl.value = '';
    inputEl.style.height = 'auto';
    sendMessage(text);
  });
  inputEl.addEventListener('input', () => {
    inputEl.style.height = 'auto';
    inputEl.style.height = Math.min(inputEl.scrollHeight, 160) + 'px';
  });
  inputEl.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      form.requestSubmit();
    }
  });
  document.querySelectorAll('[data-prompt]').forEach((button) => {
    button.addEventListener('click', () => {
      inputEl.value = button.dataset.prompt || '';
      form.requestSubmit();
    });
  });

  function openSidebar() { $('sidebar').classList.add('open'); $('sidebarScrim').classList.add('show'); }
  function closeSidebar() { $('sidebar').classList.remove('open'); $('sidebarScrim').classList.remove('show'); }
  $('openSidebar').addEventListener('click', openSidebar);
  $('closeSidebar').addEventListener('click', closeSidebar);
  $('sidebarScrim').addEventListener('click', closeSidebar);
  $('newChat').addEventListener('click', createConversation);
  $('refreshHistory').addEventListener('click', () => refreshConversations().catch(e => showError(e.message)));
  $('themeToggle').addEventListener('click', () => {
    const light = !document.body.classList.contains('light-mode');
    document.body.classList.toggle('light-mode', light);
    try { localStorage.setItem('theme', light ? 'light' : 'dark'); } catch (_) {}
  });

  try {
    if (localStorage.getItem('theme') === 'light') document.body.classList.add('light-mode');
  } catch (_) {}

  refreshConversations().catch((error) => {
    listEl.textContent = 'اتصال به API برقرار نشد.';
    showError(error.message);
  });
})();
