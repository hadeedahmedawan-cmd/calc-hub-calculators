(function () {
  "use strict";

  window.addEventListener("message", function (event) {
    if (event.origin !== "https://calc-hub.xyz") return;
    if (!event.data || event.data.type !== "CALCHUB_EMBED_HEIGHT") return;

    var frame = document.getElementById(event.data.wid);
    if (frame && typeof event.data.height === "number") {
      frame.style.height = Math.max(260, Math.min(event.data.height, 2200)) + "px";
    }
  });
})();
