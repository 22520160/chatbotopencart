/**
 * AI Chatbot JavaScript
 */
class AIChatbot {
  constructor(settings) {
    this.settings = Object.assign(
      {
        pollInterval: 5000,
        texts: {},
      },
      settings || {}
    );
    this.settings.conversationId = this.parseConversationId(
      this.settings.conversationId
    );

    if (typeof this.settings.pollInterval === "string") {
      const parsedInterval = parseInt(this.settings.pollInterval, 10);
      this.settings.pollInterval = Number.isNaN(parsedInterval)
        ? 5000
        : parsedInterval;
    }

    if (!this.settings.texts) {
      this.settings.texts = {};
    }

    if (typeof this.settings.translations === "string") {
      try {
        this.settings.translations = JSON.parse(this.settings.translations);
      } catch (error) {
        console.warn("Failed to parse translations payload", error);
        this.settings.translations = {};
      }
    } else if (
      typeof this.settings.translations !== "object" ||
      this.settings.translations === null
    ) {
      this.settings.translations = {};
    }

    if (typeof this.settings.quickQueries === "string") {
      try {
        this.settings.quickQueries = JSON.parse(this.settings.quickQueries);
      } catch (error) {
        console.warn("Failed to parse quick queries payload", error);
        this.settings.quickQueries = [];
      }
    } else if (!Array.isArray(this.settings.quickQueries)) {
      this.settings.quickQueries = [];
    }

    if (!Array.isArray(this.settings.languageOptions)) {
      this.settings.languageOptions = [];
    }

    if (this.settings.rating && typeof this.settings.rating === "string") {
      try {
        this.settings.rating = JSON.parse(this.settings.rating);
      } catch (error) {
        console.warn("Failed to parse rating payload", error);
        this.settings.rating = null;
      }
    } else if (
      this.settings.rating &&
      (typeof this.settings.rating !== "object" ||
        this.settings.rating === null)
    ) {
      this.settings.rating = null;
    }

    this.position = this.normalizePosition(this.settings.position || "");
    this.resizeAnchor = this.computeResizeAnchor(this.position);
    this.languageStorageKey = "itxchatbot_language_preference";
    const storedLanguage = this.loadLanguagePreference();
    this.translations = this.settings.translations || {};
    const initialLanguage =
      storedLanguage && this.translations[storedLanguage]
        ? storedLanguage
        : this.settings.languageCode;
    const fallbackCodes = Object.keys(this.translations);
    this.currentLanguage =
      initialLanguage && this.translations[initialLanguage]
        ? initialLanguage
        : fallbackCodes.length > 0
        ? fallbackCodes[0]
        : "en-gb";
    this.settings.languageCode = this.currentLanguage;

    if (
      this.settings.customerId === "null" ||
      this.settings.customerId === ""
    ) {
      this.settings.customerId = null;
    }

    this.isOpen = false;
    this.isMinimized = false;
    this.mode = "bot";
    this.isSending = false;
    this.isSyncing = false;
    this.messageHistory = new Map();
    this.renderedMessageIds = new Set();
    this.pendingMessageId = null;
    this.lastMessageId = 0;
    this.endConversationMessageId = null;
    this.pollTimer = null;
    this.agentHasResponded = false;
    this.agentRequestPending = false;
    this.agentStatus = "hidden";
    this.agentModeUnlocked = false;
    this.currentAgentName = null;
    this.currentAgentRatingSummary = null;
    this.ratingPromptPending = false;
    this.unreadCount = 0;
    this.agentEngaged = false;
    this.elements = {};
    this.isResizing = false;
    this.windowMinWidth = 280;
    this.windowMinHeight = 360;
    this.windowMaxWidth = 640;
    this.windowMaxHeight = 720;
    this.rating = this.normalizeRating(this.settings.rating);
    if (
      this.rating &&
      !this.isCurrentConversation(this.rating.conversation_id)
    ) {
      this.rating = null;
    }
    this.selectedRating = this.rating ? this.rating.score : null;
    this.ratingSubmitting = false;
    this.ratingSubmitLabel = "";

    this.init();
  }

  init() {
    this.cacheElements();
    const conversationEnded = this.loadConversationEndedState();
    this.setAgentModeAvailability(false, { force: true, skipUpdate: true });
    this.bindEvents();
    this.initializeRatingPanel();
    this.applyLanguage(this.currentLanguage, { skipSave: true });
    this.clearAttachment();
    this.updateModeUI();
    this.loadHistory();
    if (conversationEnded) {
      this.handleConversationEnded();
    }
    this.startPolling();
  }

  cacheElements() {
    const $ = (id) => document.getElementById(id);

    this.elements.container = $("aichatbot-container");
    this.elements.button = $("aichatbot-button");
    this.elements.close = $("aichatbot-close");
    this.elements.minimize = $("aichatbot-minimize");
    this.elements.send = $("aichatbot-send");
    this.elements.input = $("aichatbot-input");
    this.elements.clear = $("aichatbot-clear");
    this.elements.window = $("aichatbot-window");
    this.elements.notification = $("aichatbot-notification");
    this.elements.messages = $("aichatbot-messages");
    this.elements.typing = $("aichatbot-typing");
    this.elements.modeBot = $("aichatbot-mode-bot");
    this.elements.modeAgent = $("aichatbot-mode-agent");
    this.elements.agentBanner = $("aichatbot-agent-banner");
    this.elements.agentStatus = $("aichatbot-agent-status");
    this.elements.titleIcon = $("aichatbot-title-icon");
    this.elements.titleText = $("aichatbot-title-text");
    this.elements.welcomeMessage = this.elements.messages
      ? this.elements.messages.querySelector(".aichatbot-message-bot")
      : null;
    this.elements.quickReplies = $("aichatbot-quick-replies");
    this.elements.quickToggle = $("aichatbot-quick-toggle");
    this.elements.quickClose = $("aichatbot-quick-close");
    this.elements.attachButton = $("aichatbot-attach");
    this.elements.attachmentInput = $("aichatbot-attachment");
    this.elements.attachmentFeedback = $("aichatbot-attachment-feedback");
    this.elements.attachmentName = $("aichatbot-attachment-name");
    this.elements.attachmentClear = $("aichatbot-attachment-clear");
    this.elements.quickList = this.elements.quickReplies
      ? this.elements.quickReplies.querySelector(".aichatbot-quick-list")
      : null;
    this.elements.quickHeaderLabel = this.elements.quickReplies
      ? this.elements.quickReplies.querySelector(
          ".aichatbot-quick-replies-header span"
        )
      : null;
    this.elements.languageButtons = Array.from(
      this.elements.window
        ? this.elements.window.querySelectorAll(".aichatbot-language-btn")
        : document.querySelectorAll(".aichatbot-language-btn")
    );
    this.elements.poweredLabel = document.getElementById(
      "aichatbot-powered-label"
    );
    this.elements.resizeHandle = $("aichatbot-resize-handle");
    this.elements.endConversation = $("aichatbot-end-conversation");
    this.elements.ratingPanel = $("aichatbot-rating-panel");
    this.elements.ratingStars = this.elements.ratingPanel
      ? Array.from(
          this.elements.ratingPanel.querySelectorAll(".aichatbot-rating-star")
        )
      : [];
    this.elements.ratingComment = $("aichatbot-rating-comment");
    this.elements.ratingSubmit = $("aichatbot-rating-submit");
    this.elements.ratingFeedback = $("aichatbot-rating-feedback");
    this.elements.ratingTitle = $("aichatbot-rating-title");
    this.elements.ratingSubtitle = $("aichatbot-rating-subtitle");

    if (this.elements.container) {
      this.updateResizeAnchorFromContainer(this.elements.container);
    }
  }

  bindEvents() {
    if (this.elements.button) {
      this.elements.button.addEventListener("click", () => this.toggleChat());
    }

    if (this.elements.close) {
      this.elements.close.addEventListener("click", () => this.closeChat());
    }

    if (this.elements.minimize) {
      this.elements.minimize.addEventListener("click", () =>
        this.minimizeChat()
      );
    }

    if (this.elements.send) {
      this.elements.send.addEventListener("click", () => this.sendMessage());
    }

    if (this.elements.input) {
      this.elements.input.addEventListener("keypress", (e) => {
        if (e.key === "Enter" && !e.shiftKey) {
          e.preventDefault();
          this.sendMessage();
        }
      });
    }

    if (this.elements.clear) {
      this.elements.clear.addEventListener("click", (e) => {
        e.preventDefault();
        this.clearChat();
      });
    }

    if (this.elements.endConversation) {
      this.elements.endConversation.addEventListener("click", (e) => {
        e.preventDefault();
        this.endConversation();
      });
    }

    if (this.elements.modeBot) {
      this.elements.modeBot.addEventListener("click", () =>
        this.setMode("bot")
      );
    }

    if (this.elements.modeAgent) {
      this.elements.modeAgent.addEventListener("click", () => {
        if (!this.agentModeUnlocked) {
          return;
        }
        this.setMode("agent");
      });
    }

    if (this.elements.quickToggle) {
      this.elements.quickToggle.addEventListener("click", () =>
        this.toggleQuickReplies()
      );
    }

    if (this.elements.quickClose) {
      this.elements.quickClose.addEventListener("click", () =>
        this.hideQuickReplies()
      );
    }

    if (this.elements.languageButtons && this.elements.languageButtons.length) {
      this.elements.languageButtons.forEach((button) => {
        button.addEventListener("click", () => {
          const code = button.getAttribute("data-language");
          this.switchLanguage(code);
        });
      });
    }

    if (this.elements.attachButton && this.elements.attachmentInput) {
      this.elements.attachButton.addEventListener("click", () => {
        if (this.elements.attachButton.disabled) {
          return;
        }
        this.elements.attachmentInput.click();
      });
    }

    if (this.elements.attachmentInput) {
      this.elements.attachmentInput.addEventListener("change", () =>
        this.onAttachmentChange()
      );
    }

    if (this.elements.attachmentClear) {
      this.elements.attachmentClear.addEventListener("click", (event) => {
        event.preventDefault();
        this.clearAttachment();
      });
    }

    if (this.elements.quickReplies) {
      this.elements.quickReplies.addEventListener("click", (event) => {
        const target = event.target.closest("[data-message]");
        if (!target) {
          return;
        }

        const preset = target.getAttribute("data-message") || "";
        if (!preset.trim()) {
          return;
        }

        if (this.elements.input) {
          this.elements.input.value = preset;
        }

        this.sendMessage();
        this.hideQuickReplies();
      });
    }

    window.addEventListener("resize", () => this.adjustPosition());

    document.addEventListener("visibilitychange", () => {
      if (document.visibilityState === "visible") {
        this.syncMessages();
      }
    });

    if (this.elements.messages) {
      this.elements.messages.addEventListener("click", (event) => {
        const button = event.target.closest("[data-contact-action]");
        if (!button) {
          return;
        }
        const action = button.getAttribute("data-contact-action");
        this.handleContactPromptAction(action, button);
      });
    }

    if (this.elements.ratingStars && this.elements.ratingStars.length) {
      this.elements.ratingStars.forEach((star) => {
        star.addEventListener("click", () => {
          const score = parseInt(star.getAttribute("data-score"), 10);
          if (!Number.isNaN(score)) {
            this.selectRating(score);
          }
        });
      });
    }

    if (this.elements.ratingSubmit) {
      this.elements.ratingSubmit.addEventListener("click", () =>
        this.submitRating()
      );
    }

    this.setupResizeHandle();
  }

  normalizePosition(position) {
    if (typeof position !== "string") {
      return "bottom-right";
    }

    return (
      position
        .trim()
        .toLowerCase()
        .replace(/[_\s]+/g, "-") || "bottom-right"
    );
  }

  computeResizeAnchor(position) {
    const normalized = this.normalizePosition(position);
    return {
      horizontal: normalized.includes("left") ? "left" : "right",
      vertical: normalized.includes("top") ? "top" : "bottom",
    };
  }

  updateResizeAnchorFromContainer(container) {
    if (!container || !container.classList) {
      return;
    }

    const positionClass = Array.from(container.classList).find((className) =>
      className.startsWith("position-")
    );

    if (!positionClass) {
      return;
    }

    const extracted = positionClass.replace("position-", "");
    const normalized = this.normalizePosition(extracted);
    this.position = normalized;
    this.resizeAnchor = this.computeResizeAnchor(normalized);
  }

  setupResizeHandle() {
    if (!this.elements.window || !this.elements.resizeHandle) {
      return;
    }

    this.updateResizeAnchorFromContainer(this.elements.container);
    const handle = this.elements.resizeHandle;
    const state = {
      width: 0,
      height: 0,
      pointerX: 0,
      pointerY: 0,
    };
    const getAnchor = () => {
      if (
        this.resizeAnchor &&
        this.resizeAnchor.horizontal &&
        this.resizeAnchor.vertical
      ) {
        return this.resizeAnchor;
      }
      return this.computeResizeAnchor(this.position);
    };

    const getPoint = (event) => {
      if (event.touches && event.touches.length) {
        return event.touches[0];
      }
      if (event.changedTouches && event.changedTouches.length) {
        return event.changedTouches[0];
      }
      return event;
    };

    const stopResize = () => {
      if (!this.isResizing) {
        return;
      }

      document.removeEventListener("mousemove", onPointerMove);
      document.removeEventListener("touchmove", onPointerMove);
      document.removeEventListener("mouseup", stopResize);
      document.removeEventListener("touchend", stopResize);
      document.removeEventListener("touchcancel", stopResize);

      if (document.body) {
        document.body.classList.remove("aichatbot-resizing");
      }

      this.isResizing = false;
      this.adjustPosition();
      this.scrollToBottom();
    };

    const onPointerMove = (event) => {
      if (!this.isResizing || !this.elements.window) {
        return;
      }

      const point = getPoint(event);
      if (!point) {
        return;
      }

      const deltaX = point.clientX - state.pointerX;
      const deltaY = point.clientY - state.pointerY;

      const viewportWidth =
        document.documentElement.clientWidth || window.innerWidth || 0;
      const viewportHeight =
        document.documentElement.clientHeight || window.innerHeight || 0;

      const maxWidth = Math.min(
        this.windowMaxWidth,
        Math.max(this.windowMinWidth, viewportWidth - 40)
      );
      const maxHeight = Math.min(
        this.windowMaxHeight,
        Math.max(this.windowMinHeight, viewportHeight - 80)
      );

      const anchor = getAnchor();

      let width =
        anchor.horizontal === "left"
          ? state.width + deltaX
          : state.width - deltaX;
      let height =
        anchor.vertical === "top"
          ? state.height + deltaY
          : state.height - deltaY;

      width = Math.max(this.windowMinWidth, Math.min(width, maxWidth));
      height = Math.max(this.windowMinHeight, Math.min(height, maxHeight));

      this.elements.window.style.width = `${Math.round(width)}px`;
      this.elements.window.style.height = `${Math.round(height)}px`;

      if (event.cancelable) {
        event.preventDefault();
      }
    };

    const startResize = (event) => {
      if (this.isResizing || !this.elements.window) {
        return;
      }

      this.updateResizeAnchorFromContainer(this.elements.container);
      const point = getPoint(event);
      if (!point) {
        return;
      }

      this.isResizing = true;
      state.width = this.elements.window.offsetWidth;
      state.height = this.elements.window.offsetHeight;
      state.pointerX = point.clientX;
      state.pointerY = point.clientY;

      if (event.cancelable) {
        event.preventDefault();
      }

      document.addEventListener("mousemove", onPointerMove);
      document.addEventListener("touchmove", onPointerMove, { passive: false });
      document.addEventListener("mouseup", stopResize);
      document.addEventListener("touchend", stopResize);
      document.addEventListener("touchcancel", stopResize);

      if (document.body) {
        document.body.classList.add("aichatbot-resizing");
      }
    };

    handle.addEventListener("mousedown", startResize);
    handle.addEventListener("touchstart", startResize, { passive: false });
  }

  switchLanguage(code) {
    if (!code || code === this.currentLanguage) {
      return;
    }

    if (!this.translations || !this.translations[code]) {
      return;
    }

    this.applyLanguage(code);
  }

  applyLanguage(code, options = {}) {
    if (!this.translations || !this.translations[code]) {
      return;
    }

    const pack = this.translations[code];
    const texts = pack.texts || {};
    const quickQueries = Array.isArray(pack.quick_queries)
      ? pack.quick_queries
      : [];

    this.currentLanguage = code;
    this.settings.languageCode = code;
    this.settings.texts = Object.assign({}, this.settings.texts, texts);
    this.settings.quickQueries = quickQueries;

    this.updateLanguageButtons();
    this.updateTextContent(texts);
    this.renderQuickReplies(quickQueries);

    if (this.agentStatus !== "hidden") {
      this.updateAgentStatus(this.agentStatus);
    } else if (this.elements.agentStatus && texts.agentStatusIdle) {
      this.elements.agentStatus.textContent = texts.agentStatusIdle;
    }

    this.updateModeUI();

    if (!options.skipSave) {
      this.saveLanguagePreference(code);
    }
  }

  getContactPromptCopy(languageHint) {
    const fallbackTexts = this.settings.texts || {};
    const translations =
      this.translations && typeof this.translations === "object"
        ? this.translations
        : {};

    const normalize = (value) =>
      typeof value === "string" ? value.trim().toLowerCase() : "";

    const findPack = (code) => {
      const normalized = normalize(code);
      if (!normalized) {
        return null;
      }

      if (translations[normalized]) {
        return {
          code: normalized,
          texts: translations[normalized].texts || {},
        };
      }

      const exactKey = Object.keys(translations).find(
        (key) => normalize(key) === normalized
      );
      if (exactKey) {
        return { code: exactKey, texts: translations[exactKey].texts || {} };
      }

      const prefixKey = Object.keys(translations).find((key) =>
        normalize(key).startsWith(normalized)
      );
      if (prefixKey) {
        return { code: prefixKey, texts: translations[prefixKey].texts || {} };
      }

      return null;
    };

    const pack =
      findPack(languageHint) ||
      findPack(this.currentLanguage) ||
      findPack(this.settings.languageCode) ||
      null;

    const sourceTexts = (pack && pack.texts) || {};
    const defaults = {
      question: "Do you want to contact a live agent?",
      yes: "Yes",
      no: "No",
      confirm: 'Agent support enabled. Tap the "Live Agent" tab to continue.',
      decline: "No problem! Feel free to keep chatting with the AI.",
    };

    return {
      question:
        sourceTexts.contactPromptQuestion ||
        fallbackTexts.contactPromptQuestion ||
        defaults.question,
      yes:
        sourceTexts.contactPromptYes ||
        fallbackTexts.contactPromptYes ||
        defaults.yes,
      no:
        sourceTexts.contactPromptNo ||
        fallbackTexts.contactPromptNo ||
        defaults.no,
      confirm:
        sourceTexts.contactPromptConfirm ||
        fallbackTexts.contactPromptConfirm ||
        defaults.confirm,
      decline:
        sourceTexts.contactPromptDecline ||
        fallbackTexts.contactPromptDecline ||
        defaults.decline,
      language:
        (pack && pack.code) ||
        normalize(languageHint) ||
        this.currentLanguage ||
        this.settings.languageCode ||
        "",
    };
  }

  applyProductParagraphFormatting(html) {
    if (!html || typeof html !== "string") {
      return html;
    }

    const segments = html.split(/(<br>\s*<br>)/gi);
    let suppressNextSeparator = false;
    for (let i = 0; i < segments.length; i += 1) {
      if (i % 2 === 1) {
        if (suppressNextSeparator) {
          segments[i] = "";
          suppressNextSeparator = false;
        }
        continue;
      }

      const transformed = this.transformProductParagraphSegment(segments[i]);
      if (transformed && typeof transformed === "object") {
        segments[i] = transformed.html;
        suppressNextSeparator = Boolean(transformed.modified);
      } else {
        segments[i] = transformed;
        suppressNextSeparator = false;
      }
    }

    return segments.join("");
  }

  transformProductParagraphSegment(segment) {
    if (!segment || typeof segment !== "string") {
      return { html: segment, modified: false };
    }

    const trimmed = segment.trim();
    if (!trimmed) {
      return { html: segment, modified: false };
    }

    const productMatch = trimmed.match(
      /^(\s*<a[^>]+class="aichatbot-product-link"[^>]*>[\s\S]*?<\/a>)(?:\s*(?:[-–—]\s*)?)?([\s\S]*)$/i
    );

    if (!productMatch) {
      return { html: segment, modified: false };
    }

    const description = productMatch[2]
      .replace(/^\s*(?:<br\s*\/?>)?\s*/i, "")
      .trim();

    if (!description) {
      return { html: segment, modified: false };
    }

    const leading = (segment.match(/^\s+/) || [""])[0];
    const trailing = (segment.match(/\s+$/) || [""])[0];
    const linkHtml = productMatch[1].trim();
    const block = [
      '<div class="aichatbot-product-entry">',
      linkHtml,
      `<div class="aichatbot-product-description">${description}</div>`,
      "</div>",
    ].join("");

    return { html: `${leading}${block}${trailing}`, modified: true };
  }

  applyProductListFormatting(html) {
    if (!html || typeof html !== "string") {
      return html;
    }

    const bulletRegex =
      /(^|(?:<br\s*\/?>)+)\s*[-•▪]+\s*([^<]+?)(?=(?:<br\s*\/?>|$))/gi;

    return html.replace(bulletRegex, (match, prefix = "", body = "") => {
      const trimmedBody = body.trim();
      if (!trimmedBody) {
        return match;
      }

      let spacing = prefix || "";
      if (spacing) {
        const brMatches = spacing.match(/<br\s*\/?>/gi) || [];
        spacing = brMatches.length > 1 ? "<br><br>" : "";
      }

      let name = "";
      let details = trimmedBody;

      const hyphenSplit = trimmedBody.match(/^([^–—-]+?)\s*[-–—]\s*(.+)$/);
      const colonSplit = trimmedBody.match(/^([^:]+):\s*(.+)$/);
      const voiSplit = trimmedBody.match(/^(.+?)\s+v(?:ới|oi)\s+(.+)$/i);

      const selectedSplit = hyphenSplit || colonSplit || voiSplit;
      if (selectedSplit) {
        name = selectedSplit[1].trim();
        details = selectedSplit[2].trim();
      }

      const entryParts = ['<div class="aichatbot-product-entry">'];
      if (name && details && name !== details) {
        entryParts.push(`<div class="aichatbot-product-name">${name}</div>`);
      }
      entryParts.push(
        `<div class="aichatbot-product-description">${details}</div>`
      );
      entryParts.push("</div>");

      return spacing + entryParts.join("");
    });
  }
  stripBulletPrefixes(html) {
    if (!html || typeof html !== "string") {
      return html;
    }

    return html.replace(
      /(^|(?:<br\s*\/?>)+)\s*(?:-|•|▪|\u2022|\u25AA)+\s+/gi,
      (match, prefix = "") => prefix || ""
    );
  }
  updateLanguageButtons() {
    if (!this.elements.languageButtons) {
      return;
    }

    this.elements.languageButtons.forEach((button) => {
      const code = button.getAttribute("data-language");
      const pack =
        this.translations && typeof this.translations === "object"
          ? this.translations[code]
          : null;

      if (pack) {
        if (pack.short_label) {
          button.textContent = pack.short_label;
        }

        if (pack.label) {
          button.title = pack.label;
        }
      }

      if (code === this.currentLanguage) {
        button.classList.add("active");
      } else {
        button.classList.remove("active");
      }
    });
  }

  updateTextContent(texts) {
    if (!texts || typeof texts !== "object") {
      return;
    }

    if (this.elements.titleText && texts.aiTitle) {
      this.elements.titleText.textContent = texts.aiTitle;
    }

    const botLabel =
      this.elements.modeBot && this.elements.modeBot.querySelector("span");
    if (botLabel && texts.aiMode) {
      botLabel.textContent = texts.aiMode;
    }

    const agentLabel =
      this.elements.modeAgent && this.elements.modeAgent.querySelector("span");
    if (agentLabel && texts.agentMode) {
      agentLabel.textContent = texts.agentMode;
    }

    if (this.elements.quickToggle && texts.quickQueries) {
      this.elements.quickToggle.title = texts.quickQueries;
    }

    if (this.elements.quickHeaderLabel && texts.quickQueries) {
      this.elements.quickHeaderLabel.textContent = texts.quickQueries;
    }

    if (this.elements.quickClose && texts.quickHide) {
      this.elements.quickClose.title = texts.quickHide;
    }

    if (this.elements.attachButton && texts.attachmentButton) {
      this.elements.attachButton.title = texts.attachmentButton;
    }

    if (this.elements.input && texts.inputPlaceholder) {
      this.elements.input.placeholder = texts.inputPlaceholder;
    }

    if (this.elements.attachmentClear && texts.attachmentRemove) {
      this.elements.attachmentClear.title = texts.attachmentRemove;
    }

    if (this.elements.poweredLabel && texts.poweredBy) {
      this.elements.poweredLabel.textContent = texts.poweredBy;
    }

    if (this.elements.clear && texts.clearChat) {
      this.elements.clear.textContent = texts.clearChat;
    }

    if (this.elements.endConversation && texts.endConversation) {
      const label = this.elements.endConversation.querySelector("span");
      if (label) {
        label.textContent = texts.endConversation;
      }
      this.elements.endConversation.title = texts.endConversation;
    }

    if (this.elements.ratingTitle && texts.ratingTitle) {
      this.elements.ratingTitle.textContent = texts.ratingTitle;
    }

    if (this.elements.ratingSubtitle && texts.ratingSubtitle) {
      this.elements.ratingSubtitle.textContent = texts.ratingSubtitle;
    }

    if (this.elements.ratingComment && texts.ratingPlaceholder) {
      this.elements.ratingComment.placeholder = texts.ratingPlaceholder;
    }

    if (this.elements.ratingSubmit && texts.ratingSubmit) {
      this.elements.ratingSubmit.textContent = texts.ratingSubmit;
      this.ratingSubmitLabel = texts.ratingSubmit;
    }
  }

  renderQuickReplies(quickQueries) {
    if (!this.elements.quickReplies || !this.elements.quickToggle) {
      return;
    }

    const list = this.elements.quickList;

    if (list) {
      list.innerHTML = "";
    }

    if (!Array.isArray(quickQueries) || quickQueries.length === 0) {
      this.hideQuickReplies();
      this.elements.quickToggle.style.display = "none";
      if (this.elements.quickReplies) {
        this.elements.quickReplies.style.display = "none";
      }
      return;
    }

    if (list) {
      quickQueries.forEach((item) => {
        if (!item || typeof item !== "object") {
          return;
        }

        const label = item.label || "";
        const message = item.message || "";

        if (!label || !message) {
          return;
        }

        const button = document.createElement("button");
        button.type = "button";
        button.className = "aichatbot-quick-btn";
        button.textContent = label;
        button.setAttribute("data-message", message);
        list.appendChild(button);
      });
    }

    this.elements.quickToggle.style.display = "";
    this.elements.quickToggle.setAttribute("aria-expanded", "false");
    this.elements.quickReplies.style.display = "none";
  }

  loadLanguagePreference() {
    try {
      if (typeof window !== "undefined" && window.localStorage) {
        const stored = window.localStorage.getItem(this.languageStorageKey);
        return stored || null;
      }
    } catch (error) {
      console.warn("Unable to load language preference", error);
    }

    return null;
  }

  saveLanguagePreference(code) {
    try {
      if (typeof window !== "undefined" && window.localStorage) {
        window.localStorage.setItem(this.languageStorageKey, code);
      }
    } catch (error) {
      console.warn("Unable to persist language preference", error);
    }
  }

  onAttachmentChange() {
    if (!this.elements.attachmentInput) {
      return;
    }

    const hasFile =
      this.elements.attachmentInput.files &&
      this.elements.attachmentInput.files.length > 0;

    if (hasFile) {
      const file = this.elements.attachmentInput.files[0];
      if (this.elements.attachmentName) {
        this.elements.attachmentName.textContent = file.name;
      }
    } else if (this.elements.attachmentName) {
      this.elements.attachmentName.textContent = "";
    }

    this.refreshAttachmentControls();
  }

  clearAttachment() {
    if (this.elements.attachmentInput) {
      this.elements.attachmentInput.value = "";
    }

    if (this.elements.attachmentName) {
      this.elements.attachmentName.textContent = "";
    }

    this.refreshAttachmentControls();
  }

  refreshAttachmentControls() {
    const attachmentsEnabled = this.mode === "agent" && !this.isSending;
    const hasFile =
      attachmentsEnabled &&
      this.elements.attachmentInput &&
      this.elements.attachmentInput.files &&
      this.elements.attachmentInput.files.length > 0;

    if (this.elements.attachButton) {
      this.elements.attachButton.disabled = !attachmentsEnabled;
    }

    if (this.elements.attachmentInput) {
      this.elements.attachmentInput.disabled = !attachmentsEnabled;
    }

    if (this.elements.attachmentClear) {
      this.elements.attachmentClear.disabled = !hasFile;
    }

    if (this.elements.attachmentFeedback) {
      this.elements.attachmentFeedback.style.display = hasFile
        ? "flex"
        : "none";
    }
  }

  toggleChat() {
    if (this.isOpen) {
      this.closeChat();
    } else {
      this.openChat();
    }
  }

  openChat() {
    if (!this.elements.window) {
      return;
    }

    this.elements.window.style.display = "flex";
    this.adjustPosition();
    this.isOpen = true;
    this.isMinimized = false;
    this.hideNotification();

    setTimeout(() => {
      if (this.elements.input) {
        this.elements.input.focus();
      }
    }, 100);

    this.scrollToBottom();
  }

  closeChat() {
    if (!this.elements.window) {
      return;
    }

    this.elements.window.style.display = "none";
    this.isOpen = false;
    this.isMinimized = false;
    this.hideQuickReplies();
  }

  minimizeChat() {
    if (!this.elements.window) {
      return;
    }

    this.elements.window.style.display = "none";
    this.isOpen = false;
    this.isMinimized = true;
    this.hideQuickReplies();
  }

  setAgentModeAvailability(isAvailable, options = {}) {
    const forceUpdate = Boolean(options.force);
    const skipUpdate = Boolean(options.skipUpdate);

    if (!forceUpdate && this.agentModeUnlocked === isAvailable) {
      return;
    }

    this.agentModeUnlocked = isAvailable;

    if (this.elements.modeAgent) {
      this.elements.modeAgent.classList.toggle("is-hidden", !isAvailable);
      this.elements.modeAgent.disabled = !isAvailable;
    }

    if (!isAvailable && this.mode === "agent") {
      this.mode = "bot";
    }

    if (!skipUpdate) {
      this.updateModeUI();
    }
  }

  setMode(mode) {
    if (mode === "agent" && !this.agentModeUnlocked) {
      return;
    }
    if (this.mode === mode) {
      return;
    }

    this.mode = mode;
    this.updateModeUI();
  }

  updateModeUI() {
    if (!this.agentModeUnlocked && this.mode === "agent") {
      this.mode = "bot";
    }

    if (this.elements.modeBot) {
      this.elements.modeBot.classList.toggle("active", this.mode === "bot");
    }
    if (this.elements.modeAgent) {
      this.elements.modeAgent.classList.toggle("active", this.mode === "agent");
    }

    const texts = this.settings.texts || {};

    if (this.elements.titleIcon) {
      this.elements.titleIcon.className =
        this.mode === "agent" ? "fas fa-headset" : "fas fa-robot";
    }

    if (this.elements.titleText) {
      const title =
        this.mode === "agent"
          ? texts.agentTitle || texts.agentMode || "Live Agent"
          : texts.aiTitle || texts.aiMode || "AI Assistant";
      this.elements.titleText.textContent = title;
    }

    if (this.mode === "agent") {
      if (this.agentHasResponded) {
        this.updateAgentStatus("connected");
      } else if (this.agentRequestPending) {
        this.updateAgentStatus("waiting");
      } else {
        this.updateAgentStatus("idle");
      }
    } else {
      this.updateAgentStatus("hidden");
    }

    if (this.mode === "agent") {
      this.refreshAttachmentControls();
    } else {
      this.clearAttachment();
    }
  }

  async sendMessage() {
    if (this.mode === "agent") {
      await this.sendAgentMessage();
    } else {
      await this.sendBotMessage();
    }
  }

  async sendBotMessage() {
    if (!this.elements.input || this.isSending) {
      return;
    }

    const message = this.elements.input.value.trim();
    if (!message) {
      return;
    }

    this.isSending = true;
    this.setInputDisabled(true);
    this.elements.input.value = "";

    const pendingId = this.renderPendingMessage("user", "bot", message);
    this.showTyping();

    try {
      const response = await fetch(this.settings.sendMessageUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: new URLSearchParams({
          message,
          session_id: this.settings.sessionId,
          customer_id: this.settings.customerId ?? "",
        }),
      });

      const data = await response.json();
      this.hideTyping();
      this.removePendingMessage(pendingId);

      if (data.success) {
        if (Array.isArray(data.messages)) {
          this.processIncomingMessages(data.messages);
        } else if (data.response) {
          const fallbackBotMessage = {
            id: data.bot_message_id ?? null,
            sender: "bot",
            channel: "bot",
            message: data.response,
            date_added: new Date().toISOString(),
          };
          this.processIncomingMessages([fallbackBotMessage]);
        }

        this.syncMessages();
      } else {
        this.showSystemMessage(
          "bot",
          data.error || "No response. Please try again."
        );
      }
    } catch (error) {
      console.error("Chatbot error:", error);
      this.hideTyping();
      this.removePendingMessage(pendingId);
      this.showSystemMessage("bot", "No response. Please try again.");
    } finally {
      this.isSending = false;
      this.setInputDisabled(false);
    }
  }

  async sendAgentMessage() {
    if (!this.elements.input || this.isSending) {
      return;
    }

    const message = this.elements.input.value.trim();
    const attachmentFile =
      this.elements.attachmentInput &&
      this.elements.attachmentInput.files &&
      this.elements.attachmentInput.files.length > 0
        ? this.elements.attachmentInput.files[0]
        : null;

    if (!message && !attachmentFile) {
      return;
    }

    this.isSending = true;
    this.setInputDisabled(true);
    this.elements.input.value = "";

    const placeholder =
      message ||
      (this.settings.texts && this.settings.texts.imageLabel) ||
      "[Image]";
    const pendingId = this.renderPendingMessage("user", "agent", placeholder);

    try {
      const formData = new FormData();
      formData.append("session_id", this.settings.sessionId);
      if (message) {
        formData.append("message", message);
      }
      if (attachmentFile) {
        formData.append("attachment", attachmentFile);
      }

      const response = await fetch(this.settings.agentMessageUrl, {
        method: "POST",
        body: formData,
      });

      const data = await response.json();
      this.removePendingMessage(pendingId);

      if (data.success && data.message) {
        this.processIncomingMessages([data.message]);
        this.clearAttachment();
        this.agentRequestPending = true;
        this.agentHasResponded = false;

        if (this.mode === "agent") {
          this.updateAgentStatus("waiting");
        }

        this.syncMessages();
      } else {
        const fallback =
          data && data.error
            ? data.error
            : this.settings.texts.agentError ||
              "No response. Please try again.";
        this.showSystemMessage("agent", fallback);

        if (data && data.error && data.error.toLowerCase().includes("ended")) {
          this.handleConversationEnded();
        }
      }
    } catch (error) {
      console.error("Agent message error:", error);
      this.removePendingMessage(pendingId);
      this.showSystemMessage(
        "agent",
        this.settings.texts.agentError || "No response. Please try again."
      );
    } finally {
      this.isSending = false;
      this.setInputDisabled(false);
    }
  }

  handleConversationEnded() {
    this.saveConversationEndedState(true);
    this.agentHasResponded = false;
    this.agentRequestPending = false;
    const shouldPromptForRating =
      (!this.rating || !this.rating.score) &&
      (this.agentEngaged || this.isRatingPanelVisible());
    this.ratingPromptPending = shouldPromptForRating;
    this.agentEngaged = false;
    this.setAgentModeAvailability(false, { force: true });

    if (this.elements.endConversation) {
      this.elements.endConversation.style.display = "none";
    }

    this.setMode("bot");
    this.updateAgentStatus("hidden");
    this.maybeShowRatingPanel();
  }

  renderPendingMessage(sender, channel, message) {
    const pendingId = `pending-${Date.now()}`;
    const record = {
      id: null,
      internalId: pendingId,
      sender,
      channel,
      message,
      date_added: new Date().toISOString(),
      time: this.formatTime(new Date()),
      pending: true,
    };

    this.addMessage(record);
    return pendingId;
  }

  removePendingMessage(pendingId) {
    if (!pendingId) {
      return;
    }

    const key = pendingId;
    this.messageHistory.delete(key);

    if (this.pendingMessageId === pendingId) {
      this.pendingMessageId = null;
    }

    if (!this.elements.messages) {
      return;
    }

    const element = this.elements.messages.querySelector(
      `[data-message-id="${key}"]`
    );
    if (element) {
      element.remove();
    }
  }

  async loadHistory() {
    try {
      const response = await fetch(
        `${this.settings.getHistoryUrl}&session_id=${encodeURIComponent(
          this.settings.sessionId
        )}`
      );
      const data = await response.json();

      if (data.success && Array.isArray(data.messages)) {
        this.processIncomingMessages(data.messages, true);
        this.applyConversationMeta(data);

        if (typeof data.last_id === "number") {
          this.lastMessageId = data.last_id;
        } else if (data.last_id) {
          const parsed = parseInt(data.last_id, 10);
          if (!Number.isNaN(parsed)) {
            this.lastMessageId = parsed;
          }
        }

        if (
          !data.conversation_status ||
          data.conversation_status.toLowerCase() !== "ended"
        ) {
          const hasEndedMessage = data.messages.some((msg) => {
            if (!msg || typeof msg.message !== "string") {
              return false;
            }
            return msg.message
              .toLowerCase()
              .includes("conversation has been ended");
          });

          if (hasEndedMessage) {
            this.handleConversationEnded();
          }
        }
      }
    } catch (error) {
      console.error("Failed to load chat history:", error);
    }
  }

  processIncomingMessages(messages, replace = false) {
    if (!Array.isArray(messages) || !messages.length) {
      return;
    }

    if (replace) {
      this.clearRenderedMessages();
    }

    const sorted = messages.slice().sort((a, b) => {
      const aId = typeof a.id === "number" ? a.id : 0;
      const bId = typeof b.id === "number" ? b.id : 0;

      if (aId !== bId) {
        return aId - bId;
      }

      const aTime = a.date_added ? new Date(a.date_added).getTime() : 0;
      const bTime = b.date_added ? new Date(b.date_added).getTime() : 0;
      return aTime - bTime;
    });

    let appended = false;

    for (const record of sorted) {
      const didAppend = this.addMessage(record);
      appended = appended || didAppend;
    }

    if (appended) {
      this.scrollToBottom();
    }
  }

  addMessage(record) {
    if (!record || !this.elements.messages) {
      return false;
    }

    const message = Object.assign({}, record);
    const hasNumericId = typeof message.id === "number" && message.id > 0;

    if (
      hasNumericId &&
      this.endConversationMessageId &&
      message.id === this.endConversationMessageId
    ) {
      return false;
    }

    message.type = (
      message.type ||
      message.message_type ||
      "text"
    ).toLowerCase();
    if (
      !message.attachment_url &&
      typeof message.attachment === "string" &&
      /^https?:\/\//i.test(message.attachment)
    ) {
      message.attachment_url = message.attachment;
    }

    if (hasNumericId && this.renderedMessageIds.has(message.id)) {
      return false;
    }

    const key = hasNumericId
      ? `id-${message.id}`
      : message.internalId ||
        `temp-${Date.now()}-${Math.random().toString(16).slice(2)}`;

    message.internalId = key;

    if (
      !message.pending &&
      this.pendingMessageId &&
      message.sender === "user"
    ) {
      this.removePendingMessage(this.pendingMessageId);
    }

    if (
      typeof message.agent_name === "string" &&
      message.agent_name.trim().length > 0
    ) {
      message.agent_name = message.agent_name.trim();
      this.currentAgentName = message.agent_name;
    }

    if (hasNumericId) {
      this.renderedMessageIds.add(message.id);
      if (message.id > this.lastMessageId) {
        this.lastMessageId = message.id;
      }
    }

    if (message.pending) {
      this.pendingMessageId = key;
    }

    if (message.channel === "agent" || message.sender === "agent") {
      this.setAgentModeAvailability(true);
    }

    if (
      !message.pending &&
      message.channel === "agent" &&
      message.sender === "user"
    ) {
      this.agentRequestPending = true;
      if (this.mode === "agent" && !this.agentHasResponded) {
        this.updateAgentStatus("waiting");
      }
    }

    const messageElement = this.buildMessageElement(message);
    if (!messageElement) {
      return false;
    }

    messageElement.dataset.messageId = key;
    this.elements.messages.appendChild(messageElement);
    this.messageHistory.set(key, message);

    if (!message.pending && message.sender === "agent") {
      this.agentHasResponded = true;
      this.agentEngaged = true;
      this.agentRequestPending = false;

      if (this.mode === "agent") {
        this.updateAgentStatus("connected");
      }
    }

    if (!this.isOpen && !message.pending && message.sender !== "user") {
      this.showNotification();
    }

    return true;
  }

  buildMessageElement(message) {
    const messageDiv = document.createElement("div");
    messageDiv.classList.add("aichatbot-message");

    const senderClass = message.sender
      ? `aichatbot-message-${message.sender}`
      : "aichatbot-message-bot";
    messageDiv.classList.add(senderClass);

    if (message.channel === "agent") {
      messageDiv.classList.add("aichatbot-channel-agent");
    }

    if (message.pending) {
      messageDiv.classList.add("is-pending");
    }

    if (message.isSystem) {
      messageDiv.classList.add("aichatbot-message-system");
    }

    const avatarDiv = document.createElement("div");
    avatarDiv.classList.add("aichatbot-avatar");

    const icon = document.createElement("i");
    icon.className = this.resolveAvatarIcon(message.sender);
    avatarDiv.appendChild(icon);

    const contentDiv = document.createElement("div");
    contentDiv.classList.add("aichatbot-content");

    if (message.sender === "agent" && message.agent_name) {
      const agentName = message.agent_name.trim();
      if (agentName) {
        const agentNameDiv = document.createElement("div");
        agentNameDiv.classList.add("aichatbot-agent-name");
        agentNameDiv.dataset.agentName = agentName;
        agentNameDiv.textContent = this.decorateAgentNameLabel(agentName);
        contentDiv.appendChild(agentNameDiv);
      }
    }

    const bubbleDiv = document.createElement("div");
    bubbleDiv.classList.add("aichatbot-bubble");

    const messageType = (
      message.type ||
      message.message_type ||
      "text"
    ).toLowerCase();
    const attachmentUrl =
      message.attachment_url ||
      (typeof message.attachment === "string" &&
      /^https?:\/\//i.test(message.attachment)
        ? message.attachment
        : null);
    const hasImage = Boolean(attachmentUrl) && messageType === "image";

    if (hasImage) {
      const media = document.createElement("div");
      media.classList.add("aichatbot-media");

      const link = document.createElement("a");
      link.href = attachmentUrl;
      link.target = "_blank";
      link.rel = "noopener";
      link.classList.add("aichatbot-image-link");

      const labelSource = (message.message || "").toString().trim();
      const imageLabel =
        labelSource ||
        (this.settings.texts && this.settings.texts.imageLabel) ||
        "[áº¢nh]";
      if (imageLabel) {
        link.title = imageLabel;
      }

      const image = document.createElement("img");
      image.src = attachmentUrl;
      image.alt = imageLabel || "";
      image.classList.add("aichatbot-image");

      link.appendChild(image);
      media.appendChild(link);
      bubbleDiv.appendChild(media);
    }

    const hasText = Boolean(message.message);
    if (hasText) {
      const textBlock = document.createElement("div");
      textBlock.classList.add("aichatbot-text");
      textBlock.innerHTML = this.formatMessage(message.message || "");
      bubbleDiv.appendChild(textBlock);
    } else if (hasImage) {
      const helper = document.createElement("div");
      helper.classList.add("aichatbot-text", "aichatbot-text-muted");
      helper.textContent = "[Image]";
      bubbleDiv.appendChild(helper);
    } else {
      const textBlock = document.createElement("div");
      textBlock.classList.add("aichatbot-text");
      textBlock.innerHTML = this.formatMessage(message.message || "");
      bubbleDiv.appendChild(textBlock);
    }

    const timeDiv = document.createElement("div");
    timeDiv.classList.add("aichatbot-time");
    timeDiv.textContent =
      message.time || this.formatTime(message.date_added || new Date());

    contentDiv.appendChild(bubbleDiv);
    contentDiv.appendChild(timeDiv);

    messageDiv.appendChild(avatarDiv);
    messageDiv.appendChild(contentDiv);

    return messageDiv;
  }

  decorateAgentNameLabel(name) {
    const trimmed = typeof name === "string" ? name.trim() : "";
    if (!trimmed) {
      return "";
    }

    const summary = this.currentAgentRatingSummary;
    if (!summary || !summary.average || !summary.count) {
      return trimmed;
    }

    const starSymbol =
      (this.settings.texts && this.settings.texts.agentRatingStar) || "★";
    const formattedScore = this.formatRatingValue(summary.average);
    if (!formattedScore) {
      return trimmed;
    }

    return `${trimmed} ${formattedScore} ${starSymbol}`;
  }

  formatRatingValue(value) {
    if (typeof value !== "number" || Number.isNaN(value)) {
      return "";
    }

    const rounded = Math.round(value * 10) / 10;
    if (Number.isInteger(rounded)) {
      return String(rounded);
    }

    return rounded.toFixed(1);
  }

  resolveAvatarIcon(sender) {
    if (sender === "user") {
      return "fas fa-user";
    }

    if (sender === "agent") {
      return "fas fa-headset";
    }

    return "fas fa-robot";
  }

  async syncMessages() {
    if (this.isSyncing || !this.settings.getHistoryUrl) {
      return;
    }

    this.isSyncing = true;

    try {
      const url = `${
        this.settings.getHistoryUrl
      }&session_id=${encodeURIComponent(this.settings.sessionId)}&last_id=${
        this.lastMessageId
      }`;
      const response = await fetch(url);
      const data = await response.json();

      if (data.success && Array.isArray(data.messages)) {
        this.processIncomingMessages(data.messages);
        this.applyConversationMeta(data);

        if (typeof data.last_id === "number") {
          this.lastMessageId = Math.max(this.lastMessageId, data.last_id);
        } else if (data.last_id) {
          const parsed = parseInt(data.last_id, 10);
          if (!Number.isNaN(parsed)) {
            this.lastMessageId = Math.max(this.lastMessageId, parsed);
          }
        }

        if (
          !data.conversation_status ||
          data.conversation_status.toLowerCase() !== "ended"
        ) {
          const hasEndedMessage = data.messages.some((msg) => {
            if (!msg || typeof msg.message !== "string") {
              return false;
            }
            return msg.message
              .toLowerCase()
              .includes("conversation has been ended");
          });

          if (hasEndedMessage) {
            this.handleConversationEnded();
          }
        }
      }
    } catch (error) {
      console.error("Failed to sync messages:", error);
    } finally {
      this.isSyncing = false;
    }
  }

  startPolling() {
    if (this.pollTimer || !this.settings.pollInterval) {
      return;
    }

    this.syncMessages();
    this.pollTimer = window.setInterval(
      () => this.syncMessages(),
      this.settings.pollInterval
    );
  }

  stopPolling() {
    if (this.pollTimer) {
      window.clearInterval(this.pollTimer);
      this.pollTimer = null;
    }
  }

  async clearChat() {
    if (!confirm("Are you sure you want to delete the entire conversation?")) {
      return;
    }

    try {
      await fetch(this.settings.clearHistoryUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: new URLSearchParams({
          session_id: this.settings.sessionId,
          conversation_id: this.settings.conversationId,
        }),
      });

      this.clearRenderedMessages();
      this.lastMessageId = 0;
      this.agentHasResponded = false;
      this.agentRequestPending = false;
      this.agentEngaged = false;
      this.currentAgentName = null;
      this.endConversationMessageId = null;
      this.saveConversationEndedState(false);
      this.setAgentModeAvailability(false, { force: true });
      this.resetRatingState();

      if (this.elements.endConversation) {
        this.elements.endConversation.style.display = "none";
      }

      if (this.mode === "agent") {
        this.updateAgentStatus("idle");
      }

      const welcomeTime = document.getElementById("aichatbot-welcome-time");
      if (welcomeTime) {
        welcomeTime.textContent = this.formatTime(new Date());
      }
    } catch (error) {
      console.error("Failed to clear chat history:", error);
      this.showSystemMessage("bot", "No response. Please try again.");
    }
  }

  clearRenderedMessages() {
    if (!this.elements.messages) {
      return;
    }

    const nodes = Array.from(
      this.elements.messages.querySelectorAll(".aichatbot-message")
    );
    nodes.forEach((node) => {
      if (
        this.elements.welcomeMessage &&
        node === this.elements.welcomeMessage
      ) {
        return;
      }
      node.remove();
    });

    this.messageHistory.clear();
    this.renderedMessageIds.clear();
    this.pendingMessageId = null;

    if (this.elements.welcomeMessage) {
      this.messageHistory.set("welcome", { id: "welcome" });
    }
  }

  formatMessage(content) {
    if (!content) {
      return "";
    }

    const linkTokens = [];
    const couponTokens = [];
    const contactTokens = [];
    const actionTokens = [];
    const decodeBase64 = (encoded) => {
      try {
        const binary = window.atob(encoded);
        if (typeof TextDecoder !== "undefined") {
          const decoder = new TextDecoder("utf-8");
          const bytes = Uint8Array.from(binary, (char) => char.charCodeAt(0));
          return decoder.decode(bytes);
        }

        let percentEncoded = "";
        for (let i = 0; i < binary.length; i += 1) {
          const code = binary.charCodeAt(i);
          percentEncoded += `%${code.toString(16).padStart(2, "0")}`;
        }
        return decodeURIComponent(percentEncoded);
      } catch (error) {
        console.warn("AIChatbot: failed to decode product link token", error);
        return null;
      }
    };

    const escapeHtml = (value) =>
      value
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");

    const escapeAttribute = (value) =>
      value
        .replace(/&/g, "&amp;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;");

    let working = String(content).replace(/\r\n/g, "\n");

    const injectContactPromptToken = (languageCode) => {
      const token = `__ITX_ACTION_${actionTokens.length}__`;
      actionTokens.push({
        token,
        type: "contact_prompt",
        language: languageCode || null,
      });
      return token;
    };

    working = working.replace(
      /\[\[itx_product_link\|([A-Za-z0-9+/=]+)\|([A-Za-z0-9+/=]+)\]\]/g,
      (match, encodedUrl, encodedLabel) => {
        const url = decodeBase64(encodedUrl);
        const label = decodeBase64(encodedLabel);

        if (!url || !label) {
          return match;
        }

        const token = `__ITX_LINK_${linkTokens.length}__`;
        linkTokens.push({ token, url, label });
        return token;
      }
    );

    working = working.replace(
      /\[\[itx_coupon_code\|([A-Za-z0-9+/=]+)\]\]/g,
      (match, encodedLabel) => {
        const code = decodeBase64(encodedLabel);

        if (!code) {
          return match;
        }

        const token = `__ITX_COUPON_${couponTokens.length}__`;
        couponTokens.push({ token, code });
        return token;
      }
    );

    working = working.replace(
      /\[\[itx_contact_info\|([a-z]+)\|([A-Za-z0-9+/=]+)\]\]/g,
      (match, type, encodedValue) => {
        const normalizedType =
          typeof type === "string" ? type.toLowerCase() : "info";
        const value = decodeBase64(encodedValue);

        if (!value) {
          return match;
        }

        const token = `__ITX_CONTACT_${contactTokens.length}__`;
        contactTokens.push({ token, type: normalizedType, value });
        return token;
      }
    );

    working = working.replace(
      /\[\[itx_contact_prompt(?:\|([a-z0-9_-]+))?\]\]/gi,
      (match, languageCode) =>
        injectContactPromptToken(
          typeof languageCode === "string" ? languageCode.toLowerCase() : null
        )
    );

    working = escapeHtml(working)
      .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>")
      .replace(/\*(.*?)\*/g, "<em>$1</em>")
      .replace(/\n/g, "<br>");

    if (linkTokens.length) {
      linkTokens.forEach(({ token, url, label }) => {
        const sanitizedUrl = (() => {
          if (!url) {
            return "#";
          }

          const trimmed = url.trim();
          if (
            trimmed.startsWith("http://") ||
            trimmed.startsWith("https://") ||
            trimmed.startsWith("/")
          ) {
            return trimmed;
          }

          return `/${trimmed.replace(/^\/*/, "")}`;
        })();

        const linkHtml = `<a href="${escapeAttribute(
          sanitizedUrl
        )}" class="aichatbot-product-link" target="_blank" rel="noopener noreferrer">${escapeHtml(
          label
        )}</a>`;

        const tokenRegex = new RegExp(
          token.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"),
          "g"
        );
        working = working.replace(tokenRegex, linkHtml);
      });
    }

    if (couponTokens.length) {
      couponTokens.forEach(({ token, code }) => {
        const html = `<span class="aichatbot-coupon-code">${escapeHtml(
          code
        )}</span>`;
        const tokenRegex = new RegExp(
          token.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"),
          "g"
        );
        working = working.replace(tokenRegex, html);
      });
    }

    if (contactTokens.length) {
      contactTokens.forEach(({ token, type, value }) => {
        const safeType = /^[a-z]+$/.test(type) ? type : "info";
        const html = `<span class="aichatbot-contact-chip aichatbot-contact-chip-${safeType}">${escapeHtml(
          value
        )}</span>`;
        const tokenRegex = new RegExp(
          token.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"),
          "g"
        );
        working = working.replace(tokenRegex, html);
      });
    }

    if (actionTokens.length) {
      actionTokens.forEach(({ token, type, language }) => {
        if (type !== "contact_prompt") {
          return;
        }

        const promptCopy = this.getContactPromptCopy(language);
        const question = promptCopy.question;
        const yesLabel = promptCopy.yes;
        const noLabel = promptCopy.no;
        const languageAttribute = promptCopy.language
          ? ` data-language="${escapeAttribute(promptCopy.language)}"`
          : "";

        const html = [
          `<div class="aichatbot-action-card" data-contact-card="true"${languageAttribute}>`,
          `<div class="aichatbot-action-message">${escapeHtml(question)}</div>`,
          '<div class="aichatbot-action-buttons">',
          `<button type="button" class="aichatbot-action-btn action-yes" data-contact-action="yes">${escapeHtml(
            yesLabel
          )}</button>`,
          `<button type="button" class="aichatbot-action-btn action-no" data-contact-action="no">${escapeHtml(
            noLabel
          )}</button>`,
          "</div>",
          "</div>",
        ].join("");

        const tokenRegex = new RegExp(
          token.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"),
          "g"
        );
        working = working.replace(tokenRegex, html);
      });
    }

    working = this.applyProductParagraphFormatting(working);
    working = this.applyProductListFormatting(working);
    working = this.stripBulletPrefixes(working);

    return working;
  }

  handleContactPromptAction(action, button) {
    if (!action || !button) {
      return;
    }

    const card = button.closest("[data-contact-card]");
    if (!card || card.dataset.state === "completed") {
      return;
    }

    const buttons = card.querySelectorAll("[data-contact-action]");
    buttons.forEach((btn) => {
      btn.disabled = true;
    });

    const promptCopy = this.getContactPromptCopy(
      card.getAttribute("data-language") || null
    );
    const messageEl = card.querySelector(".aichatbot-action-message");

    if (action === "yes") {
      this.setAgentModeAvailability(true);
      if (messageEl) {
        messageEl.textContent =
          promptCopy.confirm ||
          'Agent support enabled. Tap the "Live Agent" tab to continue.';
      }
    } else if (messageEl) {
      messageEl.textContent =
        promptCopy.decline ||
        "No problem! Feel free to keep chatting with the AI.";
    }

    const buttonsWrapper = card.querySelector(".aichatbot-action-buttons");
    if (buttonsWrapper) {
      buttonsWrapper.setAttribute("data-disabled", "true");
    }

    card.dataset.state = "completed";
  }

  formatTime(source) {
    const date = source instanceof Date ? source : new Date(source);
    if (Number.isNaN(date.getTime())) {
      return "";
    }

    const hours = date.getHours().toString().padStart(2, "0");
    const minutes = date.getMinutes().toString().padStart(2, "0");
    return `${hours}:${minutes}`;
  }

  showTyping() {
    if (
      this.mode !== "bot" ||
      !this.elements.typing ||
      !this.elements.messages
    ) {
      return;
    }

    this.elements.messages.appendChild(this.elements.typing);
    this.elements.typing.style.display = "block";
    this.scrollToBottom();
  }

  hideTyping() {
    if (this.elements.typing) {
      this.elements.typing.style.display = "none";
    }
  }

  updateAgentStatus(state) {
    this.agentStatus = state;

    if (!this.elements.agentBanner || !this.elements.agentStatus) {
      return;
    }

    if (state === "hidden") {
      this.elements.agentBanner.style.display = "none";
      if (this.elements.endConversation) {
        this.elements.endConversation.style.display = "none";
      }
      return;
    }

    const texts = this.settings.texts || {};
    let message;

    switch (state) {
      case "waiting":
        message =
          texts.agentStatusWaiting || "Thanks! A live agent has been notified.";
        break;
      case "connected":
        message = this.getAgentConnectedStatusMessage();
        break;
      default:
        message =
          texts.agentStatusIdle ||
          "Send us a message and a live agent will join shortly.";
    }

    this.elements.agentStatus.textContent = message;
    this.elements.agentBanner.style.display = "flex";

    if (this.elements.endConversation) {
      if (state === "connected" || state === "waiting") {
        this.elements.endConversation.style.display = "flex";
      } else {
        this.elements.endConversation.style.display = "none";
      }
    }
  }

  getAgentDisplayName() {
    if (typeof this.currentAgentName !== "string") {
      return null;
    }

    const trimmed = this.currentAgentName.trim();
    return trimmed.length ? trimmed : null;
  }

  getAgentConnectedStatusMessage() {
    const texts = this.settings.texts || {};
    const agentName = this.getAgentDisplayName();

    if (agentName) {
      const namedTemplate = texts.agentStatusConnectedNamed;
      if (namedTemplate) {
        const formatted = this.buildAgentNameMessage(namedTemplate, agentName);
        if (formatted) {
          return formatted;
        }
      }

      const fallbackTemplate = texts.agentStatusConnected;
      if (fallbackTemplate) {
        return (
          this.buildAgentNameMessage(fallbackTemplate, agentName, {
            useParentheses: true,
          }) || fallbackTemplate
        );
      }

      return `You are connected with agent ${agentName}`;
    }

    return texts.agentStatusConnected || "You are connected with a live agent.";
  }

  buildAgentNameMessage(template, agentName, options = {}) {
    if (!template || !agentName) {
      return null;
    }

    if (template.includes("{{agent_name}}")) {
      return template.replace(/{{agent_name}}/g, agentName);
    }

    if (template.includes("%s")) {
      return template.replace("%s", agentName);
    }

    const trimmedTemplate = template.trim();

    if (options.useParentheses) {
      const punctuationMatch = trimmedTemplate.match(/[.!?]+$/);
      const punctuation = punctuationMatch ? punctuationMatch[0] : "";
      const base = punctuationMatch
        ? trimmedTemplate
            .slice(0, trimmedTemplate.length - punctuation.length)
            .trimEnd()
        : trimmedTemplate;
      const suffix = punctuation || "";
      const spacer = base ? " " : "";
      return `${base}${spacer}(${agentName})${suffix}`;
    }

    const joiner = trimmedTemplate ? " " : "";
    return `${trimmedTemplate}${joiner}${agentName}`.trim();
  }

  async endConversation() {
    if (!this.settings.endConversationUrl) {
      return;
    }

    const texts = this.settings.texts || {};
    const confirmMessage =
      texts.endConversationConfirm ||
      "Are you sure you want to end this conversation?";

    if (!confirm(confirmMessage)) {
      return;
    }

    if (this.elements.endConversation) {
      this.elements.endConversation.disabled = true;
    }

    try {
      const response = await fetch(this.settings.endConversationUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: new URLSearchParams({
          session_id: this.settings.sessionId,
        }),
      });

      const data = await response.json();

      if (data.success) {
        if (data.end_message_id) {
          this.endConversationMessageId = data.end_message_id;
        }
        if (data.conversation_id) {
          this.setConversationId(data.conversation_id);
        }

        this.saveConversationEndedState(true);
        this.agentHasResponded = false;
        this.agentRequestPending = false;
        this.setAgentModeAvailability(false, { force: true });

        if (this.elements.endConversation) {
          this.elements.endConversation.style.display = "none";
        }

        this.setMode("bot");
        this.updateAgentStatus("hidden");

        const successMsg =
          texts.endConversationSuccess || "Conversation ended. Thank you!";
        this.showSystemMessage("bot", successMsg);
      } else {
        alert(data.error || "Failed to end conversation. Please try again.");
      }
    } catch (error) {
      console.error("End conversation error:", error);
      alert("Failed to end conversation. Please try again.");
    } finally {
      if (this.elements.endConversation) {
        this.elements.endConversation.disabled = false;
      }
    }
  }

  initializeRatingPanel() {
    if (!this.settings.submitRatingUrl || !this.elements.ratingPanel) {
      return;
    }

    this.hideRatingPanel();
    this.updateRatingStars(this.selectedRating);

    if (this.elements.ratingSubmit) {
      this.ratingSubmitLabel =
        this.elements.ratingSubmit.textContent ||
        (this.settings.texts && this.settings.texts.ratingSubmit) ||
        "Send feedback";
    }

    if (this.elements.ratingComment) {
      this.elements.ratingComment.value =
        this.rating && this.rating.comment ? this.rating.comment : "";
    }

    if (this.rating && this.rating.score) {
      this.disableRatingInputs(true);
      this.hideRatingPanel();
    } else {
      this.disableRatingInputs(false);
      this.clearRatingFeedback();
    }
  }

  normalizeRating(payload) {
    if (!payload) {
      return null;
    }

    let source = payload;
    if (typeof source === "string") {
      const trimmed = source.trim();
      if (!trimmed) {
        return null;
      }
      try {
        source = JSON.parse(trimmed);
      } catch (error) {
        console.warn("Invalid rating payload", error);
        return null;
      }
    }

    if (typeof source !== "object" || source === null) {
      return null;
    }

    const rawScore = parseInt(
      source.score ?? source.rating ?? source.value,
      10
    );
    if (Number.isNaN(rawScore)) {
      return null;
    }

    const score = Math.max(1, Math.min(5, rawScore));
    let conversationId = null;

    if (Object.prototype.hasOwnProperty.call(source, "conversation_id")) {
      conversationId = this.parseConversationId(source.conversation_id);
    } else if (Object.prototype.hasOwnProperty.call(source, "conversationId")) {
      conversationId = this.parseConversationId(source.conversationId);
    }

    return {
      session_id: source.session_id || null,
      conversation_id: conversationId,
      agent_id:
        source.agent_id !== undefined && source.agent_id !== null
          ? parseInt(source.agent_id, 10) || null
          : null,
      customer_id:
        source.customer_id !== undefined && source.customer_id !== null
          ? parseInt(source.customer_id, 10) || null
          : null,
      score,
      comment: typeof source.comment === "string" ? source.comment : "",
      date_added: source.date_added || null,
      date_modified: source.date_modified || null,
    };
  }

  parseConversationId(value) {
    if (value === undefined || value === null || value === "") {
      return 1;
    }

    const parsed = parseInt(value, 10);
    if (Number.isNaN(parsed) || parsed <= 0) {
      return 1;
    }

    return parsed;
  }

  setConversationId(conversationId, options = {}) {
    if (conversationId === undefined || conversationId === null) {
      return;
    }

    const parsed = this.parseConversationId(conversationId);
    if (parsed === this.settings.conversationId) {
      return;
    }

    this.settings.conversationId = parsed;

    if (options.resetRating) {
      this.resetRatingState();
    }

    this.saveConversationEndedState(false);
  }

  isCurrentConversation(conversationId) {
    if (conversationId === undefined || conversationId === null) {
      return true;
    }

    return (
      this.parseConversationId(conversationId) === this.settings.conversationId
    );
  }

  maybeShowRatingPanel(force = false) {
    if (!this.settings.submitRatingUrl || !this.elements.ratingPanel) {
      return;
    }

    const wasVisible = this.isRatingPanelVisible();

    if (this.rating && this.rating.score) {
      this.ratingPromptPending = false;
      this.hideRatingPanel();
      return;
    }

    if (!force && !this.ratingPromptPending) {
      this.hideRatingPanel();
      return;
    }

    if (!wasVisible) {
      this.clearRatingFeedback();
      if (this.elements.ratingComment) {
        this.elements.ratingComment.value = "";
      }
    }

    this.ratingPromptPending = false;
    this.disableRatingInputs(false);
    this.showRatingPanel(true);
    this.updateRatingStars(this.selectedRating);
  }

  showRatingPanel(force = false) {
    if (!this.elements.ratingPanel) {
      return;
    }

    this.elements.ratingPanel.style.display = "block";
  }

  hideRatingPanel() {
    if (!this.elements.ratingPanel) {
      return;
    }

    this.elements.ratingPanel.style.display = "none";
  }

  isRatingPanelVisible() {
    return (
      this.elements.ratingPanel &&
      this.elements.ratingPanel.style.display !== "none"
    );
  }

  setAgentRatingSummary(summary) {
    this.currentAgentRatingSummary = this.normalizeAgentSummary(summary);
    this.refreshAgentNameBadges();
  }

  normalizeAgentSummary(summary) {
    if (!summary || typeof summary !== "object") {
      return null;
    }

    const count =
      summary.count !== undefined
        ? parseInt(summary.count, 10)
        : parseInt(summary.total ?? summary.total_reviews ?? 0, 10);

    if (!count || Number.isNaN(count)) {
      return null;
    }

    const rawAverage =
      summary.average ?? summary.avg ?? summary.avg_score ?? summary.score;
    const average = Number(rawAverage);

    if (Number.isNaN(average) || average <= 0) {
      return null;
    }

    return {
      agent_id:
        summary.agent_id !== undefined
          ? parseInt(summary.agent_id, 10) || null
          : null,
      average: Math.round(average * 10) / 10,
      count,
    };
  }

  refreshAgentNameBadges() {
    if (!this.elements.messages) {
      return;
    }

    const nodes = this.elements.messages.querySelectorAll(
      ".aichatbot-agent-name"
    );
    nodes.forEach((node) => {
      const baseName = node.dataset.agentName || node.textContent || "";
      node.textContent = this.decorateAgentNameLabel(baseName);
    });
  }

  selectRating(score) {
    if (this.rating && this.rating.score) {
      return;
    }

    const normalized = Math.max(1, Math.min(5, score));
    this.selectedRating = normalized;
    this.updateRatingStars(normalized);
    this.clearRatingFeedback();
  }

  updateRatingStars(score) {
    if (!this.elements.ratingStars || !this.elements.ratingStars.length) {
      return;
    }

    const targetScore = typeof score === "number" ? score : this.selectedRating;

    this.elements.ratingStars.forEach((star) => {
      const value = parseInt(star.getAttribute("data-score"), 10);
      if (Number.isNaN(value)) {
        star.classList.remove("is-active");
        return;
      }

      if (targetScore && value <= targetScore) {
        star.classList.add("is-active");
      } else {
        star.classList.remove("is-active");
      }

      if (this.rating && this.rating.score) {
        star.classList.add("is-locked");
      } else {
        star.classList.remove("is-locked");
      }

      star.disabled = Boolean(this.rating && this.rating.score);
    });
  }

  disableRatingInputs(disabled) {
    if (this.elements.ratingSubmit) {
      this.elements.ratingSubmit.disabled = !!disabled;
    }

    if (this.elements.ratingComment) {
      this.elements.ratingComment.disabled = !!disabled;
    }

    if (this.elements.ratingStars && this.elements.ratingStars.length) {
      this.elements.ratingStars.forEach((star) => {
        star.disabled = !!disabled;
      });
    }
  }

  setRatingSubmitting(isSubmitting) {
    this.ratingSubmitting = isSubmitting;

    const label =
      this.ratingSubmitLabel ||
      (this.settings.texts && this.settings.texts.ratingSubmit) ||
      "Send feedback";

    if (this.elements.ratingSubmit) {
      this.elements.ratingSubmit.textContent = isSubmitting
        ? `${label}...`
        : label;
    }

    if (!this.rating || !this.rating.score) {
      this.disableRatingInputs(isSubmitting);
    }
  }

  clearRatingFeedback() {
    if (!this.elements.ratingFeedback) {
      return;
    }

    this.elements.ratingFeedback.textContent = "";
    this.elements.ratingFeedback.classList.remove("is-error", "is-success");
  }

  setRatingFeedback(message, type = "info") {
    if (!this.elements.ratingFeedback) {
      return;
    }

    this.elements.ratingFeedback.textContent = message || "";
    this.elements.ratingFeedback.classList.remove("is-error", "is-success");

    if (type === "error") {
      this.elements.ratingFeedback.classList.add("is-error");
    } else if (type === "success") {
      this.elements.ratingFeedback.classList.add("is-success");
    }
  }

  resetRatingState() {
    this.rating = null;
    this.settings.rating = null;
    this.selectedRating = null;
    this.ratingSubmitting = false;
    this.ratingPromptPending = false;

    if (this.elements.ratingComment) {
      this.elements.ratingComment.value = "";
      this.elements.ratingComment.disabled = false;
    }

    this.clearRatingFeedback();
    this.updateRatingStars(null);
    this.disableRatingInputs(false);
    this.hideRatingPanel();
    this.setAgentRatingSummary(null);
  }

  applyConversationMeta(meta) {
    if (!meta || typeof meta !== "object") {
      return;
    }

    const metaConversationId =
      meta.conversation_id !== undefined
        ? meta.conversation_id
        : meta.conversationId !== undefined
        ? meta.conversationId
        : null;
    if (metaConversationId !== null && metaConversationId !== undefined) {
      this.setConversationId(metaConversationId, { resetRating: true });
    }

    const status =
      typeof meta.conversation_status === "string"
        ? meta.conversation_status.toLowerCase()
        : "";

    if (status === "ended") {
      this.handleConversationEnded();
    }

    if (meta.rating) {
      const normalized = this.normalizeRating(meta.rating);
      if (
        normalized &&
        this.isCurrentConversation(normalized.conversation_id)
      ) {
        this.rating = normalized;
        this.settings.rating = normalized;
        this.selectedRating = normalized.score;
        this.updateRatingStars(this.selectedRating);

        if (this.elements.ratingComment) {
          this.elements.ratingComment.value = normalized.comment || "";
        }

        this.disableRatingInputs(true);
        this.hideRatingPanel();
      }
    }

    if (Object.prototype.hasOwnProperty.call(meta, "agent_summary")) {
      this.setAgentRatingSummary(meta.agent_summary || null);
    }
  }

  async submitRating() {
    if (!this.settings.submitRatingUrl || this.ratingSubmitting) {
      return;
    }

    if (!this.selectedRating) {
      this.setRatingFeedback(
        (this.settings.texts && this.settings.texts.ratingRequired) ||
          "Please select a rating.",
        "error"
      );
      return;
    }

    const comment =
      this.elements.ratingComment && this.elements.ratingComment.value
        ? this.elements.ratingComment.value.trim()
        : "";

    this.clearRatingFeedback();
    this.setRatingSubmitting(true);

    try {
      const response = await fetch(this.settings.submitRatingUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: new URLSearchParams({
          session_id: this.settings.sessionId,
          conversation_id: this.settings.conversationId,
          score: this.selectedRating,
          comment,
        }),
      });

      const data = await response.json();

      if (data.success && data.rating) {
        const normalized = this.normalizeRating(data.rating);
        if (
          normalized &&
          this.isCurrentConversation(normalized.conversation_id)
        ) {
          if (data.conversation_id) {
            this.setConversationId(data.conversation_id);
          }
          this.rating = normalized;
          this.settings.rating = normalized;
          this.selectedRating = normalized.score;
          this.updateRatingStars(this.selectedRating);

          if (this.elements.ratingComment) {
            this.elements.ratingComment.value = normalized.comment || "";
          }

          const successCopy =
            (this.settings.texts && this.settings.texts.ratingThanks) ||
            "Thanks for rating our support!";
          this.disableRatingInputs(true);
          this.hideRatingPanel();
          this.showSystemMessage("bot", successCopy);
          if (data.agent_summary) {
            this.setAgentRatingSummary(data.agent_summary);
          }
        }
      } else {
        this.setRatingFeedback(
          data.error ||
            (this.settings.texts && this.settings.texts.ratingError) ||
            "Unable to send your feedback.",
          "error"
        );
      }
    } catch (error) {
      console.error("Rating submission failed:", error);
      this.setRatingFeedback(
        (this.settings.texts && this.settings.texts.ratingError) ||
          "Unable to send your feedback.",
        "error"
      );
    } finally {
      this.setRatingSubmitting(false);
    }
  }

  showSystemMessage(channel, message) {
    this.addMessage({
      id: null,
      internalId: `system-${Date.now()}`,
      sender: "bot",
      channel,
      message,
      date_added: new Date().toISOString(),
      isSystem: true,
    });
  }

  scrollToBottom() {
    if (!this.elements.messages) {
      return;
    }

    setTimeout(() => {
      this.elements.messages.scrollTop = this.elements.messages.scrollHeight;
    }, 50);
  }

  showNotification() {
    if (!this.elements.notification) {
      return;
    }

    if (this.unreadCount > 0) {
      this.elements.notification.textContent = this.unreadCount;
      this.elements.notification.style.display = "flex";
    } else {
      this.elements.notification.textContent = "";
      this.elements.notification.style.display = "none";
    }
  }

  hideNotification() {
    if (!this.elements.notification) {
      return;
    }

    this.unreadCount = 0;
    this.elements.notification.textContent = "";
    this.elements.notification.style.display = "none";
  }

  getStorageKey() {
    return `itxchatbot_last_read_${this.settings.sessionId}`;
  }

  getConversationEndedKey() {
    const suffix =
      this.settings.conversationId && this.settings.conversationId > 0
        ? `_${this.settings.conversationId}`
        : "";
    return `itxchatbot_ended_${this.settings.sessionId}${suffix}`;
  }

  loadLastReadMessageId() {
    try {
      const key = this.getStorageKey();
      if (typeof window !== "undefined" && window.sessionStorage) {
        const stored = window.sessionStorage.getItem(key);
        if (stored !== null) {
          const parsed = parseInt(stored, 10);
          if (!Number.isNaN(parsed)) {
            return parsed;
          }
        }
      }
    } catch (error) {
      console.warn("Failed to load last read message id", error);
    }

    return 0;
  }

  loadConversationEndedState() {
    try {
      const key = this.getConversationEndedKey();
      if (typeof window !== "undefined" && window.sessionStorage) {
        const stored = window.sessionStorage.getItem(key);
        return stored === "true";
      }
    } catch (error) {
      console.warn("Failed to load conversation ended state", error);
    }

    return false;
  }

  saveConversationEndedState(isEnded) {
    try {
      const key = this.getConversationEndedKey();
      if (typeof window !== "undefined" && window.sessionStorage) {
        if (isEnded) {
          window.sessionStorage.setItem(key, "true");
        } else {
          window.sessionStorage.removeItem(key);
        }
      }
    } catch (error) {
      console.warn("Failed to save conversation ended state", error);
    }
  }

  saveLastReadMessageId() {
    try {
      const key = this.getStorageKey();
      if (typeof window !== "undefined" && window.sessionStorage) {
        window.sessionStorage.setItem(key, String(this.lastReadMessageId));
      }
    } catch (error) {
      console.warn("Failed to persist last read message id", error);
    }
  }

  markMessagesAsRead() {
    if (typeof this.lastMessageId === "number" && this.lastMessageId >= 0) {
      this.lastReadMessageId = this.lastMessageId;
    } else {
      this.lastReadMessageId = 0;
    }

    this.saveLastReadMessageId();
    this.unreadCount = 0;
    this.hideNotification();
  }

  recalculateUnreadCount() {
    let count = 0;

    for (const entry of this.messageHistory.values()) {
      if (!entry || typeof entry !== "object") {
        continue;
      }

      if (typeof entry.id !== "number") {
        continue;
      }

      if (entry.sender === "user") {
        continue;
      }

      if (entry.id > this.lastReadMessageId) {
        count += 1;
      }
    }

    this.unreadCount = count;

    if (this.unreadCount > 0) {
      this.showNotification();
    } else {
      this.hideNotification();
    }
  }

  showQuickReplies() {
    if (!this.elements.quickReplies || !this.elements.quickToggle) {
      return;
    }

    this.elements.quickReplies.style.display = "block";
    this.elements.quickToggle.setAttribute("aria-expanded", "true");
  }

  hideQuickReplies() {
    if (!this.elements.quickReplies || !this.elements.quickToggle) {
      return;
    }

    this.elements.quickReplies.style.display = "none";
    this.elements.quickToggle.setAttribute("aria-expanded", "false");
  }

  toggleQuickReplies() {
    if (!this.elements.quickReplies || !this.elements.quickToggle) {
      return;
    }

    const expanded =
      this.elements.quickToggle.getAttribute("aria-expanded") === "true";

    if (expanded) {
      this.hideQuickReplies();
    } else {
      this.showQuickReplies();
    }
  }

  adjustPosition() {
    if (!this.elements.window) {
      return;
    }

    const viewportWidth =
      document.documentElement.clientWidth || window.innerWidth || 0;
    const viewportHeight =
      document.documentElement.clientHeight || window.innerHeight || 0;

    const maxWidth = Math.min(
      this.windowMaxWidth,
      Math.max(this.windowMinWidth, viewportWidth - 40)
    );
    const maxHeight = Math.min(
      this.windowMaxHeight,
      Math.max(this.windowMinHeight, viewportHeight - 80)
    );

    const constrainedWidth = Math.min(
      Math.max(this.elements.window.offsetWidth, this.windowMinWidth),
      maxWidth
    );
    const constrainedHeight = Math.min(
      Math.max(this.elements.window.offsetHeight, this.windowMinHeight),
      maxHeight
    );

    this.elements.window.style.width = `${Math.round(constrainedWidth)}px`;
    this.elements.window.style.height = `${Math.round(constrainedHeight)}px`;
  }

  setInputDisabled(disabled) {
    if (this.elements.send) {
      this.elements.send.disabled = disabled;
    }

    this.refreshAttachmentControls();
  }
}

document.addEventListener("DOMContentLoaded", () => {
  if (typeof window.AIChatbotSettings !== "undefined") {
    window.aichatbot = new AIChatbot(window.AIChatbotSettings);
  } else {
    setTimeout(() => {
      if (typeof window.AIChatbotSettings !== "undefined") {
        window.aichatbot = new AIChatbot(window.AIChatbotSettings);
      }
    }, 100);
  }
});

if (document.readyState !== "loading") {
  if (typeof window.AIChatbotSettings !== "undefined" && !window.aichatbot) {
    window.aichatbot = new AIChatbot(window.AIChatbotSettings);
  }
}
