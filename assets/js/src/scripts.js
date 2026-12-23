/**
 * WP ULike Scripts - Initialization
 *
 * @fileoverview Auto-initializes WP ULike plugin on page load and dynamic content
 * @requires ES7 (ES2016) compatible browser
 * @author WP ULike Team
 * @see https://github.com/alimir/wp-ulike
 */
(function (window, document) {
  "use strict";

  const arrayFrom = (arrayLike) => {
    if (Array.from) {
      return Array.from(arrayLike);
    }
    return Array.prototype.slice.call(arrayLike);
  };

  const initUlike = (elements) => {
    if (!elements || typeof WordpressUlike === "undefined") {
      return;
    }

    const elementArray = elements.length !== undefined ? arrayFrom(elements) : [elements];

    elementArray.forEach((element) => {
      if (element && !element.hasAttribute("data-ulike-initialized")) {
        // Isolate each button init so one broken instance (CSS conflict,
        // malformed markup, theme-injected wrappers) cannot leave the rest
        // of the page unbound — see deactivation reports of "squished
        // button that doesn't do anything".
        try {
          new WordpressUlike(element);
          element.setAttribute("data-ulike-initialized", "true");
        } catch (err) {
          if (window.console && typeof window.console.error === "function") {
            window.console.error("WP ULike: failed to initialize button", element, err);
          }
          // Mark as initialized so we don't retry on every mutation batch.
          if (element && element.setAttribute) {
            element.setAttribute("data-ulike-initialized", "error");
          }
        }
      }
    });
  };

  const pendingElements = new Set();
  let mutationFrameScheduled = false;

  const flushPendingInits = () => {
    mutationFrameScheduled = false;

    if (!pendingElements.size) {
      return;
    }

    const batch = arrayFrom(pendingElements);
    pendingElements.clear();
    initUlike(batch);
  };

  const queueInit = (element) => {
    if (!element || element.nodeType !== 1 || !element.matches(".wpulike")) {
      return;
    }

    pendingElements.add(element);

    if (mutationFrameScheduled) {
      return;
    }

    mutationFrameScheduled = true;
    window.requestAnimationFrame(flushPendingInits);
  };

  const collectMatchingNodes = (node, elementSelector, callback) => {
    if (node.nodeType !== 1) {
      return;
    }

    if (node.matches && node.matches(elementSelector)) {
      callback(node);
    }

    if (node.querySelectorAll) {
      arrayFrom(node.querySelectorAll(elementSelector)).forEach(callback);
    }
  };

  const WordpressUlikeOnElementInserted = (containerSelector, elementSelector, callback) => {
    const onMutationsObserved = (mutations) => {
      mutations.forEach((mutation) => {
        if (!mutation.addedNodes.length) {
          return;
        }

        mutation.addedNodes.forEach((node) => {
          collectMatchingNodes(node, elementSelector, callback);
        });
      });
    };

    const target = document.querySelector(containerSelector);
    if (!target) {
      return null;
    }

    const MutationObserver = window.MutationObserver || window.WebKitMutationObserver;
    if (!MutationObserver) {
      return null;
    }

    const observer = new MutationObserver(onMutationsObserved);
    observer.observe(target, {
      childList: true,
      subtree: true,
    });

    return observer;
  };

  initUlike(document.querySelectorAll(".wpulike"));

  // Observe body so custom load-more, AJAX, and page-builder injections keep working.
  WordpressUlikeOnElementInserted("body", ".wpulike", queueInit);
})(window, document);

/**
 * Reveal a real photo over the letter avatar, and drop it when Gravatar 404s.
 * Initials stay visible until (and unless) the image actually loads.
 */
(function (window, document) {
  "use strict";

  if (window.wpUlikeAvatars) {
    return;
  }
  window.wpUlikeAvatars = true;

  function hueFromName(seed) {
    var hash = 5381;
    var text = String(seed || "").toLowerCase();
    // Whole characters, like the PHP side, so a person keeps one color everywhere.
    Array.from(text).forEach(function (letter) {
      hash = ((hash * 33) + letter.codePointAt(0)) >>> 0;
    });
    return hash % 360;
  }

  function initialsFromName(name) {
    var cleaned = String(name || "").replace(/\s+/g, " ").trim();
    if (!cleaned) {
      return "?";
    }
    var parts = cleaned.split(" ");
    // Array.from keeps an emoji whole. The joiner keeps Arabic letters apart.
    var letters = parts.length > 1
      ? Array.from(parts[0])[0] + "\u200C" + Array.from(parts[parts.length - 1])[0]
      : Array.from(cleaned).slice(0, 2).join("");
    return letters.toUpperCase();
  }

  function shellOf(img) {
    return img.closest ? img.closest(".wp-ulike-avatar") : null;
  }

  function showPhoto(img) {
    var shell = shellOf(img);
    if (shell) {
      shell.classList.add("is-loaded");
    }
  }

  function dropPhoto(img) {
    var shell = shellOf(img);
    if (shell) {
      shell.classList.remove("is-loaded");
    }
    if (img.parentNode) {
      img.parentNode.removeChild(img);
    }
  }

  function settle(img) {
    if (!img || img.tagName !== "IMG" || !img.classList.contains("wp-ulike-avatar__img")) {
      return;
    }
    if (img.getAttribute("data-ulike-settled") || !img.complete) {
      return;
    }
    img.setAttribute("data-ulike-settled", "1");
    if (img.naturalWidth > 0) {
      showPhoto(img);
    } else {
      dropPhoto(img);
    }
  }

  function replaceBareAvatar(img) {
    if (!img || img.tagName !== "IMG" || shellOf(img) || !img.closest) {
      return;
    }
    if (img.classList.contains("ulp-more-icon")) {
      return;
    }
    if (!img.closest(".ulp-modal-likers-list, .ulp-pile-list, .wp-ulike-likers-list, .ulp-engagement-engagers, .ulp-user-icon")) {
      return;
    }

    var name = img.getAttribute("alt") || img.getAttribute("title") || "";
    var letters = initialsFromName(name);
    var size = parseInt(img.getAttribute("width"), 10) || img.clientWidth || 64;
    var shell = document.createElement("span");
    var text = document.createElement("span");

    shell.className = "wp-ulike-avatar wp-ulike-avatar--initials " + (img.className || "");
    shell.style.setProperty("--wp-ulike-h", String(hueFromName(name)));
    shell.style.setProperty("--wp-ulike-avatar-size", size + "px");
    shell.setAttribute("role", "img");
    shell.setAttribute("aria-label", name || letters);
    text.className = "wp-ulike-avatar__letters";
    text.setAttribute("aria-hidden", "true");
    text.textContent = letters;
    shell.appendChild(text);

    if (img.parentNode) {
      img.parentNode.replaceChild(shell, img);
    }
  }

  function scan(root) {
    var scope = root && root.querySelectorAll ? root : document;
    var images = scope.querySelectorAll(".wp-ulike-avatar__img");
    for (var i = 0; i < images.length; i++) {
      settle(images[i]);
    }
  }

  document.addEventListener("load", function (event) {
    var img = event.target;
    if (!img || !img.classList || !img.classList.contains("wp-ulike-avatar__img")) {
      return;
    }
    img.setAttribute("data-ulike-settled", "1");
    showPhoto(img);
  }, true);

  document.addEventListener("error", function (event) {
    var img = event.target;
    if (!img || !img.classList || img.tagName !== "IMG") {
      return;
    }
    if (img.classList.contains("wp-ulike-avatar__img")) {
      img.setAttribute("data-ulike-settled", "1");
      dropPhoto(img);
      return;
    }
    replaceBareAvatar(img);
  }, true);

  function boot() {
    scan(document);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }

  if (window.MutationObserver && document.documentElement) {
    var observer = new MutationObserver(function (mutations) {
      for (var i = 0; i < mutations.length; i++) {
        var nodes = mutations[i].addedNodes;
        for (var j = 0; j < nodes.length; j++) {
          var node = nodes[j];
          if (!node || node.nodeType !== 1) {
            continue;
          }
          if (node.classList && node.classList.contains("wp-ulike-avatar__img")) {
            settle(node);
          }
          if (node.querySelectorAll) {
            scan(node);
          }
        }
      }
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
  }
})(window, document);
