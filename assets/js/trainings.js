/**
 * Main JavaScript for trainings page
 */

document.addEventListener("DOMContentLoaded", () => {
  // Attendance buttons
  const attendanceButtons = document.querySelectorAll(".btn-attendance");

  attendanceButtons.forEach((button) => {
    button.addEventListener("click", async (e) => {
      const trainingId = button.dataset.trainingId;
      const status = button.dataset.status || null;

      // Disable all buttons for this training temporarily
      const card = button.closest(".training-card");
      const allButtons = card.querySelectorAll(".btn-attendance");
      allButtons.forEach((btn) => (btn.disabled = true));

      try {
        const response = await fetch(`${BASE_URL}/api/attendance_set.php`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            training_id: trainingId,
            status: status,
            csrf_token: CSRF_TOKEN,
          }),
        });

        const result = await response.json();

        if (result.ok) {
          // Update button states
          allButtons.forEach((btn) => {
            btn.classList.remove("active");
            if (
              btn.dataset.status === status ||
              (!btn.dataset.status && !status)
            ) {
              btn.classList.add("active");
            }
          });

          // Reload page to update stats
          setTimeout(() => {
            location.reload();
          }, 300);
        } else {
          alert("Chyba: " + result.error);
        }
      } catch (error) {
        console.error("Error:", error);
        alert("Chyba při ukládání účasti");
      } finally {
        allButtons.forEach((btn) => (btn.disabled = false));
      }
    });
  });

  // Delete training buttons (for EDITOR/ADMIN)
  const deleteButtons = document.querySelectorAll(".delete-training");

  deleteButtons.forEach((button) => {
    button.addEventListener("click", async (e) => {
      const trainingId = button.dataset.trainingId;

      if (
        !confirm("Opravdu chcete smazat tento trénink? Tato akce je nevratná.")
      ) {
        return;
      }

      try {
        const response = await fetch(`${BASE_URL}/api/trainings_delete.php`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            training_id: trainingId,
            csrf_token: CSRF_TOKEN,
          }),
        });

        const result = await response.json();

        if (result.ok) {
          // Remove card from DOM
          const card = button.closest(".training-card");
          card.remove();
        } else {
          alert("Chyba: " + result.error);
        }
      } catch (error) {
        console.error("Error:", error);
        alert("Chyba při mazání tréninku");
      }
    });
  });
});
