document.addEventListener(
  "DOMContentLoaded", () => {
    const typeInterval = 500;

    document.querySelectorAll(".dmSearchFileField").forEach((item) => {
      /* one timer per search field, so several file search elements on a page do not interfere */
      let typingTimer;
      /* "input" also covers paste, cut, autocomplete and mobile keyboards */
      item.addEventListener("input", () => {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(() => liveDownSearch(item), typeInterval);
      });
    });

    function liveDownSearch(item) {
      const searchValue = item.value.trim().toLowerCase();
      const searchWrap = document.getElementById(item.dataset.searchid);
      if (!searchWrap) {
        return;
      }
      searchWrap.querySelectorAll(".list-item").forEach((listItem) => {
        const filterText = (listItem.dataset.filtertext || "").toLowerCase();
        /* hide everything as long as nothing is searched */
        const isVisible = searchValue !== "" && filterText.includes(searchValue);
        listItem.classList.toggle("d-none", !isVisible);
      });
    }
  }
);
