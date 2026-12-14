// The page and the API come from the same server, so the address is short.
const API = "api.php";

function load() {
  fetch(API)
    .then((res) => res.json())
    .then((res) => {
      if (res.error) {
        alert(res.error);
        return;
      }
      const list = document.getElementById("list");
      list.innerHTML = "";
      for (const note of res.data) {
        const li = document.createElement("li");
        li.textContent = note.text + " ";
        const button = document.createElement("button");
        button.textContent = "Delete";
        button.onclick = () => remove(note.id);
        li.append(button);
        list.append(li);
      }
    });
}

function remove(id) {
  fetch(`${API}?id=${id}`, { method: "DELETE" }).then(load);
}

document.getElementById("form").addEventListener("submit", (evt) => {
  evt.preventDefault();
  const data = new FormData();
  data.append("text", document.getElementById("text").value);
  fetch(API, { method: "POST", body: data }).then(() => {
    document.getElementById("text").value = "";
    load();
  });
});

load();
