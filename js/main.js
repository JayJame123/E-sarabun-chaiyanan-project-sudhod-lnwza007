document.addEventListener("DOMContentLoaded", () => {
  // 1. Mobile Sidebar Toggle
  const menuBtn = document.getElementById("menu-btn");
  const sidebar = document.querySelector("aside");

  if (menuBtn && sidebar) {
    menuBtn.addEventListener("click", () => {
      sidebar.classList.toggle("-translate-x-full"); // Tailwind class to hide/show
      sidebar.classList.toggle("hidden"); // Or simple toggle
      // Note: For a proper implementation we might need to adjust classes based on screen size
    });
  }

  // 2. Confirmation Dialogs
  const deleteBtns = document.querySelectorAll(".btn-delete");
  deleteBtns.forEach((btn) => {
    btn.addEventListener("click", (e) => {
      if (!confirm("Are you sure you want to delete/reject this item?")) {
        e.preventDefault();
      }
    });
  });

  // 3. Dynamic Form Validation / Enhancements
  const docTypeSelect = document.querySelector('select[name="doc_type"]');
  if (docTypeSelect) {
    docTypeSelect.addEventListener("change", (e) => {
      // Example: Show specific fields based on type
      console.log("Document type changed to:", e.target.value);
      // Could toggle visibility of "External Reference Number" field
    });
  }
});
