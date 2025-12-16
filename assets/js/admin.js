/**
 * Admin panel JavaScript
 */

let currentEditUserId = null;

document.addEventListener("DOMContentLoaded", () => {
  const modal = document.getElementById("user-modal");
  const modalClose = document.querySelectorAll(".modal-close");
  const userForm = document.getElementById("user-form");
  const addButton = document.getElementById("btn-add-user");

  // Open modal for adding new user
  addButton.addEventListener("click", () => {
    openModal(true);
  });

  // Close modal
  modalClose.forEach((el) => {
    el.addEventListener("click", () => {
      closeModal();
    });
  });

  // Close modal on outside click
  window.addEventListener("click", (e) => {
    if (e.target === modal) {
      closeModal();
    }
  });

  // Edit user buttons
  const editButtons = document.querySelectorAll(".btn-edit-user");
  editButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const userId = button.dataset.userId;
      const nickname = button.dataset.nickname;
      const fullName = button.dataset.fullName;
      const email = button.dataset.email;
      const role = button.dataset.role;
      const isActive = button.dataset.isActive === "1";

      openModal(false, {
        id: userId,
        nickname: nickname,
        full_name: fullName,
        email: email,
        role: role,
        is_active: isActive,
      });
    });
  });

  // Delete user buttons
  const deleteButtons = document.querySelectorAll(".btn-delete-user");
  deleteButtons.forEach((button) => {
    button.addEventListener("click", async () => {
      const userId = button.dataset.userId;
      const nickname = button.dataset.nickname;

      if (!confirm(`Opravdu chcete smazat uživatele "${nickname}"?`)) {
        return;
      }

      try {
        const response = await fetch(`${BASE_URL}/admin/api/user_delete.php`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            user_id: userId,
            csrf_token: CSRF_TOKEN,
          }),
        });

        const result = await response.json();

        if (result.ok) {
          // Remove row from table
          const row = button.closest("tr");
          row.remove();
          showAlert("admin-alert", "success", "Uživatel byl smazán");
        } else {
          showAlert("admin-alert", "error", result.error);
        }
      } catch (error) {
        console.error("Error:", error);
        showAlert("admin-alert", "error", "Chyba při mazání uživatele");
      }
    });
  });

  // User form submit
  userForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const formData = new FormData(userForm);
    const isEdit = !!currentEditUserId;

    const data = {
      nickname: formData.get("nickname"),
      full_name: formData.get("full_name"),
      email: formData.get("email"),
      password: formData.get("password"),
      role: formData.get("role"),
      is_active: formData.get("is_active") ? 1 : 0,
      csrf_token: CSRF_TOKEN,
    };

    if (isEdit) {
      data.user_id = currentEditUserId;
    }

    const url = isEdit
      ? `${BASE_URL}/admin/api/user_update.php`
      : `${BASE_URL}/admin/api/user_create.php`;

    try {
      const response = await fetch(url, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(data),
      });

      const result = await response.json();

      if (result.ok) {
        closeModal();
        showAlert(
          "admin-alert",
          "success",
          isEdit ? "Uživatel byl aktualizován" : "Uživatel byl vytvořen"
        );

        // Reload page after short delay
        setTimeout(() => {
          location.reload();
        }, 1500);
      } else {
        showAlert("modal-alert", "error", result.error);
      }
    } catch (error) {
      console.error("Error:", error);
      showAlert("modal-alert", "error", "Chyba při ukládání uživatele");
    }
  });
});

function openModal(isNew, userData = null) {
  const modal = document.getElementById("user-modal");
  const modalTitle = document.getElementById("modal-title");
  const form = document.getElementById("user-form");
  const passwordHint = document.getElementById("password-hint");
  const passwordField = document.getElementById("user-password");

  // Clear any previous alerts
  document.getElementById("modal-alert").style.display = "none";

  if (isNew) {
    modalTitle.textContent = "Přidat uživatele";
    currentEditUserId = null;
    form.reset();
    passwordField.required = true;
    passwordHint.style.display = "none";
  } else {
    modalTitle.textContent = "Upravit uživatele";
    currentEditUserId = userData.id;

    document.getElementById("user-nickname").value = userData.nickname;
    document.getElementById("user-full-name").value = userData.full_name;
    document.getElementById("user-email").value = userData.email;
    document.getElementById("user-role").value = userData.role;
    document.getElementById("user-is-active").checked = userData.is_active;
    document.getElementById("user-password").value = "";

    passwordField.required = false;
    passwordHint.style.display = "block";
  }

  modal.style.display = "block";
}

function closeModal() {
  const modal = document.getElementById("user-modal");
  modal.style.display = "none";
  currentEditUserId = null;
}

function showAlert(elementId, type, message) {
  const alertDiv = document.getElementById(elementId);
  if (!alertDiv) return;

  alertDiv.className = `alert alert-${type}`;
  alertDiv.textContent = message;
  alertDiv.style.display = "block";

  if (type === "success") {
    setTimeout(() => {
      alertDiv.style.display = "none";
    }, 5000);
  }
}
