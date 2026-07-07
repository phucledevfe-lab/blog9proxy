/**
 * ============================================================================
 * PAGINATION JAVASCRIPT - HỖ TRỢ HOME, CATEGORY, SEARCH, AUTHOR
 * ============================================================================
 */

(function () {
  "use strict";

  // Khởi tạo khi DOM ready
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }

  function init() {
    const pagination = document.querySelector(".pagination");
    if (!pagination) return;

    // Sử dụng event delegation cho hiệu suất tốt
    pagination.addEventListener("click", handleClick);
  }

  function handleClick(e) {
    const btn = e.target.closest(".pagination-btn");

    // Bỏ qua nếu không phải button hoặc button disabled
    if (!btn || btn.disabled || btn.classList.contains("dots")) {
      return;
    }

    const pageNum = parseInt(btn.dataset.page, 10);

    // Validate page number
    if (!pageNum || pageNum < 1) {
      return;
    }

    e.preventDefault();
    goToPage(pageNum);
  }

  function goToPage(pageNum) {
    const url = buildPageUrl(pageNum);
    console.log("Navigating to:", url);
    window.location.href = url;
  }

  function buildPageUrl(pageNum) {
    const currentUrl = new URL(window.location.href);
    let pathname = currentUrl.pathname;
    const searchParam = currentUrl.searchParams.get("s");

    console.log("=== BUILD PAGE URL DEBUG ===");
    console.log("Original pathname:", pathname);
    console.log("Page number:", pageNum);
    console.log("Search param:", searchParam);

    // Remove trailing slash for processing
    pathname = pathname.replace(/\/$/, "");
    console.log("After remove trailing slash:", pathname);

    // Remove existing /page/X
    const beforeRemovePage = pathname;
    pathname = pathname.replace(/\/page\/\d+$/, "");
    console.log("After remove /page/X:", pathname);
    console.log("Changed?", beforeRemovePage !== pathname);

    // Kiểm tra page type
    const isSearch = searchParam && searchParam.trim() !== "";
    const isAuthor = pathname.includes("/author/");

    console.log("Is Search?", isSearch);
    console.log("Is Author?", isAuthor);

    let finalUrl = "";

    if (isSearch) {
      // SEARCH PAGE
      if (pageNum === 1) {
        finalUrl = pathname + "/?s=" + encodeURIComponent(searchParam);
      } else {
        finalUrl =
          pathname +
          "/page/" +
          pageNum +
          "/?s=" +
          encodeURIComponent(searchParam);
      }
    } else if (isAuthor) {
      // AUTHOR PAGE - GIỮ NGUYÊN AUTHOR SLUG
      if (pageNum === 1) {
        finalUrl = pathname + "/";
      } else {
        finalUrl = pathname + "/page/" + pageNum + "/";
      }
    } else {
      // NORMAL PAGE (Home / Category)
      if (pageNum === 1) {
        finalUrl = pathname + "/";
      } else {
        finalUrl = pathname + "/page/" + pageNum + "/";
      }
    }

    console.log("Final URL:", finalUrl);
    console.log("=== END DEBUG ===");

    return finalUrl;
  }
})();
