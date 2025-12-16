/**
 * Main JavaScript for general pages (profile, editor forms)
 */

document.addEventListener("DOMContentLoaded", () => {
  // Profile form
  const profileForm = document.getElementById("profile-form");
  if (profileForm) {
    profileForm.addEventListener("submit", async (e) => {
      e.preventDefault();

      const formData = new FormData(profileForm);
      const data = {
        nickname: formData.get("nickname"),
        full_name: formData.get("full_name"),
        email: formData.get("email"),
        csrf_token: CSRF_TOKEN,
      };

      try {
        const response = await fetch(`${BASE_URL}/api/profile_update.php`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(data),
        });

        const result = await response.json();

        showAlert(
          "profile-alert",
          result.ok ? "success" : "error",
          result.ok ? "Profil byl úspěšně uložen" : result.error
        );

        if (result.ok) {
          setTimeout(() => {
            window.location.href = `${BASE_URL}/trainings.php`;
          }, 1500);
        }
      } catch (error) {
        console.error("Error:", error);
        showAlert("profile-alert", "error", "Chyba při ukládání profilu");
      }
    });
  }

  // Tabs for editor forms
  const tabButtons = document.querySelectorAll(".tab-button");
  const tabContents = document.querySelectorAll(".tab-content");

  tabButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const tabName = button.dataset.tab;

      // Update buttons
      tabButtons.forEach((btn) => btn.classList.remove("active"));
      button.classList.add("active");

      // Update content
      tabContents.forEach((content) => {
        content.classList.remove("active");
        if (content.id === `tab-${tabName}`) {
          content.classList.add("active");
        }
      });
    });
  });

  // Single training form
  const singleForm = document.getElementById("single-form");
  if (singleForm) {
    singleForm.addEventListener("submit", async (e) => {
      e.preventDefault();

      const formData = new FormData(singleForm);
      const data = {
        activity_id: formData.get("activity_id"),
        start_datetime: `${formData.get("date")} ${formData.get("time_from")}`,
        end_datetime: `${formData.get("date")} ${formData.get("time_to")}`,
        location: formData.get("location"),
        note: formData.get("note"),
        csrf_token: CSRF_TOKEN,
      };

      try {
        const response = await fetch(`${BASE_URL}/api/trainings_create.php`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(data),
        });

        const result = await response.json();

        showAlert(
          "single-alert",
          result.ok ? "success" : "error",
          result.ok ? "Trénink byl úspěšně vytvořen" : result.error
        );

        if (result.ok) {
          singleForm.reset();
          setTimeout(() => {
            window.location.href = `${BASE_URL}/trainings.php`;
          }, 1500);
        }
      } catch (error) {
        console.error("Error:", error);
        showAlert("single-alert", "error", "Chyba při vytváření tréninku");
      }
    });
  }

  // Bulk training form
  const bulkForm = document.getElementById("bulk-form");
  if (bulkForm) {
    bulkForm.addEventListener("submit", async (e) => {
      e.preventDefault();

      const formData = new FormData(bulkForm);
      const data = {
        activity_id: formData.get("activity_id"),
        day_of_week: formData.get("day_of_week"),
        time_from: formData.get("time_from"),
        time_to: formData.get("time_to"),
        date_from: formData.get("date_from"),
        date_to: formData.get("date_to"),
        location: formData.get("location"),
        note: formData.get("note"),
        csrf_token: CSRF_TOKEN,
      };

      try {
        const response = await fetch(
          `${BASE_URL}/api/trainings_bulk_create.php`,
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
            },
            body: JSON.stringify(data),
          }
        );

        const result = await response.json();

        if (result.ok) {
          showAlert(
            "bulk-alert",
            "success",
            `Vytvořeno: ${result.created} tréninků, Přeskočeno: ${result.skipped} (již existují)`
          );
          bulkForm.reset();

          setTimeout(() => {
            window.location.href = `${BASE_URL}/trainings.php`;
          }, 2000);
        } else {
          showAlert("bulk-alert", "error", result.error);
        }
      } catch (error) {
        console.error("Error:", error);
        showAlert("bulk-alert", "error", "Chyba při vytváření tréninků");
      }
    });
  }
});

/**
 * Show alert message
 */
function showAlert(elementId, type, message) {
  const alertDiv = document.getElementById(elementId);
  if (!alertDiv) return;

  alertDiv.className = `alert alert-${type}`;
  alertDiv.textContent = message;
  alertDiv.style.display = "block";

  // Auto-hide after 5 seconds for success messages
  if (type === "success") {
    setTimeout(() => {
      alertDiv.style.display = "none";
    }, 5000);
  }
}
