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
      /* the enter key would reload the page, search immediately instead */
      item.form?.addEventListener("submit", (event) => {
        event.preventDefault();
        clearTimeout(typingTimer);
        liveDownSearch(item);
      });
    });

    function liveDownSearch(item) {
      const searchValue = item.value.trim().toLowerCase();
      const searchWrap = document.getElementById(item.dataset.searchid);
      if (!searchWrap) {
        return;
      }
      let foundFiles = 0;
      searchWrap.querySelectorAll(".list-item").forEach((listItem) => {
        const filterText = (listItem.dataset.filtertext || "").toLowerCase();
        /* hide everything as long as nothing is searched */
        const isVisible = searchValue !== "" && filterText.includes(searchValue);
        listItem.classList.toggle("d-none", !isVisible);
        if (isVisible && listItem.classList.contains("dm-file-item")) {
          foundFiles++;
        }
      });
      updateStatus(item, searchValue, foundFiles);
    }

    /* show the number of found files, also announced by screen readers (role="status") */
    function updateStatus(item, searchValue, foundFiles) {
      const status = item.form?.parentElement.querySelector(".dm-search-status");
      if (!status) {
        return;
      }
      let message = "";
      if (searchValue !== "") {
        const { none, one, many } = status.dataset;
        message = foundFiles === 0 ? none : foundFiles === 1 ? one : many.replace("%d", String(foundFiles));
      }
      status.textContent = message;
    }
  }
);
