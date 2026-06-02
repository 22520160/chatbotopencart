/**
 * ITX Chatbot Admin JavaScript
 */
class AgentConsole {
  constructor(root) {
    this.root = root;
    this.urls = {
      conversations: root.dataset.conversationsUrl,
      messages: root.dataset.messagesUrl,
      send: root.dataset.sendUrl,
    };
    this.pollInterval = parseInt(root.dataset.pollInterval, 10) || 5000;
    this.text = {
      emptyList: root.dataset.emptyList || "No conversations yet.",
      selectHint:
        root.dataset.selectConversation || "Select a conversation to begin.",
      placeholder: root.dataset.agentPlaceholder || "Type a reply...",
      statusReady: root.dataset.statusReady || "",
      statusSending: root.dataset.statusSending || "Sending...",
      statusError: root.dataset.statusError || "Unable to send message.",
      threadPrefix: root.dataset.sessionLabel || "Session",
      senderCustomer: root.dataset.customerLabel || "Customer",
      senderAgent: root.dataset.agentLabel || "Agent",
      senderAgentYou: root.dataset.agentYouLabel || "You",
      senderBot: root.dataset.botLabel || "AI",
    };
    this.currentAgentId = parseInt(root.dataset.agentId, 10) || 0;

    this.elements = {
      conversationList: root.querySelector("#agent-conversation-list"),
      refreshButton: root.querySelector("#agent-refresh-conversations"),
      messages: root.querySelector("#agent-thread-messages"),
      title: root.querySelector("#agent-thread-title"),
      replyForm: root.querySelector("#agent-reply-form"),
      replyInput: root.querySelector("#agent-reply-input"),
      replySubmit: root.querySelector("#agent-reply-submit"),
      status: root.querySelector("#agent-reply-status"),
    };

    this.sessionState = {};
    this.activeSession = null;
    this.activeSessionStatus = "active";
    this.loadingConversations = false;
    this.loadingMessages = false;
    this.pollTimer = null;

    this.init();
  }

  init() {
    this.setFormDisabled(true);

    if (this.elements.replyInput) {
      this.elements.replyInput.placeholder = this.text.placeholder;
    }

    if (this.elements.refreshButton) {
      this.elements.refreshButton.addEventListener("click", () =>
        this.loadConversations(true)
      );
    }

    if (this.elements.replyForm) {
      this.elements.replyForm.addEventListener("submit", (event) => {
        event.preventDefault();
        this.sendReply();
      });
    }

    this.clearMessages();
    this.loadConversations(true);
    this.startPolling();
  }

  loadConversations(force = false) {
    if (this.loadingConversations || !this.urls.conversations) {
      return;
    }

    this.loadingConversations = true;

    fetch(this.urls.conversations, { credentials: "same-origin" })
      .then((response) => response.json())
      .then((data) => {
        if (data && data.success) {
          this.renderConversationList(data.conversations || []);
        }
      })
      .catch((error) => {
        console.error("Failed to load conversations:", error);
      })
      .finally(() => {
        this.loadingConversations = false;
      });
  }

  renderConversationList(conversations) {
    const list = this.elements.conversationList;
    if (!list) {
      return;
    }

    list.innerHTML = "";

    if (!conversations.length) {
      const empty = document.createElement("div");
      empty.className = "text-muted small p-3";
      empty.dataset.empty = "true";
      empty.textContent = this.text.emptyList;
      list.appendChild(empty);
      return;
    }

    conversations.forEach((conversation) => {
      const status = conversation.conversation_status || "active";

      if (!this.sessionState[conversation.session_id]) {
        this.sessionState[conversation.session_id] = { lastId: 0, status };
      } else {
        this.sessionState[conversation.session_id].status = status;
      }

      const item = document.createElement("button");
      item.type = "button";
      item.className =
        "list-group-item list-group-item-action agent-conversation-item";
      item.dataset.sessionId = conversation.session_id;

      if (conversation.session_id === this.activeSession) {
        item.classList.add("active");
      }

      item.innerHTML = this.buildConversationMarkup(conversation);
      item.addEventListener("click", () =>
        this.selectConversation(conversation.session_id, status)
      );

      list.appendChild(item);
    });

    if (this.activeSession) {
      const stillExists = conversations.some(
        (conversation) => conversation.session_id === this.activeSession
      );
      if (!stillExists) {
        this.activeSession = null;
        this.activeSessionStatus = "active";
        if (this.elements.title) {
          this.elements.title.textContent = this.text.selectHint;
        }
        this.setFormDisabled(true);
        this.clearMessages();
      } else {
        const activeConversation = conversations.find(
          (conversation) => conversation.session_id === this.activeSession
        );
        if (activeConversation) {
          this.activeSessionStatus =
            activeConversation.conversation_status || "active";
          this.updateFormBasedOnStatus();
        }
      }
    }
  }

  buildConversationMarkup(conversation) {
    const sessionId = this.escapeHtml(conversation.session_id || "");
    const snippet = this.escapeHtml(
      this.formatSnippet(conversation.last_message || "")
    );
    const time = this.escapeHtml(conversation.time || "");
    const pending = Number(conversation.pending_user_messages || 0);
    const isEnded = conversation.conversation_status === "ended";

    const badge =
      pending > 0
        ? `<span class="badge bg-warning text-dark agent-conversation-pending">${pending}</span>`
        : "";
    const endedBadge = isEnded
      ? '<span class="badge bg-secondary agent-conversation-ended">Ended</span>'
      : "";

    return `
            <div class="d-flex justify-content-between align-items-center w-100">
                <div class="me-2">
                    <div class="agent-conversation-session">${sessionId}</div>
                    <div class="agent-conversation-snippet text-muted small">${snippet}</div>
                </div>
                <div class="text-end">
                    <div class="agent-conversation-time text-muted small">${time}</div>
                    ${badge}
                    ${endedBadge}
                </div>
            </div>
        `;
  }

  selectConversation(sessionId, status = "active") {
    if (!sessionId || this.activeSession === sessionId) {
      return;
    }

    this.activeSession = sessionId;
    this.activeSessionStatus = status;

    if (!this.sessionState[sessionId]) {
      this.sessionState[sessionId] = { lastId: 0, status };
    } else {
      this.sessionState[sessionId].status = status;
    }

    this.updateActiveConversationItem();

    if (this.elements.title) {
      this.elements.title.textContent = `${this.text.threadPrefix}: ${sessionId}`;
    }

    this.updateFormBasedOnStatus();
    this.clearMessages();

    this.loadMessages(sessionId, { replace: true });
  }

  updateFormBasedOnStatus() {
    if (this.activeSessionStatus === "ended") {
      this.setFormDisabled(true);
      this.setStatus(
        "⚠️ This conversation has been ended by the customer. You cannot send messages.",
        true
      );

      if (this.elements.replySubmit) {
        this.elements.replySubmit.disabled = true;
        this.elements.replySubmit.style.cursor = "not-allowed";
        this.elements.replySubmit.style.opacity = "0.5";
      }

      if (this.elements.replyInput) {
        this.elements.replyInput.placeholder =
          "Conversation ended - cannot send messages";
      }
    } else {
      this.setFormDisabled(false);
      this.setStatus(this.text.statusReady);

      if (this.elements.replySubmit) {
        this.elements.replySubmit.disabled = false;
        this.elements.replySubmit.style.cursor = "";
        this.elements.replySubmit.style.opacity = "";
      }

      if (this.elements.replyInput) {
        this.elements.replyInput.placeholder = this.text.placeholder;
      }
    }
  }

  updateActiveConversationItem() {
    const list = this.elements.conversationList;
    if (!list) {
      return;
    }

    const items = list.querySelectorAll(".agent-conversation-item");
    items.forEach((item) => {
      item.classList.toggle(
        "active",
        item.dataset.sessionId === this.activeSession
      );
    });
  }

  loadMessages(sessionId, options = {}) {
    if (!sessionId || !this.urls.messages || this.loadingMessages) {
      return;
    }

    const state = this.sessionState[sessionId] || {
      lastId: 0,
      status: "active",
    };
    const lastId = options.replace ? 0 : state.lastId;

    const url = new URL(this.urls.messages, window.location.origin);
    url.searchParams.set("session_id", sessionId);
    if (lastId > 0) {
      url.searchParams.set("last_id", lastId);
    }

    this.loadingMessages = true;

    fetch(url.toString(), { credentials: "same-origin" })
      .then((response) => response.json())
      .then((data) => {
        if (sessionId !== this.activeSession) {
          return;
        }

        if (data && data.success && Array.isArray(data.messages)) {
          const replace = options.replace || lastId === 0;
          this.renderMessages(data.messages, replace);

          const latest = parseInt(data.last_id, 10);
          if (!Number.isNaN(latest)) {
            this.sessionState[sessionId].lastId = latest;
          }

          const hasEndedMessage = data.messages.some(
            (msg) =>
              msg &&
              typeof msg.message === "string" &&
              msg.message.toLowerCase().includes("conversation has been ended")
          );

          if (hasEndedMessage) {
            this.sessionState[sessionId].status = "ended";
            if (sessionId === this.activeSession) {
              this.activeSessionStatus = "ended";
              this.updateFormBasedOnStatus();
            }
            this.loadConversations(true);
          }
        }
      })
      .catch((error) => {
        console.error("Failed to load conversation messages:", error);
      })
      .finally(() => {
        this.loadingMessages = false;
      });
  }

  renderMessages(messages, replace = false) {
    const container = this.elements.messages;
    if (!container) {
      return;
    }

    if (replace) {
      container.innerHTML = "";
    }

    if (!messages.length && !container.children.length) {
      const empty = document.createElement("div");
      empty.className = "text-muted small";
      empty.dataset.empty = "true";
      empty.textContent = this.text.selectHint;
      container.appendChild(empty);
      return;
    }

    const emptyPlaceholder = container.querySelector("[data-empty]");
    if (emptyPlaceholder) {
      emptyPlaceholder.remove();
    }

    messages.forEach((message) => {
      this.appendMessage(message);
    });

    this.scrollMessagesToBottom();
  }

  appendMessage(message) {
    const container = this.elements.messages;
    if (!container) {
      return;
    }

    const wrapper = document.createElement("div");
    wrapper.classList.add("agent-thread-message");

    switch (message.sender) {
      case "agent":
        wrapper.classList.add("agent-thread-message-agent");
        break;
      case "user":
        wrapper.classList.add("agent-thread-message-user");
        break;
      default:
        wrapper.classList.add("agent-thread-message-bot");
    }

    const bubble = document.createElement("div");
    bubble.classList.add("agent-thread-bubble");

    const meta = document.createElement("div");
    meta.classList.add("agent-thread-meta");

    const senderSpan = document.createElement("span");
    senderSpan.classList.add("agent-thread-sender");
    senderSpan.textContent = this.resolveSenderLabel(message);

    const timeSpan = document.createElement("span");
    timeSpan.classList.add("agent-thread-time");
    timeSpan.textContent = message.time || this.formatTime(message.date_added);

    meta.appendChild(senderSpan);
    meta.appendChild(timeSpan);

    const text = document.createElement("div");
    text.classList.add("agent-thread-text");
    text.innerHTML = this.escapeHtml(message.message || "").replace(
      /\n/g,
      "<br>"
    );

    bubble.appendChild(meta);
    bubble.appendChild(text);
    wrapper.appendChild(bubble);

    container.appendChild(wrapper);
  }

  resolveSenderLabel(message) {
    if (message.sender === "agent") {
      if (message.agent_id && message.agent_id === this.currentAgentId) {
        return this.text.senderAgentYou;
      }

      if (message.agent_name) {
        return `${this.text.senderAgent} (${message.agent_name})`;
      }

      return this.text.senderAgent;
    }

    if (message.sender === "user") {
      return this.text.senderCustomer;
    }

    return this.text.senderBot;
  }

  sendReply() {
    if (!this.activeSession || !this.urls.send || !this.elements.replyInput) {
      return;
    }

    if (this.activeSessionStatus === "ended") {
      alert(
        "This conversation has been ended by the customer. You cannot send messages."
      );
      return;
    }

    const message = this.elements.replyInput.value.trim();
    if (!message) {
      return;
    }

    this.setFormDisabled(true);
    this.setStatus(this.text.statusSending);

    const formData = new URLSearchParams();
    formData.append("session_id", this.activeSession);
    formData.append("message", message);

    fetch(this.urls.send, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: formData.toString(),
      credentials: "same-origin",
    })
      .then((response) => response.json())
      .then((data) => {
        if (!data || !data.success || !data.message) {
          throw new Error(
            data && data.error ? data.error : "Failed to send message"
          );
        }

        if (this.elements.replyInput) {
          this.elements.replyInput.value = "";
        }

        if (this.activeSession) {
          this.appendMessage(data.message);
          this.scrollMessagesToBottom();

          const latest = parseInt(data.message.id, 10);
          if (!Number.isNaN(latest) && this.sessionState[this.activeSession]) {
            this.sessionState[this.activeSession].lastId = latest;
          }
        }

        this.setStatus(this.text.statusReady);
        this.loadConversations(true);
      })
      .catch((error) => {
        console.error("Failed to send agent reply:", error);
        const errorMessage = (error && error.message) || this.text.statusError;
        this.setStatus(errorMessage, true);

        if (
          errorMessage &&
          errorMessage.toLowerCase().includes("ended") &&
          this.activeSession
        ) {
          this.activeSessionStatus = "ended";
          if (this.sessionState[this.activeSession]) {
            this.sessionState[this.activeSession].status = "ended";
          }
          this.updateFormBasedOnStatus();
          this.loadConversations(true);
        }
      })
      .finally(() => {
        if (this.activeSessionStatus !== "ended") {
          this.setFormDisabled(false);
        }
      });
  }

  setFormDisabled(disabled) {
    if (this.elements.replyInput) {
      this.elements.replyInput.disabled = disabled;
    }
    if (this.elements.replySubmit) {
      this.elements.replySubmit.disabled = disabled;
    }
  }

  setStatus(text, isError = false) {
    if (!this.elements.status) {
      return;
    }

    this.elements.status.textContent = text || "";
    this.elements.status.classList.toggle("text-danger", Boolean(isError));
  }

  clearMessages() {
    const container = this.elements.messages;
    if (!container) {
      return;
    }

    container.innerHTML = "";

    const empty = document.createElement("div");
    empty.className = "text-muted small";
    empty.dataset.empty = "true";
    empty.textContent = this.text.selectHint;
    container.appendChild(empty);
  }

  startPolling() {
    if (this.pollTimer || !this.pollInterval) {
      return;
    }

    this.pollTimer = window.setInterval(() => {
      this.loadConversations();
      if (this.activeSession) {
        this.loadMessages(this.activeSession);
        if (this.activeSessionStatus === "ended") {
          this.updateFormBasedOnStatus();
        }
      }
    }, this.pollInterval);
  }

  stopPolling() {
    if (this.pollTimer) {
      window.clearInterval(this.pollTimer);
      this.pollTimer = null;
    }
  }

  scrollMessagesToBottom() {
    if (!this.elements.messages) {
      return;
    }

    this.elements.messages.scrollTop = this.elements.messages.scrollHeight;
  }

  formatSnippet(value) {
    if (!value) {
      return "";
    }

    const cleaned = value.replace(/\s+/g, " ").trim();
    return cleaned.length <= 80 ? cleaned : `${cleaned.slice(0, 77)}…`;
  }

  formatTime(value) {
    const date = value ? new Date(value) : new Date();
    if (Number.isNaN(date.getTime())) {
      return "";
    }

    const hours = date.getHours().toString().padStart(2, "0");
    const minutes = date.getMinutes().toString().padStart(2, "0");
    return `${hours}:${minutes}`;
  }

  escapeHtml(value) {
    return String(value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }
}

$(document).ready(function () {
  const root = document.getElementById("agent-console-root");
  if (root) {
    window.itxAgentConsole = new AgentConsole(root);
  }
});
