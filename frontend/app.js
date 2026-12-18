const API = "../backend/api.php";
const form = document.getElementById("contactForm");
const list = document.getElementById("contactList");
const statusBox = document.getElementById("status");
const searchInput = document.getElementById("search");

function showStatus(message, isError = false) {
  statusBox.textContent = message;
  statusBox.style.color = isError ? "#c43232" : "#5267d9";
}
async function request(url = API, options = {}) {
  const response = await fetch(url, options);
  const data = await response.json();
  if (!response.ok || data.success === false) throw new Error(data.message || "Request failed");
  return data;
}
function escapeHtml(value = "") {
  return String(value).replace(/[&<>"']/g, c => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  }[c]));
}
async function loadContacts(query = "") {
  try {
    const data = await request(`${API}?q=${encodeURIComponent(query)}`);
    document.getElementById("contactCount").textContent = data.contacts.length;
    if (!data.contacts.length) {
      list.innerHTML = '<div class="empty">No contacts found. Add your first contact above.</div>';
      return;
    }
    list.innerHTML = data.contacts.map(c => `
      <article class="contact-card">
        <div class="contact-info">
          <h3>${escapeHtml(c.name)}</h3>
          <p>☎ ${escapeHtml(c.phone)}</p>
          ${c.email ? `<p>✉ ${escapeHtml(c.email)}</p>` : ""}
          ${c.address ? `<p>⌖ ${escapeHtml(c.address)}</p>` : ""}
        </div>
        <div class="contact-actions">
          <button class="edit" data-edit="${c.id}">Edit</button>
          <button class="danger" data-delete="${c.id}">Delete</button>
        </div>
      </article>`).join("");
  } catch (error) {
    showStatus(error.message + " — check your PHP server and database setup.", true);
    list.innerHTML = '<div class="empty">Could not load contacts.</div>';
  }
}
form.addEventListener("submit", async event => {
  event.preventDefault();
  const id = document.getElementById("contactId").value;
  const contact = {
    name: document.getElementById("name").value.trim(),
    phone: document.getElementById("phone").value.trim(),
    email: document.getElementById("email").value.trim(),
    address: document.getElementById("address").value.trim()
  };
  try {
    await request(id ? `${API}?id=${id}` : API, {
      method: id ? "PUT" : "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(contact)
    });
    resetForm();
    showStatus(id ? "Contact updated successfully." : "Contact added successfully.");
    await loadContacts(searchInput.value);
  } catch (error) { showStatus(error.message, true); }
});
function resetForm() {
  form.reset();
  document.getElementById("contactId").value = "";
  document.getElementById("formTitle").textContent = "Add a contact";
  document.getElementById("saveButton").textContent = "Save contact";
  document.getElementById("cancelButton").classList.add("hidden");
}
document.getElementById("cancelButton").addEventListener("click", resetForm);
list.addEventListener("click", async event => {
  const editId = event.target.dataset.edit;
  const deleteId = event.target.dataset.delete;
  if (editId) {
    try {
      const data = await request(`${API}?id=${editId}`);
      const c = data.contact;
      document.getElementById("contactId").value = c.id;
      document.getElementById("name").value = c.name;
      document.getElementById("phone").value = c.phone;
      document.getElementById("email").value = c.email || "";
      document.getElementById("address").value = c.address || "";
      document.getElementById("formTitle").textContent = "Edit contact";
      document.getElementById("saveButton").textContent = "Update contact";
      document.getElementById("cancelButton").classList.remove("hidden");
      window.scrollTo({ top: 0, behavior: "smooth" });
    } catch (error) { showStatus(error.message, true); }
  }
  if (deleteId && confirm("Are you sure you want to delete this contact?")) {
    try {
      await request(`${API}?id=${deleteId}`, { method: "DELETE" });
      showStatus("Contact deleted.");
      await loadContacts(searchInput.value);
    } catch (error) { showStatus(error.message, true); }
  }
});
let searchTimer;
searchInput.addEventListener("input", () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadContacts(searchInput.value), 250);
});
loadContacts();
